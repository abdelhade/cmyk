<?php

use App\Support\AdminPermissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', '!=', 'customer')
            ->orderBy('id')
            ->each(function ($user) {
                $permissions = json_decode((string) $user->permissions, true);
                if (! is_array($permissions)) {
                    return;
                }

                $canView = in_array('accounts.view', $permissions, true)
                    || in_array('customers.view', $permissions, true);
                $canCreate = in_array('accounts.create', $permissions, true)
                    || in_array('customers.create', $permissions, true);

                $add = [];
                if ($canView || $canCreate) {
                    $add[] = 'customer_categories.view';
                }
                if ($canCreate) {
                    $add[] = 'customer_categories.create';
                }

                if ($add === []) {
                    return;
                }

                DB::table('users')->where('id', $user->id)->update([
                    'permissions' => json_encode(array_values(array_unique([...$permissions, ...$add]))),
                ]);
            });
    }

    public function down(): void
    {
        $keys = AdminPermissions::keysForScreen('customer_categories');

        DB::table('users')
            ->where('role', '!=', 'customer')
            ->orderBy('id')
            ->each(function ($user) use ($keys) {
                $permissions = json_decode((string) $user->permissions, true);
                if (! is_array($permissions)) {
                    return;
                }

                DB::table('users')->where('id', $user->id)->update([
                    'permissions' => json_encode(array_values(array_diff($permissions, $keys))),
                ]);
            });
    }
};
