<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('username', 'admin')
            ->orWhere('email', 'admin@panenela.com')
            ->first();

        if ($admin) {
            $admin->forceFill([
                'name' => 'Admin Panenela',
                'username' => 'admin',
                'email' => 'admin@panenela.com',
                'role' => 'admin',
            ])->save();

            return;
        }

        User::create([
            'name' => 'Admin Panenela',
            'username' => 'admin',
            'email' => 'admin@panenela.com',
            'password' => Hash::make('Admin@123'),
            'role' => 'admin',
        ]);
    }
}
