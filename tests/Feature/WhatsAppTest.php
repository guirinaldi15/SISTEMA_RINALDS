<?php

namespace Tests\Feature;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.secret' => 'segredo-teste', 'whatsapp.token' => 'token-teste', 'whatsapp.numero' => '123']);
    }

    private function enviar(string $id = 'm1', string $secret = 'segredo-teste', string $numero = '123')
    {
        $valor = [
            'metadata' => ['phone_number_id' => $numero],
            'contacts' => [['wa_id' => '5518999999999', 'profile' => ['name' => 'Cliente teste']]],
            'messages' => [['id' => $id, 'from' => '5518999999999', 'type' => 'text', 'text' => ['body' => 'Qual a disponibilidade?']]],
        ];
        $body = json_encode(['object' => 'whatsapp_business_account', 'entry' => [
            ['changes' => [['field' => 'messages', 'value' => $valor]]],
        ]]);
        return $this->call('POST', '/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret),
        ], $body);
    }

    public function test_verifica_desafio_e_rejeita_token_incorreto(): void
    {
        $url = '/webhooks/whatsapp?hub.mode=subscribe&hub.challenge=12345&hub.verify_token=';
        $this->get($url.'token-teste')->assertOk()->assertContent('12345');
        $this->get($url.'incorreto')->assertForbidden();
    }

    public function test_reentrega_e_nova_mensagem_reutilizam_atendimento(): void
    {
        $this->enviar()->assertOk();
        $this->enviar()->assertOk();
        $this->enviar('m2')->assertOk();
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseCount('atendimentos', 1);
        $this->assertDatabaseCount('whatsapp_mensagens', 2);
        $this->assertDatabaseHas('whatsapp_mensagens', ['id' => 'm1', 'texto' => 'Qual a disponibilidade?']);
    }

    public function test_reutiliza_cliente_com_telefone_nacional_formatado(): void
    {
        $cliente = Cliente::create(['nome' => 'Cliente existente', 'telefone' => '(18) 99999-9999']);
        $this->enviar()->assertOk();
        $this->assertDatabaseCount('clientes', 1);
        $this->assertDatabaseHas('atendimentos', ['cliente_id' => $cliente->id]);
    }

    public function test_assinatura_invalida_e_outro_destinatario_nao_gravam(): void
    {
        $this->enviar(secret: 'invalido')->assertForbidden();
        $this->enviar(numero: '456')->assertOk();
        $this->assertDatabaseCount('clientes', 0);
        $this->assertDatabaseCount('whatsapp_mensagens', 0);
    }
}
