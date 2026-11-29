<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bills')) {
            throw new \RuntimeException('The bills table must exist before its legacy schema can be aligned.');
        }

        Schema::table('bills', function (Blueprint $table) {
            if (! Schema::hasColumn('bills', 'billing_month')) {
                $table->date('billing_month')->nullable();
            }
            if (! Schema::hasColumn('bills', 'amount')) {
                $table->decimal('amount', 10, 2)->nullable();
            }
            if (! Schema::hasColumn('bills', 'status')) {
                $table->string('status', 20)->nullable();
            }
            if (! Schema::hasColumn('bills', 'transaction_reference')) {
                $table->string('transaction_reference', 100)->nullable();
            }
            if (! Schema::hasColumn('bills', 'proof_path')) {
                $table->string('proof_path')->nullable();
            }
            if (! Schema::hasColumn('bills', 'proof_submitted_at')) {
                $table->timestamp('proof_submitted_at')->nullable();
            }
            if (! Schema::hasColumn('bills', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable();
            }
            if (! Schema::hasColumn('bills', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable();
            }
            if (! Schema::hasColumn('bills', 'review_note')) {
                $table->text('review_note')->nullable();
            }
            if (! Schema::hasColumn('bills', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
        });

        $this->copyLegacyColumn('billing_month', 'bill_period');
        $this->copyLegacyColumn('amount', 'total_amount');
        $this->copyLegacyColumn('status', 'payment_status');
        $this->copyLegacyColumn('transaction_reference', 'payment_transaction_id');
        $this->copyLegacyColumn('proof_path', 'payment_proof_path');
        $this->copyLegacyColumn('proof_submitted_at', 'payment_submitted_at');
        $this->copyLegacyColumn('review_note', 'payment_review_note');
        $this->copyLegacyColumn('paid_at', 'paid_date');

        DB::table('bills')->whereNull('status')->update(['status' => 'unpaid']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `bills` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'unpaid'");

            $legacyColumns = [];
            if (Schema::hasColumn('bills', 'bill_period')) {
                $legacyColumns[] = 'MODIFY `bill_period` DATE NULL';
            }
            if (Schema::hasColumn('bills', 'total_amount')) {
                $legacyColumns[] = 'MODIFY `total_amount` DECIMAL(10,2) NULL';
            }
            if (Schema::hasColumn('bills', 'generated_by_user_id')) {
                $legacyColumns[] = 'MODIFY `generated_by_user_id` BIGINT UNSIGNED NULL';
            }
            if ($legacyColumns !== []) {
                DB::statement('ALTER TABLE `bills` '.implode(', ', $legacyColumns));
            }
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('This compatibility migration cannot be rolled back without risking bill data.');
    }

    private function copyLegacyColumn(string $target, string $source): void
    {
        if (Schema::hasColumn('bills', $target) && Schema::hasColumn('bills', $source)) {
            DB::table('bills')
                ->whereNull($target)
                ->update([$target => DB::raw($source)]);
        }
    }
};
