<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_logout_flow(): void
    {
        $user = User::factory()->create(['email' => 'a@vault.test']);

        $this->post('/login', ['email' => 'a@vault.test', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_wrong_password_and_lockout(): void
    {
        User::factory()->create(['email' => 'a@vault.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'a@vault.test', 'password' => 'bad'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'a@vault.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_dashboard_requires_login_and_carries_the_brand(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()->assertSee('Abdallah Elhasany')->assertSee('Abdallah Elhasany | عبدالله الحسني', false)
            ->assertSee('css/app.css', false)->assertDontSee('cdn.tailwindcss.com', false);
    }

    public function test_themed_404_page(): void
    {
        $this->get('/nothing-here')->assertNotFound()->assertSee('Page not found')->assertSee('Abdallah Elhasany');
    }

    public function test_one_users_files_are_never_listed_for_another(): void
    {
        $this->upload(User::factory()->create(), 'private-budget.txt');

        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('private-budget.txt');
    }
}
