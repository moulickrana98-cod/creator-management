<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('content:demo {email : The login for the new account} {--name=FoodCentric}')]
#[Description('Create an account with the FoodCentric sample content and a random password')]
class CreateDemo extends Command
{
    public function handle(DatabaseSeeder $samples): int
    {
        $data = ['email' => Str::lower($this->argument('email')), 'name' => $this->option('name')];
        $check = Validator::make($data, ['email' => ['required', ...User::EMAIL_RULES, 'unique:users'], 'name' => ['required', 'max:255']]);
        if ($check->fails()) {
            $this->error($check->errors()->first());

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);
        DB::transaction(function () use ($data, $password, $samples) {
            $user = User::create($data + ['password' => $password]);
            $user->markEmailAsVerified();
            $samples->addContent($user, 'foodcentric@content.test');
        });
        $this->info("Account created: {$data['email']}");
        $this->line("Password: {$password}");
        $this->line('Save the password now. It is not shown again.');

        return self::SUCCESS;
    }
}
