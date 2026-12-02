<?php

namespace Tests\Feature;

use App\Models\Atendimento;
use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RetencaoWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_remove_apenas_mensagens_vencidas_no_limite_do_mes(): void
    {
        $this->travelTo(Carbon::parse('2026-01-31 10:00:00'));
        $cliente = Cliente::create(['nome' => 'Teste', 'telefone' => '11900000000']);
        foreach (['novo', 'fechado', 'perdido'] as $status) {
            $atendimento = Atendimento::create(['cliente_id' => $cliente->id, 'status' => $status]);
            DB::table('whatsapp_mensagens')->insert(['id' => $status, 'atendimento_id' => $atendimento->id,
                'texto' => 'Teste', 'recebida_em' => now()]);
        }
        $this->travelTo(Carbon::parse('2026-11-30 09:59:59'));
        $this->artisan('whatsapp:limpar-expiradas')->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_mensagens', 3);
        $this->travel(1)->seconds();
        $this->artisan('whatsapp:limpar-expiradas --simular')->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_mensagens', 3);
        $this->artisan('whatsapp:limpar-expiradas')->assertSuccessful();
        $this->assertDatabaseCount('whatsapp_mensagens', 1);
        $this->assertDatabaseHas('whatsapp_mensagens', ['id' => 'novo']);
        $this->assertDatabaseCount('atendimentos', 3);
        $this->assertModelExists($cliente);
    }

    public function test_reabrir_cancela_prazo_e_novo_encerramento_reinicia_contagem(): void
    {
        $cliente = Cliente::create(['nome' => 'Teste', 'telefone' => '11900000000']);
        $a = Atendimento::create(['cliente_id' => $cliente->id, 'status' => 'fechado']);
        $primeiro = $a->encerrado_em;
        $this->travel(5)->days();
        $a->update(['status' => 'perdido']);
        $this->assertTrue($primeiro->equalTo($a->encerrado_em));
        $a->update(['status' => 'novo']);
        $this->assertNull($a->mensagens_expiram_em);
        $a->update(['status' => 'fechado']);
        $this->assertTrue($a->encerrado_em->gt($primeiro));
    }
}
