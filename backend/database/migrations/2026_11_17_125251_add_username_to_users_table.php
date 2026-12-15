<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username')->nullable()->unique()->after('employee_id');
            }
        });

        // Populate initial usernames based on employee_id or email prefix for existing users
        $users = DB::table('users')->get();
        foreach ($users as $user) {
            $username = strtolower($user->employee_id ?: explode('@', $user->email)[0]);
            DB::table('users')->where('id', $user->id)->update([
                'username' => $username,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'username')) {
                $table->dropColumn('username');
            }
        });
    }
};
