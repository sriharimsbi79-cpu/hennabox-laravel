<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Store;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Make (or update) an admin login.
 *
 *   php artisan hennabox:admin owner@hennabox.shop --name="Srihari"
 *   php artisan hennabox:admin siva@hennabox.shop --store=siva-saloon
 *
 * With --password-file the password is read from that file instead of being
 * asked for (used by scripts/deploy.sh on hosting without a terminal).
 */
class MakeAdmin extends Command
{
    protected $signature = 'hennabox:admin {email} {--name= : Name shown in the admin panel} {--store= : Store id for a store admin; leave out for the owner} {--password-file= : Read the password from this file instead of asking}';

    protected $description = 'Create or update an admin login (owner, or a store admin with --store)';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $storeId = $this->option('store') ?: null;

        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        if ($storeId !== null && ! Store::query()->whereKey($storeId)->exists()) {
            $this->error("No store with id \"{$storeId}\". Store ids: ".Store::query()->pluck('id')->implode(', '));

            return self::FAILURE;
        }

        $user = User::query()->firstWhere('email', $email);

        $passwordFile = $this->option('password-file');

        if ($passwordFile !== null) {
            $password = is_readable($passwordFile) ? trim((string) file_get_contents($passwordFile)) : '';
            if (strlen($password) < 8) {
                $this->error('The password file is missing, or the password in it is shorter than 8 characters.');

                return self::FAILURE;
            }
            $user ??= new User(['email' => $email]);
            $user->password = $password;
        } elseif ($user === null || $this->confirm('This user exists. Set a new password?', false)) {
            $password = $this->secret('Password (at least 8 characters)');
            if (strlen((string) $password) < 8) {
                $this->error('Password must be at least 8 characters.');

                return self::FAILURE;
            }
            $user ??= new User(['email' => $email]);
            $user->password = $password;
        }

        $user->name = $this->option('name') ?: ($user->name ?: strstr($email, '@', true));
        $user->save();

        Admin::query()->updateOrCreate(['user_id' => $user->id], ['store_id' => $storeId]);

        $this->info($storeId === null
            ? "{$email} is now the owner admin (all stores)."
            : "{$email} is now the admin of {$storeId}.");

        return self::SUCCESS;
    }
}
