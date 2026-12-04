# Changelog

Todas as mudanças notáveis deste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [Unreleased]

### Planned

- Link entre cards (buscar por título, no estilo Notas do Mac)
- Pesquisa/filtro dinâmico no quadro (esconder cards que não batem com o texto digitado)

## [0.0.4] - 2026-12-04

### Added

- Menu ⋮ na seleção de boards (editar)
- Drawer para alterar nome e descrição do board
- Testes de atualização de board (próprio e de outro usuário)

### Fixed

- Padding interno dos drawers (Sheet) em board, card e coluna

## [0.0.3] - 2026-12-03

### Fixed

- Altura das colunas agora acompanha o conteúdo (não ficam esticadas quando vazias)
- Scroll interno na lista de cards ao atingir a altura máxima do quadro

## [0.0.2] - 2026-12-03

### Added

- Menu ⋮ nas colunas (editar / excluir)
- Drawer para renomear coluna
- Soft delete de colunas
- Ao excluir coluna com cards, escolher coluna destino (padrão: primeira coluna ativa)
- SweetAlert2 nas confirmações (coluna e card)
- Tema claro/escuro aplicado aos modais do SweetAlert2

### Changed

- Confirmações nativas do browser (`confirm`) substituídas pelo SweetAlert2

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

[Unreleased]: https://github.com/rsouzasistemas/backlog/compare/v0.0.4...HEAD
[0.0.4]: https://github.com/rsouzasistemas/backlog/releases/tag/v0.0.4
[0.0.3]: https://github.com/rsouzasistemas/backlog/releases/tag/v0.0.3
[0.0.2]: https://github.com/rsouzasistemas/backlog/releases/tag/v0.0.2
[0.0.1]: https://github.com/rsouzasistemas/backlog/releases/tag/v0.0.1
