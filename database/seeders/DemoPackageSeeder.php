<?php

namespace Database\Seeders;

use App\Models\TravelPackage;

class DemoPackageSeeder extends LocalOnlySeeder
{
    protected function seed(): void
    {
        $packages = [
            [
                'title' => 'Beautiful Bali Getaway',
                'slug' => 'beautiful-bali-getaway',
                'short_description' => 'Discover the temples, beaches, and rich culture of Bali over 5 days.',
                'description' => 'This comprehensive package guides you through the best of Bali, from the beaches of Nusa Dua to the spiritual temples of Ubud. Perfect for couples, families, and solo travellers.',
                'price' => 799.00,
                'discount_price' => 599.00,
                'duration' => '5 Days / 4 Nights',
                'location' => 'Bali',
                'country' => 'Indonesia',
                'featured_image' => 'assets/images/package-1.jpg',
                'gallery_images' => ['assets/images/package-1-1.jpg', 'assets/images/package-1-2.jpg'],
                'included_services' => ['4 Nights Stay in 4-Star Resort', 'Daily Breakfast', 'Airport Transfers', 'Guided Ubud Tour', 'Tanah Lot Sunset Entry Tickets'],
                'excluded_services' => ['International Flight Tickets', 'Personal Expenses', 'Lunch and Dinner', 'Travel Insurance'],
                'itinerary' => [
                    ['day' => 1, 'title' => 'Arrival & Hotel Transfer', 'description' => 'Land in Denpasar Airport. Meet our guide and transfer to your Nusa Dua beach resort. Day at leisure.'],
                    ['day' => 2, 'title' => 'Ubud Cultural Excursion', 'description' => 'Explore the Sacred Monkey Forest, Ubud Royal Palace, and Tegallalang Rice Terraces.'],
                    ['day' => 3, 'title' => 'Water Sports & Tanah Lot Temple', 'description' => 'Morning watersports at Tanjung Benoa. Afternoon visit to the spectacular sea temple Tanah Lot for sunset.'],
                    ['day' => 4, 'title' => 'Nusa Penida Day Trip', 'description' => 'Fast boat ride to Nusa Penida. Visit Kelingking Beach, Broken Beach, and Angel Billabong.'],
                    ['day' => 5, 'title' => 'Souvenir Shopping & Departure', 'description' => 'Free time for local shopping. Transfer to airport for your flight back home.'],
                ],
                'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m114.5118!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2dd141d12389e1b7%3A0xa1e43e2e8df457c1!2sBali%2C%20Indonesia!5e0!3m2!1sen!2sin!4v1621570000000!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => '5-Day Beautiful Bali Getaway Tour Package | HolidayKart',
                'seo_description' => 'Enjoy our bestseller 5-day Bali package. Includes beachfront resort, guided Ubud tours, Nusa Penida excursion, and transfers.',
                'seo_keywords' => 'bali tour package, bali travel deal, ubud tour, nusa penida',
                'status' => 'published',
                'featured' => true,
            ],
            [
                'title' => 'Luxurious Maldives Escape',
                'slug' => 'luxurious-maldives-escape',
                'short_description' => 'Escape to the ultimate luxury overwater bungalow retreat in the Maldives.',
                'description' => 'Indulge in an exquisite 4-day vacation on a private island. Enjoy world-class dining, house reef snorkeling, and unlimited ocean views from your overwater deck.',
                'price' => 1599.00,
                'discount_price' => 1299.00,
                'duration' => '4 Days / 3 Nights',
                'location' => 'Rangali Island',
                'country' => 'Maldives',
                'featured_image' => 'assets/images/package-2.jpg',
                'gallery_images' => ['assets/images/package-2-1.jpg', 'assets/images/package-2-2.jpg'],
                'included_services' => ['3 Nights in Water Villa', 'All-Inclusive Meals (Breakfast, Lunch, Dinner)', 'Seaplane Transfers from Male', 'Snorkeling Gear Rental', 'Sunset Dolphin Cruise'],
                'excluded_services' => ['Spa Treatments', 'Premium Alcoholic Drinks', 'Scuba Diving Certification Courses'],
                'itinerary' => [
                    ['day' => 1, 'title' => 'Seaplane Arrival & Overwater Check-in', 'description' => 'Arrive in Male. Fly via seaplane to Rangali Island resort. Check into your private water villa with steps leading directly into the lagoon.'],
                    ['day' => 2, 'title' => 'Coral Reef Snorkeling & Dining', 'description' => 'Guided snorkeling in the resort house reef. Dine at the underwater restaurant in the evening.'],
                    ['day' => 3, 'title' => 'Sunset Dolphin Cruise & Beach BBQ', 'description' => 'Day spent relaxing. Evening dolphin cruise with champagne, followed by a private beachside BBQ dinner.'],
                    ['day' => 4, 'title' => 'Spa Session & Seaplane Transfer', 'description' => 'Morning spa message. Fly back to Male in the afternoon for international departure.'],
                ],
                'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m72.7161!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x24b5952fdfd88819%3A0x6bfa33f99e4b3ab5!2sConrad%20Maldives%20Rangali%20Island!5e0!3m2!1sen!2sin!4v1621570000004!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Luxury 4-Day Maldives Escape Tour | HolidayKart',
                'seo_description' => 'Relax in an overwater villa in the Maldives. 4-day all-inclusive package with seaplane transfers, undersea dining, and excursions.',
                'seo_keywords' => 'maldives package, overwater villa deal, luxury travel maldives',
                'status' => 'published',
                'featured' => true,
            ],
            [
                'title' => 'Romantic Paris Getaway',
                'slug' => 'romantic-paris-getaway',
                'short_description' => 'Experience the magic of Paris with Eiffel Tower tours and Seine River cruises.',
                'description' => 'Discover the city of love. Stroll along the Champs-Élysées, view masterpieces at the Louvre, and experience a candlelit dinner on the River Seine.',
                'price' => 1499.00,
                'discount_price' => null,
                'duration' => '6 Days / 5 Nights',
                'location' => 'Paris',
                'country' => 'France',
                'featured_image' => 'assets/images/package-3.jpg',
                'gallery_images' => ['assets/images/package-3-1.jpg', 'assets/images/package-3-2.jpg'],
                'included_services' => ['5 Nights in Palace Hotel', 'Daily French Breakfast', 'Eiffel Tower Skip-the-Line Priority Pass', 'Seine River Dinner Cruise', 'Louvre Museum Tour Guide'],
                'excluded_services' => ['Airfares', 'Tips & Gratuities', 'Visa Fees'],
                'itinerary' => [
                    ['day' => 1, 'title' => 'Bonjour Paris - Hotel Check-In', 'description' => 'Transfer from CDG Airport to your hotel. Evening walk around Place Vendôme.'],
                    ['day' => 2, 'title' => 'Eiffel Tower & Seine Cruise', 'description' => 'Skip the line at Eiffel Tower to reach the summit. Romantic dinner cruise on the Seine River in the evening.'],
                    ['day' => 3, 'title' => 'Louvre Museum & Notre-Dame', 'description' => 'Guided tour of the Louvre to see Mona Lisa. Visit the Latin Quarter and Notre-Dame Cathedral.'],
                    ['day' => 4, 'title' => 'Palace of Versailles Tour', 'description' => 'Day excursion to the historic Palace of Versailles. Guided tour of the Hall of Mirrors and royal gardens.'],
                    ['day' => 5, 'title' => 'Champs-Élysées & Shopping', 'description' => 'Shopping at Galeries Lafayette and walks down Champs-Élysées. Farewell French gourmet dinner.'],
                    ['day' => 6, 'title' => 'Au Revoir Paris', 'description' => 'Transfer to CDG Airport for your return flight.'],
                ],
                'map_embed' => '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m2.3522!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e1f06e2b70f%3A0x40b82c3688c9460!2sParis%2C%20France!5e0!3m2!1sen!2sin!4v1621570000002!5m2!1sen!2sin" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>',
                'seo_title' => 'Romantic 6-Day Paris Vacation Package | HolidayKart',
                'seo_description' => 'Plan a romantic Paris trip. 6-day package with Palace hotel, Eiffel Tower priority entry, Seine dinner cruise, and Louvre tour.',
                'seo_keywords' => 'paris tour, romantic paris vacation, eiffel tower package, travel to paris',
                'status' => 'published',
                'featured' => false,
            ],
        ];

        foreach ($packages as $pkg) {
            TravelPackage::updateOrCreate(['slug' => $pkg['slug']], $pkg);
        }
    }
}
