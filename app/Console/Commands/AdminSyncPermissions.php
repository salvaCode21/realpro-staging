<?php

namespace App\Console\Commands;

use App\Services\AdminAccess;
use Illuminate\Console\Command;

/** Re-reads config/admin_permissions.php into the admin_permissions table (19 Dec 2026). */
class AdminSyncPermissions extends Command
{
    protected $signature = 'admin:sync-permissions';
    protected $description = 'Add or update admin permission keys from config/admin_permissions.php';

    public function handle(): int
    {
        AdminAccess::syncCatalog();
        AdminAccess::seedDefaultRoles();
        $this->info('Admin permissions synced.');
        return self::SUCCESS;
    }
}
