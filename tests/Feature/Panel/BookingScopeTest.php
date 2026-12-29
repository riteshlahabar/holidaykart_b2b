<?php

namespace Tests\Feature\Panel;

use App\Models\Inquiry;
use PHPUnit\Framework\Attributes\DataProvider;

class BookingScopeTest extends PanelTestCase
{
    public static function types(): array
    {
        return ['package' => ['package'], 'transfer' => ['transfer']];
    }

    #[DataProvider('types')]
    public function test_every_booking_route_is_404_for_another_vendor(string $type): void
    {
        $owner = $this->makeAgent();
        $booking = $type === 'package'
            ? $this->packageBooking($owner, ['air_ticket' => 'documents/x/a.pdf'])
            : $this->transferBooking($owner, ['air_ticket' => 'documents/x/a.pdf']);
        $before = $booking->getAttributes();
        $this->actingAsAgent(['business_name' => 'Other Travels']);
        $route = ['type' => $type, 'id' => $booking->id];

        $this->get(route('agent.bookings.show', $route))->assertNotFound();
        $this->put(route('agent.bookings.update', $route), $this->customerForm())->assertNotFound();
        $this->put(route('agent.bookings.update', $route), [])->assertNotFound();
        $this->patch(route('agent.bookings.cancel', $route))->assertNotFound();
        $this->put(route('agent.bookings.driver', $route), ['driver_name' => 'X'])->assertNotFound();
        $this->post(route('agent.bookings.driver.send', $route))->assertNotFound();
        $this->get(route('agent.bookings.document', $route + ['document' => 'air_ticket']))->assertNotFound();

        $this->assertSame($before, $booking->fresh()->getAttributes());
    }

    public function test_lists_dashboard_and_report_show_only_own_bookings(): void
    {
        $other = $this->makeAgent();
        $this->packageBooking($other, ['customer_name' => 'Foreign Person', 'total_amount' => 99999]);
        $this->transferBooking(null, ['customer_name' => 'Old Site Person']);
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor);
        $transfer = $this->transferBooking($vendor);

        foreach (['agent.dashboard', 'agent.bookings.index', 'agent.reports.index'] as $name) {
            $this->get(route($name))->assertOk()
                ->assertSee($package->booking_id)->assertSee($transfer->booking_ref)
                ->assertSee('2,100.00')->assertSee('₹ 3,000.00')->assertDontSee('฿')
                ->assertDontSee('Foreign Person')->assertDontSee('Old Site Person')->assertDontSee('99,999');
        }
    }

    public function test_inquiries_are_limited_to_the_vendor_and_stay_unread(): void
    {
        $vendor = $this->actingAsAgent();
        $mine = $this->inquiry($vendor->id, 'My Customer');
        $theirs = $this->inquiry($this->makeAgent()->id, 'Their Customer');

        $this->get(route('agent.inquiries.index'))->assertOk()->assertSee('My Customer')->assertDontSee('Their Customer');
        $this->get(route('agent.inquiries.index', ['search' => 'zzz']))->assertOk()->assertDontSee('My Customer');
        $this->get(route('agent.inquiries.show', $mine->id))->assertOk()->assertSee('Need a quote');
        $this->get(route('agent.inquiries.show', $theirs->id))->assertNotFound();
        $this->assertSame('unread', $mine->fresh()->status);
    }

    public function test_panel_needs_an_approved_vendor(): void
    {
        $this->get(route('agent.dashboard'))->assertRedirect(route('agent.login'));
        $this->actingAsAgent(['is_active' => false]);
        $this->get(route('agent.bookings.index'))->assertRedirect(route('agent.status'));
    }

    private function inquiry(int $vendorId, string $name): Inquiry
    {
        $inquiry = new Inquiry;
        $inquiry->forceFill([
            'b2b_vendor_id' => $vendorId, 'name' => $name, 'email' => 'q@example.test', 'message' => 'Need a quote', 'status' => 'unread',
        ])->save();

        return $inquiry;
    }
}
