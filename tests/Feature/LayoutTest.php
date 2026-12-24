<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_pages_show_the_top_navbar(): void
    {
        $user = User::factory()->create(['full_name' => 'Nusrat Admin']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('class="topbar"', false)
            ->assertSee('Nusrat Admin')
            ->assertSee('Change password')
            ->assertSee('Log out');
    }

    public function test_the_login_page_does_not_show_the_app_navbar(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('class="topbar"', false);
    }
}
