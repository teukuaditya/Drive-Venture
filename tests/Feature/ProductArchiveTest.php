<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductArchiveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_soft_deleted_product_is_hidden_from_public_catalog(): void
    {
        $category = Category::first() ?? Category::create(['category_name' => 'CAT-'.uniqid()]);
        $product = Product::create([
            'category_id' => $category->id,
            'brand' => 'ARCH',
            'title' => 'Archived Product '.uniqid(),
            'description' => 'desc',
            'price' => 10000,
            'stock' => 5,
            'weight' => 100,
        ]);

        $this->get(route('user.products.show', $product->id))->assertOk();

        $product->delete();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->get(route('user.products.index'))->assertOk();
        $this->get(route('user.products.show', $product->id))->assertNotFound();
    }

    public function test_cart_add_retries_on_unique_race_by_updating_existing_row(): void
    {
        $user = User::factory()->create();
        $category = Category::first() ?? Category::create(['category_name' => 'CAT-'.uniqid()]);
        $product = Product::create([
            'category_id' => $category->id,
            'brand' => 'CART',
            'title' => 'Cart Product '.uniqid(),
            'description' => 'desc',
            'price' => 10000,
            'stock' => 10,
            'weight' => 100,
        ]);

        // Simulate existing row (as if first concurrent request won the insert).
        Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'size' => '',
            'quantity' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('user.cart.add', $product->id), [
            'quantity' => 2,
            'size' => '',
        ]);

        $response->assertRedirect(route('user.cart.index'));
        $this->assertDatabaseHas('carts', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'size' => '',
            'quantity' => 3,
        ]);
    }
}
