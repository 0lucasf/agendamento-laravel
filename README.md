# Agenda da Barbearia

Sistema de agendamento para barbearia pequena, feito em Laravel. É projeto de estudo/portfólio: eu já tinha feito sistemas em PHP puro (estoque, chamados, fiado) e quis aprender Laravel fazendo uma coisa de verdade, não um tutorial copiado.

O problema que ele resolve é o caderno de horários: cliente marca pelo WhatsApp, o barbeiro anota no papel e de vez em quando marca dois no mesmo horário, ou esquece quanto tempo cada serviço leva. Aqui a agenda sabe a duração de cada serviço e simplesmente não deixa marcar por cima de outro atendimento.

## O que dá para fazer

- Ver a agenda do dia, separada por profissional, com resumo de atendimentos e valor previsto
- Marcar agendamento escolhendo profissional, serviço e dia — a tela mostra só os horários livres de verdade
- Cadastrar cliente novo na mesma tela do agendamento, ou escolher um já cadastrado
- Concluir, cancelar (libera o horário na hora) ou marcar falta
- Clientes com busca e histórico de atendimentos
- Serviços com preço e duração, ativar/desativar sem apagar histórico
- Profissionais, ativar/desativar

Regras que o sistema impõe: não marca em horário ocupado do mesmo profissional (considerando a duração do serviço — um Corte + Barba de 60 min bloqueia a hora inteira), não marca no passado, não marca no domingo e não marca terminando depois das 19h. Encostar no fim do atendimento anterior pode: um termina 10:40, o próximo começa 10:40.

## Tecnologias

Laravel 13, PHP 8.3, Blade com CSS próprio (sem build de front), SQLite para rodar local e migrations compatíveis com MySQL. Uso migrations, Eloquent com relacionamentos, Form Request com a validação das regras de horário, rotas nomeadas, seeders e factories. A autenticação é a do próprio Laravel (`Auth::attempt`), com tela de login simples — não usei Breeze porque não precisava de cadastro de usuário nem de Tailwind para uma tela só de dono.

## Como rodar

Precisa de PHP 8.3+ e Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Abre em http://127.0.0.1:8000 — login de teste: `dono@exemplo.com` / `barbearia123`.

O seed cria uma barbearia fictícia: 3 profissionais, 6 serviços (corte, barba, corte + barba...), clientes de exemplo e alguns atendimentos hoje e no próximo dia útil. Rodar o seed de novo não duplica.

Para usar MySQL em vez de SQLite, é trocar no `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=barbearia
DB_USERNAME=root
DB_PASSWORD=sua-senha
```

e rodar `php artisan migrate --seed` de novo. As migrations não usam nada específico de um banco só.

O horário de funcionamento fica em `config/barbearia.php` (abre, fecha, dias fechados).

## Testes

```bash
php artisan test
```

São 20 testes de feature cobrindo as regras principais: conflito de horário, serviço longo bloqueando o horário seguinte, encostar no fim do outro, outro profissional no mesmo horário, passado, domingo, terminar depois do fechamento, cancelar liberando o horário, reabrir sem bater com quem ocupou o horário, profissional/serviço desativado não recebendo agendamento, login e preço com vírgula/ponto (e com três casas sendo recusado).

Além disso testei na mão, com o servidor rodando e requisições HTTP de verdade (login, marcar, tentar marcar por cima, cancelar, reabrir, buscar cliente, CSRF, concorrência), em 10 rodadas de revisão com focos diferentes.

## Limitações

- É um sistema para o dono/barbeiro usar, não tem página pública para o cliente marcar sozinho
- Um único tipo de usuário (quem tem login vê tudo)
- Não manda lembrete por WhatsApp — o telefone do cliente fica cadastrado, mas o aviso ainda é manual
- Horário de funcionamento é igual para todos os profissionais e não tem pausa de almoço nem folga individual
- Testado com SQLite e também com MariaDB (migrations e seed rodaram nos dois); em MySQL 8 propriamente dito não rodei, mas as migrations não usam nada específico de um banco só

## O que aprendi

A maior diferença para o PHP puro foi parar de escrever SQL e validação na mão: Eloquent resolveu os relacionamentos e o Form Request deixou a regra de conflito num lugar só. Também aprendi que guardar o horário de fim do agendamento (em vez de calcular sempre pela duração atual do serviço) evita que mudar a duração de um serviço bagunce a agenda antiga.

---

Lucas Barros de França · Bom Conselho, PE
