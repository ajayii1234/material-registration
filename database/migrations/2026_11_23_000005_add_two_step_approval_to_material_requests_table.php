<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_requests', function (Blueprint $table) {
            $table->foreignId('first_approved_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('first_approved_at')->nullable()->after('first_approved_by');
            $table->foreignId('second_approved_by')->nullable()->after('first_approved_at')->constrained('users')->nullOnDelete();
            $table->timestamp('second_approved_at')->nullable()->after('second_approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('material_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('first_approved_by');
            $table->dropColumn('first_approved_at');
            $table->dropConstrainedForeignId('second_approved_by');
            $table->dropColumn('second_approved_at');
        });
    }
};
