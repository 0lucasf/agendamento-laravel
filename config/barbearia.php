<?php

// Horário de funcionamento da barbearia. Domingo fechado.
// Se um dia mudar o horário, é só mexer aqui.
return [
    'abre' => '08:00',
    'fecha' => '19:00',
    // 0 = domingo, 1 = segunda ... 6 = sábado
    'dias_fechados' => [0],
    // Intervalo entre os horários oferecidos na tela de agendamento
    'passo_minutos' => 30,
];
