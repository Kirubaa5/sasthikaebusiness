<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_renders(): void
    {
        $this->get(route('admin.login'))->assertSuccessful()->assertSee('Sign in');
    }

    public function test_admin_authentication_and_content_management(): void
    {
        $user = User::query()->create([
            'name' => 'Editor User',
            'email' => 'editor@example.com',
            'password' => bcrypt('password'),
            'role' => 'editor',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.home'));

        $this->assertAuthenticatedAs($user);

        $this->get(route('admin.home'))->assertSuccessful()->assertSee('Content management');

        $response = $this->post(route('admin.resources.store', 'categories'), [
            'name' => 'Test Category',
            'slug' => 'test-category',
            'is_published' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('categories', ['slug' => 'test-category']);
    }

    public function test_customer_role_cannot_access_admin(): void
    {
        $customer = User::query()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_admin_only_settings_restriction(): void
    {
        $editor = User::query()->create([
            'name' => 'Editor User 2',
            'email' => 'editor2@example.com',
            'password' => bcrypt('password'),
            'role' => 'editor',
        ]);
        $this->actingAs($editor);

        $this->get(route('admin.resources.index', 'settings'))->assertForbidden();

        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);
        $this->actingAs($admin);

        $this->get(route('admin.resources.index', 'settings'))->assertSuccessful();
    }
}
