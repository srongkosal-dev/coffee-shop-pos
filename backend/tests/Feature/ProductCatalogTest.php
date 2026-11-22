<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Product;
use App\Models\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    public function test_manager_manages_categories(): void
    {
        $this->actingAsRole(Role::MANAGER);

        $id = $this->postJson('/api/v1/categories', ['name' => 'Hot Coffee', 'sort_order' => 1])
            ->assertCreated()->json('data.id');

        $this->postJson('/api/v1/categories', ['name' => 'Hot Coffee'])->assertStatus(422);   // unique
        $this->putJson("/api/v1/categories/$id", ['name' => 'Hot Drinks'])->assertOk()->assertJsonPath('data.name', 'Hot Drinks');
        $this->deleteJson("/api/v1/categories/$id")->assertNoContent();
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $this->actingAsRole(Role::MANAGER);
        $category = Category::create(['name' => 'Tea']);
        Product::create(['category_id' => $category->id, 'name' => 'Green Tea', 'price' => 1.5]);

        $this->deleteJson("/api/v1/categories/{$category->id}")->assertStatus(422);
    }

    public function test_manager_creates_product_with_image_and_updates_price(): void
    {
        $this->actingAsRole(Role::MANAGER);
        $category = Category::create(['name' => 'Hot Coffee']);

        $response = $this->post('/api/v1/products', [
            'category_id' => $category->id, 'name' => 'Latte', 'price' => '2.75',
            'image' => UploadedFile::fake()->image('latte.png', 200, 200),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('data.price', 2.75);
        $product = Product::firstWhere('name', 'Latte');
        $this->assertNotNull($product->image_path);
        $this->assertFileExists(public_path($product->image_path));

        $this->putJson("/api/v1/products/{$product->id}", [
            'category_id' => $category->id, 'name' => 'Latte', 'price' => 3.00, 'remove_image' => true,
        ])->assertOk()->assertJsonPath('data.price', 3)->assertJsonPath('data.image_url', null);

        $this->assertFileDoesNotExist(public_path($product->image_path));
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'Product', 'action' => 'updated']);
    }

    public function test_product_search_and_category_filter(): void
    {
        $this->actingAsRole(Role::CASHIER);
        $hot = Category::create(['name' => 'Hot Coffee']);
        $tea = Category::create(['name' => 'Tea']);
        Product::create(['category_id' => $hot->id, 'name' => 'Cappuccino', 'price' => 2.75]);
        Product::create(['category_id' => $hot->id, 'name' => 'Americano', 'price' => 2]);
        Product::create(['category_id' => $tea->id, 'name' => 'Matcha Latte', 'price' => 3.25, 'is_available' => false]);

        $this->getJson('/api/v1/products?search=capp')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/products?category_id={$hot->id}")->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/products?available=1&per_page=all')->assertJsonCount(2, 'data');
    }

    public function test_cashier_cannot_create_products(): void
    {
        $this->actingAsRole(Role::CASHIER);
        $category = Category::create(['name' => 'Tea']);

        $this->postJson('/api/v1/products', ['category_id' => $category->id, 'name' => 'X', 'price' => 1])->assertForbidden();
    }

    public function test_product_price_validation(): void
    {
        $this->actingAsRole(Role::MANAGER);
        $category = Category::create(['name' => 'Tea']);

        $this->postJson('/api/v1/products', ['category_id' => $category->id, 'name' => 'X', 'price' => -1])
            ->assertStatus(422)->assertJsonValidationErrors('price');
    }

    public function test_dining_tables_crud(): void
    {
        $this->actingAsRole(Role::MANAGER);

        $id = $this->postJson('/api/v1/dining-tables', ['table_number' => 'T9', 'capacity' => 4])
            ->assertCreated()->assertJsonPath('data.status', 'available')->json('data.id');

        $this->postJson('/api/v1/dining-tables', ['table_number' => 'T10', 'capacity' => 0])->assertStatus(422);
        $this->putJson("/api/v1/dining-tables/$id", ['table_number' => 'T9', 'capacity' => 6])->assertJsonPath('data.capacity', 6);
        $this->getJson('/api/v1/dining-tables?status=available')->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/dining-tables/$id")->assertNoContent();
    }

    protected function tearDown(): void
    {
        // Remove any images written by the upload test.
        foreach (File::glob(public_path('uploads/products/*')) as $file) {
            if (filemtime($file) >= time() - 60) {
                File::delete($file);
            }
        }
        parent::tearDown();
    }
}
