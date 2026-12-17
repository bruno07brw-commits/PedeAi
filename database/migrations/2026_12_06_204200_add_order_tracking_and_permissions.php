<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1) Permissão de administrador
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });

        // 2) Token secreto para o cliente acompanhar o pedido
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_token', 64)->nullable()->unique();
        });

        // 3) Histórico de mudanças de status (com horários)
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('note', 255)->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });

        // 4) Pedidos que já existem recebem token e um histórico inicial
        DB::table('orders')->orderBy('id')->get()->each(function ($order) {
            DB::table('orders')->where('id', $order->id)->update([
                'tracking_token' => Str::random(40),
            ]);

            DB::table('order_status_histories')->insert([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => 'pending',
                'note' => null,
                'changed_by' => null,
                'created_at' => $order->created_at,
            ]);

            if ($order->status !== 'pending') {
                DB::table('order_status_histories')->insert([
                    'order_id' => $order->id,
                    'from_status' => 'pending',
                    'to_status' => $order->status,
                    'note' => null,
                    'changed_by' => null,
                    'created_at' => $order->updated_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tracking_token']);
            $table->dropColumn('tracking_token');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
