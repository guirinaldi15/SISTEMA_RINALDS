<?php

namespace App\Http\Controllers;

use App\Models\Pagamento;
use App\Models\Reserva;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EstornoController extends Controller
{
    public function __invoke(Request $request, Pagamento $pagamento): RedirectResponse
    {
        $dados = $request->validate([
            'motivo' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        DB::transaction(function () use ($pagamento, $request, $dados) {
            Reserva::query()
                ->whereKey($pagamento->reserva_id)
                ->lockForUpdate()
                ->firstOrFail();

            $atual = Pagamento::query()
                ->whereKey($pagamento->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($atual->reserva_id != $pagamento->reserva_id) {
                throw ValidationException::withMessages([
                    'motivo' => 'A reserva deste pagamento mudou. Reabra o pagamento.',
                ]);
            }

            if ($atual->status !== 'pago') {
                throw ValidationException::withMessages([
                    'motivo' => 'Somente um pagamento recebido pode ser estornado.',
                ]);
            }

            DB::table('estornos')->insert([
                'pagamento_id' => $atual->id,
                'usuario_id' => $request->user()->id,
                'valor' => $atual->valor,
                'motivo' => $dados['motivo'],
                'registrado_em' => now(),
            ]);

            $atual->update(['status' => 'cancelado']);
        }, 3);

        return redirect()
            ->route('pagamentos.edit', $pagamento->id)
            ->with('success', 'Estorno integral registrado.');
    }
}