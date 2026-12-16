<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class ProfissionalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->firstName(),
            'ativo' => true,
        ];
    }
}
