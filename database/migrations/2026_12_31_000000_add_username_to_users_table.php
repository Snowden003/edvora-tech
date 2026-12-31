<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
        });

        // Give existing accounts a usable username so they can sign in with it
        // right away. They can always change it later from their profile.
        $taken = [];

        DB::table('users')->orderBy('id')->get(['id', 'name', 'email'])->each(function ($user) use (&$taken) {
            $raw = Str::before((string) $user->email, '@');
            if ($raw === '') {
                $raw = (string) $user->name;
            }

            $base = preg_replace('/[^a-z0-9_-]+/', '', Str::lower($raw));
            if (strlen($base) < 3) {
                $base = 'user' . $user->id;
            }
            $base = substr($base, 0, 24);

            $username = $base;
            $suffix = 1;
            while (isset($taken[$username]) || DB::table('users')->where('username', $username)->exists()) {
                $tail = (string) $suffix++;
                $username = substr($base, 0, 30 - strlen($tail)) . $tail;
            }

            $taken[$username] = true;

            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
