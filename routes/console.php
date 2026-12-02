<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('whatsapp:limpar-expiradas {--simular}', function () {
    $encerrados = \Illuminate\Support\Facades\DB::table('atendimentos')
        ->whereIn('status', ['fechado', 'perdido'])
        ->where('mensagens_expiram_em', '<=', now())
        ->select('id');
    $mensagens = \Illuminate\Support\Facades\DB::table('whatsapp_mensagens')
        ->whereIn('atendimento_id', $encerrados);
    $quantidade = $this->option('simular') ? $mensagens->count() : $mensagens->delete();
    $this->info("Mensagens expiradas: {$quantidade}.");
})->purpose('Excluir mensagens de atendimentos cujo prazo de dez meses venceu');

\Illuminate\Support\Facades\Schedule::command('whatsapp:limpar-expiradas')->everyMinute()->withoutOverlapping();
