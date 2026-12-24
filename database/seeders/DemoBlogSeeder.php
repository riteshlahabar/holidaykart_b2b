<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;

class DemoBlogSeeder extends LocalOnlySeeder
{
    protected function seed(): void
    {
        $cat1 = BlogCategory::updateOrCreate(['slug' => 'travel-tips'], ['name' => 'Travel Tips']);
        $cat2 = BlogCategory::updateOrCreate(['slug' => 'destinations'], ['name' => 'Destinations']);
        $cat3 = BlogCategory::updateOrCreate(['slug' => 'hotel-reviews'], ['name' => 'Hotel Reviews']);

        $posts = [
            [
                'title' => '10 Essential Things to Pack for Your Bali Vacation',
                'slug' => '10-essential-things-to-pack-for-your-bali-vacation',
                'content' => '<p>Packing for Bali is simple if you focus on light, breathable fabrics and proper footwear. Here is our list of the top 10 essentials:</p>
                <ol>
                    <li>Light cotton clothes for hot tropical afternoons.</li>
                    <li>Sturdy walking shoes for Ubud hiking and rice terrace climbs.</li>
                    <li>Modest temple wear (sarongs) though they can be rented locally.</li>
                    <li>Reef-safe sunscreen to protect marine life.</li>
                    <li>Universal adapter for charging electronics.</li>
                    <li>A dry bag for boating day trips.</li>
                    <li>Insect repellent for Ubud evenings.</li>
                    <li>Reusable water bottle to stay hydrated.</li>
                    <li>First-aid kit with basic medication.</li>
                    <li>Swimwear and rash guards.</li>
                </ol>
                <p>Ensure you have copies of your travel documents saved offline!</p>',
                'featured_image' => 'assets/images/blog-1.jpg',
                'category_id' => $cat1->id,
                'tags' => ['Bali', 'Packing Guide', 'Travel Tips'],
                'seo_title' => '10 Things to Pack for Bali: Packing Checklist | HolidayKart',
                'seo_description' => 'What to pack for your tropical holiday in Bali. Comprehensive packing list including temple sarongs, reef sunscreen, and footwear.',
                'seo_keywords' => 'pack for bali, bali checklist, travel tips bali',
                'status' => 'published',
                'publish_at' => now(),
            ],
            [
                'title' => 'Why Maldives is the Ultimate Honeymoon Destination',
                'slug' => 'why-maldives-is-the-ultimate-honeymoon-destination',
                'content' => '<p>The Maldives is a dream destination for newlyweds. The separation of resorts onto private islands creates an atmosphere of unparalleled seclusion and romance.</p>
                <p>Imagine waking up in an overwater villa, stepping directly into warm sapphire waters, and spending your evenings watching the sunset from a private catamaran cruise. Resorts like Conrad Rangali Island provide personal hosts, private chef dinners on sandbanks, and luxury spa treatments designed for couples.</p>
                <p>It is the quintessential beach paradise where you can truly focus on each other.</p>',
                'featured_image' => 'assets/images/blog-2.jpg',
                'category_id' => $cat2->id,
                'tags' => ['Maldives', 'Honeymoon', 'Luxury Travel'],
                'seo_title' => 'Maldives Honeymoon Guide: Why It’s the Best | HolidayKart',
                'seo_description' => 'Plan your dream honeymoon in the Maldives. Explore overwater villas, romantic sandbank dinners, and private dolphin cruises.',
                'seo_keywords' => 'maldives honeymoon, romantic vacation, private island resort',
                'status' => 'published',
                'publish_at' => now(),
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::updateOrCreate(['slug' => $post['slug']], $post);
        }
    }
}
