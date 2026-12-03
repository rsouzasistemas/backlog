# Backlog

Sistema de backlog no estilo Kanban (board → colunas → cards), pensado para uso pessoal agora e para o time depois.

Nasceu para cobrir dores simples que o Trello free não resolve bem — em especial **ligar um card a outro** e **filtrar o quadro enquanto você digita**. Esses recursos ficam para a próxima fatia; a **0.0.1** entrega o quadro funcionando, com histórico de atividades.

## Stack

- **Backend:** Laravel 13, Fortify
- **Frontend:** Inertia.js + Vue 3 + TypeScript + Tailwind CSS + shadcn-vue
- **Kanban:** SortableJS (drag-and-drop)
- **Testes:** Pest

## O que já existe (0.0.1)

- CRUD de boards, colunas e cards
- Mover cards entre colunas
- Arquivar e apagar cards
- Activity log (quem fez o quê e quando)
- Conta autenticada: logou, usa (sem papéis/permissões ainda; cada usuário vê só os próprios boards)

## Roadmap próximo

1. Link card ↔ card (busca por título)
2. Pesquisa dinâmica no quadro
3. Depois: membership/time, labels, comentários, checklist, views extras

Versionamento: [Semantic Versioning](https://semver.org/lang/pt-BR/) · histórico em [CHANGELOG.md](CHANGELOG.md)

## Requisitos

- PHP 8.3+
- Composer
- Node.js 22+
- Banco (MySQL/PostgreSQL/SQLite conforme `.env`)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build   # ou npm run dev
php artisan serve
```

Com [Laravel Herd](https://herd.laravel.com/), o site sobe em `https://backlog.test` após o migrate.

### Dados de exemplo

```bash
php artisan db:seed
```

Cria o usuário `test@example.com` / `password` e um board de exemplo.

## Desenvolvimento

```bash
npm run dev
php artisan test
vendor/bin/pint
```

## Licença

Projeto privado / uso interno.
