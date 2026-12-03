# Changelog

Todas as mudanças notáveis deste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [Unreleased]

### Planned

- Link entre cards (buscar por título, no estilo Notas do Mac)
- Pesquisa/filtro dinâmico no quadro (esconder cards que não batem com o texto digitado)

## [0.0.1] - 2026-12-03

### Added

- Quadro Kanban pessoal: boards, colunas e cards
- Colunas padrão ao criar board: Backlog, Doing, Review, Done
- Criar, editar, arquivar e apagar cards
- Drag-and-drop para mover cards entre colunas (SortableJS)
- Activity log de mutações (criação, edição, movimentação, arquivamento e exclusão)
- Autenticação via Laravel Fortify (registro, login, verificação de e-mail, 2FA, passkeys)
- Home autenticada em `/boards`
- Seeder de exemplo (`BoardSeeder`)
- Testes Pest do fluxo de boards e cards

[Unreleased]: https://github.com/rsouzasistemas/backlog/compare/v0.0.1...HEAD
[0.0.1]: https://github.com/rsouzasistemas/backlog/releases/tag/v0.0.1
