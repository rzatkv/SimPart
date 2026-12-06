<?php

namespace Tests\Feature;

use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Content endpoints: blog, pricing guide, rand detector, settings.
 * (Post-ad was REMOVED from scope by Reza 2026-12-05 19:44 — no ads
 * tests here, no ads table, no Ad model.)
 *
 * Run: DB_DATABASE=simpart_test_content php artisan test --filter=ContentTest
 */
class ContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    // ------------------------------------------------------------------
    // Blog
    // ------------------------------------------------------------------

    public function test_blog_list_returns_seeded_posts_with_pagination_shape(): void
    {
        $response = $this->getJson('/api/v1/blog');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.meta.total', 6)
            ->assertJsonPath('data.meta.per_page', 15)
            ->assertJsonCount(6, 'data.data')
            ->assertJsonPath('data.data.0.id', 'b1')
            ->assertJsonPath('data.data.0.slug', 'buy-round-sim-guide')
            ->assertJsonPath('data.data.0.date', '۱۴۰۴/۱۱/۲۸')
            ->assertJsonMissingPath('data.data.0.body');
    }

    public function test_blog_list_paginates_and_filters_by_category_and_search(): void
    {
        $this->getJson('/api/v1/blog?per_page=2')
            ->assertOk()
            ->assertJsonPath('data.meta.per_page', 2)
            ->assertJsonPath('data.meta.total', 6)
            ->assertJsonCount(2, 'data.data');

        // per_page is capped at 50.
        $this->getJson('/api/v1/blog?per_page=999')->assertOk()
            ->assertJsonPath('data.meta.per_page', 50);

        $this->getJson('/api/v1/blog?category='.urlencode('راهنمای خرید'))
            ->assertOk()
            ->assertJsonPath('data.meta.total', 2)
            ->assertJsonPath('data.data.0.id', 'b1')
            ->assertJsonPath('data.data.1.id', 'b3');

        // 'همه' means no filter.
        $this->getJson('/api/v1/blog?category='.urlencode('همه'))
            ->assertOk()
            ->assertJsonPath('data.meta.total', 6);

        // 'رند' matches b1, b2 (excerpt: «…دارند…» contains رند) and b3.
        $this->getJson('/api/v1/blog?q='.urlencode('رند'))
            ->assertOk()
            ->assertJsonPath('data.meta.total', 3);

        $this->getJson('/api/v1/blog?q='.urlencode('کلاهبرداری'))
            ->assertOk()
            ->assertJsonPath('data.meta.total', 1)
            ->assertJsonPath('data.data.0.id', 'b4');
    }

    public function test_blog_show_returns_full_body_and_related_same_category_first(): void
    {
        $response = $this->getJson('/api/v1/blog/buy-round-sim-guide');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.post.id', 'b1')
            ->assertJsonPath('data.post.title', 'چطور شماره رند بخریم؟ راهنمای خرید سیم‌کارت رند')
            ->assertJsonPath('data.post.category', 'راهنمای خرید')
            ->assertJsonPath('data.post.date', '۱۴۰۴/۱۱/۲۸')
            ->assertJsonCount(4, 'data.post.body')
            // Related: same-category first (b3), then others (b2) — max 2,
            // verbatim from BlogArticleView.vue (.slice(0, 2)).
            ->assertJsonCount(2, 'data.related')
            ->assertJsonPath('data.related.0.id', 'b3')
            ->assertJsonPath('data.related.1.id', 'b2');
    }

    public function test_blog_show_unknown_slug_returns_404(): void
    {
        $this->getJson('/api/v1/blog/no-such-article')
            ->assertNotFound()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_blog_categories_lists_all_first_then_distinct_categories(): void
    {
        $this->getJson('/api/v1/blog/categories')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJson([
                'data' => ['همه', 'راهنمای خرید', 'آموزش', 'امنیت', 'گوشی'],
            ]);
    }

    // ------------------------------------------------------------------
    // Pricing factors
    // ------------------------------------------------------------------

    public function test_pricing_factors_returns_six_seeded_rows(): void
    {
        $this->getJson('/api/v1/pricing/factors')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.title', 'پیش‌شماره')
            ->assertJsonPath('data.5.title', 'شرایط فروش');
    }

    // ------------------------------------------------------------------
    // Rand types + detector (rules verbatim from DetectorView.vue)
    // ------------------------------------------------------------------

    public function test_rand_types_returns_six_definitions_in_order(): void
    {
        $this->getJson('/api/v1/detector/rand-types')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.key', 'repeat')
            ->assertJsonPath('data.1.key', 'sequence')
            ->assertJsonPath('data.2.key', 'mirror')
            ->assertJsonPath('data.3.key', 'thousand')
            ->assertJsonPath('data.4.key', 'date')
            ->assertJsonPath('data.5.key', 'special')
            ->assertJsonPath('data.0.example', '0912 111 2233');
    }

    public function test_detector_repeat_rule(): void
    {
        $this->postJson('/api/v1/detector/detect', ['number' => '09121112233'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.number', '09121112233')
            ->assertJsonPath('data.number_fa', '۰۹۱۲۱۱۱۲۲۳۳')
            ->assertJsonPath('data.matched', ['repeat'])
            ->assertJsonPath('data.is_round', true)
            ->assertJsonPath('data.plain', false)
            ->assertJsonPath('data.message', 'دارای الگوی رند است');
    }

    public function test_detector_sequence_rule(): void
    {
        $this->postJson('/api/v1/detector/detect', ['number' => '09121234567'])
            ->assertOk()
            ->assertJsonPath('data.matched', ['sequence'])
            ->assertJsonPath('data.is_round', true);
    }

    public function test_detector_thousand_number_also_matches_repeat_and_mirror(): void
    {
        // last7 = 1005000: ends with 000 (thousand), contains 000 (repeat),
        // contains palindrome 00500 (mirror). Frontend rules, verbatim.
        $this->postJson('/api/v1/detector/detect', ['number' => '09121005000'])
            ->assertOk()
            ->assertJsonPath('data.matched', ['repeat', 'mirror', 'thousand']);
    }

    public function test_detector_mirror_only_number(): void
    {
        $this->postJson('/api/v1/detector/detect', ['number' => '09121221776'])
            ->assertOk()
            ->assertJsonPath('data.matched', ['mirror']);
    }

    public function test_detector_date_rule(): void
    {
        $this->postJson('/api/v1/detector/detect', ['number' => '09121375999'])
            ->assertOk()
            ->assertJsonPath('data.matched', ['repeat', 'date']);
    }

    public function test_detector_plain_number_returns_special_with_ordinary_note(): void
    {
        $this->postJson('/api/v1/detector/detect', ['number' => '09124680247'])
            ->assertOk()
            ->assertJsonPath('data.matched', ['special'])
            ->assertJsonPath('data.is_round', false)
            ->assertJsonPath('data.plain', true)
            ->assertJsonPath('data.message', 'الگوی رند ندارد')
            ->assertJsonPath('data.types.5.key', 'special')
            ->assertJsonPath('data.types.5.matched', true)
            ->assertJsonPath('data.types.5.label_note', 'معمولی');
    }

    public function test_detector_accepts_persian_digits_and_rejects_invalid_numbers(): void
    {
        $this->postJson('/api/v1/detector/detect', ['number' => '۰۹۱۲۱۱۱۲۲۳۳'])
            ->assertOk()
            ->assertJsonPath('data.number', '09121112233')
            ->assertJsonPath('data.matched', ['repeat']);

        $this->postJson('/api/v1/detector/detect', ['number' => '0912345'])
            ->assertStatus(400)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'شماره موبایل باید ۱۱ رقم باشد و با 09 شروع شود.');
    }

    // ------------------------------------------------------------------
    // Pricing estimate (4-level fallback chain, verbatim from PricingView)
    // ------------------------------------------------------------------

    private function seedEstimateSims(): array
    {
        $mci = DB::table('operators')->insertGetId([
            'key' => 'mci', 'name' => 'همراه اول', 'color' => '#0ea5e9',
        ]);
        $irancell = DB::table('operators')->insertGetId([
            'key' => 'irancell', 'name' => 'ایرانسل', 'color' => '#eab308',
        ]);

        $sim = fn (int $op, string $digits, string $type, ?string $status, bool $round, int $price) => DB::table('sims')->insert([
            'operator_id' => $op,
            'number' => substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7),
            'number_digits' => $digits,
            'type' => $type,
            'price' => $price,
            'is_round' => $round,
            'status' => $status,
            'is_available' => true,
        ]);

        $sim($mci, '09120111111', 'permanent', 'صفر', true, 10000000);
        $sim($mci, '09120122222', 'permanent', 'صفر', true, 20000000);
        $sim($mci, '09120133333', 'permanent', 'کارکرده', true, 30000000);
        $sim($mci, '09130111111', 'permanent', 'صفر', true, 40000000);
        $sim($irancell, '09010111111', 'permanent', 'صفر', true, 50000000);

        return [$mci, $irancell];
    }

    public function test_pricing_estimate_full_match_returns_range_without_fallback(): void
    {
        $this->seedEstimateSims();

        $this->postJson('/api/v1/pricing/estimate', [
            'operator' => 'mci', 'prefix' => '0912', 'type' => 'permanent',
            'status' => 'صفر', 'round' => true,
        ])->assertOk()
            ->assertJsonPath('data.min', 10000000)
            ->assertJsonPath('data.max', 20000000)
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.fallback', false)
            ->assertJsonPath('data.message', 'بر اساس ۲ شماره مشابه در سیم‌پارت');
    }

    public function test_pricing_estimate_falls_back_to_loose_then_operator_then_all(): void
    {
        $this->seedEstimateSims();

        // No 0919 SIMs → loose (same operator + type): 4 mci permanent SIMs.
        $this->postJson('/api/v1/pricing/estimate', [
            'operator' => 'mci', 'prefix' => '0919', 'type' => 'permanent',
            'status' => 'صفر', 'round' => true,
        ])->assertOk()
            ->assertJsonPath('data.min', 10000000)
            ->assertJsonPath('data.max', 40000000)
            ->assertJsonPath('data.count', 4)
            ->assertJsonPath('data.fallback', true);

        // No mci credit SIMs → operator-only: 4 mci SIMs.
        $this->postJson('/api/v1/pricing/estimate', [
            'operator' => 'mci', 'prefix' => '0912', 'type' => 'credit',
            'status' => 'صفر', 'round' => false,
        ])->assertOk()
            ->assertJsonPath('data.min', 10000000)
            ->assertJsonPath('data.max', 40000000)
            ->assertJsonPath('data.count', 4)
            ->assertJsonPath('data.fallback', true);

        // Irancell credit: loose 0, operator-only 1 → all 5 SIMs.
        $this->postJson('/api/v1/pricing/estimate', [
            'operator' => 'irancell', 'prefix' => '0901', 'type' => 'credit',
            'status' => 'صفر', 'round' => false,
        ])->assertOk()
            ->assertJsonPath('data.min', 10000000)
            ->assertJsonPath('data.max', 50000000)
            ->assertJsonPath('data.count', 5)
            ->assertJsonPath('data.fallback', true);
    }

    public function test_pricing_estimate_without_catalog_data_returns_404(): void
    {
        $this->postJson('/api/v1/pricing/estimate', [
            'operator' => 'mci', 'prefix' => '0912', 'type' => 'permanent',
            'status' => 'صفر', 'round' => true,
        ])->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_pricing_estimate_validates_input(): void
    {
        $this->postJson('/api/v1/pricing/estimate', [
            'operator' => 'unknown', 'prefix' => '0912', 'type' => 'permanent',
            'status' => 'صفر',
        ])->assertStatus(400)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    // ------------------------------------------------------------------
    // Settings
    // ------------------------------------------------------------------

    public function test_settings_returns_public_read_only_subset(): void
    {
        $this->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJson([
                'data' => [
                    'shipping_fee' => 39000,
                    'free_shipping_min' => 1000000,
                    'currency' => 'تومان',
                    'site_name' => 'سیم‌پارت',
                    'support_mobile' => null,
                ],
            ]);
    }

    public function test_content_seeder_is_idempotent(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertEquals(6, DB::table('blog_posts')->count());
        $this->assertEquals(6, DB::table('pricing_factors')->count());
        $this->assertEquals(6, DB::table('rand_types')->count());
        $this->assertEquals(3, DB::table('slides')->count());
        $this->assertEquals(6, DB::table('settings')->count());
        // Slide titles keep their NBSP before the final word.
        $this->assertStringContainsString("\u{00A0}جا", DB::table('slides')->where('sort_order', 0)->value('title'));
    }
}
