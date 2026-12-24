<?php

namespace Tests\Feature\Pricing;

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Modules\Pricing\Models\PackagePricePeriod;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\MasterData\MasterDataTestCase;

class PricePeriodAdminTest extends MasterDataTestCase
{
    use SetsPriceChange;

    private const LIST = '/admin/package-price-periods';

    private const HEADER = ['ID', 'From Date', 'To Date', 'Percentage', 'Status'];

    private const OVERLAP = 'These dates overlap the active period 25/12/2026 to 31/12/2026.';

    public function test_admin_adds_changes_and_deletes_a_period(): void
    {
        $this->get(self::LIST.'/create')->assertOk()->assertSee('first-invalid-field.js');
        $this->save()->assertRedirect(self::LIST)->assertSessionHas('success');

        $period = PackagePricePeriod::sole();
        $this->assertSame(['2026-12-25', '2026-12-31', '10.00', true], $this->values($period));
        $this->get(self::LIST)->assertOk()->assertSee('25/12/2026')->assertSee('31/12/2026')->assertSee('+10.00%');

        // Its own dates are no overlap.
        $this->get(self::LIST."/{$period->id}/edit")->assertOk()->assertSee('value="2026-12-25"', false);
        $this->save(['percentage' => '-7.5', 'is_active' => '0'], $period)->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-25', '2026-12-31', '-7.50', false], $this->values($period->fresh()));

        $this->delete(self::LIST."/{$period->id}")->assertRedirect(self::LIST);
        $this->assertSame(0, PackagePricePeriod::count());
    }

    public static function wrongValues(): array
    {
        return [
            'no from date' => [['from_date' => ''], 'from_date', 'Please select the from date.'],
            'no to date' => [['to_date' => ''], 'to_date', 'Please select the to date.'],
            'not a date' => [['from_date' => '2026-02-31'], 'from_date', 'The from date is not a valid date.'],
            'to before from' => [['to_date' => '2026-12-24'], 'to_date', 'The to date must be the same as or after the from date.'],
            'no percentage' => [['percentage' => ''], 'percentage', 'Please enter the percentage.'],
            'zero' => [['percentage' => '0.00'], 'percentage', 'The percentage must not be 0.'],
            'free package' => [['percentage' => '-100'], 'percentage', 'The percentage must be more than -100.'],
            'too high' => [['percentage' => '100.01'], 'percentage', 'The percentage must not be more than 100.'],
            'three decimals' => [['percentage' => '1.234'], 'percentage', 'The percentage can have at most 2 decimals.'],
            'text' => [['percentage' => 'ten'], 'percentage', 'The percentage must be a number, such as 10 or -10.'],
            'list' => [['percentage' => ['10']], 'percentage', 'The percentage must be a number, such as 10 or -10.'],
        ];
    }

    #[DataProvider('wrongValues')]
    public function test_wrong_values_are_refused_next_to_their_field(array $input, string $field, string $message): void
    {
        $this->from(self::LIST.'/create')->save($input)->assertSessionHasErrors([$field => $message]);
        $this->assertSame(0, PackagePricePeriod::count());
    }

    public function test_the_limits_and_a_single_day_are_accepted(): void
    {
        $this->save(['to_date' => '2026-12-25', 'percentage' => '100'])->assertSessionHasNoErrors();
        $this->save(['from_date' => '2026-12-26', 'to_date' => '2026-12-26', 'percentage' => '-99.99'])->assertSessionHasNoErrors();
        $this->assertSame(2, PackagePricePeriod::count());
    }

    public static function overlaps(): array
    {
        return [
            'same dates' => ['2026-12-25', '2026-12-31'], 'last day' => ['2026-12-31', '2027-01-05'], 'first day' => ['2026-12-01', '2026-12-25'],
            'inside' => ['2026-12-27', '2026-12-28'], 'around' => ['2026-12-01', '2027-01-31'],
        ];
    }

    #[DataProvider('overlaps')]
    public function test_an_overlap_is_refused_on_create_edit_and_toggle(string $from, string $to): void
    {
        $this->period(10);
        $dates = ['from_date' => $from, 'to_date' => $to];
        $this->assertOverlap($this->save($dates));

        // Switched off it may share the days, but it cannot be switched on.
        $this->save($dates + ['is_active' => '0'])->assertSessionHasNoErrors();
        $off = PackagePricePeriod::latest('id')->first();
        $this->assertOverlap($this->patch(self::LIST."/{$off->id}/toggle"));
        $this->assertOverlap($this->save($dates, $off));
        $this->assertFalse($off->fresh()->is_active);

        $other = $this->period(5, '2027-03-01', '2027-03-02');
        $this->assertOverlap($this->save($dates, $other));
        $this->assertSame('2027-03-01', $other->fresh()->from_date->toDateString());
    }

    public function test_the_day_before_and_the_day_after_are_free(): void
    {
        $this->period(10);
        $this->save(['from_date' => '2026-12-20', 'to_date' => '2026-12-24'])->assertSessionHasNoErrors();
        $this->save(['from_date' => '2027-01-01', 'to_date' => '2027-01-02'])->assertSessionHasNoErrors();
        $this->assertSame(3, PackagePricePeriod::count());
    }

    public function test_import_checks_the_same_rules_and_overlaps(): void
    {
        $period = $this->period(10);

        $this->assertRefused($this->import([['', '31/12/2026', '05/01/2027', 5, 'Active']]), 'Row 2: '.self::OVERLAP);
        $this->assertRefused($this->import([['', '01/02/2027', '05/02/2027', 5, ''], ['', '05/02/2027', '06/02/2027', 5, '']]), 'Row 3: These dates overlap the active period 01/02/2027 to 05/02/2027.');
        $this->assertRefused($this->import([['', '05/02/2027', '01/02/2027', 5, '']]), 'The to date must be the same as or after the from date.');
        $this->assertRefused($this->import([['', '2027/02/05', '31/02/2027', 0, '']]), 'From Date must look like 31/12/2026.');
        $this->assertRefused($this->import([['', '01/02/2027', '05/02/2027', 0, '']]), 'The percentage must not be 0.');
        $this->assertSame(1, PackagePricePeriod::count());

        $this->import([[$period->id, '25/12/2026', '30/12/2026', '-12.5', 'Active'], ['', '31/12/2026', '05/01/2027', 5, 'Active'], ['', '25/12/2026', '25/12/2026', 5, 'Inactive']])
            ->assertSessionHas('success', 'Import done: 2 added, 1 changed, 0 without changes.');
        $this->assertSame(['2026-12-25', '2026-12-30', '-12.50', true], $this->values($period->fresh()));

        $this->assertRefused($this->upload('package-price-periods', $this->csv([['ID', 'Status'], [PackagePricePeriod::latest('id')->value('id'), 'Active']])), 'These dates overlap');
    }

    public function test_a_real_excel_date_can_be_imported(): void
    {
        // 46381 is 25/12/2026 in Excel.
        $this->import([['', 46381, 46387, 10, '']])->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-25', '2026-12-31', '10.00', true], $this->values(PackagePricePeriod::sole()));
    }

    public function test_the_export_has_indian_dates(): void
    {
        $this->period(-7.5);
        $csv = $this->get(self::LIST.'-export/csv')->assertOk()->streamedContent();

        $this->assertStringContainsString('25/12/2026', $csv);
        $this->assertStringContainsString('31/12/2026', $csv);
        $this->assertStringContainsString('-7.5', $csv);
    }

    public function test_search_sorting_and_pages(): void
    {
        $this->period(10);
        $this->period(-5, '2027-01-10', '2027-01-20');
        $this->assertSame(['-5.00'], $this->listed(['search' => '15/01/2027']));
        $this->assertSame(['10.00'], $this->listed(['search' => '+10%']));
        $this->assertSame([], $this->listed(['search' => 'abc']));
        $this->assertSame(['-5.00', '10.00'], $this->listed(['sort' => 'percentage', 'direction' => 'asc']));
        $this->assertSame(['10.00', '-5.00'], $this->listed(['sort' => 'from_date', 'direction' => 'asc']));
        $this->assertSame(['-5.00', '10.00'], $this->listed(['sort' => 'id; drop table users']));

        foreach (range(1, 15) as $month) {
            $this->period($month, '2030-01-01', '2030-01-02', active: false);
        }
        $this->assertCount(15, $this->listed([]));
        $this->assertCount(2, $this->listed(['page' => 2]));
    }

    public function test_others_have_no_access(): void
    {
        $period = $this->period(10);
        $requests = fn (): array => [
            $this->get(self::LIST), $this->get(self::LIST.'/create'), $this->get(self::LIST."/{$period->id}/edit"), $this->save(['percentage' => '50']),
            $this->save(['percentage' => '50'], $period), $this->patch(self::LIST."/{$period->id}/toggle"), $this->delete(self::LIST."/{$period->id}"),
            $this->get(self::LIST.'-export/csv'), $this->import([['', '01/02/2027', '05/02/2027', 5, '']]),
        ];

        $this->actingAs($this->staff(['hotels', 'transfer', 'settings']));
        array_map(fn (TestResponse $response) => $response->assertForbidden(), $requests());

        $this->actingAs(User::factory()->create(['role' => 'customer']));
        array_map(fn (TestResponse $response) => $this->assertNotSame(200, $response->status()), $requests());

        auth('web')->logout();
        $this->actingAsAgent();
        auth()->shouldUse('web');
        array_map(fn (TestResponse $response) => $response->assertRedirect(route('admin.login')), $requests());

        $this->assertSame([['2026-12-25', '2026-12-31', '10.00', true]], PackagePricePeriod::all()->map($this->values(...))->all());

        $this->actingAs($this->staff(['packages']))->get(self::LIST)->assertOk()->assertSee('Package Price Changes');
    }

    private function save(array $input = [], ?PackagePricePeriod $period = null): TestResponse
    {
        $input += ['from_date' => '2026-12-25', 'to_date' => '2026-12-31', 'percentage' => '10', 'is_active' => '1'];

        return $period ? $this->put(self::LIST."/{$period->id}", $input) : $this->post(self::LIST, $input);
    }

    private function import(array $rows): TestResponse
    {
        return $this->upload('package-price-periods', $this->csv([self::HEADER, ...$rows]));
    }

    private function assertOverlap(TestResponse $response): void
    {
        $response->assertSessionHasErrors('from_date')->assertSessionMissing('success');
        $this->assertStringStartsWith(self::OVERLAP, session('errors')->first('from_date'));
    }

    /** @return list<string> the percentages on the list page, in order */
    private function listed(array $query): array
    {
        return $this->get(self::LIST.'?'.http_build_query($query))->assertOk()->viewData('periods')->pluck('percentage')->all();
    }

    private function values(PackagePricePeriod $period): array
    {
        return [$period->from_date->toDateString(), $period->to_date->toDateString(), $period->percentage, $period->is_active];
    }
}
