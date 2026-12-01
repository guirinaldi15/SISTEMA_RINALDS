<?php

namespace Tests\Feature;

use App\Livewire\Pagamento\PagamentoDelete;
use App\Models\Cliente;
use App\Models\Espaco;
use App\Models\Pagamento;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EstornoTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $perfil): User
    {
        return User::factory()->create(['perfil' => $perfil, 'ativo' => true]);
    }

    private function pagamento(string $status = 'pago'): Pagamento
    {
        $cliente = Cliente::create([
            'nome' => 'Cliente do estorno',
            'telefone' => '18999999999',
        ]);

        $espaco = Espaco::create([
            'nome' => 'Espaço do teste',
            'capacidade_maxima' => 100,
            'quantidade_mesas' => 10,
            'quantidade_cadeiras' => 100,
            'ativo' => true,
        ]);

        $reserva = Reserva::create([
            'cliente_id' => $cliente->id,
            'espaco_id' => $espaco->id,
            'data_evento' => today()->addMonth(),
            'tipo_evento' => 'Aniversário',
            'quantidade_convidados' => 30,
            'valor_total' => '500.00',
            'status' => 'confirmada',
        ]);

        return Pagamento::create([
            'reserva_id' => $reserva->id,
            'descricao' => 'Sinal',
            'valor' => '120.50',
            'data_vencimento' => today(),
            'data_pagamento' => $status === 'pago' ? today() : null,
            'forma_pagamento' => 'pix',
            'status' => $status,
        ]);
    }

    public function test_estorno_preserva_recebimento_e_impede_duplicacao_e_exclusao(): void
    {
        $admin = $this->usuario('administrador');
        $this->actingAs($admin);
        $pagamento = $this->pagamento();
        $url = route('pagamentos.estorno', $pagamento);
        $dados = ['motivo' => 'Devolução do sinal via Pix'];

        $this->post($url, $dados)
            ->assertRedirect(route('pagamentos.edit', $pagamento->id));

        $this->assertDatabaseHas('estornos', [
            'pagamento_id' => $pagamento->id,
            'usuario_id' => $admin->id,
            'valor' => '120.50',
            'motivo' => $dados['motivo'],
        ]);

        $pagamento->refresh();
        $this->assertSame('cancelado', $pagamento->status);
        $this->assertSame('120.50', $pagamento->valor);
        $this->assertTrue($pagamento->data_pagamento->isToday());

        $this->post($url, $dados)->assertSessionHasErrors('motivo');
        $this->assertDatabaseCount('estornos', 1);

        Livewire::test(PagamentoDelete::class, ['id' => $pagamento->id])
            ->call('excluir')
            ->assertHasErrors('exclusao');

        $this->assertModelExists($pagamento);
    }

    public function test_atendente_nao_pode_estornar(): void
    {
        $pagamento = $this->pagamento();

        $this->actingAs($this->usuario('atendente'))
            ->post(route('pagamentos.estorno', $pagamento), ['motivo' => 'Devolução do sinal'])
            ->assertForbidden();

        $this->assertDatabaseCount('estornos', 0);
        $this->assertSame('pago', $pagamento->fresh()->status);
    }

    public function test_pagamento_pendente_nao_gera_estorno(): void
    {
        $pagamento = $this->pagamento('pendente');

        $this->actingAs($this->usuario('administrador'))
            ->post(route('pagamentos.estorno', $pagamento), ['motivo' => 'Devolução do sinal'])
            ->assertSessionHasErrors('motivo');

        $this->assertDatabaseCount('estornos', 0);
        $this->assertSame('pendente', $pagamento->fresh()->status);
    }
}