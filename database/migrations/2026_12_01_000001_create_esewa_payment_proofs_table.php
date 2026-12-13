<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ManualEsewaFlow — payment proof submissions table.
 *
 * Run via: php artisan migrate
 * Or auto-run on gateway boot if installed() hook is used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('esewa_payment_proofs', function (Blueprint $table) {
            $table->id();

            // One proof per invoice — once submitted it locks the form
            $table->unsignedBigInteger('invoice_id')->unique();
            $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();

            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();

            // eSewa Transaction / Reference Code
            // Unique index ensures the same txn ID cannot be reused across invoices
            $table->string('transaction_id', 30)->unique();

            // Stored file path relative to storage/app (local disk)
            $table->string('screenshot_path', 500);

            // Original extension for content-type resolution (jpg/png/webp only)
            $table->string('screenshot_ext', 4);

            // Admin review status
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // Admin notes (optional rejection reason etc.)
            $table->text('admin_notes')->nullable();

            $table->timestamps();

            $table->index(['invoice_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('esewa_payment_proofs');
    }
};
