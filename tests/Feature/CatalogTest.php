<?php

namespace Tests\Feature;

use App\Models\Sim;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CatalogSeeder::class);
    }

    private function apiGet(string $uri): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/api/v1/catalog'.$uri);
    }

    // --- Operators -------------------------------------------------------

    public function test_operators_list_has_7_operators_with_prefixes_and_sims_count(): void
    {
        $response = $this->apiGet('/operators');

        $response->assertOk()->assertJson(['ok' => true]);
        $data = $response->json('data');
        $this->assertCount(7, $data);

        $mci = collect($data)->firstWhere('key', 'mci');
        $this->assertSame('همراه اول', $mci['name']);
        $this->assertCount(15, $mci['prefixes']);
        $this->assertSame(18, $mci['sims_count']);

        $this->assertSame(34, collect($data)->sum(fn ($o) => count($o['prefixes'])));
    }

    public function test_operator_show_and_unknown_key_404(): void
    {
        $this->apiGet('/operators/irancell')
            ->assertOk()
            ->assertJsonPath('data.key', 'irancell')
            ->assertJsonPath('data.sims_count', 9);

        $this->apiGet('/operators/nope')
            ->assertNotFound()
            ->assertJsonPath('ok', false)
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_operator_prefixes(): void
    {
        $this->apiGet('/operators/mci/prefixes')
            ->assertOk()
            ->assertJsonPath('data.operator', 'mci')
            ->assertJsonCount(15, 'data.prefixes')
            ->assertJsonPath('data.prefixes.0', '0910');

        $this->apiGet('/operators/nope/prefixes')->assertNotFound();
    }

    // --- SIMs ------------------------------------------------------------

    public function test_sims_list_counts_and_default_sort_expensive(): void
    {
        $response = $this->apiGet('/sims?per_page=50');

        $response->assertOk()->assertJsonPath('data.meta.total', 40);
        $this->assertSame(1800000000, $response->json('data.data.0.price'));
        $this->assertSame(18, $response->json('data.data.0.id'));
    }

    public function test_sims_filters(): void
    {
        $this->apiGet('/sims?operator=mci&per_page=50')->assertJsonPath('data.meta.total', 18);
        $this->apiGet('/sims?prefix=0912&per_page=50')->assertJsonPath('data.meta.total', 14);
        $this->apiGet('/sims?digit=3&per_page=50')->assertJsonPath('data.meta.total', 10);
        $this->apiGet('/sims?type=credit&per_page=50')->assertJsonPath('data.meta.total', 15);
        $this->apiGet('/sims?round=1&per_page=50')->assertJsonPath('data.meta.total', 18);
        $this->apiGet('/sims?status=صفر&per_page=50')->assertJsonPath('data.meta.total', 14);
        $this->apiGet('/sims?condition=نقد و اقساط&per_page=50')->assertJsonPath('data.meta.total', 13);
        $this->apiGet('/sims?top=1&per_page=50')->assertJsonPath('data.meta.total', 7);
        $this->apiGet('/sims?best=1&per_page=50')->assertJsonPath('data.meta.total', 8);
        $this->apiGet('/sims?min_price=100000000&max_price=200000000&per_page=50')
            ->assertJsonPath('data.meta.total', 3);
        $this->apiGet('/sims?q=0181894')->assertJsonPath('data.meta.total', 1);
        $this->apiGet('/sims?q=0181894')->assertJsonPath('data.data.0.id', 13);
    }

    public function test_sims_sort_cheap_and_newest(): void
    {
        $cheap = $this->apiGet('/sims?sort=cheap&per_page=50');
        $this->assertSame(150000, $cheap->json('data.data.0.price'));
        $this->assertSame(6, $cheap->json('data.data.0.id'));

        $newest = $this->apiGet('/sims?sort=newest&per_page=50');
        $this->assertSame(40, $newest->json('data.data.0.id'));
    }

    public function test_sims_pagination(): void
    {
        $response = $this->apiGet('/sims?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonPath('data.meta.per_page', 5)
            ->assertJsonPath('data.meta.current_page', 2)
            ->assertJsonPath('data.meta.total', 40);
        $this->assertCount(5, $response->json('data.data'));
    }

    public function test_sim_show_shape_and_original_price_math(): void
    {
        $response = $this->apiGet('/sims/13');

        $response->assertOk()->assertJsonPath('data.id', 13)
            ->assertJsonPath('data.operator', 'mci')
            ->assertJsonPath('data.operator_name', 'همراه اول')
            ->assertJsonPath('data.number', '0912 018 1894')
            ->assertJsonPath('data.number_digits', '09120181894')
            ->assertJsonPath('data.type', 'permanent')
            ->assertJsonPath('data.type_label', 'دائمی')
            ->assertJsonPath('data.price', 210000000)
            ->assertJsonPath('data.original_price', 210000000)
            ->assertJsonPath('data.status', 'صفر')
            ->assertJsonPath('data.condition', 'نقد')
            ->assertJsonPath('data.is_available', true);

        // Id 8: price 7,500,000 with 15% discount → original 8,823,529.
        $this->apiGet('/sims/8')
            ->assertOk()
            ->assertJsonPath('data.discount_pct', 15)
            ->assertJsonPath('data.original_price', 8823529);

        // Id 1 has no status in the frontend (NULL).
        $this->apiGet('/sims/1')->assertOk()->assertJsonPath('data.status', null);

        $this->apiGet('/sims/999')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_sold_sim_is_hidden_from_list_and_show(): void
    {
        Sim::where('id', 13)->update(['is_available' => false]);

        $this->apiGet('/sims?per_page=50')->assertJsonPath('data.meta.total', 39);
        $this->apiGet('/sims/13')->assertNotFound();
    }

    // --- Phones ----------------------------------------------------------

    public function test_phones_list_and_show_with_string_ids(): void
    {
        $response = $this->apiGet('/phones?per_page=50');

        $response->assertOk()->assertJsonPath('data.meta.total', 8);
        $this->assertSame('ip13', $response->json('data.data.0.id'));
        $this->assertSame(38500000, $response->json('data.data.0.price'));

        $this->apiGet('/phones/a55')
            ->assertOk()
            ->assertJsonPath('data.id', 'a55')
            ->assertJsonPath('data.brand', 'سامسونگ')
            ->assertJsonPath('data.model', 'Galaxy A55 5G')
            ->assertJsonPath('data.original_price', 21500000);

        // rn13pro: price 14,800,000 with 8% discount → original 16,086,957.
        $this->apiGet('/phones/rn13pro')
            ->assertOk()
            ->assertJsonPath('data.discount_pct', 8)
            ->assertJsonPath('data.original_price', 16086957);

        $this->apiGet('/phones?brand=اپل&per_page=50')->assertJsonPath('data.meta.total', 2);
        $this->apiGet('/phones?q=Galaxy&per_page=50')->assertJsonPath('data.meta.total', 3);
        $this->apiGet('/phones/nope')->assertNotFound();
    }

    // --- Accessories -----------------------------------------------------

    public function test_accessory_categories_and_accessories(): void
    {
        $this->apiGet('/accessory-categories')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.key', 'all')
            ->assertJsonPath('data.1.label', 'قاب و کاور');

        $response = $this->apiGet('/accessories?per_page=50');
        $response->assertOk()->assertJsonPath('data.meta.total', 12);

        $this->apiGet('/accessories?category=case&per_page=50')->assertJsonPath('data.meta.total', 2);
        $this->apiGet('/accessories?category=audio&per_page=50')->assertJsonPath('data.meta.total', 2);
        $this->apiGet('/accessories?q=پاوربانک&per_page=50')->assertJsonPath('data.meta.total', 2);

        $this->apiGet('/accessories/acc3')
            ->assertOk()
            ->assertJsonPath('data.category', 'glass')
            ->assertJsonPath('data.category_label', 'گلس')
            ->assertJsonPath('data.discount_pct', 5)
            ->assertJsonPath('data.original_price', 294737);

        $this->apiGet('/accessories/nope')->assertNotFound();
    }

    // --- Landlines / domains ----------------------------------------------

    public function test_landlines_filters_and_city_sort(): void
    {
        $this->apiGet('/landlines?per_page=50')->assertOk()->assertJsonPath('data.meta.total', 8);
        $this->apiGet('/landlines?city=تهران&per_page=50')->assertJsonPath('data.meta.total', 4);
        $this->apiGet('/landlines?status=صفر&per_page=50')->assertJsonPath('data.meta.total', 4);

        $sorted = $this->apiGet('/landlines?sort=city&per_page=50');
        $this->assertSame('اصفهان', $sorted->json('data.data.0.city'));
    }

    public function test_domains_filters(): void
    {
        $this->apiGet('/domains?per_page=50')->assertOk()->assertJsonPath('data.meta.total', 8);
        $this->apiGet('/domains?status=در حال فروش&per_page=50')->assertJsonPath('data.meta.total', 2);
        $this->apiGet('/domains?q=simpart')->assertJsonPath('data.meta.total', 1);
        $this->apiGet('/domains?q=simpart')->assertJsonPath('data.data.0.id', 'dm1');
    }

    // --- SIM packs ---------------------------------------------------------

    public function test_sim_packs_with_numbers(): void
    {
        $response = $this->apiGet('/sim-packs?per_page=50');
        $response->assertOk()->assertJsonPath('data.meta.total', 6);

        $this->apiGet('/sim-packs/pk1')
            ->assertOk()
            ->assertJsonPath('data.operator', 'mci')
            ->assertJsonPath('data.operator_name', 'همراه اول')
            ->assertJsonCount(4, 'data.numbers')
            ->assertJsonPath('data.numbers.0', '0933 78 71 666');

        // pk3: price 9,800,000 with 10% discount → original 10,888,889.
        $this->apiGet('/sim-packs/pk3')
            ->assertOk()
            ->assertJsonPath('data.discount_pct', 10)
            ->assertJsonPath('data.original_price', 10888889);

        $this->apiGet('/sim-packs/nope')->assertNotFound();
    }

    // --- Categories / home -------------------------------------------------

    public function test_categories(): void
    {
        $this->apiGet('/categories')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('data.0.key', 'all')
            ->assertJsonPath('data.0.label', 'همه محصولات')
            ->assertJsonPath('data.5.key', 'round');
    }

    public function test_home_bundle(): void
    {
        $response = $this->apiGet('/home');

        $response->assertOk()->assertJsonPath('ok', true);
        $data = $response->json('data');

        $this->assertCount(3, $data['slides']);
        $this->assertSame('video', $data['slides'][0]['media']);
        $this->assertSame('all', $data['slides'][0]['category']);

        $this->assertSame(12840, $data['stats']['available']);
        $this->assertSame(96400, $data['stats']['advertised']);

        $this->assertCount(4, $data['services']);
        $this->assertSame('buy', $data['services'][0]['key']);

        $this->assertCount(4, $data['top_sims']);
        $this->assertCount(4, $data['best_sims']);
        $this->assertTrue(collect($data['top_sims'])->every(fn ($s) => $s['top'] === true));
        $this->assertTrue(collect($data['best_sims'])->every(fn ($s) => $s['best'] === true));
        $this->assertCount(4, $data['top_phones']);
    }

    // --- Seeder ------------------------------------------------------------

    public function test_catalog_seeder_is_idempotent(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertSame(7, \App\Models\Operator::count());
        $this->assertSame(34, \App\Models\Prefix::count());
        $this->assertSame(40, Sim::count());
        $this->assertSame(8, \App\Models\Phone::count());
        $this->assertSame(12, \App\Models\Accessory::count());
        $this->assertSame(6, \App\Models\SimPack::count());
        $this->assertSame(24, \App\Models\SimPackNumber::count());
        $this->assertSame(8, \App\Models\Landline::count());
        $this->assertSame(8, \App\Models\Domain::count());
        // No sellers table: dropped per Reza's 2026-12-05 19:43 buyer-only correction.
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('sellers'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('seller_numbers'));
    }
}
