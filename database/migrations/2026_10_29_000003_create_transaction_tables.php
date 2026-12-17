<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->string('transaction_no', 30)->unique();
            $t->date('transaction_date')->index();
            $t->string('service_type', 20)->default('domestic');
            $t->foreignId('contact_id')->constrained()->restrictOnDelete();
            $t->string('recipient_name', 150);
            $t->text('recipient_address');
            $t->string('recipient_phone', 100)->nullable();
            $t->string('recipient_email', 150)->nullable();
            $t->string('recipient_contact', 150)->nullable();
            $t->foreignId('sender_id')->constrained()->restrictOnDelete();
            $t->foreignId('expedition_id')->constrained()->restrictOnDelete();
            $t->string('tracking_no', 50);
            $t->string('payment_method', 10)->default('credit');
            $t->string('item_type', 10)->default('package');
            $t->text('item_detail')->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->decimal('weight_kg', 10, 3)->default(0);
            $t->text('note')->nullable();
            $t->string('status', 15)->default('sent')->index();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->index('tracking_no');
            $t->unique(['expedition_id', 'tracking_no']);
        });

        Schema::create('print_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10);
            $t->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('printed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_confirmations', function (Blueprint $t) {
            $t->id();
            $t->string('confirmation_no', 30)->unique();
            $t->date('confirmed_date');
            $t->foreignId('expedition_id')->nullable()->constrained()->restrictOnDelete();
            $t->unsignedInteger('total_packages')->default(0);
            $t->decimal('total_weight', 12, 3)->default(0);
            $t->decimal('total_amount', 15, 2)->default(0);
            $t->timestamp('posted_at')->nullable();
            $t->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('invoice_confirmation_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_confirmation_id')->constrained()->cascadeOnDelete();
            $t->foreignId('shipment_id')->unique()->constrained()->restrictOnDelete();
            $t->string('tracking_no', 50);
            $t->decimal('amount', 15, 2)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['invoice_confirmation_items', 'invoice_confirmations', 'print_logs', 'shipments'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
