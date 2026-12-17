<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_settings')) {
            Schema::create('store_settings', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->default('PedeAí');
                $table->text('description')->nullable();
                $table->string('logo_path')->nullable();
                $table->string('cover_path')->nullable();
                $table->string('primary_color', 7)->default('#ea580c');
                $table->string('secondary_color', 7)->default('#ef4444');
                $table->string('address', 200)->nullable();
                $table->string('phone', 20)->nullable();
                $table->string('whatsapp', 20)->nullable();
                $table->string('instagram_url', 200)->nullable();
                $table->string('facebook_url', 200)->nullable();
                $table->string('tiktok_url', 200)->nullable();
                $table->decimal('delivery_fee', 10, 2)->default(5);
                $table->decimal('min_order', 10, 2)->default(0);
                $table->unsignedSmallInteger('eta_min')->default(30);
                $table->unsignedSmallInteger('eta_max')->default(45);
                $table->string('timezone', 64)->default('America/Sao_Paulo');
                $table->string('manual_mode', 10)->default('auto'); // auto | open | closed
                $table->string('closed_message', 200)->nullable();
                $table->timestamp('closed_until')->nullable();
                $table->timestamps();
            });

            // A configuração inicial reaproveita o que já estava no .env
            DB::table('store_settings')->insert([
                'name' => 'PedeAí',
                'phone' => config('pedeai.whatsapp_number'),
                'whatsapp' => config('pedeai.whatsapp_number'),
                'delivery_fee' => (float) config('pedeai.delivery_fee', 5),
                'timezone' => config('app.timezone') !== 'UTC' ? config('app.timezone') : 'America/Sao_Paulo',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('business_hours')) {
            Schema::create('business_hours', function (Blueprint $table) {
                $table->id();
                $table->unsignedTinyInteger('weekday')->unique(); // 0 = domingo ... 6 = sábado
                $table->boolean('is_open')->default(true);
                $table->time('opens_at')->nullable();
                $table->time('closes_at')->nullable();
                $table->timestamps();
            });

            // Começa aberto 24 horas, todos os dias: nada muda até você configurar
            foreach (range(0, 6) as $weekday) {
                DB::table('business_hours')->insert([
                    'weekday' => $weekday,
                    'is_open' => true,
                    'opens_at' => '00:00:00',
                    'closes_at' => '00:00:00',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        if (! Schema::hasTable('special_dates')) {
            Schema::create('special_dates', function (Blueprint $table) {
                $table->id();
                $table->date('date')->unique();
                $table->string('name', 80);
                $table->boolean('is_open')->default(false);
                $table->time('opens_at')->nullable();
                $table->time('closes_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('special_dates');
        Schema::dropIfExists('business_hours');
        Schema::dropIfExists('store_settings');
    }
};
