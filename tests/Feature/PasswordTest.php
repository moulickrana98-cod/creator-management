<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = 'Brand-new1';

    private array $new = ['password' => self::NEW, 'password_confirmation' => self::NEW];

    public function test_a_forgotten_password_can_be_reset_once(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'asha@example.com']);
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => 'ASHA@example.com'])->assertSessionHas('status');

        $url = '';
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $mail) use ($user, &$url) {
            $url = $mail->toMail($user)->actionUrl;

            return true;
        });
        $this->get($url)->assertOk()->assertSee('asha@example.com');
        $reset = ['token' => basename(parse_url($url, PHP_URL_PATH)), 'email' => 'asha@example.com'] + $this->new;

        $this->post('/reset-password', ['password' => 'weak', 'password_confirmation' => 'weak'] + $reset)->assertSessionHasErrors('password');
        $this->post('/reset-password', ['password_confirmation' => 'Other-one1'] + $reset)->assertSessionHasErrors('password_confirmation');
        $this->post('/reset-password', ['token' => 'wrong'] + $reset)->assertSessionHasErrors('email');
        $this->post('/reset-password', $reset)->assertRedirect('/login');
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->post('/reset-password', $reset)->assertSessionHasErrors('email');
    }

    public function test_reset_links_expire(): void
    {
        $user = User::factory()->create();
        $token = app('auth.password.broker')->createToken($user);
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['token' => $token, 'email' => $user->email] + $this->new)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_asking_for_a_link_never_reveals_who_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();
        $known = session('status');
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHasNoErrors();
        $this->assertNotNull($known);
        $this->assertSame($known, session('status'));
        Notification::assertCount(1);
        $this->post('/forgot-password', ['email' => 'nope'])->assertSessionHasErrors('email');
    }

    public function test_emailed_links_use_the_configured_address(): void
    {
        config(['app.url' => 'https://app.example.com']);
        $user = User::factory()->create();
        $this->assertStringStartsWith('https://app.example.com/reset-password/abc?email=', (new ResetPassword('abc'))->toMail($user)->actionUrl);
    }

    public function test_production_says_when_email_is_not_set_up(): void
    {
        config(['mail.default' => 'log']);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->app['env'] = 'production';
        $this->post('/forgot-password', ['email' => 'a@example.com'])->assertSessionHasErrors('email');
        $this->app['env'] = 'testing';
    }

    public function test_a_failed_email_is_only_mentioned_locally(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $user = User::factory()->create();

        $this->app['env'] = 'production';
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->travel(2)->minutes();
        $this->app['env'] = 'local';
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasErrors('email');
        $this->app['env'] = 'testing';
    }

    public function test_a_logged_in_user_can_change_their_password(): void
    {
        $this->get('/change-password')->assertRedirect('/login');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/change-password')->assertOk();
        $good = ['current_password' => 'password'] + $this->new;

        $this->post('/change-password', ['current_password' => 'wrong'] + $good)->assertSessionHasErrors('current_password');
        $this->post('/change-password', ['password' => 'weak', 'password_confirmation' => 'weak'] + $good)->assertSessionHasErrors('password');
        $this->post('/change-password', ['password' => 'password', 'password_confirmation' => 'password'] + $good)->assertSessionHasErrors('password');
        $this->post('/change-password', ['password_confirmation' => 'x'] + $good)->assertSessionHasErrors('password_confirmation');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));

        $this->post('/change-password', $good)->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertTrue(Hash::check(self::NEW, $user->fresh()->password));
        $this->get('/')->assertOk();
    }

    public function test_changing_a_password_logs_out_other_devices(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->get('/')->assertOk();

        // The same change made from somewhere else.
        User::find($user->id)->update(['password' => self::NEW]);
        $this->app['auth']->forgetGuards();
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_too_many_requests_return_to_the_form_with_a_message(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post('/forgot-password', ['email' => 'nope']);
        }
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nope'])
            ->assertRedirect('/forgot-password')->assertSessionHasErrors('throttle');
    }
}
