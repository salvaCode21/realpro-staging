<?php

use App\Services\AdminAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Admin > Media Library (21 Dec 2026). Uploaded images are stored in the database itself
 * (bytea) and served from /media/{id}/{filename}, so a link keeps working across deploys and
 * servers. Images that already exist as files (public/images, public/storage) can be
 * registered by "Scan existing images"; those rows have no data, only their public path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('folder', 60)->default('content');
            $t->string('filename', 160);            // cleaned name used in the link
            $t->string('original_name', 255)->nullable();
            $t->string('mime', 40);
            $t->unsignedInteger('size');             // bytes
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->char('sha256', 64)->nullable();
            $t->string('source', 10)->default('upload'); // upload | file
            $t->string('path', 500)->nullable()->unique(); // for source=file: public path, e.g. /images/logo.jpg
            $t->binary('data')->nullable();          // the image (source=upload)
            $t->binary('thumb')->nullable();         // small JPEG preview for the library grid
            $t->uuid('uploaded_by')->nullable();
            $t->timestamps();
            $t->index(['folder', 'created_at']);
            $t->index('sha256');
        });

        // New permission: give it to the starter Content and Marketing roles if they still exist.
        AdminAccess::syncCatalog();
        $perm = DB::table('admin_permissions')->where('key', 'manage_media')->value('id');
        if ($perm) {
            foreach (DB::table('admin_roles')->whereIn('slug', ['content', 'marketing'])->pluck('id') as $roleId) {
                DB::table('admin_role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $perm]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
        DB::table('admin_permissions')->where('key', 'manage_media')->delete();
    }
};
