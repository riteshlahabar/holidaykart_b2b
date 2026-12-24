<?php

namespace Tests\Unit;

use App\Models\TravelPackage;
use Tests\TestCase;

class TravelPackageContentTest extends TestCase
{
    public function test_card_boxes_keep_two_valid_boxes_with_six_items(): void
    {
        $package = new TravelPackage(['card_boxes' => [
            ['title' => ' Theme ', 'items' => 'Beach, City |Family'],
            ['title' => '', 'items' => ['x']],
            ['title' => 'More', 'items' => range(1, 9)],
            ['title' => 'Third', 'items' => ['x']],
        ]]);

        $this->assertSame([
            ['title' => 'Theme', 'items' => ['Beach', 'City', 'Family']],
            ['title' => 'More', 'items' => ['1', '2', '3', '4', '5', '6']],
        ], $package->cardBoxes());
    }

    public function test_card_boxes_fall_back_to_keywords(): void
    {
        $package = new TravelPackage(['seo_keywords' => 'a, b|c,d,e']);

        $this->assertSame([['title' => 'Package Theme', 'items' => ['a', 'b', 'c', 'd']]], $package->cardBoxes());
    }

    public function test_package_options_drop_empty_rows(): void
    {
        $package = new TravelPackage([
            'package_options' => [
                'hotels' => [['hotel_name' => 'Sea View'], ['location' => ''], 'bad'],
                'meals' => [['title' => ' ']],
            ],
            'package_rates' => [['pax_type' => 'Adult', 'rate' => '10'], ['pax_type' => '']],
        ]);

        $this->assertSame([['hotel_name' => 'Sea View']], $package->packageOptions()['hotels']);
        $this->assertTrue($package->hasPackageOption('hotels'));
        $this->assertFalse($package->hasPackageOption('meals'));
        $this->assertTrue($package->hasAnyPackageOptions());
        $this->assertFalse((new TravelPackage)->hasAnyPackageOptions());
        $this->assertSame([['pax_type' => 'Adult', 'rate' => '10']], $package->packageRates());
    }

    public function test_off_days_and_time_slots(): void
    {
        $package = new TravelPackage(['weekday_off' => [0], 'time_slots' => ['10:00', ' 09:00', '', '10:00']]);

        $this->assertTrue($package->isDateOff('2026-12-20'));
        $this->assertFalse($package->isDateOff(new \DateTimeImmutable('2026-12-21')));
        $this->assertSame(['09:00', '10:00'], $package->bookingTimeSlots());
    }
}
