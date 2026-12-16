<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Profissional;
use App\Models\Servico;
use Illuminate\Database\Eloquent\Factories\Factory;

class AgendamentoFactory extends Factory
{
    public function definition(): array
    {
        $inicio = now()->addDay()->setTime(10, 0);

        return [
            'cliente_id' => Cliente::factory(),
            'profissional_id' => Profissional::factory(),
            'servico_id' => Servico::factory(),
            'inicio' => $inicio,
            'fim' => $inicio->copy()->addMinutes(40),
            'status' => 'agendado',
        ];
    }
}
