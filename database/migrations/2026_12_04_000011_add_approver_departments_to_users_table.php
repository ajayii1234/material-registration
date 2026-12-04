<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * IT decides which departments' forms each approver may see. An empty
     * list means "every department", so existing approvers keep full access
     * until IT narrows it on the approver access screen.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('approver_departments')->nullable()->after('roles');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('approver_departments');
        });
    }
};
