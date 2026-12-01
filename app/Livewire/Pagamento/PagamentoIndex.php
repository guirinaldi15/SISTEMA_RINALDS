<?php

namespace App\Livewire\Pagamento;

use Livewire\Component;
use App\Models\Pagamento;
use App\Models\Reserva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PagamentoIndex extends Component
{
    public $search = '';
    public $status = '';

public function marcarComoPago($id)
{
    try {
        $reservaId = Pagamento::findOrFail($id)->reserva_id;

        DB::transaction(function () use ($id, $reservaId) {

            $reserva = Reserva::query()
                ->whereKey($reservaId)
                ->lockForUpdate()
                ->firstOrFail();

            $pagamento = Pagamento::query()
                ->whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $pagamento->reserva_id !== (int) $reserva->id) {
                throw ValidationException::withMessages([
                    'pagamento' => 'A reserva do pagamento mudou. Atualize a lista e tente novamente.',
                ]);
            }

            if ($pagamento->status !== 'pendente' ||
                DB::table('estornos')->where('pagamento_id', $pagamento->id)->exists()) {
                throw ValidationException::withMessages([
                    'pagamento' => 'Somente pagamentos pendentes e sem estorno podem ser recebidos.',
                ]);
            }

            if ($reserva->status === 'cancelada') {
                throw ValidationException::withMessages([
                    'pagamento' => 'Esta reserva está cancelada.',
                ]);
            }

            $recebido = Pagamento::query()
                ->where('reserva_id', $reserva->id)
                ->where('status', 'pago')
                ->sum('valor');

            $totalCentavos = (int) round((float) $reserva->valor_total * 100);
            $recebidoCentavos = (int) round((float) $recebido * 100);
            $pagamentoCentavos = (int) round((float) $pagamento->valor * 100);

            if ($pagamentoCentavos > $totalCentavos - $recebidoCentavos) {
                throw ValidationException::withMessages([
                    'pagamento' => 'O pagamento ultrapassa o saldo disponível da reserva.',
                ]);
            }

            $pagamento->update([
                'status' => 'pago',
                'data_pagamento' => today(),
            ]);
        }, 3);
    } catch (ValidationException $exception) {
        session()->flash('error', $exception->errors()['pagamento'][0]);

        return;
    }

    session()->flash('success', 'Pagamento marcado como pago!');
}

    public function render()
    {
        $pagamentos =
            Pagamento::query()

            ->with([
                'reserva.cliente'
            ])

            ->when(
                $this->search,
                function ($query) {

                    $query->where(
                        'descricao',
                        'like',
                        '%' . $this->search . '%'
                    )

                    ->orWhereHas(
                        'reserva.cliente',
                        function ($q) {

                            $q->where(
                                'nome',
                                'like',
                                '%' . $this->search . '%'
                            );

                        }
                    );

                }
            )

            ->when(
                $this->status,
                function ($query) {

                    if (
                        $this->status === 'atrasado'
                    ) {

                        $query
                            ->where(
                                'status',
                                'pendente'
                            )
                            ->whereDate(
                                'data_vencimento',
                                '<',
                                today()
                            );

                    } else {

                        $query->where(
                            'status',
                            $this->status
                        );

                    }

                }
            )

            ->orderBy('data_vencimento')
            ->get();


        $totalRecebido =
            Pagamento::where(
                'status',
                'pago'
            )
            ->sum('valor');


        $totalPendente =
            Pagamento::where(
                'status',
                'pendente'
            )
            ->sum('valor');


        $totalAtrasado =
            Pagamento::where(
                'status',
                'pendente'
            )
            ->whereDate(
                'data_vencimento',
                '<',
                today()
            )
            ->sum('valor');


        return view(
            'livewire.pagamento.pagamento-index',
            compact(
                'pagamentos',
                'totalRecebido',
                'totalPendente',
                'totalAtrasado'
            )
        );
    }
}