<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estornos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pagamento_id')
                ->unique()
                ->constrained('pagamentos')
                ->restrictOnDelete();

            $table->foreignId('usuario_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->decimal('valor', 10, 2);
            $table->string('motivo', 500);
            $table->timestamp('registrado_em');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estornos');
    }
};