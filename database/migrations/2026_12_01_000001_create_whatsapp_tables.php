<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_remetentes', function (Blueprint $table) {
            $table->string('telefone', 15)->primary();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
        });
        Schema::create('whatsapp_mensagens', function (Blueprint $table) {
            $id = $table->string('id', 191)->primary();
            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $id->collation('utf8mb4_bin');
            }
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->text('texto');
            $table->timestamp('recebida_em');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_mensagens');
        Schema::dropIfExists('whatsapp_remetentes');
    }
};
