<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agendamento extends Model
{
    use HasFactory;

    public const STATUS = ['agendado', 'concluido', 'cancelado', 'faltou'];

    protected $fillable = [
        'cliente_id', 'profissional_id', 'servico_id',
        'inicio', 'fim', 'status', 'observacao',
    ];

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fim' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(Profissional::class);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    /**
     * O profissional já tem atendimento que bate com esse intervalo?
     * Cancelado e falta liberam o horário; concluído continua ocupando
     * (foi atendimento de verdade). Encostar no fim do outro pode:
     * um termina 10:00, o próximo começa 10:00.
     */
    public static function temConflito(int $profissionalId, Carbon $inicio, Carbon $fim, ?int $ignorarId = null): bool
    {
        return static::query()
            ->where('profissional_id', $profissionalId)
            ->whereIn('status', ['agendado', 'concluido'])
            ->when($ignorarId, fn ($q) => $q->whereKeyNot($ignorarId))
            ->where('inicio', '<', $fim)
            ->where('fim', '>', $inicio)
            ->exists();
    }

    /**
     * Horários de início livres num dia, para um profissional e serviço.
     * Devolve lista de strings "HH:MM".
     */
    public static function horariosLivres(int $profissionalId, Servico $servico, Carbon $dia): array
    {
        if (in_array($dia->dayOfWeek, config('barbearia.dias_fechados'), true)) {
            return [];
        }

        $abre = $dia->copy()->setTimeFromTimeString(config('barbearia.abre'));
        $fecha = $dia->copy()->setTimeFromTimeString(config('barbearia.fecha'));
        $passo = (int) config('barbearia.passo_minutos');

        $ocupados = static::query()
            ->where('profissional_id', $profissionalId)
            ->whereIn('status', ['agendado', 'concluido'])
            ->whereBetween('inicio', [$dia->copy()->startOfDay(), $dia->copy()->endOfDay()])
            ->get(['inicio', 'fim']);

        $livres = [];
        for ($t = $abre->copy(); $t->copy()->addMinutes($servico->duracao_minutos)->lte($fecha); $t->addMinutes($passo)) {
            $fim = $t->copy()->addMinutes($servico->duracao_minutos);
            if ($t->isPast()) {
                continue;
            }
            $bate = $ocupados->contains(fn ($a) => $a->inicio->lt($fim) && $a->fim->gt($t));
            if (! $bate) {
                $livres[] = $t->format('H:i');
            }
        }

        return $livres;
    }
}
