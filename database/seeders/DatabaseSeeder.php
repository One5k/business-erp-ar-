<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. إنشاء المستخدم المدير أولاً
        $superAdminUser = User::create([
            'name' => 'Super Admin',
            'email' => 'aannaass2076@gmail.com', // يمكنك تغييره إلى بريدك
            'password' => bcrypt('password'), // كلمة المرور الافتراضية هي 'password'
        ]);
         $this->call([
            RolesAndPermissionsSeeder::class,
            ExpenseCategorySeeder::class, // <-- تأكد من إضافة هذا السطر
        ]);

        // 2. تشغيل Seeder الأدوار والصلاحيات
        $this->call(RolesAndPermissionsSeeder::class);

        // 3. إسناد دور المدير الأعلى للمستخدم الذي أنشأناه
        $superAdminRole = Role::findByName('Super Admin');
        $superAdminUser->assignRole($superAdminRole);
    }
}