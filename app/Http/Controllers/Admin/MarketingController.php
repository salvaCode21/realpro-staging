<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminAccess;
use App\Services\Marketing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Admin > Marketing (19 Dec 2026): site traffic, SEO per page, tracking IDs and the Google
 * listing checklist in one place. Viewing needs view_traffic; saving needs manage_seo.
 */
class MarketingController extends Controller
{
    public function index(Request $request)
    {
        $range = in_array((int) $request->query('range'), [7, 30, 90], true) ? (int) $request->query('range') : 30;
        $from = now()->subDays($range - 1)->startOfDay();
        $prevFrom = (clone $from)->subDays($range);

        $s = Marketing::settings();
        $pages = DB::table('seo_pages')->orderByDesc('priority')->orderBy('label')->get();

        return Inertia::render('Admin/Marketing', [
            'range' => $range,
            'tab' => $request->query('tab', 'traffic'),
            'traffic' => $this->traffic($from, $prevFrom, $range),
            'pages' => $pages,
            'settings' => $s,
            'health' => $this->health($s, $pages),
            'siteUrl' => Marketing::baseUrl(),
            'indexable' => Marketing::indexable(),
            'canEdit' => AdminAccess::can($request->user(), 'manage_seo'),
        ]);
    }

    private function traffic($from, $prevFrom, int $range): array
    {
        $pv = fn () => DB::table('page_views')->where('created_at', '>=', $from);
        // "Visitors" = unique visitors per day, added up (the visitor hash changes every day).
        $visitorsExpr = "count(distinct (visitor || '-' || to_char(created_at, 'YYYY-MM-DD')))";

        $views = $pv()->count();
        $visitors = (int) $pv()->selectRaw("{$visitorsExpr} as n")->value('n');
        $prevViews = DB::table('page_views')->whereBetween('created_at', [$prevFrom, $from])->count();
        $prevVisitors = (int) DB::table('page_views')->whereBetween('created_at', [$prevFrom, $from])->selectRaw("{$visitorsExpr} as n")->value('n');

        $daily = $pv()->selectRaw("to_char(created_at, 'YYYY-MM-DD') as d, count(*) as views, count(distinct visitor) as visitors")
            ->groupBy('d')->pluck('visitors', 'd');
        $dailyViews = $pv()->selectRaw("to_char(created_at, 'YYYY-MM-DD') as d, count(*) as views")->groupBy('d')->pluck('views', 'd');
        $series = [];
        for ($i = 0; $i < $range; $i++) {
            $d = (clone $from)->addDays($i)->format('Y-m-d');
            $series[] = ['date' => $d, 'visitors' => (int) ($daily[$d] ?? 0), 'views' => (int) ($dailyViews[$d] ?? 0)];
        }

        $signups = DB::table('users')->where('created_at', '>=', $from)->where('is_admin', false)->count();
        $enquiries = DB::table('contact_enquiries')->where('created_at', '>=', $from)->count();

        $top = fn (string $col, int $limit = 8, bool $landingOnly = false) => $pv()
            ->when($landingOnly, fn ($q) => $q->where('landing', true))
            ->selectRaw("coalesce({$col}, '') as k, count(*) as views, {$visitorsExpr} as visitors")
            ->groupBy('k')->orderByDesc('visitors')->limit($limit)->get();

        return [
            'views' => $views,
            'visitors' => $visitors,
            'prev_views' => $prevViews,
            'prev_visitors' => $prevVisitors,
            'pages_per_visitor' => $visitors ? round($views / $visitors, 1) : 0,
            'signups' => $signups,
            'enquiries' => $enquiries,
            'conversion' => $visitors ? round(($signups + $enquiries) / $visitors * 100, 1) : 0,
            'series' => $series,
            'top_pages' => $top('path', 10),
            'sources' => $top('source', 8, true),
            'campaigns' => $pv()->whereNotNull('utm_source')
                ->selectRaw("utm_source as source, coalesce(utm_medium, '') as medium, coalesce(utm_campaign, '') as campaign, count(*) as views, {$visitorsExpr} as visitors")
                ->groupBy('utm_source', 'medium', 'campaign')->orderByDesc('visitors')->limit(8)->get(),
            'devices' => $top('device', 3),
            'browsers' => $top('browser', 6),
            'logged_in_share' => $views ? round($pv()->where('logged_in', true)->count() / $views * 100) : 0,
        ];
    }

    private function health(array $s, $pages): array
    {
        $badTitles = $pages->filter(fn ($p) => !$p->noindex && (!$p->title || mb_strlen($p->title) > 65 || mb_strlen($p->title) < 25))->count();
        $badDescs = $pages->filter(fn ($p) => !$p->noindex && (!$p->description || mb_strlen($p->description) > 160 || mb_strlen($p->description) < 70))->count();
        $https = str_starts_with(Marketing::baseUrl(), 'https://');
        $sitemapCount = substr_count(Marketing::sitemapXml(), '<url>');
        $orgDone = $s['org_name'] && $s['org_phone'] && $s['org_address'];

        $item = fn ($key, $ok, $label, $detail, $tab = null) => compact('key', 'ok', 'label', 'detail', 'tab');

        return [
            $item('indexing', Marketing::indexable(), 'Search engines can index the site',
                Marketing::indexable() ? 'This is the live site; pages are open to Google.' : 'This copy is not the live site, so search engines are blocked here on purpose. It switches on automatically on the live site.'),
            $item('https', $https, 'Site address uses HTTPS', $https ? Marketing::baseUrl() : 'The site address in settings is not https://. Google ranks secure sites higher.'),
            $item('ga4', (bool) $s['ga4_id'], 'Google Analytics connected', $s['ga4_id'] ? "Measurement ID {$s['ga4_id']}" : 'Add your GA4 Measurement ID (starts with G-).', 'tracking'),
            $item('gsc', (bool) $s['gsc_verification'], 'Google Search Console verified', $s['gsc_verification'] ? 'Verification tag is on every page.' : 'Paste the HTML-tag verification code from Search Console.', 'tracking'),
            $item('sitemap', $sitemapCount > 0, 'Sitemap ready', "{$sitemapCount} pages in /sitemap.xml. Submit it in Search Console."),
            $item('titles', $badTitles === 0, 'Page titles', $badTitles ? "{$badTitles} page(s) have a missing, too short or too long title (aim for 25-65 characters)." : 'All indexed pages have a good title length.', 'seo'),
            $item('descriptions', $badDescs === 0, 'Page descriptions', $badDescs ? "{$badDescs} page(s) have a missing, too short or too long description (aim for 70-160 characters)." : 'All indexed pages have a good description length.', 'seo'),
            $item('og', (bool) $s['default_og_image'], 'Share image for WhatsApp / social', $s['default_og_image'] ? 'Set.' : 'Add an image link used when the site is shared (1200 x 630 px).', 'tracking'),
            $item('org', (bool) $orgDone, 'Business details for Google', $orgDone ? 'Name, phone and address are set.' : 'Add phone and address so Google can show your business details.', 'listing'),
            $item('gbp', (bool) $s['google_business_url'], 'Google Business Profile linked', $s['google_business_url'] ? 'Linked.' : 'Create or claim your Google Business Profile and paste its link.', 'listing'),
        ];
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'tracking_enabled' => 'boolean',
            'ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'],
            'gtm_id' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
            'gsc_verification' => 'nullable|string|max:300',
            'bing_verification' => 'nullable|string|max:300',
            'meta_pixel_id' => ['nullable', 'regex:/^\d{6,20}$/'],
            'default_description' => 'nullable|string|max:320',
            'default_og_image' => 'nullable|string|max:500',
            'org_name' => 'nullable|string|max:120',
            'org_phone' => 'nullable|string|max:30',
            'org_email' => 'nullable|email|max:150',
            'org_address' => 'nullable|string|max:300',
            'org_city' => 'nullable|string|max:80',
            'org_logo' => 'nullable|string|max:500',
            'google_business_url' => 'nullable|url|max:500',
            'facebook_url' => 'nullable|url|max:300',
            'instagram_url' => 'nullable|url|max:300',
            'linkedin_url' => 'nullable|url|max:300',
            'youtube_url' => 'nullable|url|max:300',
            'x_url' => 'nullable|url|max:300',
        ], [
            'ga4_id.regex' => 'Use the GA4 Measurement ID, like G-AB12CD34EF.',
            'gtm_id.regex' => 'Use the Tag Manager container ID, like GTM-AB12CD3.',
            'meta_pixel_id.regex' => 'The Meta Pixel ID is a number, like 123456789012345.',
        ]);

        // People often paste the whole <meta ...> tag; keep only the code.
        foreach (['gsc_verification', 'bing_verification'] as $k) {
            if (!empty($data[$k]) && preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $data[$k], $m)) $data[$k] = $m[1];
            if (!empty($data[$k])) $data[$k] = trim(preg_replace('/[^A-Za-z0-9_\-]/', '', $data[$k]));
        }
        $data['tracking_enabled'] = !empty($data['tracking_enabled']) ? '1' : '0';

        Marketing::saveSettings($data);
        AdminAccess::log($request->user()->id, 'marketing.settings', 'marketing', null, [
            'ga4' => $data['ga4_id'] ?? null, 'gtm' => $data['gtm_id'] ?? null, 'pixel' => $data['meta_pixel_id'] ?? null,
        ], $request);

        return back()->with('status', 'Marketing settings saved.');
    }

    public function storePage(Request $request)
    {
        $data = $this->validatePage($request);
        DB::table('seo_pages')->insert($data + ['id' => Str::uuid()->toString(), 'created_at' => now(), 'updated_at' => now()]);
        Marketing::forgetPages();
        AdminAccess::log($request->user()->id, 'marketing.page_added', 'seo_page', null, ['path' => $data['path']], $request);
        return back()->with('status', "SEO added for {$data['path']}.");
    }

    public function updatePage(Request $request, string $id)
    {
        DB::table('seo_pages')->where('id', $id)->firstOrFail();
        $data = $this->validatePage($request, $id);
        DB::table('seo_pages')->where('id', $id)->update($data + ['updated_at' => now()]);
        Marketing::forgetPages();
        AdminAccess::log($request->user()->id, 'marketing.page_updated', 'seo_page', $id, ['path' => $data['path']], $request);
        return back()->with('status', "SEO saved for {$data['path']}.");
    }

    public function deletePage(Request $request, string $id)
    {
        $page = DB::table('seo_pages')->where('id', $id)->firstOrFail();
        DB::table('seo_pages')->where('id', $id)->delete();
        Marketing::forgetPages();
        AdminAccess::log($request->user()->id, 'marketing.page_deleted', 'seo_page', $id, ['path' => $page->path], $request);
        return back()->with('status', "Removed SEO for {$page->path}; it now uses the default description.");
    }

    private function validatePage(Request $request, ?string $id = null): array
    {
        $request->merge(['path' => '/' . trim((string) $request->input('path'), " /")]);
        $data = $request->validate([
            'path' => ['required', 'string', 'max:191', 'regex:#^/[A-Za-z0-9/_\-]*$#', Rule::unique('seo_pages', 'path')->ignore($id)],
            'label' => 'required|string|max:100',
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:320',
            'og_image' => 'nullable|string|max:500',
            'noindex' => 'boolean',
            'in_sitemap' => 'boolean',
            'priority' => 'required|numeric|between:0,1',
            'changefreq' => 'required|in:always,hourly,daily,weekly,monthly,yearly,never',
        ], ['path.regex' => 'Use a site path like /about-us (letters, numbers, - and / only).']);
        $data['noindex'] = !empty($data['noindex']);
        $data['in_sitemap'] = !empty($data['in_sitemap']);
        return $data;
    }
}
