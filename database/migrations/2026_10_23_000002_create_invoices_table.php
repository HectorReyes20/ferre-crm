<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('number', 20);
            $table->date('issue_date');
            $table->enum('status', ['draft', 'sent', 'paid'])->default('draft');
            $table->enum('payment_status', ['paid', 'pending'])->default('pending');
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_total', 12, 2);
            $table->decimal('total', 12, 2);
            $table->timestamps();

            $table->unique(['user_id', 'number']);
            $table->index(['user_id', 'issue_date']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'payment_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
