<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_readers_are_redirected_home()
    {
        $this->actingAs(User::factory()->create(['role' => 'reader']));

        $this->get('/dashboard')->assertRedirect(route('home'));
    }

    public function test_authenticated_admins_are_redirected_to_admin()
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    }
}
