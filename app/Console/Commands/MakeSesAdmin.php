<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MakeSesAdmin extends Command
{
    protected $signature = 'ses:make-admin {email : Email address of the account to promote or create}';

    protected $description = 'Create or activate the SES administrator account when no active administrator exists';

    public function handle(): int
    {
        if (User::query()->where('role', 'Admin')->where('status', 'Active')->exists()) {
            $this->components->error('An active administrator already exists.');

            return self::FAILURE;
        }

        $email = Str::lower((string) $this->argument('email'));
        $user = User::query()->where('email', $email)->first();

        if (! $this->confirm($user === null
            ? "Create a new administrator account for {$email}?"
            : "Promote {$user->email} to the active system administrator?")) {
            return self::SUCCESS;
        }

        if ($user === null) {
            $username = Str::of($email)->before('@')->slug('_')->limit(50, '')->toString();

            if (User::query()->where('username', $username)->exists()) {
                $this->components->error("The username [{$username}] is already taken.");

                return self::FAILURE;
            }

            User::query()->create([
                'name' => 'System Administrator',
                'first_name' => 'System',
                'last_name' => 'Administrator',
                'username' => $username,
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'role' => 'Admin',
                'status' => 'Active',
            ]);
        } else {
            $user->forceFill([
                'role' => 'Admin',
                'status' => 'Active',
            ])->save();
        }

        $this->components->info('Administrator account activated.');

        return self::SUCCESS;
    }
}
