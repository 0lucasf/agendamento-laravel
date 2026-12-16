<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained()->cascadeOnDelete();
            // constrained() chutaria "profissionals"; o nome certo é este:
            $table->foreignId('profissional_id')->constrained('profissionais')->restrictOnDelete();
            $table->foreignId('servico_id')->constrained()->restrictOnDelete();
            $table->dateTime('inicio');
            // Guardamos o fim calculado (inicio + duração do serviço na hora
            // de agendar). Se a duração do serviço mudar depois, os
            // agendamentos antigos não mudam junto.
            $table->dateTime('fim');
            // agendado, concluido, cancelado, faltou
            $table->string('status', 20)->default('agendado');
            $table->string('observacao')->nullable();
            $table->timestamps();

            $table->index(['profissional_id', 'inicio']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
    }
};
