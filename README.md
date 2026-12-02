# Aprenda Rust & Go

Curso interativo de **Go** e **Rust**, do básico ao avançado, feito em Laravel para quem vem do PHP.

- 15 lições executáveis por linguagem + 5 lições sobre o **Laravel Go** e o **Laravel Rust**
- Cada lição compara com PHP/Laravel, traz um exemplo editável e um exercício com correção automática
- Progresso salvo em SQLite
- Playground livre para cada linguagem

## Versão online

**https://luizbuenosilva.github.io/aprenda-rust-go/**

A versão online é estática (pasta `docs/`, publicada pelo GitHub Pages). O código roda nos playgrounds oficiais ([go.dev/play](https://go.dev/play) e [play.rust-lang.org](https://play.rust-lang.org)) e o progresso fica salvo no navegador.

Para atualizar depois de mudar uma lição:

```bash
php artisan curso:exportar          # gera docs/
node scripts/verificar-online.mjs   # confere tudo nos playgrounds
git add docs && git commit -m "Atualiza site" && git push
```

## Versão local (Laravel)

A versão local compila com o `go` e o `rustc` da sua máquina e salva o progresso em SQLite.

Dê dois cliques em `iniciar.bat`, ou:

```bash
php artisan serve
```

e abra http://127.0.0.1:8000.

## Requisitos

- PHP 8.2+ e Composer
- Go 1.27+ (`go version`)
- Rust 1.99+ com o linker do Visual Studio Build Tools no Windows (`rustc --version`)

Se os compiladores não estiverem no PATH do servidor, defina os caminhos no `.env`:

```bash
GO_BIN='C:\Program Files\Go\bin\go.exe'
RUSTC_BIN='C:\Users\voce\.rustup\toolchains\stable-x86_64-pc-windows-msvc\bin\rustc.exe'
```

## Estrutura

| Caminho | O que tem |
|---|---|
| `resources/curriculum/go/*.php` | lições de Go (texto, exemplo, exercício, solução) |
| `resources/curriculum/rust/*.php` | lições de Rust |
| `app/Support/CodeRunner.php` | compila e executa o código com `go build` / `rustc` |
| `app/Support/Curriculum.php` | carrega e organiza as lições |
| `app/Http/Controllers/CursoController.php` | páginas, execução e verificação |

## Conferindo o conteúdo

```bash
php artisan curso:verificar        # compila todos os exemplos e confere todas as soluções
php artisan curso:verificar rust   # só uma linguagem
php artisan test
```

## Segurança

O app **executa código na sua máquina**. Use só em `127.0.0.1` e não publique na internet.
