<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'email' => 'cs@mdnprinting.test',
                'name' => 'CS MDN Printing',
                'phone' => '085196178275',
                'role' => 'admin_cs',
                'customer_tier' => 'reguler',
                'is_admin' => false,
            ],
            [
                'email' => 'finance@mdnprinting.test',
                'name' => 'Finance MDN Printing',
                'phone' => '085196178276',
                'role' => 'finance',
                'customer_tier' => 'reguler',
                'is_admin' => false,
            ],
            [
                'email' => 'produksi@mdnprinting.test',
                'name' => 'Operator Produksi MDN',
                'phone' => '085196178277',
                'role' => 'production',
                'customer_tier' => 'reguler',
                'is_admin' => false,
            ],
            [
                'email' => 'member@mdnprinting.test',
                'name' => 'Pelanggan Member MDN',
                'phone' => '081234567801',
                'role' => 'customer',
                'customer_tier' => 'member',
                'is_admin' => false,
            ],
            [
                'email' => 'reseller@mdnprinting.test',
                'name' => 'Pelanggan Reseller MDN',
                'phone' => '081234567802',
                'role' => 'customer',
                'customer_tier' => 'reseller',
                'is_admin' => false,
            ],
        ];

        User::unguarded(function () use ($accounts) {
            foreach ($accounts as $acc) {
                User::updateOrCreate(
                    ['email' => $acc['email']],
                    [
                        'name' => $acc['name'],
                        'phone' => $acc['phone'],
                        'password' => Hash::make('password1234'),
                        'role' => $acc['role'],
                        'customer_tier' => $acc['customer_tier'],
                        'is_admin' => $acc['is_admin'],
                    ]
                );
            }
        });
    }
}
