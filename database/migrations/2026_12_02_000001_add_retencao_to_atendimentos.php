<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->dateTime('encerrado_em')->nullable();
            $table->dateTime('mensagens_expiram_em')->nullable()->index();
        });

        DB::table('atendimentos')->whereIn('status', ['fechado', 'perdido'])
            ->select('id', 'updated_at')->chunkById(200, function ($registros) {
                foreach ($registros as $registro) {
                    $data = $registro->updated_at ? Carbon::parse($registro->updated_at) : now();
                    DB::table('atendimentos')->where('id', $registro->id)
                        ->whereIn('status', ['fechado', 'perdido'])->whereNull('encerrado_em')
                        ->update(['encerrado_em' => $data,
                            'mensagens_expiram_em' => $data->copy()->addMonthsNoOverflow(10)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->dropIndex(['mensagens_expiram_em']);
        });
        Schema::table('atendimentos', function (Blueprint $table) {
            $table->dropColumn(['encerrado_em', 'mensagens_expiram_em']);
        });
    }
};
