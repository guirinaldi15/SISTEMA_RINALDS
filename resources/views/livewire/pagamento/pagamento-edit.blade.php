<div class="container-fluid py-4 px-4">

    <div class="mb-4">

        <a
            href="{{ route('pagamentos.index') }}"
            class="text-decoration-none"
        >
            ← Voltar
        </a>

        <h2 class="fw-bold mt-3">
            Editar Pagamento
        </h2>

    </div>


    <div class="card border-0 shadow-sm">

        <div class="card-body p-4">

            <form wire:submit="atualizar">

                <div class="row g-3">


                    <div class="col-md-12">

                        <label class="form-label fw-semibold">
                            Reserva
                        </label>

                        <select
                            wire:model="reserva_id"
                            class="form-select"
                        >

                            @foreach(
                                $reservas
                                as $reserva
                            )

                                <option
                                    value="{{ $reserva->id }}"
                                >

                                    {{ $reserva
                                        ->cliente
                                        ->nome }}

                                    -

                                    {{ $reserva
                                        ->tipo_evento }}

                                    -

                                    {{ $reserva
                                        ->data_evento
                                        ->format('d/m/Y') }}

                                </option>

                            @endforeach

                        </select>

                    </div>


                    <div class="col-md-8">

                        <label class="form-label fw-semibold">
                            Descrição
                        </label>

                        <input
                            type="text"
                            wire:model="descricao"
                            class="form-control"
                        >

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Valor
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                R$
                            </span>

                            <input
                                type="number"
                                step="0.01"
                                wire:model="valor"
                                class="form-control"
                            >

                        </div>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Vencimento
                        </label>

                        <input
                            type="date"
                            wire:model="data_vencimento"
                            class="form-control"
                        >

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Status
                        </label>

                        <select
                            wire:model.live="status"
                            class="form-select"
                        >

                            <option value="pendente">
                                Pendente
                            </option>

                            <option value="pago">
                                Pago
                            </option>

                            <option value="cancelado">
                                Cancelado
                            </option>

                        </select>

                    </div>


                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Forma
                        </label>

                        <select
                            wire:model="forma_pagamento"
                            class="form-select"
                        >

                            <option value="">
                                Não informada
                            </option>

                            <option value="pix">
                                PIX
                            </option>

                            <option value="dinheiro">
                                Dinheiro
                            </option>

                            <option value="cartao_credito">
                                Cartão de crédito
                            </option>

                            <option value="cartao_debito">
                                Cartão de débito
                            </option>

                            <option value="transferencia">
                                Transferência
                            </option>

                            <option value="boleto">
                                Boleto
                            </option>

                            <option value="outro">
                                Outro
                            </option>

                        </select>

                    </div>


                    @if($status === 'pago')

                        <div class="col-md-6">

                            <label class="form-label fw-semibold">
                                Data do pagamento
                            </label>

                            <input
                                type="date"
                                wire:model="data_pagamento"
                                class="form-control"
                            >

                        </div>

                    @endif


                    <div class="col-12">

                        <label class="form-label fw-semibold">
                            Observações
                        </label>

                        <textarea
                            wire:model="observacoes"
                            class="form-control"
                            rows="4"
                        ></textarea>

                    </div>

                </div>


                <div
                    class="d-flex justify-content-end gap-2 mt-4"
                >

                    <a
                        href="{{ route('pagamentos.index') }}"
                        class="btn btn-light"
                    >
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="btn btn-success"
                    >
                        Salvar Alterações
                    </button>

                </div>

            </form>
@php
    $estornoRegistrado = \Illuminate\Support\Facades\DB::table('estornos')
        ->join('users', 'users.id', '=', 'estornos.usuario_id')
        ->where('estornos.pagamento_id', $pagamento->id)
        ->select('estornos.*', 'users.name as responsavel')
        ->first();
@endphp

@if ($estornoRegistrado)
    <section aria-label="Histórico do estorno">
        <h2>Estorno registrado</h2>
        <p>Valor devolvido: R$ {{ number_format($estornoRegistrado->valor, 2, ',', '.') }}</p>
        <p>Responsável: {{ $estornoRegistrado->responsavel }}</p>
        <p>Registrado em: {{ \Illuminate\Support\Carbon::parse($estornoRegistrado->registrado_em)->format('d/m/Y H:i') }}</p>
        <p>Motivo: {{ $estornoRegistrado->motivo }}</p>
    </section>
@elseif ($pagamento->status === 'pago')
    <form method="POST" action="{{ route('pagamentos.estorno', $pagamento->id) }}">
        @csrf
        <h2>Registrar estorno integral</h2>
        <p>Confirme após devolver R$ {{ number_format($pagamento->valor, 2, ',', '.') }} ao cliente.</p>

        <label for="motivo-estorno">Motivo da devolução</label>
        <textarea id="motivo-estorno" name="motivo" required
                  minlength="5" maxlength="500">{{ old('motivo') }}</textarea>
        @error('motivo')
            <p role="alert">{{ $message }}</p>
        @enderror

        <button type="submit">Confirmar devolução integral</button>
    </form>
@endif

        </div>

    </div>

</div>