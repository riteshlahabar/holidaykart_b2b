<?php

namespace Tests\Feature\MasterData;

use PHPUnit\Framework\Attributes\DataProvider;

class EveryMasterListTest extends MasterDataTestCase
{
    /** path => permission; staff is open to admins only */
    private const LISTS = [
        'destinations' => 'destinations', 'hotels' => 'hotels', 'packages' => 'packages', 'activities' => 'packages',
        'trading-countries' => 'packages', 'taxes' => 'packages', 'coupons' => 'packages', 'package-price-periods' => 'packages', 'transfer-spots' => 'transfer',
        'transfer-routes' => 'transfer', 'transfer-vehicle-types' => 'transfer', 'transfer-vehicles' => 'transfer', 'vendors' => 'vendors',
        'blog' => 'blog', 'blog-categories' => 'blog', 'staff' => null, 'b2b-vendors' => 'b2b_vendors',
    ];

    public static function lists(): array
    {
        return array_combine(array_keys(self::LISTS), array_map(null, array_keys(self::LISTS), self::LISTS));
    }

    #[DataProvider('lists')]
    public function test_an_exported_file_comes_back_without_any_change(string $path): void
    {
        $record = $this->makeRecord($path);
        $before = $record->fresh()->getAttributes();

        foreach (['csv', 'xlsx', 'xls'] as $format) {
            $export = $this->get(route("admin.{$path}.export", $format))->assertOk()->assertDownload();
            $this->assertStringContainsString('no-store', $export->headers->get('Cache-Control'));

            $this->travel(1)->minutes();
            $this->upload($path, $export->streamedContent(), $format)->assertSessionHasNoErrors()->assertRedirect("/admin/{$path}");

            $this->assertStringStartsWith('Import done: 0 added, 0 changed, ', session('success'), $format);
            $this->assertSame($before, $record->fresh()->getAttributes(), $format);
        }
    }

    #[DataProvider('lists')]
    public function test_the_switch_turns_a_record_off_and_on(string $path): void
    {
        $record = $this->makeRecord($path);
        [$column, $on, $off] = array_key_exists('status', $record->getAttributes()) && $path !== 'b2b-vendors'
            ? ['status', 'published', 'draft'] : ['is_active', true, false];

        $this->get(route("admin.{$path}.index"))->assertOk()
            ->assertSee(route("admin.{$path}.toggle", $record->id))->assertSee(route("admin.{$path}.export", 'xls'))->assertSee('name="import_file"', false);

        $this->patch(route("admin.{$path}.toggle", $record->id))->assertSessionHas('success');
        $this->assertSame($off, $record->fresh()->{$column});
        $this->get(route("admin.{$path}.index"))->assertOk();

        $this->patch(route("admin.{$path}.toggle", $record->id))->assertSessionHas('success');
        $this->assertSame($on, $record->fresh()->{$column});
    }

    #[DataProvider('lists')]
    public function test_only_users_with_the_permission_may_use_it(string $path, ?string $permission): void
    {
        $record = $this->makeRecord($path);
        $before = $record->fresh()->getAttributes();
        $others = array_values(array_diff(array_filter(self::LISTS), [$permission]));

        $this->actingAs($this->staff($others));
        $this->patch(route("admin.{$path}.toggle", $record->id))->assertForbidden();
        $this->get(route("admin.{$path}.export", 'csv'))->assertForbidden();
        $this->upload($path, 'ID')->assertForbidden();

        auth('web')->logout();
        $this->get(route("admin.{$path}.export", 'csv'))->assertRedirect(route('admin.login'));
        $this->upload($path, 'ID')->assertRedirect(route('admin.login'));
        $this->assertSame($before, $record->fresh()->getAttributes());

        if ($permission !== null) {
            $this->actingAs($this->staff([$permission]))->get(route("admin.{$path}.export", 'csv'))->assertOk();
        }
    }
}
