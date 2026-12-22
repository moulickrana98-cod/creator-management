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
            'password' => 'Long-enough1', 'password_confirmation' => 'Long-enough1',
        ])->assertRedirect('/verify-email');
        $this->assertAuthenticated();
        User::first()->markEmailAsVerified();
        $this->app['auth']->forgetGuards();
        $this->assertNotSame('Long-enough1', User::first()->password);
        $this->get('/')->assertOk()->assertSee('Asha');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', ['email' => 'ASHA@example.com', 'password' => 'Long-enough1'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_bad_registrations_are_refused(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $good = ['name' => 'A', 'email' => 'a@example.com', 'password' => 'Long-enough1', 'password_confirmation' => 'Long-enough1'];

        $this->post('/register', ['email' => 'TAKEN@example.com'] + $good)->assertSessionHasErrors('email');
        $this->post('/register', ['password' => 'short', 'password_confirmation' => 'short'] + $good)->assertSessionHasErrors('password');
        $this->post('/register', ['password_confirmation' => 'different'] + $good)->assertSessionHasErrors('password_confirmation');
        foreach (['long-enough1', 'LONG-ENOUGH1', 'Long-enough', 'Longenough1', 'Lo-1', 'Aa1!'.str_repeat('é', 40)] as $weak) {
            $this->post('/register', ['password' => $weak, 'password_confirmation' => $weak] + $good)->assertSessionHasErrors('password');
        }
        $this->travel(2)->minutes();
        foreach (['nope', 'a@site', 'a b@example.com', ['a@example.com']] as $email) {
            $this->post('/register', ['email' => $email] + $good)->assertSessionHasErrors('email');
        }
        foreach ([' ', str_repeat('a', 256), "a\0b"] as $name) {
            $this->post('/register', ['name' => $name] + $good)->assertSessionHasErrors('name');
        }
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
