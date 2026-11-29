<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained()->cascadeOnDelete();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('wing', 10);
            $table->string('flat_number', 20);
            $table->integer('floor')->default(0);
            $table->decimal('area_sqft', 8, 2)->nullable();
            $table->string('occupancy', 20)->default('owner_occupied'); // owner_occupied, rented, vacant
            $table->string('parking_slot', 30)->nullable();
            $table->decimal('maintenance_amount', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['society_id', 'wing', 'flat_number']);
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flat_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->date('lease_start')->nullable();
            $table->date('lease_end')->nullable();
            $table->string('agreement_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
        Schema::dropIfExists('flats');
    }
};
