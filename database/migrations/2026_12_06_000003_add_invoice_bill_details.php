<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->date('purchase_order_date')->nullable()->after('reference_number');
            $table->string('dispatch_from')->nullable()->after('purchase_order_date');
            $table->date('date_of_supply')->nullable()->after('dispatch_from');
        });

        Schema::create('business_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('account_name');
            $table->string('account_number');
            $table->string('ifsc_code', 20)->nullable();
            $table->string('bank_name');
            $table->string('branch_name')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->index(['business_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_bank_accounts');

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['purchase_order_date', 'dispatch_from', 'date_of_supply']);
        });
    }
};
