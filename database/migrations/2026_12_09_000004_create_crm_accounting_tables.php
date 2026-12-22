<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->string('direction', 20)->default('receivable'); // receivable, payable
            $table->string('category', 40)->default('rent'); // rent, security_deposit, late_fee, utility, maintenance, management_fee, other
            $table->string('description');
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0.00);
            $table->string('status', 30)->default('open'); // draft, open, partial, paid, overdue, void
            $table->timestamps();

            $table->index(['direction', 'status', 'due_date']);
        });

        Schema::create('crm_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_number', 50)->unique();
            $table->foreignId('invoice_id')->nullable()->constrained('crm_invoices')->nullOnDelete();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('direction', 20)->default('inbound'); // inbound, outbound
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30)->default('e_transfer'); // e_transfer, ach, cheque, cash, wire, card_manual
            $table->string('reference_number', 100)->nullable();
            $table->timestamp('paid_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['direction', 'paid_at']);
        });

        Schema::create('crm_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('crm_units')->nullOnDelete();
            $table->foreignId('lease_id')->nullable()->constrained('leases')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('crm_invoices')->nullOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('crm_payments')->nullOnDelete();
            $table->string('entry_type', 40); // charge, payment, expense, management_fee, owner_draw, deposit_held, deposit_refund
            $table->string('account_bucket', 30)->default('operating'); // operating, trust_deposit
            $table->decimal('debit', 12, 2)->default(0.00);
            $table->decimal('credit', 12, 2)->default(0.00);
            $table->date('entry_date');
            $table->string('memo');
            $table->timestamps();

            $table->index(['property_id', 'entry_date', 'account_bucket']);
        });

        Schema::create('owner_statements', function (Blueprint $table) {
            $table->id();
            $table->string('statement_number', 50)->unique();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('owner_contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_income', 12, 2)->default(0.00);
            $table->decimal('total_expenses', 12, 2)->default(0.00);
            $table->decimal('management_fee', 12, 2)->default(0.00);
            $table->decimal('net_payout', 12, 2)->default(0.00);
            $table->string('status', 30)->default('draft'); // draft, published, paid
            $table->timestamp('published_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['owner_contact_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_statements');
        Schema::dropIfExists('crm_ledger_entries');
        Schema::dropIfExists('crm_payments');
        Schema::dropIfExists('crm_invoices');
    }
};
