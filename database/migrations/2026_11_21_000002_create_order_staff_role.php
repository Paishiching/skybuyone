<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $guard = config('route_permissions.guard', 'web');

        $permissions = collect([
            'admin.orders.orders.index',
            'admin.orders.orders.create',
        ])->map(function (string $name) use ($guard) {
            return Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => $guard],
                ['group_name' => 'orders.orders']
            );
        });

        $role = Role::firstOrCreate([
            'name' => 'order_staff',
            'guard_name' => $guard,
        ]);

        // Keep this role intentionally restricted to the two manual order tasks.
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve any role or permissions already assigned to users if rolled back.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
