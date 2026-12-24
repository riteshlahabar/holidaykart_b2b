<?php

namespace Database\Seeders;

class DatabaseSeeder extends LocalOnlySeeder
{
    protected function seed(): void
    {
        $this->call([
            AdminUserSeeder::class,
            DemoSettingSeeder::class,
            DemoDestinationSeeder::class,
            DemoHotelSeeder::class,
            DemoPackageSeeder::class,
            DemoBlogSeeder::class,
            TradingCountrySeeder::class,
            TransferSeeder::class,
        ]);
    }
}
