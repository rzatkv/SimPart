<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\PricingFactor;
use App\Models\RandType;
use App\Models\Setting;
use App\Models\Slide;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    /**
     * Seeds blog posts (with full bodies), slides, pricing factors,
     * rand types and settings — verbatim from docs/SEED_DATA.json.
     * Idempotent: safe to re-run (updateOrCreate on natural keys).
     */
    public function run(): void
    {
        $path = base_path('docs/SEED_DATA.json');
        $seed = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        // Blog posts — date_fa stored as the plain Jalali string as authored.
        foreach ($seed['blog_posts'] as $post) {
            BlogPost::updateOrCreate(
                ['id' => $post['id']],
                [
                    'slug' => $post['slug'],
                    'title' => $post['title'],
                    'category' => $post['category'],
                    'date_fa' => $post['date'],
                    'excerpt' => $post['excerpt'],
                    'body' => $post['body'],
                    'is_published' => true,
                ],
            );
        }

        // Slides — media are FILES under storage/app/public/slides/, never
        // base64. Only the video slide has a real path in the spec
        // (/storage/slides/promo.mp4 + poster.jpg); the photo slides have
        // no supplied media files yet, so media_path stays null until Reza
        // provides them. Video slide is first (sort_order 0).
        // Titles keep their NBSP (\u00A0) before the final word(s).
        $slideMedia = [
            0 => ['media_path' => 'slides/promo.mp4', 'poster_path' => 'slides/poster.jpg'],
            1 => ['media_path' => null, 'poster_path' => null],
            2 => ['media_path' => null, 'poster_path' => null],
        ];
        foreach ($seed['slides'] as $i => $slide) {
            Slide::updateOrCreate(
                ['sort_order' => $i],
                [
                    'badge' => $slide['badge'],
                    'title' => $slide['title'],
                    'text' => $slide['text'],
                    'cta' => $slide['cta'],
                    'category' => $slide['category'],
                    'media_type' => $slide['media'] === 'video' ? 'video' : 'photo',
                    'media_path' => $slideMedia[$i]['media_path'],
                    'poster_path' => $slideMedia[$i]['poster_path'],
                    'alt' => $slide['alt'],
                    'is_active' => true,
                ],
            );
        }

        foreach ($seed['pricing_factors'] as $i => $factor) {
            PricingFactor::updateOrCreate(
                ['title' => $factor['title']],
                ['text' => $factor['text'], 'sort_order' => $i],
            );
        }

        foreach ($seed['rand_types'] as $i => $type) {
            RandType::updateOrCreate(
                ['key' => $type['key']],
                [
                    'label' => $type['label'],
                    'description' => $type['desc'],
                    'example' => $type['example'],
                    'sort_order' => $i,
                ],
            );
        }

        $settings = [
            'shipping_fee' => (string) $seed['shipping']['fee'],
            'free_shipping_min' => (string) $seed['shipping']['free_shipping_min'],
            'currency' => $seed['shipping']['currency'],
            'site_name' => 'سیم‌پارت',
            'sim_stats_available' => (string) $seed['sim_stats']['available'],
            'sim_stats_advertised' => (string) $seed['sim_stats']['advertised'],
        ];
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // Ticket departments (support tickets — buyer panel).
        $this->call(TicketSeeder::class);
    }
}
