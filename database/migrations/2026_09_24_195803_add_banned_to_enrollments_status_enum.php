<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
        DB::statement("ALTER TABLE `enrollments` MODIFY COLUMN `status` ENUM('active', 'completed', 'dropped', 'banned') DEFAULT 'active'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
        DB::statement("ALTER TABLE `enrollments` MODIFY COLUMN `status` ENUM('active', 'completed', 'dropped') DEFAULT 'active'");
        }
    }
};
