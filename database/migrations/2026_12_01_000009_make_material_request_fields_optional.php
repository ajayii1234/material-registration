<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_requests', function (Blueprint $table) {
            $table->string('description')->nullable()->change();
            $table->string('short_text')->nullable()->change();
            $table->string('basic_uom')->nullable()->change();
            $table->decimal('net_weight', 12, 3)->nullable()->change();
            $table->decimal('gross_weight', 12, 3)->nullable()->change();
            $table->decimal('volume', 12, 3)->nullable()->change();
            $table->json('plants')->nullable()->change();
            $table->json('material_types')->nullable()->change();
            $table->json('storage_locations')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('material_requests')->update([
            'description' => DB::raw("COALESCE(description, '')"),
            'short_text' => DB::raw("COALESCE(short_text, '')"),
            'basic_uom' => DB::raw("COALESCE(basic_uom, '')"),
            'net_weight' => DB::raw('COALESCE(net_weight, 0)'),
            'gross_weight' => DB::raw('COALESCE(gross_weight, 0)'),
            'volume' => DB::raw('COALESCE(volume, 0)'),
            'plants' => '[]',
            'material_types' => '[]',
            'storage_locations' => '[]',
        ]);

        Schema::table('material_requests', function (Blueprint $table) {
            $table->string('description')->nullable(false)->change();
            $table->string('short_text')->nullable(false)->change();
            $table->string('basic_uom')->nullable(false)->change();
            $table->decimal('net_weight', 12, 3)->nullable(false)->change();
            $table->decimal('gross_weight', 12, 3)->nullable(false)->change();
            $table->decimal('volume', 12, 3)->nullable(false)->change();
            $table->json('plants')->nullable(false)->change();
            $table->json('material_types')->nullable(false)->change();
            $table->json('storage_locations')->nullable(false)->change();
        });
    }
};
