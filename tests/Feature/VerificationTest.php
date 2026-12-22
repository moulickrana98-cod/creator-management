<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailCode;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerificationTest extends TestCase
{
    use RefreshDatabase;

    private array $new = [
        'name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'Brand-new1', 'password_confirmation' => 'Brand-new1',
    ];

    private function newestCode(User $user): string
    {
        return Notification::sent($user, EmailCode::class)->last()->code;
    }

    private function wrong(string $code): string
    {
        return $code === '000000' ? '000001' : '000000';
    }

    public function test_a_new_account_must_enter_the_emailed_code(): void
    {
        Notification::fake();
        $this->post('/register', $this->new)->assertRedirect('/verify-email');
        $user = User::first();
        Notification::assertSentToTimes($user, EmailCode::class, 1);
        $code = $this->newestCode($user);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertStringContainsString($code, (string) (new EmailCode($code))->toMail($user)->render());

        $this->get('/')->assertRedirect('/verify-email');
        $this->getJson('/api/content')->assertForbidden();
        $this->get('/verify-email')->assertOk()->assertSee('asha@example.com');
        $this->get('/change-password')->assertOk();

        foreach (['', 'abcdef', '12345', '1234567', ['123456'], $this->wrong($code)] as $bad) {
            $this->post('/verify-email', ['code' => $bad])->assertSessionHasErrors('code');
        }
        $this->get('/')->assertRedirect('/verify-email');

        $this->post('/verify-email', ['code' => ' '.substr($code, 0, 3).' '.substr($code, 3)])->assertRedirect('/')->assertSessionHas('status');
        $this->get('/')->assertOk()->assertSee('Email confirmed');
        $this->getJson('/api/content')->assertOk();
        $this->get('/verify-email')->assertRedirect('/');
    }

    public function test_codes_expire_and_only_the_newest_one_works(): void
    {
        Notification::fake();
        $this->actingAs($user = User::factory()->unverified()->create());
        $this->post('/verify-email/send')->assertSessionHas('status');
        $first = $this->newestCode($user);
        do {
            $user->sendEmailVerificationNotification();
        } while ($this->newestCode($user) === $first);
        $second = $this->newestCode($user);

        $this->post('/verify-email', ['code' => $first])->assertSessionHasErrors('code');
        $this->travel(11)->minutes();
        $this->post('/verify-email', ['code' => $second])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_code_stops_working_after_five_wrong_tries(): void
    {
        Notification::fake();
        $this->actingAs($user = User::factory()->unverified()->create());
        $user->sendEmailVerificationNotification();
        $code = $this->newestCode($user);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/verify-email', ['code' => $this->wrong($code)])->assertSessionHasErrors('code');
        }
        $this->post('/verify-email', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        $user->sendEmailVerificationNotification();
        $this->post('/verify-email', ['code' => $this->newestCode($user)])->assertRedirect('/');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_a_code_only_works_for_its_own_account(): void
    {
        Notification::fake();
        [$user, $other] = User::factory()->unverified()->count(2)->create();
        $user->sendEmailVerificationNotification();
        $this->actingAs($other)->post('/verify-email', ['code' => $this->newestCode($user)])->assertSessionHasErrors('code');
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_new_codes_are_limited(): void
    {
        Notification::fake();
        $this->freezeTime();
        $this->actingAs(User::factory()->unverified()->create());
        for ($i = 0; $i < 5; $i++) {
            $this->post('/verify-email/send')->assertSessionHas('status');
        }
        $this->post('/verify-email/send')->assertSessionHasErrors(['throttle' => 'Too many attempts. Try again in 60 minutes.']);
    }

    public function test_a_failed_email_does_not_lose_the_account(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $this->post('/register', $this->new)->assertRedirect('/verify-email')->assertSessionHasErrors('code');
        $this->assertAuthenticated();
        $this->post('/verify-email/send')->assertSessionHasErrors('code');
    }

    public function test_production_refuses_registration_until_email_is_set_up(): void
    {
        config(['mail.default' => 'log', 'app.registration' => true]);
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->app['env'] = 'production';
        $this->post('/register', $this->new)->assertSessionHasErrors('email');
        $this->app['env'] = 'testing';
        $this->assertSame(0, User::count());
    }
}
