<?php

namespace Database\Seeders;

use App\Models\Destination;

class DemoDestinationSeeder extends LocalOnlySeeder
{
    protected function seed(): void
    {
        $destinations = [
            [
                'name' => 'Bali',
                'slug' => 'bali',
                'description' => 'Bali is a tropical paradise renowned for its forested volcanic mountains, iconic rice paddies, beaches, and coral reefs.',
                'country' => 'Indonesia',
                'featured_image' => 'assets/images/destination-1.jpg',
                'gallery' => ['assets/images/destination-1-1.jpg', 'assets/images/destination-1-2.jpg'],
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m114.5118!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd141d12389e1b7%3A0xa1e43e2e8df457c1!2sBali%2C%20Indonesia!5e0!3m2!1sen!2sin!4v1621570000000!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Explore Bali - Tropical Paradise of Indonesia',
                'seo_description' => 'Book custom Bali tour packages. Discover iconic temples, pristine beaches, and cultural tours in Bali.',
                'seo_keywords' => 'bali, indonesia, tropical paradise, travel bali',
                'status' => 'published',
            ],
            [
                'name' => 'Maldives',
                'slug' => 'maldives',
                'description' => 'The Maldives is a nation of islands in the Indian Ocean, famous for its overwater bungalows, vibrant reefs, and luxury resorts.',
                'country' => 'Maldives',
                'featured_image' => 'assets/images/destination-2.jpg',
                'gallery' => ['assets/images/destination-2-1.jpg', 'assets/images/destination-2-2.jpg'],
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m73.5361!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x24b599bfaafb7b7d%3A0xcd998b5840d7a6e6!2sMaldives!5e0!3m2!1sen!2sin!4v1621570000001!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Luxury Maldives Holidays - Overwater Bungalows',
                'seo_description' => 'Experience absolute luxury in the Maldives. Overwater villas, scuba diving packages, and honeymoon retreats.',
                'seo_keywords' => 'maldives, luxury vacation, overwater bungalow, indian ocean',
                'status' => 'published',
            ],
            [
                'name' => 'Paris',
                'slug' => 'paris',
                'description' => 'Paris, France’s capital, is a major European city and a global center for art, fashion, gastronomy, and culture.',
                'country' => 'France',
                'featured_image' => 'assets/images/destination-3.jpg',
                'gallery' => ['assets/images/destination-3-1.jpg', 'assets/images/destination-3-2.jpg'],
                'map' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m2.3522!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e1f06e2b70f%3A0x40b82c3688c9460!2sParis%2C%20France!5e0!3m2!1sen!2sin!4v1621570000002!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Romantic Paris Tour - The City of Lights',
                'seo_description' => 'Plan the perfect trip to Paris. Visit Eiffel Tower, Louvre Museum, and enjoy Seine River cruises.',
                'seo_keywords' => 'paris, france, eiffel tower, city of lights, travel paris',
                'status' => 'published',
            ],
        ];

        foreach ($destinations as $dest) {
            Destination::updateOrCreate(['slug' => $dest['slug']], $dest);
        }
    }
}
