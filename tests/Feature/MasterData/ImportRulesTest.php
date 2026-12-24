<?php

namespace Tests\Feature\MasterData;

use App\Models\Coupon;
use App\Models\Destination;
use App\Models\Hotel;
use App\Models\Tax;
use App\Models\TransferVehicle;
use App\Models\TransferVehicleType;
use App\Models\TravelPackage;
use Illuminate\Http\UploadedFile;

class ImportRulesTest extends MasterDataTestCase
{
    public function test_rows_add_and_change_records(): void
    {
        $tax = $this->makeRecord('taxes');

        $this->upload('taxes', $this->csv([['ID', 'Name', 'Percentage', 'Status'], [$tax->id, 'GST new', '5.25', 'inactive'], ['', 'VAT', '7', ''], ['', '', '', '']]))
            ->assertSessionHas('success', 'Import done: 1 added, 1 changed, 0 without changes.');

        $this->assertSame(['GST new', '5.25', false], array_values($tax->fresh()->only(['name', 'percentage', 'is_active'])));
        $this->assertTrue(Tax::where('name', 'VAT')->sole()->is_active);
    }

    public function test_one_wrong_row_saves_nothing(): void
    {
        $hotel = $this->makeRecord('hotels');
        $header = ['ID', 'Name', 'Location', 'Price Per Night', 'Rating', 'Status'];

        $this->assertRefused($this->upload('hotels', $this->csv([
            $header,
            [$hotel->id, 'Changed', 'Phuket', 100, 4, 'Published'],
            ['', 'New One', 'Krabi', 100, 9, 'Draft'],
            ['', 'New Two', 'Krabi', 'cheap', 4, 'Maybe'],
            [999, 'Ghost', 'Krabi', 100, 4, 'Draft'],
        ])), 'Row 3: The Rating field must not be greater than 5.');

        $errors = implode("\n", session('errors')->get('import'));
        $this->assertStringContainsString('Row 4: Price Per Night must be a number.', $errors);
        $this->assertStringContainsString('Row 4: Status must be one of: Published, Draft.', $errors);
        $this->assertStringContainsString('Row 5: No record has the ID "999".', $errors);
        $this->assertSame('Sea ฿ View', $hotel->fresh()->name);
        $this->assertSame(1, Hotel::count());
    }

    public function test_a_repeated_slug_inside_one_file_is_refused(): void
    {
        $row = ['', 'Krabi', 'krabi', 'Thailand', 'Draft'];

        $this->assertRefused($this->upload('destinations', $this->csv([['ID', 'Name', 'Slug', 'Country', 'Status'], $row, $row])), 'Row 3: The Slug has already been taken.');
        $this->assertSame(0, Destination::count());
    }

    public function test_only_the_columns_in_the_file_change(): void
    {
        $destination = $this->makeRecord('destinations');

        $this->upload('destinations', $this->csv([['ID', 'Name'], [$destination->id, 'Phuket Island']]))->assertSessionHas('success');

        $this->assertSame(['Phuket Island', 'phuket', 'Thailand', 'published'], array_values($destination->fresh()->only(['name', 'slug', 'country', 'status'])));
    }

    public function test_coupon_times_are_indian_and_linked_rules_are_checked(): void
    {
        $header = ['ID', 'Code', 'Type', 'Value', 'Starts At', 'Expires At'];
        $this->upload('coupons', $this->csv([$header, ['', 'diwali', 'Flat', 500, '01/11/2026 00:00', '']]))->assertSessionHasNoErrors();

        $coupon = Coupon::sole();
        $this->assertSame(['DIWALI', '2026-10-31 18:30:00', true], [$coupon->code, $coupon->starts_at->utc()->toDateTimeString(), $coupon->is_active]);

        $this->assertRefused($this->upload('coupons', $this->csv([['ID', 'Type'], [$coupon->id, 'Percent']])), 'Percentage discount cannot exceed 100%.');
        $this->assertRefused($this->upload('coupons', $this->csv([['ID', 'Expires At'], [$coupon->id, '31/02/2027']])), 'Expires At must look like');
        $this->assertRefused($this->upload('coupons', $this->csv([['ID', 'Expires At'], [$coupon->id, '01/10/2026']])), 'Expires At');
    }

    public function test_package_prices_are_calculated_and_other_details_stay(): void
    {
        $package = $this->makeRecord('packages');
        $this->upload('packages', $this->csv([['ID', 'Base Price', 'Discount', 'Regular Price'], [$package->id, 2000, 300, 1]]))->assertSessionHas('success');

        $package->refresh();
        $this->assertSame(['2100.00', '1800.00', '2000.00'], [$package->price, $package->discount_price, $package->base_price]);
        $this->assertSame([['day' => 1]], $package->itinerary);

        $this->upload('packages', $this->csv([
            ['ID', 'Title', 'Duration', 'Location', 'Trading Country', 'Base Price', 'Admin Commission', 'Overview', 'Featured', 'Status'],
            ['', 'Goa Trip', '3 days', 'Goa', strtoupper($package->tradingCountry->name), 1000, 200, 'Nice', 'No', 'Published'],
        ]))->assertSessionHasNoErrors();
        $new = TravelPackage::where('title', 'Goa Trip')->sole();
        $this->assertSame(['package', 'goa-trip', '1200.00', 'Nice', false, $package->tradingCountry->name], [$new->type, $new->slug, $new->price, $new->description, $new->featured, $new->country]);
    }

    public function test_an_activity_without_routes_stays_a_draft(): void
    {
        $country = $this->country()->name;
        $header = ['ID', 'Title', 'Duration', 'Location', 'Trading Country', 'Status'];
        $row = ['', 'Island Hop', '1 day', 'Krabi', $country];

        $this->assertRefused($this->upload('activities', $this->csv([$header, [...$row, 'Published']])), 'Add the routes and prices');
        $this->upload('activities', $this->csv([$header, [...$row, 'Draft']]))->assertSessionHasNoErrors();

        $activity = TravelPackage::sole();
        $this->assertSame(['activity', 'draft'], [$activity->type, $activity->status]);
        $this->patch(route('admin.activities.toggle', $activity->id))->assertSessionHasErrors('status');
        $this->assertSame('draft', $activity->fresh()->status);

        $this->patch(route('admin.packages.toggle', $activity->id))->assertNotFound();
        $this->assertRefused($this->upload('packages', $this->csv([['ID', 'Title'], [$activity->id, 'x']])), 'No record has the ID');
    }

    public function test_a_changed_vehicle_type_key_is_carried_to_its_vehicles(): void
    {
        $vehicle = $this->makeRecord('transfer-vehicles');
        $type = $vehicle->vehicle_type;

        $this->assertRefused($this->upload('transfer-vehicles', $this->csv([['ID', 'Vehicle Type Key'], [$vehicle->id, 'rocket']])), 'Vehicle Type Key');
        $this->assertRefused($this->upload('transfer-vehicles', $this->csv([['ID', 'Available For Activity'], [$vehicle->id, 'Yes']])), 'Activity Capacity');

        $id = TransferVehicleType::where('slug', $type)->value('id');
        $this->upload('transfer-vehicle-types', $this->csv([['ID', 'Key'], [$id, 'muv_new']]))->assertSessionHasNoErrors();
        $this->assertSame('muv_new', TransferVehicle::sole()->vehicle_type);
    }

    public function test_a_spot_name_that_exists_twice_must_be_chosen_on_the_page(): void
    {
        $route = $this->transferRoute();
        $second = $this->spot('Airport');

        // The unchanged name keeps its own spot, even though another one has the same name now.
        $this->upload('transfer-routes', $this->csv([['ID', 'Title', 'Pickup Spot'], [$route->id, 'New title', 'Airport']]))->assertSessionHasNoErrors();
        $this->assertNotSame($second->id, $route->fresh()->pickup_spot_id);

        $this->assertRefused($this->upload('transfer-routes', $this->csv([['ID', 'Drop-off Spot'], [$route->id, 'Airport']])), 'exists more than once');
        $this->assertRefused($this->upload('transfer-routes', $this->csv([['ID', 'Drop-off Spot'], [$route->id, 'Moon']])), '"Moon" was not found');
    }

    public function test_wrong_files_are_refused(): void
    {
        $this->post(route('admin.taxes.import'))->assertSessionHasErrors(['import_file' => 'Please choose a file to import.']);
        $this->post(route('admin.taxes.import'), ['import_file' => UploadedFile::fake()->createWithContent('a.php', 'ID')])->assertSessionHasErrors('import_file');
        $this->post(route('admin.taxes.import'), ['import_file' => UploadedFile::fake()->create('a.csv', 6000)])->assertSessionHasErrors('import_file');

        $this->assertRefused($this->upload('taxes', 'not a zip', 'xlsx'), 'not a valid XLSX file');
        $this->assertRefused($this->upload('taxes', "Name,Percentage\nVAT,7\n"), 'The "ID" column is missing');
        $this->assertRefused($this->upload('taxes', "ID,Name,Password\n,VAT,x\n"), 'The column "Password" is not known.');
        $this->assertRefused($this->upload('taxes', "ID,Name\n"), 'no rows');
        $this->assertRefused($this->upload('taxes', "ID,Name,Percentage\n".str_repeat(",VAT,7\n", 1001)), 'more than 1000 rows');
        $this->assertSame(0, Tax::count());
    }

    public function test_exported_text_cannot_run_as_a_formula(): void
    {
        $this->makeRecord('destinations');

        $csv = $this->get(route('admin.destinations.export', 'csv'))->streamedContent();
        $this->assertStringContainsString("\"'=1+1", $csv);
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        $cell = $this->open($this->get(route('admin.destinations.export', 'xlsx'))->streamedContent(), 'xlsx')->getActiveSheet()->getCell('E2');
        $this->assertSame('s', $cell->getDataType());
        $this->assertStringStartsWith('=1+1', $cell->getValue());
    }
}
