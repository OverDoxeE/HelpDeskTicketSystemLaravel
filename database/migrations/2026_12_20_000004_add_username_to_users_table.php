<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable();
        });

        DB::table('users')->select('id')->eachById(function ($user) {
            DB::table('users')->where('id', $user->id)->update(['username' => 'user-'.$user->id]);
        });

        Schema::table('users', function (Blueprint $table) {
            $collation = DB::connection()->getDriverName() === 'sqlite' ? 'nocase' : 'utf8mb4_unicode_ci';
            $table->string('username', 30)->collation($collation)->nullable(false)->change();
            $table->unique('username');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
