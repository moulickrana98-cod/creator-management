<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->getJson('/api/content')->assertUnauthorized();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_a_user_can_register_log_out_and_log_in(): void
    {
        $this->post('/register', [
            'name' => 'Asha', 'email' => 'Asha@Example.com',
            'password' => 'long-enough', 'password_confirmation' => 'long-enough',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertNotSame('long-enough', User::first()->password);
        $this->get('/')->assertOk()->assertSee('Asha');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['email' => 'ASHA@example.com', 'password' => 'long-enough'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_bad_registrations_are_refused(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $good = ['name' => 'A', 'email' => 'a@example.com', 'password' => 'long-enough', 'password_confirmation' => 'long-enough'];

        $this->post('/register', ['email' => 'TAKEN@example.com'] + $good)->assertSessionHasErrors('email');
        $this->post('/register', ['password' => 'short', 'password_confirmation' => 'short'] + $good)->assertSessionHasErrors('password');
        $this->post('/register', ['password_confirmation' => 'different'] + $good)->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_repeated_wrong_passwords_are_blocked(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
