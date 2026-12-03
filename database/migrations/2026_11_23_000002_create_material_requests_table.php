<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('description');
            $table->string('material_id')->nullable();
            $table->string('short_text');
            $table->string('ref')->nullable();

            $table->string('basic_uom');
            $table->decimal('net_weight', 12, 3);
            $table->decimal('gross_weight', 12, 3);
            $table->string('unit')->default('KG');
            $table->decimal('volume', 12, 3);
            $table->string('volume_unit')->default('CCM');
            $table->string('size_dimension')->nullable();
            $table->string('selling_unit')->nullable();

            $table->string('brand')->nullable();
            $table->string('sku_group')->nullable();

            $table->string('vendor')->nullable();
            $table->string('other_vendor')->nullable();
            $table->decimal('basic_buying_price', 15, 2)->nullable();

            $table->text('remarks')->nullable();

            $table->json('plants');
            $table->json('material_types');
            $table->json('storage_locations');
            $table->json('alternative_uoms')->nullable();

            $table->string('status')->default('pending');
            $table->timestamp('submitted_at')->nullable();

            $table->string('sap_code')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_requests');
    }
};
