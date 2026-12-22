<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_can_be_closed(): void
    {
        config(['app.registration' => false]);
        $this->get('/login')->assertOk()->assertDontSee('Create an account');
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'A', 'email' => 'a@example.com', 'password' => 'Long-enough1', 'password_confirmation' => 'Long-enough1',
        ])->assertNotFound();
        $this->assertSame(0, User::count());
    }

    public function test_a_private_demo_account_can_be_created_in_production(): void
    {
        $this->app['env'] = 'production';
        $this->assertSame(0, Artisan::call('content:demo', ['email' => 'Client@example.com']));
        preg_match('/Password: (\S+)/', Artisan::output(), $match);
        $this->app['env'] = 'testing';

        $user = User::firstWhere('email', 'client@example.com');
        $this->assertSame(7, $user->items()->count());
        $this->assertSame(12, $user->instagramPosts()->count());
        $this->post('/login', ['email' => 'client@example.com', 'password' => $match[1]])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->assertSame(1, Artisan::call('content:demo', ['email' => 'client@example.com']));
    }
}
