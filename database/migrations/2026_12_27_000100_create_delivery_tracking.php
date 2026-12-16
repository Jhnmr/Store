<?php

use App\Support\TrackingCode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Código público de seguimiento (TRK-XXXXXXXX), fecha de entrega reprogramada y conteo de intentos.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('tracking_code', 16)->nullable()->unique()->after('reference');
            $table->date('delivery_date')->nullable()->after('courier_assigned_at');
            $table->unsignedTinyInteger('delivery_attempts')->default(0)->after('delivery_date');
        });

        // Cada intento de entrega: entregado (con prueba) o fallido (con motivo).
        Schema::create('delivery_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();
            // delivered · failed
            $table->string('outcome', 20)->index();
            // not_home · wrong_address · refused · unreachable · damaged · other
            $table->string('reason', 30)->nullable();
            $table->string('note', 500)->nullable();
            $table->string('recipient_name', 120)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->boolean('collected')->default(false);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        // Pedidos que ya existen: se les da su código.
        DB::table('orders')->whereNull('tracking_code')->orderBy('id')->select('id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                DB::table('orders')->where('id', $order->id)->update(['tracking_code' => TrackingCode::generate()]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_attempts');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn(['tracking_code', 'delivery_date', 'delivery_attempts']);
        });
    }
};
