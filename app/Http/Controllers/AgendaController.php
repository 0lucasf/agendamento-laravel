<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Profissional;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        $dia = $request->filled('data')
            ? Carbon::createFromFormat('Y-m-d', $request->input('data'))->startOfDay()
            : now()->startOfDay();

        $agendamentos = Agendamento::with(['cliente', 'profissional', 'servico'])
            ->whereBetween('inicio', [$dia, $dia->copy()->endOfDay()])
            ->orderBy('inicio')
            ->get();

        $resumo = [
            'total' => $agendamentos->where('status', '!=', 'cancelado')->count(),
            'concluidos' => $agendamentos->where('status', 'concluido')->count(),
            'previsto' => $agendamentos
                ->whereIn('status', ['agendado', 'concluido'])
                ->sum(fn ($a) => (float) $a->servico->preco),
        ];

        return view('agenda.index', [
            'dia' => $dia,
            'agendamentos' => $agendamentos,
            'profissionais' => Profissional::ativos()->orderBy('nome')->get(),
            'resumo' => $resumo,
            'fechado' => in_array($dia->dayOfWeek, config('barbearia.dias_fechados'), true),
        ]);
    }
}
