<?php

namespace Database\Seeders;

use App\Models\Hotel;

class DemoHotelSeeder extends LocalOnlySeeder
{
    protected function seed(): void
    {
        $hotels = [
            [
                'name' => 'Grand Hyatt Bali',
                'slug' => 'grand-hyatt-bali',
                'location' => 'Nusa Dua, Bali',
                'description' => 'Grand Hyatt Bali hotel is the crown jewel of resorts in Nusa Dua, Bali, with 5 pools, a luxury spa, and a white sand beach.',
                'price' => 150.00,
                'rating' => 4.8,
                'amenities' => ['Free WiFi', 'Swimming Pool', 'Spa', 'Beachfront', 'Fitness Center', 'Bar'],
                'images' => ['assets/images/hotel-1-1.jpg', 'assets/images/hotel-1-2.jpg'],
                'featured_image' => 'assets/images/hotel-1.jpg',
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m115.2289!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd243cd6251b681%3A0xe5a3c9be0ab7183e!2sGrand%20Hyatt%20Bali!5e0!3m2!1sen!2sin!4v1621570000003!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'status' => 'published',
            ],
            [
                'name' => 'Conrad Maldives Rangali Island',
                'slug' => 'conrad-maldives-rangali-island',
                'location' => 'Rangali Island, Maldives',
                'description' => 'An exceptional resort in the Maldives spread across two private islands, Conrad Maldives offers the world’s first undersea residence.',
                'price' => 550.00,
                'rating' => 4.9,
                'amenities' => ['Undersea Restaurant', 'Free WiFi', 'Infinity Pool', 'Private Beach', 'Water Sports', 'Spa'],
                'images' => ['assets/images/hotel-2-1.jpg', 'assets/images/hotel-2-2.jpg'],
                'featured_image' => 'assets/images/hotel-2.jpg',
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m72.7161!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x24b5952fdfd88819%3A0x6bfa33f99e4b3ab5!2sConrad%20Maldives%20Rangali%20Island!5e0!3m2!1sen!2sin!4v1621570000004!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'status' => 'published',
            ],
            [
                'name' => 'Hotel Ritz Paris',
                'slug' => 'hotel-ritz-paris',
                'location' => 'Place Vendôme, Paris',
                'description' => 'Located in the heart of Paris, the Ritz Paris is an iconic palace hotel featuring Michelin-starred restaurants, historic bars, and private spa gardens.',
                'price' => 800.00,
                'rating' => 5.0,
                'amenities' => ['Michelin Star Dining', 'Indoor Pool', 'Luxury Spa', 'Fitness Center', 'Historic Bar', '24-hour Room Service'],
                'images' => ['assets/images/hotel-3-1.jpg', 'assets/images/hotel-3-2.jpg'],
                'featured_image' => 'assets/images/hotel-3.jpg',
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m2.3292!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e3b0bc8be5b%3A0x2a0bf209214713c7!2sRitz%20Paris!5e0!3m2!1sen!2sin!4v1621570000005!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'status' => 'published',
            ],
        ];

        foreach ($hotels as $hot) {
            Hotel::updateOrCreate(['slug' => $hot['slug']], $hot);
        }
    }
}
