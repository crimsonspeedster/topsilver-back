<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('provider');
            $table->decimal('amount', 10, 2)->nullable()->after('status');
            $table->string('currency', 3)->default('UAH')->after('amount');
            $table->string('external_payment_id')->nullable()->after('merchant_payment_id');
            $table->string('provider_status')->nullable()->after('external_payment_id');
            $table->json('request_payload')->nullable()->after('provider_status');
            $table->json('response_payload')->nullable()->after('request_payload');
            $table->json('callback_payload')->nullable()->after('response_payload');
            $table->text('failure_reason')->nullable()->after('callback_payload');
            $table->timestamp('last_attempt_at')->nullable()->after('failure_reason');
            $table->timestamp('provider_modified_at')->nullable()->after('last_attempt_at');
            $table->timestamp('paid_at')->nullable()->after('provider_modified_at');
            $table->index(['order_id', 'status']);
            $table->index(['provider', 'external_payment_id']);
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['order_id', 'status']);
            $table->dropIndex(['provider', 'external_payment_id']);
            $table->dropColumn([
                'status', 'amount', 'currency', 'external_payment_id', 'provider_status',
                'request_payload', 'response_payload', 'callback_payload', 'failure_reason',
                'last_attempt_at', 'provider_modified_at', 'paid_at',
            ]);
        });
    }
};
