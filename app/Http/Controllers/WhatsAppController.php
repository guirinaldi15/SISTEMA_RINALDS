<?php

namespace App\Http\Controllers;

use App\Models\Atendimento;
use App\Models\Cliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WhatsAppController extends Controller
{
    public function verificar(Request $request)
    {
        $token = (string) config('whatsapp.token');
        abort_unless($token !== '' && $request->query('hub_mode') === 'subscribe'
            && hash_equals($token, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'), 200)
            ->header('Content-Type', 'text/plain');
    }

    public function receber(Request $request)
    {
        $secret = (string) config('whatsapp.secret');
        $numero = (string) config('whatsapp.numero');
        abort_if($secret === '' || $numero === '', 503);
        $assinatura = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        abort_unless(hash_equals($assinatura, (string) $request->header('X-Hub-Signature-256')), 403);
        $evento = json_decode($request->getContent(), true);
        abort_unless(($evento['object'] ?? null) === 'whatsapp_business_account', 400);

        foreach ($evento['entry'] ?? [] as $entrada) {
            foreach ($entrada['changes'] ?? [] as $alteracao) {
                $valor = $alteracao['value'] ?? [];
                if (($alteracao['field'] ?? null) !== 'messages'
                    || data_get($valor, 'metadata.phone_number_id') !== $numero) {
                    continue;
                }
                $nomes = collect($valor['contacts'] ?? [])->keyBy('wa_id');
                foreach ($valor['messages'] ?? [] as $mensagem) {
                    if (($mensagem['type'] ?? null) !== 'text') {
                        continue;
                    }
                    $telefone = $mensagem['from'] ?? '';
                    abort_unless(is_string($telefone) && preg_match('/^[1-9][0-9]{6,14}$/D', $telefone)
                        && is_string($mensagem['id'] ?? null) && strlen($mensagem['id']) >= 1
                        && strlen($mensagem['id']) <= 191 && is_string(data_get($mensagem, 'text.body')), 400);
                    $nome = data_get($nomes->get($telefone), 'profile.name') ?: $telefone;
                    $this->registrar($telefone, mb_substr($nome, 0, 150), $mensagem);
                }
            }
        }
        return response('OK');
    }

    private function registrar(string $telefone, string $nome, array $mensagem): void
    {
        DB::transaction(function () use ($telefone, $nome, $mensagem) {
            $remetentes = DB::table('whatsapp_remetentes');
            $remetentes->upsert([['telefone' => $telefone]], ['telefone'], ['telefone']);
            $remetente = $remetentes->where('telefone', $telefone)->lockForUpdate()->first();
            if (DB::table('whatsapp_mensagens')->where('id', $mensagem['id'])->exists()) {
                return;
            }
            $clienteId = $remetente->cliente_id;
            if (!$clienteId) {
                $numeros = [$telefone];
                if (str_starts_with($telefone, '55') && in_array(strlen($telefone), [12, 13])) {
                    $numeros[] = substr($telefone, 2);
                }
                $clientes = Cliente::query()->select(['id', 'telefone'])->lazyById()
                    ->filter(fn (Cliente $cliente) => in_array(
                        preg_replace('/[^0-9]/', '', $cliente->telefone), $numeros, true
                    ))
                    ->take(2)->collect();
                // Um telefone ambíguo deve ter atendimento próprio.
                $cliente = $clientes->count() === 1 ? $clientes->first()
                    : Cliente::create(['nome' => $nome, 'telefone' => $telefone]);
                $clienteId = $cliente->id;
                $remetentes->update(['cliente_id' => $clienteId]);
            }
            $atendimento = Atendimento::where('cliente_id', $clienteId)->where('origem', 'WhatsApp')
                ->whereNotIn('status', ['fechado', 'perdido'])->latest('id')->first()
                ?? Atendimento::create(['cliente_id' => $clienteId, 'origem' => 'WhatsApp', 'status' => 'novo']);
            $agora = now();
            DB::table('whatsapp_mensagens')->insert([
                'id' => $mensagem['id'], 'atendimento_id' => $atendimento->id,
                'texto' => $mensagem['text']['body'], 'recebida_em' => $agora,
            ]);
            $atendimento->update(['ultimo_contato' => $agora]);
        }, 3);
    }
}
