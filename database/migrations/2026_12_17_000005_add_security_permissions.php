<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        $guard = 'user';
        $permissionName = 'view-security';

        $exists = DB::table('permissions')
            ->where('name', $permissionName)
            ->where('guard_name', $guard)
            ->whereNull('deleted_at')
            ->exists();

        if (! $exists) {
            DB::table('permissions')->insert([
                'name' => $permissionName,
                'title' => 'مدیریت امنیت',
                'guard_name' => $guard,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $permissionId = DB::table('permissions')
            ->where('name', $permissionName)
            ->where('guard_name', $guard)
            ->whereNull('deleted_at')
            ->value('id');

        $roleIds = DB::table('roles')
            ->whereIn('name', ['super-admin', 'system-developer'])
            ->where('guard_name', $guard)
            ->whereNull('deleted_at')
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $has = DB::table('role_has_permissions')
                ->where('permission_id', $permissionId)
                ->where('role_id', $roleId)
                ->exists();

            if (! $has) {
                DB::table('role_has_permissions')->insert([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down()
    {
        $permissionIds = DB::table('permissions')
            ->where('name', 'view-security')
            ->whereNull('deleted_at')
            ->pluck('id');

        DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
