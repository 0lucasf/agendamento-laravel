<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ServicoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->randomElement(['Corte', 'Barba', 'Corte + Barba', 'Sobrancelha']),
            'duracao_minutos' => fake()->randomElement([30, 40, 60]),
            'preco' => fake()->randomFloat(2, 15, 60),
            'ativo' => true,
        ];
    }
}
