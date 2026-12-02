<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Atendimento extends Model
{
    protected $fillable = [
        'cliente_id',
        'origem',
        'tipo_evento',
        'data_evento',
        'status',
        'ultimo_contato',
        'observacoes',
        'motivo_perda',
    ];

    protected $casts = [
        'encerrado_em' => 'datetime',
        'mensagens_expiram_em' => 'datetime',
        'data_evento' => 'date',
        'ultimo_contato' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $atendimento) {
            if (!$atendimento->isDirty('status')) {
                return;
            }
            if (!in_array($atendimento->status, ['fechado', 'perdido'], true)) {
                $atendimento->encerrado_em = null;
                $atendimento->mensagens_expiram_em = null;
            } elseif (!$atendimento->encerrado_em) {
                $atendimento->encerrado_em = now();
                $atendimento->mensagens_expiram_em = $atendimento->encerrado_em->copy()->addMonthsNoOverflow(10);
            }
        });
    }


    public function cliente()
    {
        return $this->belongsTo(
            Cliente::class
        );
    }

    public function lembretes()
    {
        return $this->hasMany(
            Lembrete::class
        );
    }

    public function reserva()
    {
        return $this->hasOne(
            Reserva::class
        );
    }

    public function orcamentos()
    {
        return $this->hasMany(
            Orcamento::class
        );
    }
}