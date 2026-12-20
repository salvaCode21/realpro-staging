<?php

namespace App\Console\Commands;

use App\Services\AdminAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Sets an admin's Admin ID + password from the server (19 Dec 2026). The password is read from
 * standard input, never from the command line, so it doesn't end up in shell history:
 *
 *   printf '%s' 'the-password' | php artisan admin:credentials 919873426767 PSS --super
 */
class AdminCredentials extends Command
{
    protected $signature = 'admin:credentials {phone : Full number with 91, e.g. 919873426767} {username : Admin ID} {--super : Also give the Super Admin role}';
    protected $description = 'Set an admin\'s Admin ID and password (password read from stdin)';

    public function handle(): int
    {
        $user = DB::table('users')->where('phone', $this->argument('phone'))->first();
        if (!$user) { $this->error('No user with that phone.'); return self::FAILURE; }

        $username = trim($this->argument('username'));
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username)) { $this->error('Admin ID: 3-40 letters, numbers, . _ -'); return self::FAILURE; }
        if (DB::table('users')->whereRaw('lower(username) = ?', [mb_strtolower($username)])->where('id', '!=', $user->id)->exists()) {
            $this->error('That Admin ID is already used.'); return self::FAILURE;
        }

        $password = rtrim((string) stream_get_contents(STDIN), "\r\n");
        if (strlen($password) < 10) { $this->error('Password must be at least 10 characters (send it on stdin).'); return self::FAILURE; }

        $values = ['username' => $username, 'password' => Hash::make($password), 'is_admin' => true, 'remember_token' => null, 'updated_at' => now()];
        if ($this->option('super')) {
            $values['admin_role_id'] = DB::table('admin_roles')->where('slug', AdminAccess::SUPER)->value('id');
        }
        DB::table('users')->where('id', $user->id)->update($values);
        AdminAccess::log(null, 'staff.credentials_set', 'user', $user->id, ['username' => $username, 'via' => 'artisan']);

        $this->info("Admin ID {$username} set for {$user->name}.");
        return self::SUCCESS;
    }
}
