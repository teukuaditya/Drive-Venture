<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminAccessAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_non_admin_cannot_access_admin_transactions(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get(route('admin.transactions.index'))->assertRedirect('/');
    }

    public function test_non_admin_cannot_access_admin_users(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get(route('admin.users.index'))->assertRedirect('/');
    }

    public function test_non_admin_cannot_access_admin_settings(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->get(route('admin.settings.index'))->assertRedirect('/');
    }
}
