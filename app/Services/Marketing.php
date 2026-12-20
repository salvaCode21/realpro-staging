<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Digital marketing helpers (19 Dec 2026): settings, per-page SEO tags, the built-in visit
 * counter, sitemap.xml and robots.txt.
 *
 * Only the production site may be indexed by search engines: on any other APP_ENV (local,
 * staging) every page gets noindex and robots.txt blocks everything, so the staging copy never
 * competes with the live site in Google.
 */
class Marketing
{
    public const SETTING_KEYS = [
        'tracking_enabled', 'ga4_id', 'gtm_id', 'gsc_verification', 'bing_verification', 'meta_pixel_id',
        'default_description', 'default_og_image',
        'org_name', 'org_phone', 'org_email', 'org_address', 'org_city', 'org_logo',
        'google_business_url', 'facebook_url', 'instagram_url', 'linkedin_url', 'youtube_url', 'x_url',
    ];

    /** Paths that are never tracked or given SEO tags beyond noindex. */
    private const PRIVATE_PREFIXES = ['admin', 'dashboard', 'groups', 'sell', 'onboarding', 'profile', 'api', '_inertia', 'horizon', 'storage', 'build', 'auth'];

    public static function settings(): array
    {
        return Cache::rememberForever('marketing_settings', function () {
            $rows = DB::table('marketing_settings')->pluck('value', 'key')->all();
            return array_merge(array_fill_keys(self::SETTING_KEYS, null), $rows);
        });
    }

    public static function saveSettings(array $values): void
    {
        foreach ($values as $k => $v) {
            if (!in_array($k, self::SETTING_KEYS, true)) continue;
            DB::table('marketing_settings')->updateOrInsert(['key' => $k], ['value' => $v === '' ? null : $v, 'updated_at' => now()]);
        }
        Cache::forget('marketing_settings');
    }

    public static function pages(): array
    {
        return Cache::rememberForever('seo_pages', fn () => DB::table('seo_pages')->get()->keyBy('path')->map(fn ($p) => (array) $p)->all());
    }

    public static function forgetPages(): void
    {
        Cache::forget('seo_pages');
    }

    public static function indexable(): bool
    {
        return app()->environment('production');
    }

    public static function baseUrl(): string
    {
        return rtrim(config('app.url'), '/');
    }

    private static function isPrivate(string $path): bool
    {
        $first = explode('/', trim($path, '/'))[0] ?? '';
        return in_array($first, self::PRIVATE_PREFIXES, true);
    }

    /** All head tags for the current request: title, description, canonical, Open Graph, schema. */
    public static function meta(Request $request): array
    {
        $s = self::settings();
        $path = '/' . trim($request->path(), '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');
        $siteName = $s['org_name'] ?: 'WeGrowTogetherr';

        $page = self::pages()[$path] ?? null;
        $title = $page['title'] ?? null;
        $description = $page['description'] ?? null;
        $image = $page['og_image'] ?? null;
        $noindex = (bool) ($page['noindex'] ?? false);
        $type = 'website';

        // Property pages: built from the listing itself.
        if (!$page && preg_match('#^/properties/([0-9a-f-]{36})$#', $path, $m)) {
            $p = DB::table('properties')->where('id', $m[1])->where('admin_status', 'approved')->where('is_active', true)
                ->first(['project_name', 'property_type', 'locality', 'city', 'expected_price_lacs']);
            if ($p) {
                $name = trim(($p->project_name ?: Str::title(str_replace('_', ' ', (string) $p->property_type))) ?: 'Property');
                $where = trim(implode(', ', array_filter([$p->locality, $p->city])));
                $price = $p->expected_price_lacs ? ' | ₹' . rtrim(rtrim(number_format((float) $p->expected_price_lacs, 2), '0'), '.') . ' Lakh' : '';
                $title = "{$name}" . ($where ? " in {$where}" : '') . "{$price} | Co-own with WeGrowTogetherr";
                $description = "Co-own {$name}" . ($where ? " in {$where}" : '') . ' with a small group of investors. See price, stake sold, expected returns and how the group buys together.';
                $type = 'product';
            } else {
                $noindex = true;
            }
        }

        if (!$page && self::isPrivate($path)) $noindex = true;
        if (!self::indexable()) $noindex = true;

        $title = $title ?: $siteName;
        $description = $description ?: ($s['default_description'] ?: null);
        $image = $image ?: ($s['default_og_image'] ?: null);
        if ($image && !preg_match('#^https?://#', $image)) $image = self::baseUrl() . '/' . ltrim($image, '/');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => self::baseUrl() . ($path === '/' ? '/' : $path),
            'image' => $image,
            'type' => $type,
            'site_name' => $siteName,
            'robots' => $noindex ? 'noindex, nofollow' : 'index, follow, max-image-preview:large',
            'schema' => $path === '/' ? self::organizationSchema($s) : null,
        ];
    }

    private static function organizationSchema(array $s): string
    {
        $base = self::baseUrl();
        $org = array_filter([
            '@type' => 'Organization',
            '@id' => $base . '/#organization',
            'name' => $s['org_name'] ?: 'WeGrowTogetherr',
            'url' => $base . '/',
            'logo' => $s['org_logo'] ? (preg_match('#^https?://#', $s['org_logo']) ? $s['org_logo'] : $base . '/' . ltrim($s['org_logo'], '/')) : $base . '/images/logo.jpg',
            'email' => $s['org_email'] ?: null,
            'telephone' => $s['org_phone'] ?: null,
            'address' => $s['org_address'] ? array_filter(['@type' => 'PostalAddress', 'streetAddress' => $s['org_address'], 'addressLocality' => $s['org_city'] ?: null, 'addressCountry' => 'IN']) : null,
            'sameAs' => array_values(array_filter([$s['google_business_url'], $s['facebook_url'], $s['instagram_url'], $s['linkedin_url'], $s['youtube_url'], $s['x_url']])) ?: null,
        ]);
        $site = ['@type' => 'WebSite', '@id' => $base . '/#website', 'url' => $base . '/', 'name' => $org['name'], 'publisher' => ['@id' => $base . '/#organization']];

        return json_encode(['@context' => 'https://schema.org', '@graph' => [$org, $site]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
    }

    /** Tracking scripts are only placed on public pages, never in the admin area. */
    public static function trackersFor(Request $request): array
    {
        $s = self::settings();
        if ($request->is('admin', 'admin/*')) return [];
        return array_filter([
            'ga4_id' => preg_match('/^G-[A-Z0-9]{4,20}$/', (string) $s['ga4_id']) ? $s['ga4_id'] : null,
            'gtm_id' => preg_match('/^GTM-[A-Z0-9]{4,12}$/', (string) $s['gtm_id']) ? $s['gtm_id'] : null,
            'meta_pixel_id' => preg_match('/^\d{6,20}$/', (string) $s['meta_pixel_id']) ? $s['meta_pixel_id'] : null,
        ]);
    }

    /** Records one page view for the built-in traffic report (skips bots, admins, private pages). */
    public static function track(Request $request, $response): void
    {
        if (!$request->isMethod('GET') || $request->header('Purpose') === 'prefetch' || $request->header('X-Inertia-Partial-Data')) return;
        if ($response->getStatusCode() !== 200) return;
        if (!(self::settings()['tracking_enabled'] ?? '1')) return;

        $path = '/' . trim($request->path(), '/');
        if (self::isPrivate($path) || preg_match('#\.(xml|txt|ico|png|jpg|webp|svg|js|css|json)$#i', $path)) return;
        if (!$request->header('X-Inertia') && !str_contains((string) $response->headers->get('Content-Type'), 'text/html')) return;

        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|headless|lighthouse|curl|wget|python|axios|httpclient|facebookexternalhit|whatsapp/i', $ua)) return;

        $user = $request->user();
        if ($user && $user->is_admin) return;

        $ownHost = parse_url(self::baseUrl(), PHP_URL_HOST);
        $refHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
        $source = ($refHost && $refHost !== $ownHost && $refHost !== $request->getHost()) ? preg_replace('/^www\./', '', $refHost) : null;
        // WhatsApp / apps / email often send no referrer: fall back to the campaign's utm_source.
        if (!$source && $request->query('utm_source')) $source = strtolower(trim((string) $request->query('utm_source')));

        $device = preg_match('/iPad|Tablet/i', $ua) ? 'tablet' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'mobile' : 'desktop');
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Other',
        };

        try {
            DB::table('page_views')->insert([
                'path' => mb_substr($path, 0, 191),
                'visitor' => substr(hash('sha256', $request->ip() . '|' . $ua . '|' . now()->toDateString() . '|' . config('app.key')), 0, 16),
                'source' => $source ? mb_substr($source, 0, 120) : null,
                'utm_source' => self::clip($request->query('utm_source'), 80),
                'utm_medium' => self::clip($request->query('utm_medium'), 80),
                'utm_campaign' => self::clip($request->query('utm_campaign'), 120),
                'device' => $device,
                'browser' => $browser,
                'logged_in' => (bool) $user,
                'landing' => !$request->header('X-Inertia'),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e); // never break a page because of the counter
        }
    }

    private static function clip($v, int $len): ?string
    {
        return is_string($v) && $v !== '' ? mb_substr(strip_tags($v), 0, $len) : null;
    }

    public static function sitemapXml(): string
    {
        $base = self::baseUrl();
        $urls = [];
        foreach (self::pages() as $p) {
            if (!$p['in_sitemap'] || $p['noindex']) continue;
            $urls[] = ['loc' => $base . ($p['path'] === '/' ? '/' : $p['path']), 'lastmod' => substr((string) $p['updated_at'], 0, 10), 'changefreq' => $p['changefreq'], 'priority' => number_format((float) $p['priority'], 1)];
        }
        $props = DB::table('properties')->where('admin_status', 'approved')->where('is_active', true)->orderByDesc('updated_at')->limit(5000)->get(['id', 'updated_at']);
        foreach ($props as $p) {
            $urls[] = ['loc' => "{$base}/properties/{$p->id}", 'lastmod' => substr((string) $p->updated_at, 0, 10), 'changefreq' => 'weekly', 'priority' => '0.8'];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>' . e($u['loc']) . '</loc>' . ($u['lastmod'] ? '<lastmod>' . e($u['lastmod']) . '</lastmod>' : '')
                . '<changefreq>' . e($u['changefreq']) . '</changefreq><priority>' . e($u['priority']) . "</priority></url>\n";
        }
        return $xml . "</urlset>\n";
    }

    public static function robotsTxt(): string
    {
        if (!self::indexable()) {
            return "# Not the live site: keep it out of search engines.\nUser-agent: *\nDisallow: /\n";
        }
        $lines = ['User-agent: *', 'Allow: /'];
        foreach (['/admin', '/dashboard', '/groups', '/sell', '/onboarding', '/profile', '/api', '/login', '/forgot-password', '/horizon'] as $p) {
            $lines[] = "Disallow: {$p}";
        }
        $lines[] = '';
        $lines[] = 'Sitemap: ' . self::baseUrl() . '/sitemap.xml';
        return implode("\n", $lines) . "\n";
    }
}
