<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');
        $allPermissions = AdminPermissions::allKeys();

        $users = [
            [
                'name' => 'أحمد محمود (مدير المطبعة)',
                'username' => 'admin',
                'email' => 'admin@cmyk.local',
                'role' => 'admin',
                'permissions' => $allPermissions,
                'password' => $password,
            ],
            [
                'name' => 'mariam',
                'username' => 'mariam',
                'email' => 'mariam@cmyk.com',
                'role' => 'admin',
                'permissions' => $allPermissions,
                'password' => $password,
            ],
            [
                'name' => 'سارة علي (المبيعات)',
                'username' => 'sales',
                'email' => 'sales@cmyk.local',
                'role' => 'staff',
                'permissions' => $allPermissions,
                'password' => $password,
            ],
            [
                'name' => 'كريم طارق (التصميم وما قبل الطباعة)',
                'username' => 'designer',
                'email' => 'design@cmyk.local',
                'role' => 'staff',
                'permissions' => $allPermissions,
                'password' => $password,
            ],
            [
                'name' => 'محمد حسن (مدير الإنتاج)',
                'username' => 'production',
                'email' => 'production@cmyk.local',
                'role' => 'staff',
                'permissions' => $allPermissions,
                'password' => $password,
            ],
        ];

        foreach ($users as $attributes) {
            $exists = User::where('email', $attributes['email'])
                ->orWhere('username', $attributes['username'])
                ->exists();

            if (! $exists) {
                User::create($attributes);
            }
        }
    }
}
