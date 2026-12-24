<?php

namespace Tests\Feature\MasterData;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Coupon;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Tax;
use App\Models\TransferVehicle;
use App\Models\TransferVehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Modules\Pricing\Models\PackagePricePeriod;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\ActsAsAgent;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

abstract class MasterDataTestCase extends TestCase
{
    use ActsAsAgent, RefreshDatabase, SeedsAdminData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeRates();
        $this->actingAs($this->superAdmin());
    }

    /** One record of the list, with the values that are hardest to carry through a sheet. */
    protected function makeRecord(string $path): object
    {
        return match ($path) {
            'destinations' => Destination::create(['name' => 'Phuket', 'slug' => 'phuket', 'country' => 'Thailand', 'description' => "=1+1\r\nLine \"two\", with\\ comma ", 'status' => 'published']),
            'hotels' => Hotel::create(['name' => 'Sea ฿ View', 'slug' => 'sea', 'location' => 'Phuket', 'price' => 1234.5, 'rating' => 4.5, 'status' => 'published']),
            'packages' => $this->package(overrides: ['description' => str_repeat('long text ', 4000), 'base_price' => 900, 'admin_commission' => 100, 'featured' => true, 'itinerary' => [['day' => 1]]]),
            'activities' => $this->package(overrides: ['type' => 'activity', 'discount_price' => 500, 'sic_routes' => [['base_price' => 500]]]),
            'trading-countries' => $this->country(),
            'taxes' => Tax::create(['name' => 'GST', 'percentage' => 5.25, 'is_active' => true]),
            'package-price-periods' => PackagePricePeriod::create(['from_date' => '2026-12-25', 'to_date' => '2026-12-31', 'percentage' => -7.5]),
            'coupons' => Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'starts_at' => '2026-12-31 18:30:45', 'expires_at' => null, 'is_active' => true]),
            'transfer-spots' => $this->spot('Pier'),
            'transfer-routes' => $this->transferRoute(),
            'transfer-vehicle-types' => TransferVehicleType::create(['slug' => 'muv_x', 'label' => 'MUV X', 'is_active' => true, 'sort_order' => 1]),
            'transfer-vehicles' => TransferVehicle::create(['name' => 'Innova', 'vehicle_type' => $this->makeRecord('transfer-vehicle-types')->slug, 'capacity' => 6, 'price' => 100, 'is_active' => true]),
            'vendors' => $this->supplier(['phone' => '+919812345678', 'line_number' => '0012']),
            'blog-categories' => BlogCategory::create(['name' => 'Tips', 'slug' => 'tips'])->refresh(),
            'blog' => BlogPost::create(['title' => 'Hi', 'slug' => 'hi', 'content' => 'x', 'category_id' => $this->makeRecord('blog-categories')->id, 'publish_at' => now(), 'status' => 'published']),
            'staff' => $this->staff(['blog', 'hotels'])->refresh(),
            'b2b-vendors' => $this->makeAgent()->refresh(),
        };
    }

    protected function upload(string $path, string $contents, string $format = 'csv'): TestResponse
    {
        return $this->from("/admin/{$path}")->post(
            route("admin.{$path}.import"),
            ['import_file' => UploadedFile::fake()->createWithContent("list.{$format}", $contents)],
        );
    }

    /** @param  list<list<mixed>>  $rows  the first row is the header */
    protected function csv(array $rows): string
    {
        $file = fopen('php://memory', 'r+');
        foreach ($rows as $row) {
            fputcsv($file, $row, escape: '');
        }
        rewind($file);

        return stream_get_contents($file);
    }

    protected function open(string $contents, string $format): Spreadsheet
    {
        $path = tempnam(sys_get_temp_dir(), 'sheet');
        file_put_contents($path, $contents);
        $book = IOFactory::createReader(ucfirst($format))->load($path);
        unlink($path);

        return $book;
    }

    protected function assertRefused(TestResponse $response, string $message): void
    {
        $response->assertSessionHasErrors('import')->assertSessionMissing('success');
        $this->assertStringContainsString($message, implode("\n", session('errors')->get('import')));
    }
}
