<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Modules\Booking\Models\UnfinishedTrip;
use Modules\Vendor\Actions\DeleteVendor;
use Modules\Vendor\Enums\VendorStatus;
use Modules\Vendor\Models\B2bVendor;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ActsAsAgent;
use Tests\Concerns\MakesUnfinishedTrips;
use Tests\Feature\Front\CreatesCatalog;
use Tests\TestCase;

class UnfinishedTripTest extends TestCase
{
    use ActsAsAgent, CreatesCatalog, MakesUnfinishedTrips, RefreshDatabase;

    private const TABLE = 'b2b_unfinished_trips';

    public function test_half_filled_first_step_is_saved_and_restored(): void
    {
        $vendor = $this->makeAgent();

        $this->autosave($vendor, ['step' => 'enquiry', 'contactName' => 'Asha', 'contactEmail' => ''])->assertOk();

        $state = $this->restored($vendor)['builder_state'];
        $this->assertSame('enquiry', $state['step']);
        $this->assertSame('Asha', $state['contactName']);
    }

    public function test_plan_step_is_saved_and_restored_with_items(): void
    {
        $vendor = $this->makeAgent();

        $this->autosave($vendor, $this->planState())->assertOk();

        $trip = $this->restored($vendor);
        $this->assertFalse($trip['date_expired']);
        $this->assertSame('plan', $trip['builder_state']['step']);
        $this->assertSame(7, $trip['builder_state']['dayItems'][2][0]['transfer_route_id']);
    }

    public function test_only_the_last_one_is_kept_for_seven_days(): void
    {
        $this->freezeSecond();
        $vendor = $this->makeAgent();

        $this->autosave($vendor, ['step' => 'enquiry'])->assertOk();
        $this->travel(2)->days();
        $this->autosave($vendor, $this->planState())->assertOk();

        $trip = UnfinishedTrip::sole();
        $this->assertSame('plan', $trip->builder_state['step']);
        $this->assertTrue($trip->expires_at->equalTo(now()->addDays(7)));
    }

    public function test_guest_cannot_save_or_delete(): void
    {
        $this->unfinishedTrip($this->makeAgent());

        $this->postJson(route('packages.custom.unfinished'), ['builder_state' => ['step' => 'plan']])->assertUnauthorized();
        $this->deleteJson(route('packages.custom.unfinished.destroy'))->assertUnauthorized();

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    public function test_vendor_who_is_not_approved_cannot_save(): void
    {
        $this->autosave($this->makeAgent(['status' => VendorStatus::Pending]), ['step' => 'plan'])->assertForbidden();

        $this->assertDatabaseCount(self::TABLE, 0);
    }

    public function test_unknown_keys_are_dropped(): void
    {
        $vendor = $this->makeAgent();
        $state = $this->planState(['unknown' => 'x', 'b2b_vendor_id' => 99]);
        $state['cities'][0]['unknown'] = 'x';
        $state['dayItems'][2][0]['price'] = 1;

        $this->autosave($vendor, $state)->assertOk();

        $trip = UnfinishedTrip::sole();
        $this->assertSame($vendor->id, (int) $trip->b2b_vendor_id);
        $this->assertEquals($this->planState(), $trip->builder_state);
    }

    #[DataProvider('refusedStates')]
    public function test_wrong_or_too_large_input_is_refused(array $change, string $field): void
    {
        $this->autosave($this->makeAgent(), $change + $this->planState())
            ->assertUnprocessable()
            ->assertJsonValidationErrors("builder_state.{$field}");

        $this->assertDatabaseCount(self::TABLE, 0);
    }

    public static function refusedStates(): array
    {
        $item = ['uid' => 't_1_ab', 'type' => 'transfer'];

        return [
            'unknown step' => [['step' => 'other'], 'step'],
            'long name' => [['contactName' => str_repeat('a', 151)], 'contactName'],
            'long notes' => [['notes' => str_repeat('a', 2001)], 'notes'],
            'too many cities' => [['cities' => array_fill(0, 9, ['city' => 'Krabi', 'nights' => 1])], 'cities'],
            'too many days' => [['dayItems' => array_fill(1, 15, [])], 'dayItems'],
            'too many items' => [['dayItems' => [1 => array_fill(0, 31, $item)]], 'dayItems.1'],
            'too many spots' => [['dayItems' => [1 => [$item + ['activity_spots' => array_fill(0, 51, 'Spot')]]]], 'dayItems.1.0.activity_spots'],
            'script in the item id' => [['dayItems' => [1 => [['uid' => '"><script>'] + $item]]], 'dayItems.1.0.uid'],
        ];
    }

    public function test_saved_text_cannot_run_as_a_script_on_the_page(): void
    {
        $vendor = $this->makeAgent();
        $this->autosave($vendor, ['step' => 'enquiry', 'contactName' => '</script><script>alert(1)</script>'])->assertOk();

        $this->actingAs($vendor, 'agent')->get($this->page())->assertOk()->assertDontSee('<script>alert(1)', false);
    }

    public function test_vendors_cannot_see_change_or_delete_each_others(): void
    {
        $owner = $this->makeAgent();
        $other = $this->makeAgent();
        $this->unfinishedTrip($owner);

        $this->assertNull($this->restored($other));
        $this->autosave($other, ['step' => 'enquiry', 'contactName' => 'Other'])->assertOk();
        $this->actingAs($other, 'agent')->deleteJson(route('packages.custom.unfinished.destroy'), ['b2b_vendor_id' => $owner->id])->assertOk();

        $trip = UnfinishedTrip::sole();
        $this->assertSame($owner->id, (int) $trip->b2b_vendor_id);
        $this->assertSame('Asha', $trip->builder_state['contactName']);
    }

    public function test_start_new_deletes_own_one(): void
    {
        $vendor = $this->makeAgent();
        $this->unfinishedTrip($vendor);

        $this->actingAs($vendor, 'agent')->deleteJson(route('packages.custom.unfinished.destroy'))->assertOk();

        $this->assertDatabaseCount(self::TABLE, 0);
        $this->assertNull($this->restored($vendor));
    }

    public function test_past_travel_date_returns_to_the_first_step(): void
    {
        $vendor = $this->makeAgent();
        // 01:00 on 15/01/2027 in India, still 14/01/2027 on the server.
        $this->travelTo('2027-01-14 19:30:00');
        $this->unfinishedTrip($vendor, $this->planState(['travelDate' => '2027-01-14']));

        $trip = $this->restored($vendor);

        $this->assertTrue($trip['date_expired']);
        $this->assertSame('enquiry', $trip['builder_state']['step']);
        $this->assertNull($trip['builder_state']['travelDate']);
        $this->assertNotEmpty($trip['builder_state']['dayItems']);
    }

    public function test_travel_date_today_is_not_past(): void
    {
        $vendor = $this->makeAgent();
        $this->travelTo('2027-01-14 19:30:00');
        $this->unfinishedTrip($vendor, $this->planState(['travelDate' => '2027-01-15']));

        $this->assertFalse($this->restored($vendor)['date_expired']);
    }

    public function test_expired_one_is_not_restored_and_is_pruned(): void
    {
        $vendor = $this->makeAgent();
        $this->unfinishedTrip($vendor);
        $this->travel(8)->days();
        $active = $this->unfinishedTrip($this->makeAgent());

        $this->assertNull($this->restored($vendor));
        $this->artisan('custom-packages:prune')->assertSuccessful();

        $this->assertTrue(UnfinishedTrip::sole()->is($active));
    }

    public function test_opening_a_saved_trip_does_not_restore_the_unfinished_one(): void
    {
        $vendor = $this->actingAsAgent();
        [$route] = $this->makeTransfer();
        $saveId = $this->postJson(route('packages.custom.save'), $this->tripPayload($route))->assertOk()->json('save_id');
        $this->unfinishedTrip($vendor);

        $data = $this->get(route('packages', ['tab' => 'customize', 'save' => $saveId]))->assertOk()->viewData('builderData');

        $this->assertSame($saveId, $data['restoreSave']['id']);
        $this->assertNull($data['restoreUnfinished']);
    }

    #[DataProvider('finishingActions')]
    public function test_finishing_deletes_only_own_one(string $routeName): void
    {
        Mail::fake();
        $other = $this->makeAgent();
        $vendor = $this->actingAsAgent();
        $this->unfinishedTrip($vendor);
        $this->unfinishedTrip($other);
        [$route] = $this->makeTransfer();

        $this->postJson(route($routeName), $this->tripPayload($route))->assertOk()->assertJson(['success' => true]);

        $this->assertSame($other->id, (int) UnfinishedTrip::sole()->b2b_vendor_id);
    }

    public static function finishingActions(): array
    {
        return [
            'save and continue' => ['packages.custom.save'],
            'book now' => ['packages.custom.book-now'],
            'send enquiry' => ['packages.custom.submit-inquiry'],
        ];
    }

    public function test_failed_booking_keeps_it(): void
    {
        $vendor = $this->actingAsAgent();
        $this->unfinishedTrip($vendor);

        $this->postJson(route('packages.custom.book-now'), [])->assertUnprocessable();

        $this->assertDatabaseCount(self::TABLE, 1);
    }

    public function test_admin_can_still_delete_a_vendor_who_has_only_an_unfinished_one(): void
    {
        $vendor = $this->makeAgent();
        $this->unfinishedTrip($vendor);

        app(DeleteVendor::class)->handle($vendor);

        $this->assertModelMissing($vendor);
        $this->assertDatabaseCount(self::TABLE, 0);
    }

    private function autosave(B2bVendor $vendor, array $state): TestResponse
    {
        return $this->actingAs($vendor, 'agent')->postJson(route('packages.custom.unfinished'), ['builder_state' => $state]);
    }

    private function restored(B2bVendor $vendor): ?array
    {
        return $this->actingAs($vendor, 'agent')->get($this->page())->assertOk()->viewData('builderData')['restoreUnfinished'];
    }
}
