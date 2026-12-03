<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Department is not part of the material registration form.
     */
    public function up(): void
    {
        if (Schema::hasColumn('material_requests', 'department')) {
            Schema::table('material_requests', function (Blueprint $table) {
                $table->dropColumn('department');
            });
        }
    }

    public function down(): void
    {
        Schema::table('material_requests', function (Blueprint $table) {
            $table->string('department')->nullable()->after('ref');
        });
    }
};
