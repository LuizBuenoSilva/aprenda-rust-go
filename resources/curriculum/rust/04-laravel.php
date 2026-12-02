<?php

$aviso = "\n\n> **Beta.** O Laravel Rust ainda está antes da versão 1.0 e as APIs podem mudar. Os trechos aqui vêm da documentação oficial de dezembro de 2026; confira sempre o link da doc no fim da lição.";

return [
    [
        'slug' => 'laravel-rust-instalacao',
        'level' => 'laravel',
        'title' => 'Laravel Rust: instalação e estrutura',
        'summary' => 'Criando o projeto e entendendo as pastas.',
        'runnable' => false,
        'docs' => 'https://laravel.com/rust/docs/installation',
        'content' => <<<'MD'
O **Laravel Rust** é um framework full-stack escrito em Rust, construído sobre **Axum e Tokio** (lição **Async e HTTP**). Ele é totalmente assíncrono e traz models tipados, filas, workflows, autenticação e Inertia.

### Requisitos

- **Rust 1.99 ou mais novo** (sua máquina já tem o 1.100). Para atualizar: `rustup update`.
- Node.js LTS e Git
- A **nova** Laravel CLI. `laravel --version` deve começar com `Laravel CLI`; o instalador antigo via Composer mostra `Laravel Installer`.

### Instalando a CLI no Windows (PowerShell)

```powershell
powershell -ExecutionPolicy Bypass -c "irm https://laravel.com/install.ps1 | iex"
```

### Criando o projeto

```bash
laravel new example-app --rust
cd example-app
laravel migrate
laravel dev
```

Abra `http://127.0.0.1:8000`.

### Banco de dados

O padrão é PostgreSQL. Para SQLite, no `.env`:

```bash
DB_CONNECTION=sqlite
DATABASE_URL=sqlite://storage/app/database.sqlite?mode=rwc
```

E no `Cargo.toml` troque a feature `database-postgres` por `database-sqlite`.

### Onde fica cada coisa

| Laravel PHP | Laravel Rust |
|---|---|
| `bootstrap/app.php` | `src/app.rs` |
| `routes/web.php` | `src/routes/web.rs` |
| `app/Http/Controllers` | `src/http/handlers/` |
| `app/Http/Middleware` | `src/http/middleware` |
| `app/Models` | `src/models/` |
| `app/Jobs` | `src/jobs/` |
| `config/` | `src/config/` |
| `database/migrations` | `database/migrations/` |

A biblioteca do projeto se chama `app`, então os imports começam com `app::` (lição **Módulos, Cargo e testes**).

### Produção

```bash
npm run build
cargo run --release
```

A rota `/up` (definida com `.health("/up")` em `src/app.rs`) responde o health check.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-rust-rotas',
        'level' => 'laravel',
        'title' => 'Laravel Rust: rotas e handlers',
        'summary' => 'Handlers async e extractors tipados.',
        'runnable' => false,
        'docs' => 'https://laravel.com/rust/docs/routing',
        'content' => <<<'MD'
As rotas ficam em funções que recebem um `Router`, ligadas em `src/app.rs`. Handlers são **`async fn`** em `src/http/handlers`.

### Laravel PHP x Laravel Rust

```php
Route::get('/greeting', fn () => 'Hello World');
Route::get('/users/{user}', [UserController::class, 'show']);
```

```rust
route.get("/greeting", async || "Hello World");
route.get("/users/{user}", users::show);
```

Repare na **closure async** (`async || ...`) e no caminho de módulo `users::show`.

### Extractors: parâmetros tipados

Os argumentos do handler dizem o que ele precisa: parâmetros da rota, models, a requisição. Para um parâmetro numérico:

```rust
Params(id): Params<u64>
```

Isso é **desestruturação** de uma tupla-struct (lição **Enums e pattern matching**). Se o texto da URL não vira `u64`, a resposta é **404** antes de o handler rodar. Nada de `(int) $id` nem de validar à mão: o tipo é a validação.

### O que mais tem

Grupos de rotas, `resource!` (resource routes), middleware, redirects e CORS.

### Exercício sugerido

Num projeto `laravel new blog --rust`, crie `route.get("/ola/{nome}", ...)` respondendo a mesma saudação do exercício da lição **Async e HTTP**.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-rust-models',
        'level' => 'laravel',
        'title' => 'Laravel Rust: models e queries',
        'summary' => '#[model], Option para NULL e colunas checadas na compilação.',
        'runnable' => false,
        'docs' => 'https://laravel.com/rust/docs/models',
        'content' => <<<'MD'
Um model é um struct com o atributo `#[model]` em `src/models/`. A macro **gera** os métodos de query, find, create, update e delete. É como o Eloquent, mas com os tipos checados pelo compilador.

### Como os campos viram colunas

- IDs são `i64`.
- Colunas que aceitam `NULL` usam **`Option<T>`** (lição **Enums e pattern matching**). Por exemplo, `Option<String>`.
- Colunas com valor padrão no banco levam `#[default]`.
- Relacionamentos: `#[belongs_to] pub user: BelongsTo<User>`.

### Consultando

```php
Post::where('votes', '>', 100)->whereNotNull('published_at')->get();
```

```rust
Post::query().filter(Post::votes.gt(100) & Post::published_at.is_not_null())
```

A grande diferença: `Post::votes` é uma **constante tipada da coluna**. Comparar `votes` com um texto, ou errar o nome da coluna, **não compila**. No Eloquent, esse erro só aparece em execução.

Também dá para ordenar: `.order_by(Post::published_at.desc())`.

### Escrevendo

As macros `create!` e `update!` gravam alterações. Um handler que recebe um model como argumento já recebe o registro carregado (**route model binding**).
MD.$aviso,
    ],

    [
        'slug' => 'laravel-rust-validacao',
        'level' => 'laravel',
        'title' => 'Laravel Rust: validação',
        'summary' => 'Structs de entrada com #[validate] e o extractor Valid.',
        'runnable' => false,
        'docs' => 'https://laravel.com/rust/docs/validation',
        'content' => <<<'MD'
Um struct marcado com `#[laravel::input(fills = Post)]` guarda os campos do formulário. As regras de cada campo ficam em `#[validate(...)]`:

```php
$request->validate(['title' => ['required', 'max:255', 'unique:posts,title']]);
```

```rust
#[validate(required, max_length(255), unique(Post::title))]
```

Repare em `unique(Post::title)`: a coluna é a constante tipada da lição anterior, e não um texto.

### No handler

```rust
pub async fn store(Valid(form): Valid<StorePost>) -> laravel::Result<Redirect> {
```

- `Valid<StorePost>` é um **extractor**: o handler **só roda se a validação passar**.
- O retorno é um `Result` (lição **Tratamento de erros**), então dentro dá para usar `?`.
- Com `fills = Post`, `..form` copia os campos validados para o registro novo (*struct update syntax*).

Quando a validação falha, o navegador volta ao formulário com os erros e requisições JSON recebem **422**, como no Laravel PHP.

### Outros recursos

- `Sometimes<T>`: campos que podem não vir (PATCH).
- `ValidatesRequest`: autorização e regras que dependem da requisição.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-rust-filas',
        'level' => 'laravel',
        'title' => 'Laravel Rust: filas e jobs',
        'summary' => '#[derive(Queueable)], #[job] e dispatch().await.',
        'runnable' => false,
        'docs' => 'https://laravel.com/rust/docs/queues',
        'content' => <<<'MD'
Um job é um **struct** que deriva `Queueable` com um bloco `#[job]` que tem um método `async fn handle(self) -> laravel::Result<()>`. Fica em `src/jobs/` e é **descoberto automaticamente**, sem precisar registrar.

Repare em `handle(self)`: o job **consome a si mesmo** ao rodar (lição **Structs e impl**: `self` move o valor).

### Despachando

```php
ProcessPodcast::dispatch($podcast);
```

```rust
ProcessPodcast { podcast }.dispatch().await?;
```

- `{ podcast }` é a forma curta de `{ podcast: podcast }`.
- `.await` porque enviar para a fila é I/O.
- `?` propaga o erro se a fila estiver fora do ar.

`on_queue` e `delay` mudam a fila e o horário de execução. Tentativas: `#[job(tries = 3)]`.

### Infraestrutura

- A tabela de jobs vem de uma migração com `laravel::queue::tables!();`.
- Redis e SQS precisam das features correspondentes no `Cargo.toml`.
- O worker: `laravel queue:work`.

### Conclusão da trilha Rust

Você passou por ownership, traits, concorrência e async, e viu como cada conceito aparece no Laravel Rust. Próximo passo: crie um projeto com `laravel new --rust`, rode `laravel dev` e reescreva nele um CRUD que você já tem em PHP. Os erros do compilador vão te guiar.
MD.$aviso,
    ],
];
