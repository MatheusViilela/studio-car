<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-platform-admin {email : E-mail of the user} {--revoke : Remove the platform admin access instead}')]
#[Description('Give a user access to the platform admin area (test invitations); their company has no photo limit')]
class MakePlatformAdmin extends Command
{
    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if ($user === null) {
            $this->components->error('No user with this e-mail.');

            return self::FAILURE;
        }

        $user->forceFill(['is_platform_admin' => ! $this->option('revoke')])->save();

        $this->components->info($this->option('revoke')
            ? "{$user->email} is no longer a platform admin."
            : "{$user->email} is now a platform admin.");

        return self::SUCCESS;
    }
}
