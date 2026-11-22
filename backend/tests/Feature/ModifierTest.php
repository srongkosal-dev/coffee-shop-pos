<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\Role;
use App\Models\SaleDetail;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

/**
 * Sugar / ice / size / add-on options.
 * Cappuccino recipe here: 18 g beans + 150 ml milk + 10 g sugar.
 */
class ModifierTest extends TestCase
{
    use BuildsShop;

    private Ingredient $sugar;
    private ModifierGroup $sugarLevel;
    private ModifierGroup $size;
    private ModifierGroup $addons;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildShop(beansStock: 1000, milkStock: 5000);
        $this->sugar = Ingredient::create(['name' => 'Sugar', 'unit' => 'g', 'current_stock' => 1000, 'average_cost' => 0.001]);
        $this->cappuccino->ingredients()->attach($this->sugar->id, ['quantity' => 10]);

        $this->sugarLevel = ModifierGroup::create(['name' => 'Sugar level', 'scale_ingredient_id' => $this->sugar->id, 'sort_order' => 1]);
        foreach ([['0%', 0], ['25%', 0.25], ['50%', 0.5], ['75%', 0.75], ['100%', 1, true], ['125%', 1.25]] as $i => $o) {
            $this->sugarLevel->options()->create(['name' => $o[0], 'ingredient_multiplier' => $o[1], 'is_default' => $o[2] ?? false, 'sort_order' => $i]);
        }
        $this->size = ModifierGroup::create(['name' => 'Size', 'is_required' => true, 'sort_order' => 2]);
        $this->size->options()->create(['name' => 'Medium', 'recipe_multiplier' => 1, 'is_default' => true]);
        $this->size->options()->create(['name' => 'Large', 'price_adjustment' => 0.5, 'recipe_multiplier' => 1.3]);
        $this->addons = ModifierGroup::create(['name' => 'Add-ons', 'selection_type' => 'multiple', 'sort_order' => 3]);
        $this->addons->options()->create(['name' => 'Extra shot', 'price_adjustment' => 0.5, 'extra_ingredient_id' => $this->beans->id, 'extra_quantity' => 18]);

        $this->cappuccino->modifierGroups()->attach([$this->sugarLevel->id, $this->size->id, $this->addons->id]);
        $this->actingAsRole(Role::CASHIER);
    }

    private function opt(ModifierGroup $group, string $name): int
    {
        return $group->options()->where('name', $name)->value('id');
    }

    private function sell(array $items, float $total): array
    {
        return $this->postJson('/api/v1/sales', [
            'order_type' => 'takeaway', 'items' => $items,
            'payments' => [$this->cash($total)], 'complete' => true,
        ])->assertCreated()->json('data');
    }

    public function test_sugar_50_percent_halves_the_sugar_used(): void
    {
        $sale = $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 2, 'option_ids' => [$this->opt($this->sugarLevel, '50%')]]], 5.50);

        $this->assertEquals(990, (float) $this->sugar->fresh()->current_stock);   // 2 × 10 g × 0.5 = 10 g
        $this->assertEquals(964, (float) $this->beans->fresh()->current_stock);   // beans unchanged by sugar level
        $this->assertSame('Sugar 50%, Medium', $sale['items'][0]['options_summary']);
    }

    public function test_no_sugar_uses_no_sugar(): void
    {
        $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 1, 'option_ids' => [$this->opt($this->sugarLevel, '0%')]]], 2.75);

        $this->assertEquals(1000, (float) $this->sugar->fresh()->current_stock);
        $this->assertDatabaseMissing('stock_movements', ['ingredient_id' => $this->sugar->id, 'type' => 'sale']);
    }

    public function test_defaults_are_used_when_no_options_are_sent(): void
    {
        $sale = $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 1]], 2.75);

        $this->assertSame('Sugar 100%, Medium', $sale['items'][0]['options_summary']);
        $this->assertEquals(990, (float) $this->sugar->fresh()->current_stock);   // full 10 g
    }

    public function test_large_size_adds_price_and_scales_the_whole_recipe(): void
    {
        $sale = $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 1, 'option_ids' => [$this->opt($this->size, 'Large')]]], 3.25);

        $this->assertEquals(3.25, $sale['items'][0]['unit_price']);
        $this->assertEquals(2.75, $sale['items'][0]['base_price']);
        $this->assertEquals(1000 - 23.4, (float) $this->beans->fresh()->current_stock);   // 18 × 1.3
        $this->assertEquals(5000 - 195, (float) $this->milk->fresh()->current_stock);    // 150 × 1.3
    }

    public function test_large_size_still_uses_one_cup(): void
    {
        $cups = Ingredient::create(['name' => 'Paper Cups', 'unit' => 'pcs', 'current_stock' => 100, 'average_cost' => 0.04]);
        $this->cappuccino->ingredients()->attach($cups->id, ['quantity' => 1]);

        $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 2, 'option_ids' => [$this->opt($this->size, 'Large')]]], 6.50);

        $this->assertEquals(98, (float) $cups->fresh()->current_stock);
    }

    public function test_extra_shot_adds_price_and_beans(): void
    {
        $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 2, 'option_ids' => [
            $this->opt($this->addons, 'Extra shot'), $this->opt($this->sugarLevel, '25%'),
        ]]], 6.50);   // (2.75 + 0.50) × 2

        $this->assertEquals(1000 - 72, (float) $this->beans->fresh()->current_stock);   // (18 + 18) × 2
        $this->assertEquals(1000 - 5, (float) $this->sugar->fresh()->current_stock);    // 10 × 0.25 × 2
    }

    public function test_same_drink_with_different_sugar_makes_two_lines(): void
    {
        $sale = $this->sell([
            ['product_id' => $this->cappuccino->id, 'quantity' => 1, 'option_ids' => [$this->opt($this->sugarLevel, '0%')]],
            ['product_id' => $this->cappuccino->id, 'quantity' => 1, 'option_ids' => [$this->opt($this->sugarLevel, '125%')]],
        ], 5.50);

        $this->assertCount(2, $sale['items']);
        $this->assertSame('Sugar 0%, Medium', $sale['items'][0]['options_summary']);
        $this->assertSame('Sugar 125%, Medium', $sale['items'][1]['options_summary']);
        $this->assertEquals(1000 - 12.5, (float) $this->sugar->fresh()->current_stock);   // 0 + 12.5
    }

    public function test_two_choices_in_a_single_choice_group_are_refused(): void
    {
        $this->postJson('/api/v1/sales', ['order_type' => 'takeaway', 'items' => [[
            'product_id' => $this->cappuccino->id, 'quantity' => 1,
            'option_ids' => [$this->opt($this->sugarLevel, '0%'), $this->opt($this->sugarLevel, '50%')],
        ]]])->assertStatus(422);
    }

    public function test_option_not_linked_to_the_product_is_refused(): void
    {
        $this->postJson('/api/v1/sales', ['order_type' => 'takeaway', 'items' => [[
            'product_id' => $this->cake->id, 'quantity' => 1, 'option_ids' => [$this->opt($this->sugarLevel, '50%')],
        ]]])->assertStatus(422);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_chosen_options_are_copied_so_later_changes_do_not_alter_the_sale(): void
    {
        $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 1, 'option_ids' => [$this->opt($this->size, 'Large')]]], 3.25);

        ModifierOption::where('name', 'Large')->update(['name' => 'Big', 'price_adjustment' => 1]);

        $detail = SaleDetail::first();
        $this->assertEquals(3.25, (float) $detail->unit_price);
        $this->assertDatabaseHas('sale_detail_modifiers', ['sale_detail_id' => $detail->id, 'option_name' => 'Large', 'price_adjustment' => 0.5]);
    }

    public function test_products_list_includes_their_options_for_the_pos(): void
    {
        $this->getJson('/api/v1/products?available=1&per_page=all')->assertOk()
            ->assertJsonPath('data.0.name', 'Cappuccino')
            ->assertJsonPath('data.0.modifier_groups.0.name', 'Sugar level')
            ->assertJsonCount(6, 'data.0.modifier_groups.0.options')
            ->assertJsonPath('data.1.modifier_groups', []);   // the cake asks nothing
    }

    public function test_manager_manages_option_groups_and_links_products(): void
    {
        $this->actingAsRole(Role::MANAGER);

        $id = $this->postJson('/api/v1/modifier-groups', [
            'name' => 'Ice level', 'selection_type' => 'single', 'product_ids' => [$this->cappuccino->id],
            'options' => [['name' => 'No ice', 'ingredient_multiplier' => 0], ['name' => 'Normal ice', 'ingredient_multiplier' => 1, 'is_default' => true]],
        ])->assertCreated()->assertJsonCount(2, 'data.options')->json('data.id');

        $this->assertTrue($this->cappuccino->modifierGroups()->whereKey($id)->exists());

        // Two defaults in a single-choice group are refused.
        $this->postJson('/api/v1/modifier-groups', [
            'name' => 'Bad', 'selection_type' => 'single',
            'options' => [['name' => 'A', 'is_default' => true], ['name' => 'B', 'is_default' => true]],
        ])->assertStatus(422);

        // Product form can set its groups.
        $this->putJson("/api/v1/products/{$this->cake->id}", [
            'category_id' => $this->cake->category_id, 'name' => 'Chocolate Cake', 'price' => 2.5,
            'modifier_group_ids' => [$this->size->id],
        ])->assertOk()->assertJsonPath('data.modifier_group_ids', [$this->size->id]);
    }

    public function test_used_option_group_is_deactivated_not_deleted(): void
    {
        $this->sell([['product_id' => $this->cappuccino->id, 'quantity' => 1]], 2.75);
        $this->actingAsRole(Role::MANAGER);

        $this->deleteJson("/api/v1/modifier-groups/{$this->sugarLevel->id}")->assertOk();
        $this->assertFalse($this->sugarLevel->fresh()->is_active);
    }

    public function test_cashier_cannot_edit_option_groups(): void
    {
        $this->getJson('/api/v1/modifier-groups')->assertForbidden();
    }
}
