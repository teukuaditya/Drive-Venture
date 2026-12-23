<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
    }

    public function test_user_cannot_delete_other_users_review(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::first() ?? Category::create(['category_name' => 'CAT-'.uniqid()]);
        $product = Product::create([
            'category_id' => $category->id, 'brand' => 'B', 'title' => 'T', 'description' => 'd',
            'price' => 10000, 'stock' => 10, 'weight' => 100,
        ]);
        $review = Review::create(['user_id' => $owner->id, 'product_id' => $product->id, 'rating' => 5, 'comment' => 'Bagus sekali']);

        $this->actingAs($other)->delete(route('user.reviews.destroy', $review))->assertForbidden();
        $this->assertDatabaseHas('reviews', ['id' => $review->id]);
    }

    public function test_category_upload_rejects_svg(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::factory()->admin()->create(['email' => 'admin-cat-'.uniqid().'@demo.com']);
        $response = $this->actingAs($admin)->post(route('admin.categories.store'), [
            'category_name' => 'Kategori SVG',
            'image' => UploadedFile::fake()->create('cat.svg', 10, 'image/svg+xml'),
        ]);
        $response->assertSessionHasErrors(['image']);
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/up');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertTrue($response->headers->has('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Content-Security-Policy-Report-Only'));
        $this->assertStringContainsString("frame-ancestors 'self'", (string) $response->headers->get('Content-Security-Policy'));
    }
}
