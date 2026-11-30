<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * US-35 (TAN-75): Pengajuan dan Pencairan Saldo Nelayan (Payout Management)
     */
    public function up(): void
    {
        Schema::create('nelayan_payouts', function (Blueprint $table) {
            $table->uuid('payout_id')->primary();
            $table->string('reference_code', 40)->unique(); // contoh: PYT-20261127-0001

            // Nelayan pengaju pencairan saldo
            $table->foreignUuid('nelayan_id')
                ->constrained('users', 'user_id')
                ->cascadeOnDelete();

            // Nominal & detail rekening/e-wallet tujuan
            $table->decimal('amount', 15, 2);
            $table->enum('payout_method', ['bank_transfer', 'e_wallet'])->default('bank_transfer');
            $table->string('provider_name', 80); // contoh: BRI, BCA, Mandiri, DANA, GoPay, OVO
            $table->string('account_number', 50);
            $table->string('account_holder_name', 120);
            $table->text('nelayan_notes')->nullable();

            // Alur status pencairan dana (saldo tertahan saat 'menunggu', cair saat 'disetujui', kembali saat 'ditolak')
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->timestamp('requested_at')->useCurrent();

            // Verifikasi & pemrosesan oleh Admin
            $table->foreignUuid('processed_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('transfer_proof_path', 255)->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();

            // Index untuk kalkulasi saldo & filter daftar pengajuan di dashboard Nelayan dan Admin
            $table->index(['nelayan_id', 'status'], 'idx_nelayan_payouts_nelayan_status');
            $table->index(['status', 'requested_at'], 'idx_nelayan_payouts_status_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nelayan_payouts');
    }
};
