<?php

namespace Tests\Feature\Admin;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Coupon;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Setting;
use App\Models\Tax;
use App\Models\TransferSpot;
use App\Models\TransferVehicleType;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase, SeedsAdminData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeRates();
        $this->actingAs($this->superAdmin());
    }

    public static function records(): array
    {
        return [
            'destination' => ['destinations', Destination::class, ['name' => 'Krabi', 'country' => 'Thailand', 'status' => 'published'], 'name'],
            'hotel' => ['hotels', Hotel::class, ['name' => 'Sea', 'location' => 'Krabi', 'price' => 10, 'rating' => 4, 'status' => 'published'], 'name'],
            'tax' => ['taxes', Tax::class, ['name' => 'VAT', 'percentage' => 7, 'is_active' => 1], 'name'],
            'coupon' => ['coupons', Coupon::class, ['code' => 'SUMMER', 'type' => 'percent', 'value' => 10, 'max_uses_per_customer' => 1, 'is_active' => 1], 'code'],
            'spot' => ['transfer-spots', TransferSpot::class, ['name' => 'Pier', 'type' => 'other', 'is_active' => 1], 'name'],
            'vehicle type' => ['transfer-vehicle-types', TransferVehicleType::class, ['label' => 'Tuk Tuk', 'slug' => 'tuk_tuk', 'is_active' => 1], 'label'],
            'supplier' => ['vendors', Vendor::class, ['name' => 'Cabs', 'email' => 'cabs@example.test', 'vendor_type' => 'transfer', 'is_active' => 1], 'name'],
        ];
    }

    /** @param class-string<Model> $model */
    #[DataProvider('records')]
    public function test_record_is_created_changed_and_deleted(string $route, string $model, array $form, string $field): void
    {
        $this->post(route("admin.{$route}.store"), [])->assertSessionHasErrors($field);
        $this->post(route("admin.{$route}.store"), $form)->assertSessionHasNoErrors();
        $record = $model::where($field, $form[$field])->firstOrFail();

        $changed = $field === 'code' ? 'WINTER' : 'Changed';
        $this->put(route("admin.{$route}.update", $record), [$field => $changed] + $form)->assertSessionHasNoErrors();
        $this->assertSame($changed, $record->fresh()->{$field});

        $this->delete(route("admin.{$route}.destroy", $record))->assertSessionHas('success');
        $this->assertModelMissing($record);
    }

    public function test_records_in_use_are_not_deleted(): void
    {
        $supplier = $this->supplier();
        $package = $this->package();
        $this->packageBooking(['vendor_id' => $supplier->id], $package);
        $transferRoute = $this->transferRoute();
        $this->transferBooking(['transfer_route_id' => $transferRoute->id]);
        $tax = Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true]);
        $package->taxes()->attach($tax);
        $category = BlogCategory::create(['name' => 'Tips', 'slug' => 'tips']);
        BlogPost::create(['title' => 'Hi', 'slug' => 'hi', 'content' => 'x', 'category_id' => $category->id, 'status' => 'draft']);

        foreach ([
            'packages' => $package, 'vendors' => $supplier, 'transfer-routes' => $transferRoute, 'taxes' => $tax, 'blog-categories' => $category,
            'trading-countries' => $this->country(), 'transfer-spots' => $transferRoute->pickupSpot,
            'destinations' => Destination::create(['name' => 'Phuket', 'slug' => 'phuket', 'country' => 'Thailand', 'status' => 'published']),
        ] as $route => $record) {
            $this->delete(route("admin.{$route}.destroy", $record->id))->assertSessionHas('error');
            $this->assertModelExists($record);
        }
    }

    public function test_scripts_are_removed_from_the_cart_terms(): void
    {
        $this->post(route('admin.settings.update'), [
            'cart_terms_text' => '<p onclick="x()">Hi <b>there</b></p><script>alert(1)</script><a href="javascript:alert(1)">go</a>',
        ])->assertSessionHasNoErrors();

        $this->assertSame('<p>Hi <b>there</b></p><a>go</a>', Setting::get('cart_terms_text'));
    }

    public function test_database_health_ignores_dropped_tables_and_is_for_super_admins(): void
    {
        $page = $this->get(route('admin.system-health.index'))->assertOk();
        $this->assertNotContains('customers', $page->viewData('missing'));

        $this->post(route('admin.system-health.fix'), ['tables' => ['customers']]);
        $this->assertFalse(Schema::hasTable('customers'));

        $this->actingAs($this->staff(['settings']))->get(route('admin.system-health.index'))->assertForbidden();
        $this->actingAs($this->staff(['settings']))->post(route('admin.system-health.fix'), ['tables' => ['media']])->assertForbidden();
    }
}
