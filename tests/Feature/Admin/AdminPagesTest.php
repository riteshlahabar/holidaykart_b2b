<?php

namespace Tests\Feature\Admin;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Coupon;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Inquiry;
use App\Models\Tax;
use App\Models\TransferVehicle;
use App\Models\TransferVehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Admin\Concerns\SeedsAdminData;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    use RefreshDatabase, SeedsAdminData;

    private const PERMISSION_PAGES = [
        'admin.destinations.index' => 'destinations', 'admin.hotels.index' => 'hotels', 'admin.packages.index' => 'packages',
        'admin.activities.index' => 'packages', 'admin.coupons.index' => 'packages', 'admin.taxes.index' => 'packages',
        'admin.trading-countries.index' => 'packages', 'admin.transfer-routes.index' => 'transfer', 'admin.transfer-spots.index' => 'transfer',
        'admin.transfer-vehicles.index' => 'transfer', 'admin.transfer-vehicle-types.index' => 'transfer', 'admin.vendors.index' => 'vendors',
        'admin.blog.index' => 'blog', 'admin.blog-categories.index' => 'blog', 'admin.media.index' => 'media', 'admin.inquiries.index' => 'inquiries',
        'admin.bookings.index' => 'bookings', 'admin.bookings.export' => 'bookings', 'admin.transfer-bookings.index' => 'bookings',
        'admin.reports.index' => 'reports', 'admin.settings.index' => 'settings', 'admin.smtp.index' => 'settings',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->fakeRates();
    }

    /** @return list<string> every admin GET route of this module */
    private function pages(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $route) => in_array('GET', $route->methods(), true)
                && str_starts_with((string) $route->getControllerClass(), 'Modules\Admin\\')
                && $route->getName() !== 'admin.login')
            ->map(fn (LaravelRoute $route) => $route->getName())
            ->values()->all();
    }

    private function parameters(): array
    {
        $category = BlogCategory::create(['name' => 'Tips', 'slug' => 'tips']);
        $type = TransferVehicleType::create(['slug' => 'muv-x', 'label' => 'MUV X', 'is_active' => true, 'sort_order' => 1]);
        $hotel = Hotel::create(['name' => 'Sea View', 'slug' => 'sea-view', 'location' => 'Phuket', 'price' => 100, 'status' => 'published']);
        $vehicle = TransferVehicle::create(['name' => 'Innova', 'vehicle_type' => 'muv-x', 'capacity' => 6, 'price' => 100, 'is_active' => true]);

        return [
            'admin.packages.edit' => $this->package()->id,
            'admin.activities.edit' => $this->package(overrides: ['type' => 'activity'])->id,
            'admin.destinations.edit' => Destination::create(['name' => 'Phuket', 'slug' => 'phuket', 'country' => 'Thailand', 'status' => 'published'])->id,
            'admin.hotels.edit' => $hotel->id,
            'admin.coupons.edit' => Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'is_active' => true])->id,
            'admin.taxes.edit' => Tax::create(['name' => 'GST', 'percentage' => 5, 'is_active' => true])->id,
            'admin.trading-countries.edit' => $this->country()->id,
            'admin.blog.edit' => BlogPost::create(['title' => 'Hi', 'slug' => 'hi', 'content' => 'x', 'category_id' => $category->id, 'status' => 'draft'])->id,
            'admin.transfer-routes.edit' => $this->transferRoute()->id,
            'admin.transfer-spots.edit' => $this->spot('Pier')->id,
            'admin.transfer-vehicle-types.edit' => $type->id,
            'admin.transfer-vehicles.edit' => $vehicle->id,
            'admin.vendors.edit' => $this->supplier()->id,
            'admin.staff.edit' => $this->staff()->id,
            'admin.inquiries.show' => Inquiry::create(['name' => 'Asha', 'email' => 'a@example.test', 'message' => 'Hello'])->id,
            'admin.bookings.show' => $this->packageBooking()->id,
            'admin.transfer-bookings.show' => $this->transferBooking()->id,
        ];
    }

    public function test_every_page_opens_for_a_super_admin(): void
    {
        $parameters = $this->parameters();
        $this->actingAs($this->superAdmin());

        foreach (array_filter($this->pages(), fn (string $page) => ! preg_match('/document|air-ticket|hotel-booking/', $page)) as $page) {
            $response = $this->get(route($page, $parameters[$page] ?? []));
            $this->assertSame(200, $response->getStatusCode(), $page.': '.($response->baseResponse->exception ?? null)?->getMessage());
        }
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach ($this->pages() as $page) {
            $this->get(route($page, array_fill_keys(Route::getRoutes()->getByName($page)->parameterNames(), 1)))
                ->assertRedirect(route('admin.login'));
        }

        $this->get(route('admin.login'))->assertOk();
    }

    public function test_staff_open_only_the_sections_they_have_permission_for(): void
    {
        $without = $this->staff();

        foreach (self::PERMISSION_PAGES as $page => $permission) {
            $this->actingAs($without)->get(route($page))->assertForbidden();
            $this->actingAs($this->staff([$permission]))->get(route($page))->assertOk();
        }

        $this->actingAs($without)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($without)->get(route('admin.profile'))->assertOk();
        $this->actingAs($this->staff(array_values(self::PERMISSION_PAGES)))->get(route('admin.staff.index'))->assertForbidden();
    }

    public function test_dashboard_hides_customers_and_sales_from_staff_without_permission(): void
    {
        $this->packageBooking();
        $this->transferBooking();
        Inquiry::create(['name' => 'Secret Person', 'email' => 'a@example.test', 'message' => 'Hello']);

        $this->actingAs($this->staff())->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Asha Patil')->assertDontSee('Ravi Shah')->assertDontSee('Secret Person')->assertDontSee('Revenue');
        $this->actingAs($this->superAdmin())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Asha Patil')->assertSee('Ravi Shah')->assertSee('Secret Person')->assertSee('Revenue');
    }
}
