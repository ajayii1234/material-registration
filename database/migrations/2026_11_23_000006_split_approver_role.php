<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The single "approver" role is replaced by "approver1" and "approver2".
     */
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'approver')
            ->update(['role' => 'approver1']);
    }

    public function down(): void
    {
        DB::table('users')
            ->whereIn('role', ['approver1', 'approver2'])
            ->update(['role' => 'approver']);
    }
};
