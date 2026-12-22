<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_accounts_can_log_in_and_seeding_twice_adds_nothing(): void
    {
        $this->seed();
        $this->seed();
        $this->assertSame(4, User::count());
        $this->assertSame(22, Item::count());

        $foodCentric = User::firstWhere('email', 'foodcentric@content.test');
        $this->assertSame(12, $foodCentric->instagramPosts()->count());
        foreach ($foodCentric->instagramPosts as $post) {
            $this->assertStringStartsWith("\xFF\xD8", base64_decode($post->image));
        }

        $this->get('/login')->assertSee('creator@content.test');
        $this->app['env'] = 'production';
        $this->get('/login')->assertOk()->assertDontSee('Demo logins')->assertDontSee('creator@content.test');
        $this->app['env'] = 'testing';

        foreach (DatabaseSeeder::ACCOUNTS as $account) {
            $this->post('/login', ['email' => $account['email'], 'password' => $account['password']])->assertRedirect('/');
            $this->getJson('/api/content')->assertJsonCount($account['name'] === 'FoodCentric' ? 7 : 5, 'items');
            $this->post('/logout');
        }
    }
}
