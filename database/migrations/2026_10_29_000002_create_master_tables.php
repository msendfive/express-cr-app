<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function audit(Blueprint $t): void
    {
        $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
        $t->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        $t->timestamps();
    }

    private function address(Blueprint $t): void
    {
        $t->text('address')->nullable();
        $t->string('city', 100)->nullable();
        $t->string('province', 100)->nullable();
        $t->string('country', 100)->nullable();
        $t->string('postal_code', 20)->nullable();
        $t->string('phone', 100)->nullable();
        $t->string('fax', 100)->nullable();
        $t->string('email', 150)->nullable();
        $t->string('website', 150)->nullable();
    }

    public function up(): void
    {
        Schema::create('company_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->nullable();
            $t->string('name', 150);
            $t->string('contact_person', 100)->nullable();
            $this->address($t);
            $t->string('npwp', 30)->nullable();
            $t->string('nppkp', 30)->nullable();
            $t->date('pkp_date')->nullable();
            $t->string('logo_path')->nullable();
            $t->timestamps();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('document_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('prefix', 10);
            $t->string('period_key', 10);
            $t->unsignedBigInteger('last_number')->default(0);
            $t->timestamps();
            $t->unique(['prefix', 'period_key']);
        });

        Schema::create('currencies', function (Blueprint $t) {
            $t->id();
            $t->char('code', 3)->unique();
            $t->string('name', 60);
            $t->decimal('bank_rate', 18, 2)->default(0);
            $t->decimal('tax_rate', 18, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $this->audit($t);
        });

        Schema::create('expeditions', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('account_no')->nullable();
            $t->string('name', 150);
            $t->string('contact_name')->nullable();
            $this->address($t);
            $t->foreignId('currency_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('payment_method', 10)->default('credit');
            $t->boolean('is_active')->default(true);
            $this->audit($t);
        });

        Schema::create('senders', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('name', 100);
            $t->boolean('is_active')->default(true);
            $this->audit($t);
        });

        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('destination_code', 10)->nullable();
            $t->string('name', 150);
            $t->string('contact_name')->nullable();
            $this->address($t);
            $t->foreignId('sender_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('area', 15)->default('domestic');
            $t->boolean('is_active')->default(true);
            $this->audit($t);
        });
    }

    public function down(): void
    {
        foreach (['contacts', 'senders', 'expeditions', 'currencies', 'document_sequences', 'settings', 'company_profiles'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
