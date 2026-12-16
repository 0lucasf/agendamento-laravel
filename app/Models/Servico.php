<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Servico extends Model
{
    use HasFactory;

    protected $table = 'servicos';

    protected $fillable = ['nome', 'duracao_minutos', 'preco', 'ativo'];

    protected function casts(): array
    {
        return [
            'preco' => 'decimal:2',
            'ativo' => 'boolean',
        ];
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }

    public function scopeAtivos($query)
    {
        return $query->where('ativo', true);
    }

    public function precoFormatado(): string
    {
        return 'R$ ' . number_format((float) $this->preco, 2, ',', '.');
    }
}
