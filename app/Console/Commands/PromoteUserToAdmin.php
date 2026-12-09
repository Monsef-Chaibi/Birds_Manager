<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('admin:promote {email : Email address of an existing account}')]
#[Description('Promote an existing active user to administrator.')]
class PromoteUserToAdmin extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Provide a valid email address.');

            return self::FAILURE;
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user === null) {
            $this->error('No existing account matches that email address.');

            return self::FAILURE;
        }

        if (! $user->is_active) {
            $this->error('An inactive account cannot be promoted.');

            return self::FAILURE;
        }

        if (! $user->is_admin) {
            $user->forceFill(['is_admin' => true])->save();
        }

        $this->info("{$user->email} is an administrator.");

        return self::SUCCESS;
    }
}
