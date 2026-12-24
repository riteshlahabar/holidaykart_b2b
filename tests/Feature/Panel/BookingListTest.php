<?php

namespace Tests\Feature\Panel;

use Carbon\CarbonImmutable;

class BookingListTest extends PanelTestCase
{
    public function test_filters_by_type_status_search_and_travel_date(): void
    {
        $vendor = $this->actingAsAgent();
        $package = $this->packageBooking($vendor, ['booking_status' => 'Confirmed', 'travel_date' => '2027-03-10']);
        $transfer = $this->transferBooking($vendor, ['status' => 'vendor_confirmed', 'travel_date' => '2027-03-11']);

        $cases = [
            [['type' => 'transfer'], $transfer->booking_ref, $package->booking_id],
            [['status' => 'confirmed'], $package->booking_id, $transfer->booking_ref],
            [['status' => 'vendor_confirmed'], $transfer->booking_ref, $package->booking_id],
            [['search' => 'asha'], $package->booking_id, $transfer->booking_ref],
            [['from' => '2027-03-11', 'to' => '2027-03-11'], $transfer->booking_ref, $package->booking_id],
            [['from' => '2027-03-10', 'to' => '2027-03-10'], $package->booking_id, $transfer->booking_ref],
        ];

        foreach ($cases as [$query, $seen, $hidden]) {
            $this->get(route('agent.bookings.index', $query))->assertOk()->assertSee($seen)->assertDontSee($hidden);
        }
    }

    public function test_sorts_and_paginates_on_the_server(): void
    {
        $vendor = $this->actingAsAgent();
        foreach (range(1, 16) as $n) {
            $this->packageBooking($vendor, ['customer_name' => sprintf('Guest %02d', $n)]);
        }
        $this->transferBooking($vendor, ['customer_name' => 'Aaron']);

        $this->get(route('agent.bookings.index', ['sort' => 'customer_name', 'direction' => 'asc']))
            ->assertOk()->assertSeeInOrder(['Aaron', 'Guest 01', 'Guest 14'])->assertDontSee('Guest 15');
        $this->get(route('agent.bookings.index', ['sort' => 'customer_name', 'direction' => 'asc', 'page' => 2]))
            ->assertOk()->assertSee('Guest 16')->assertDontSee('Aaron');
    }

    public function test_unknown_sort_column_is_refused(): void
    {
        $this->actingAsAgent();

        $this->get(route('agent.bookings.index', ['sort' => 'id; drop table bookings']))
            ->assertRedirect(route('agent.bookings.index'))->assertSessionHasErrors('sort');
    }

    public function test_report_uses_indian_days_and_leaves_cancelled_sales_out(): void
    {
        $vendor = $this->actingAsAgent();
        // 20:00 UTC on the 1st is already the 2nd in India.
        $this->travelTo(CarbonImmutable::parse('2027-01-01 20:00', 'UTC'));
        $this->packageBooking($vendor, ['total_amount' => 4321]);
        $this->packageBooking($vendor, ['total_amount' => 1000, 'booking_status' => 'Cancelled']);

        $report = $this->get(route('agent.reports.index', ['from' => '2027-01-02', 'to' => '2027-01-02']))->assertOk();
        $this->assertSame(2, $report->viewData('counts')['total']);
        $this->assertSame(1, $report->viewData('counts')['cancelled']);
        $this->assertEquals(4321, $report->viewData('sales')->sole()->sales);

        $empty = $this->get(route('agent.reports.index', ['from' => '2027-01-01', 'to' => '2027-01-01']))->assertOk();
        $this->assertSame(0, $empty->viewData('counts')['total']);
    }
}
