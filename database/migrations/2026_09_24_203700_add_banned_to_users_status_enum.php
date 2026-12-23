<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
        DB::statement("ALTER TABLE users MODIFY COLUMN status ENUM('pending', 'active', 'rejected', 'suspended', 'banned', 'inactive') NOT NULL DEFAULT 'active'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
        DB::statement("ALTER TABLE users MODIFY COLUMN status ENUM('pending', 'active', 'rejected', 'suspended') NOT NULL DEFAULT 'active'");
        }
    }
};
