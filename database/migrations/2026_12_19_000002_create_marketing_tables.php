<?php

use App\Services\AdminAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Digital marketing (19 Dec 2026): SEO per page, tracking IDs (Google Analytics, Tag Manager,
 * Search Console, Bing, Meta Pixel), organisation details for Google, and a built-in page-view
 * counter for the traffic report. No raw IP addresses are stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('seo_pages', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('path', 191)->unique();
            $t->string('label', 100);
            $t->string('title', 120)->nullable();
            $t->string('description', 320)->nullable();
            $t->string('og_image', 500)->nullable();
            $t->boolean('noindex')->default(false);
            $t->boolean('in_sitemap')->default(true);
            $t->decimal('priority', 2, 1)->default(0.5);
            $t->string('changefreq', 10)->default('weekly');
            $t->timestamps();
        });

        Schema::create('page_views', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->string('path', 191);
            $t->string('visitor', 16);          // daily-rotating hash of IP + browser; not reversible
            $t->string('source', 120)->nullable();   // referring site host, or null = direct
            $t->string('utm_source', 80)->nullable();
            $t->string('utm_medium', 80)->nullable();
            $t->string('utm_campaign', 120)->nullable();
            $t->string('device', 10);            // mobile | tablet | desktop
            $t->string('browser', 20);
            $t->boolean('logged_in')->default(false);
            $t->boolean('landing')->default(false);  // first page of a visit (full page load)
            $t->timestamp('created_at')->useCurrent();
            $t->index('created_at');
            $t->index(['path', 'created_at']);
        });

        $now = now();
        $pages = [
            // path, label, title, description, noindex, in_sitemap, priority, changefreq
            ['/', 'Home', 'WeGrowTogetherr | Co-own Property in India with a Trusted Group',
                'Buy a share of income-generating property with 2 to 5 co-owners. Choose the property, choose your partners and agree the rules before you buy.', false, true, 1.0, 'daily'],
            ['/properties', 'Properties', 'Properties for Co-ownership | WeGrowTogetherr',
                'Browse verified residential and commercial properties open for fractional co-ownership across India. See price, stake sold and group details.', false, true, 0.9, 'daily'],
            ['/about-us', 'About us', 'About WeGrowTogetherr | Fractional Property Co-ownership',
                'Who we are and how WeGrowTogetherr helps small groups co-own property in India with clear agreements, fair stakes and a structured buying process.', false, true, 0.7, 'monthly'],
            ['/create-your-growth-story', 'Create your growth story', 'Start Your Property Co-ownership Journey | WeGrowTogetherr',
                'Seven simple steps to co-own property: pick a property, form your group, agree the terms and complete the purchase with legal and finance support.', false, true, 0.8, 'monthly'],
            ['/faq', 'FAQ', 'Frequently Asked Questions | WeGrowTogetherr',
                'Answers on co-owning property in India: legal structure, stakes, exits, finance, taxes and how WeGrowTogetherr works.', false, true, 0.7, 'weekly'],
            ['/contact', 'Contact', 'Contact WeGrowTogetherr | Talk to Our Property Team',
                'Questions about co-owning property? Send us a message or call, and our team will get back to you.', false, true, 0.6, 'monthly'],
            ['/resources/legal', 'Legal advisors', 'Property Legal Advisors | WeGrowTogetherr',
                'Verified legal advisors for title checks, agreements and property registration.', false, true, 0.5, 'weekly'],
            ['/resources/finance', 'Finance agents', 'Property Finance & Loan Agents | WeGrowTogetherr',
                'Verified finance agents for home loans, valuations and property finance.', false, true, 0.5, 'weekly'],
            ['/resources/broker', 'Brokers & agents', 'Property Brokers & Agents | WeGrowTogetherr',
                'Verified brokers and agents who bring properties and buyers to WeGrowTogetherr.', false, true, 0.5, 'weekly'],
            ['/login', 'Login', 'Log in | WeGrowTogetherr', 'Log in to your WeGrowTogetherr account.', true, false, 0.1, 'yearly'],
            ['/register', 'Create account', 'Create Your Account | WeGrowTogetherr', 'Create a free WeGrowTogetherr account to browse verified properties, join a co-ownership group and invest together.', false, true, 0.6, 'monthly'],
            ['/forgot-password', 'Forgot password', 'Reset Password | WeGrowTogetherr', 'Reset your WeGrowTogetherr password.', true, false, 0.1, 'yearly'],
        ];
        foreach ($pages as [$path, $label, $title, $desc, $noindex, $inSitemap, $prio, $freq]) {
            DB::table('seo_pages')->insert([
                'id' => Str::uuid()->toString(), 'path' => $path, 'label' => $label, 'title' => $title, 'description' => $desc,
                'noindex' => $noindex, 'in_sitemap' => $inSitemap, 'priority' => $prio, 'changefreq' => $freq,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $settings = [
            'tracking_enabled' => '1',
            'org_name' => 'WeGrowTogetherr',
            'org_email' => 'ContactUs@WeGrowTogetherr.com',
            'default_description' => 'Fractional property co-ownership for India. Choose the property, choose your partners, agree the rules before you buy.',
        ];
        foreach ($settings as $k => $v) DB::table('marketing_settings')->insert(['key' => $k, 'value' => $v, 'updated_at' => $now]);

        // New permissions (view_traffic, manage_seo) from config/admin_permissions.php.
        AdminAccess::syncCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
        Schema::dropIfExists('seo_pages');
        Schema::dropIfExists('marketing_settings');
        DB::table('admin_permissions')->whereIn('key', ['view_traffic', 'manage_seo'])->delete();
    }
};
