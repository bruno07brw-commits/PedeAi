<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('description', 160)->nullable();
                $table->string('type', 10); // percent | fixed
                $table->decimal('value', 10, 2);
                $table->decimal('min_order', 10, 2)->default(0);
                $table->decimal('max_discount', 10, 2)->nullable();
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('per_customer_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('orders', 'coupon_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->unsignedBigInteger('coupon_id')->nullable()->index();
                $table->string('coupon_code', 40)->nullable();
                $table->decimal('discount_amount', 10, 2)->default(0);
            });
        }

        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('method', 20)->index();
                $table->string('status', 20)->default('pending')->index();
                $table->decimal('amount', 10, 2);
                $table->boolean('needs_change')->default(false);
                $table->decimal('change_for', 10, 2)->nullable();
                $table->string('gateway', 30)->default('simulated');
                $table->string('gateway_reference', 80)->nullable()->index();
                $table->text('pix_code')->nullable();
                $table->string('card_brand', 20)->nullable();
                $table->string('card_last4', 4)->nullable();
                $table->string('failure_reason', 160)->nullable();
                $table->string('idempotency_key', 64)->nullable()->unique();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('refunded_at')->nullable();
                $table->decimal('refunded_amount', 10, 2)->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });

            // Pedidos que já existem ganham um registro de pagamento
            DB::table('orders')->orderBy('id')->get()->each(function ($order) {
                $status = match ($order->status) {
                    'delivered' => 'approved',
                    'cancelled' => 'cancelled',
                    default => 'pending',
                };

                DB::table('payments')->insert([
                    'order_id' => $order->id,
                    'method' => match ($order->payment_method) {
                        'pix' => 'pix',
                        'card' => 'credit_card',
                        default => 'cash',
                    },
                    'status' => $status,
                    'amount' => $order->total,
                    'gateway' => 'legacy',
                    'paid_at' => $status === 'approved' ? $order->updated_at : null,
                    'created_at' => $order->created_at,
                    'updated_at' => $order->updated_at,
                ]);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        if (Schema::hasColumn('orders', 'coupon_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex(['coupon_id']);
                $table->dropColumn(['coupon_id', 'coupon_code', 'discount_amount']);
            });
        }

        Schema::dropIfExists('coupons');
    }
};
