<?php

namespace Tests\Feature\Admin;

use App\Models\TradingCountry;
use App\Models\TransferRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferRouteTradingCountryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'super_admin']);
    }

    private function country(string $name, bool $active = true): TradingCountry
    {
        return TradingCountry::create([
            'name' => $name,
            'code' => strtoupper(substr($name, 0, 2)),
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'is_active' => $active,
            'sort_order' => 10,
        ]);
    }

    public function test_create_form_lists_only_active_trading_countries(): void
    {
        $active = $this->country('United States');
        $inactive = $this->country('Disabled Country', false);

        $this->actingAs($this->admin())
            ->get(route('admin.transfer-routes.create'))
            ->assertOk()
            ->assertSee($active->name)
            ->assertDontSee($inactive->name)
            ->assertSee('Trading Country');
    }

    public function test_admin_can_save_route_with_active_country(): void
    {
        $country = $this->country('United States');

        $this->actingAs($this->admin())
            ->post(route('admin.transfer-routes.store'), [
                'title' => 'Airport transfer',
                'category' => 'arrival',
                'trading_country_id' => $country->id,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.transfer-routes.index'));

        $this->assertDatabaseHas('transfer_routes', [
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);
    }

    public function test_missing_or_inactive_country_is_rejected_and_input_is_preserved(): void
    {
        $inactive = $this->country('Disabled Country', false);

        $this->actingAs($this->admin())
            ->from(route('admin.transfer-routes.create'))
            ->post(route('admin.transfer-routes.store'), [
                'title' => 'Airport transfer',
                'trading_country_id' => $inactive->id,
            ])
            ->assertRedirect(route('admin.transfer-routes.create'))
            ->assertSessionHasErrors('trading_country_id')
            ->assertSessionHasInput('trading_country_id', $inactive->id);
    }

    public function test_edit_form_selects_the_routes_country(): void
    {
        $country = $this->country('United States');
        $route = TransferRoute::create([
            'title' => 'Airport transfer',
            'trading_country_id' => $country->id,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.transfer-routes.edit', $route))
            ->assertOk()
            ->assertSee('value="'.$country->id.'"', false)
            ->assertSee('selected', false);
    }
}
