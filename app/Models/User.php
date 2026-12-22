<?php

namespace App\Models;

use App\Services\EmailVerification;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'ig_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** The filter check also refuses addresses without a full domain, such as name@site. */
    public const EMAIL_RULES = ['string', 'max:255', 'email:rfc,filter'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'ig_token' => 'encrypted',
            'ig_token_at' => 'datetime',
            'ig_synced_at' => 'datetime',
        ];
    }

    /** Sends a code to type in, where Laravel would send a link. */
    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerification::class)->send($this);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function instagramPosts(): HasMany
    {
        return $this->hasMany(InstagramPost::class);
    }
}
