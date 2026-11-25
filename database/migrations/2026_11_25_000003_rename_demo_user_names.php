<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'admin@example.com' => 'RELOOP Demo Administrator',
            'buyer@example.com' => 'Maya Example',
            'seller@example.com' => 'Taylor Example',
            'member@example.com' => 'Riley Example',
        ] as $email => $name) {
            DB::table('users')->where('email', $email)->update(['name' => $name]);
        }
    }

    public function down(): void
    {
        foreach ([
            'buyer@example.com' => 'Demo Buyer',
            'seller@example.com' => 'Demo Seller',
            'member@example.com' => 'Demo Member',
        ] as $email => $name) {
            DB::table('users')->where('email', $email)->where('is_demo', true)->update(['name' => $name]);
        }
    }
};
