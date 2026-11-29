<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('society_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flat_id')->constrained()->cascadeOnDelete();
            $table->string('bill_number', 40)->unique();
            $table->date('billing_month'); // first day of the billed month
            $table->decimal('amount', 10, 2);
            $table->date('due_date');
            $table->string('status', 20)->default('unpaid')->index(); // unpaid, pending_review, paid, rejected
            $table->string('transaction_reference', 100)->nullable();
            $table->string('proof_path')->nullable();
            $table->timestamp('proof_submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['flat_id', 'billing_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bills');
    }
};
