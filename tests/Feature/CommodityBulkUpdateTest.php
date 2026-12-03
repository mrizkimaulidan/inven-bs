<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Commodity;
use App\Models\CommodityFundingSource;
use App\Models\CommodityLocation;
use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CommodityBulkUpdateTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_submit_requires_at_least_one_field_to_update(): void
    {
        Gate::define('ubah barang', static fn (User $user): bool => true);
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::commodities.bulk-update')
            ->call('submit')
            ->assertHasErrors(['updates']);
    }

    public function test_selected_commodities_open_in_the_bulk_update_modal(): void
    {
        Gate::define('ubah barang', static fn (User $user): bool => true);
        $this->actingAs(User::factory()->create());

        $commodity = Commodity::factory()->create();

        Livewire::test('pages::commodities.index')
            ->set('selected', [(string) $commodity->id])
            ->call('showBulkUpdateModal')
            ->assertSet('activeModal', 'bulk-update')
            ->assertSee($commodity->name);
    }

    public function test_submit_leaves_unselected_fields_unchanged(): void
    {
        Gate::define('ubah barang', static fn (User $user): bool => true);
        $this->actingAs(User::factory()->create());

        $commodity = Commodity::factory()->create([
            'quantity' => 5,
            'unit_price' => 100,
            'total_price' => 500,
        ]);

        Livewire::test('pages::commodities.bulk-update', [
            'records' => [$commodity->name],
            'commodityIds' => [(string) $commodity->id],
        ])
            ->set('updates.quantity', '8')
            ->call('submit')
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('commodities', [
            'id' => $commodity->id,
            'name' => $commodity->name,
            'quantity' => 8,
            'unit_price' => 100,
            'total_price' => 800,
        ]);
    }

    public function test_submit_applies_zero_as_a_valid_quantity(): void
    {
        Gate::define('ubah barang', static fn (User $user): bool => true);
        $this->actingAs(User::factory()->create());

        $commodity = Commodity::factory()->create([
            'quantity' => 5,
            'unit_price' => 100,
            'total_price' => 500,
        ]);

        Livewire::test('pages::commodities.bulk-update', [
            'records' => [$commodity->name],
            'commodityIds' => [(string) $commodity->id],
        ])
            ->set('updates.quantity', '0')
            ->call('submit')
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('commodities', [
            'id' => $commodity->id,
            'quantity' => 0,
            'unit_price' => 100,
            'total_price' => 0,
        ]);
    }

    public function test_submit_updates_selected_commodities_and_recalculates_total_price(): void
    {
        Gate::define('ubah barang', static fn (User $user): bool => true);

        $user = User::factory()->create();
        $this->actingAs($user);

        $currentLocation = CommodityLocation::factory()->create();
        $targetLocation = CommodityLocation::factory()->create();
        $targetFundingSource = CommodityFundingSource::factory()->create();
        $targetBrand = Brand::factory()->create();
        $targetMaterial = Material::factory()->create();
        $commodity = Commodity::factory()
            ->for($currentLocation, 'commodityLocation')
            ->create([
                'quantity' => 5,
                'unit_price' => 100,
                'total_price' => 500,
            ]);
        $secondCommodity = Commodity::factory()->create([
            'quantity' => 7,
            'unit_price' => 50,
            'total_price' => 350,
        ]);

        Livewire::test('pages::commodities.bulk-update', [
            'records' => [$commodity->name, $secondCommodity->name],
            'commodityIds' => [(string) $commodity->id, (string) $secondCommodity->id],
        ])
            ->set('updates', [
                'commodity_location_id' => (string) $targetLocation->id,
                'commodity_funding_source_id' => (string) $targetFundingSource->id,
                'brand_id' => (string) $targetBrand->id,
                'material_id' => (string) $targetMaterial->id,
                'purchase_year' => (string) now()->year,
                'condition' => '2',
                'quantity' => '3',
                'unit_price' => '400',
                'notes' => 'Catatan bulk update',
            ])
            ->call('submit')
            ->assertRedirect(route('barang.index'));

        $this->assertDatabaseHas('commodities', [
            'id' => $commodity->id,
            'commodity_location_id' => $targetLocation->id,
            'commodity_funding_source_id' => $targetFundingSource->id,
            'brand_id' => $targetBrand->id,
            'material_id' => $targetMaterial->id,
            'name' => $commodity->name,
            'purchase_year' => now()->year,
            'condition' => 2,
            'quantity' => 3,
            'unit_price' => 400,
            'total_price' => 1200,
            'notes' => 'Catatan bulk update',
            'updated_by' => $user->id,
        ]);

        $this->assertDatabaseHas('commodities', [
            'id' => $secondCommodity->id,
            'commodity_location_id' => $targetLocation->id,
            'commodity_funding_source_id' => $targetFundingSource->id,
            'brand_id' => $targetBrand->id,
            'material_id' => $targetMaterial->id,
            'name' => $secondCommodity->name,
            'purchase_year' => now()->year,
            'condition' => 2,
            'quantity' => 3,
            'unit_price' => 400,
            'total_price' => 1200,
            'notes' => 'Catatan bulk update',
            'updated_by' => $user->id,
        ]);
    }
}
