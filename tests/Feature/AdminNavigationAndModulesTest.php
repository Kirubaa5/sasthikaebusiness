<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNavigationAndModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_modules_render_successfully_for_admin(): void
    {
        $admin = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@sasthika.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->actingAs($admin);

        // Test admin home
        $this->get(route('admin.home'))->assertSuccessful();

        // Test all 23 defined resources
        $resources = array_keys(\App\Http\Controllers\Admin\Resources::all());
        foreach ($resources as $res) {
            $response = $this->get(route('admin.resources.index', $res));
            $response->assertSuccessful();

            $definition = \App\Http\Controllers\Admin\Resources::get($res);
            if (!($definition['no_create'] ?? false)) {
                $this->get(route('admin.resources.create', $res))->assertSuccessful();
            }
        }
    }
}
