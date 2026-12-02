<?php

$aviso = "\n\n> **Beta.** O Laravel Go ainda está antes da versão 1.0 e as APIs podem mudar. Os trechos aqui vêm da documentação oficial de dezembro de 2026; confira sempre o link da doc no fim da lição.";

return [
    [
        'slug' => 'laravel-go-instalacao',
        'level' => 'laravel',
        'title' => 'Laravel Go: instalação e estrutura',
        'summary' => 'Criando o primeiro projeto e entendendo as pastas.',
        'runnable' => false,
        'docs' => 'https://laravel.com/go/docs/installation',
        'content' => <<<'MD'
O **Laravel Go** é um framework full-stack escrito em Go, construído sobre o `net/http` que você viu na lição anterior. Ele traz rotas, models tipados, filas, workflows, autenticação e Inertia, com a cara do Laravel que você já conhece. Cada requisição roda na sua própria goroutine.

### Requisitos

- **Go 1.27 ou mais novo** (este app já instalou o 1.27)
- Node.js LTS e Git
- A **nova** Laravel CLI. O comando `laravel --version` deve começar com `Laravel CLI`. O instalador antigo via Composer mostra `Laravel Installer`.

### Instalando a CLI no Windows (PowerShell)

```powershell
powershell -ExecutionPolicy Bypass -c "irm https://laravel.com/install.ps1 | iex"
```

### Criando o projeto

```bash
laravel new example-app --go
cd example-app
laravel migrate
laravel dev
```

`laravel dev` sobe o app, um worker de fila e o Vite. Abra `http://127.0.0.1:8000`.

O banco padrão é PostgreSQL (`DATABASE_URL` no `.env`). Para usar SQLite, troque `postgres.Driver` por `sqlite.Driver` em `bootstrap/app.go` e rode `go mod tidy`.

### Onde fica cada coisa

| Laravel PHP | Laravel Go |
|---|---|
| `routes/web.php` | `routes/web.go` |
| `routes/api.php` | `routes/api.go` |
| `app/Http/Controllers` | `handlers/` |
| `app/Models` | `models/` |
| `app/Jobs` | `jobs/` |
| `bootstrap/app.php` | `bootstrap/app.go` |
| `resources/views` | `resources/views` |

O módulo Go do projeto se chama sempre `app`.

### Produção

```bash
npm run build
go build -o app .
./app
```

Um **único binário**. A rota `/up` responde o health check.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-go-rotas',
        'level' => 'laravel',
        'title' => 'Laravel Go: rotas e handlers',
        'summary' => 'De Route::get para route.Get.',
        'runnable' => false,
        'docs' => 'https://laravel.com/go/docs/routing',
        'content' => <<<'MD'
Uma rota liga um **método + caminho** a um **handler**. Handlers são funções nomeadas dentro do pacote `handlers/`, o papel dos controllers.

### Laravel PHP

```php
Route::get('/users/{user}', [UserController::class, 'show']);
Route::post('/users', [UserController::class, 'store']);
```

### Laravel Go

```go
route.Get("/users/{user}", users.Show)
route.Post("/users", users.Store)
```

Essas linhas ficam numa função `Web` em `routes/web.go`, que recebe um `*routing.Router`. O `bootstrap/app.go` registra `Web`, `API` e `Health`.

### Lendo parâmetros

No handler, `r.PathValue("user")` devolve o texto do parâmetro, igual ao `net/http` puro que você usou na lição **HTTP com net/http**. Para inteiros existe `r.PathInt`.

### O que vem depois

Grupos de rotas, rotas nomeadas, resource routes e restrições `Where` funcionam como no Laravel PHP. Para listar tudo: `laravel route:list`.

### Exercício sugerido

Crie um projeto com `laravel new blog --go`, adicione `route.Get("/ola/{nome}", ...)` e devolva a mesma saudação do exercício de `net/http`.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-go-models',
        'level' => 'laravel',
        'title' => 'Laravel Go: models e queries',
        'summary' => 'Structs como models e o query builder genérico.',
        'runnable' => false,
        'docs' => 'https://laravel.com/go/docs/models',
        'content' => <<<'MD'
Um model é um **struct Go comum** em `models/`. Cada campo vira uma coluna. Aqui aparece tudo o que você estudou: structs, ponteiros e generics.

### Regras principais

- Nome da tabela e das colunas vêm do nome do struct e dos campos. Para mudar: método `TableName()` e tags `db`.
- Colunas que aceitam `NULL` usam **ponteiro**: `Body *string`. É o `?string` do PHP (lição **Ponteiros**).
- Colunas com valor padrão no banco levam a tag `db:",default"`, para o `Create` não enviar o zero value e deixar o banco preencher.
- Relacionamentos (como `belongs_to`) são campos do struct que não viram coluna.

### Consultando

Comparando com o Eloquent:

```php
$posts = Post::where('votes', '>', 100)->get();
```

```go
posts, err := model.Query[models.Post]().
    Where("votes", ">", 100).
    Get(r)
```

Repare:

- `model.Query[models.Post]()` usa **generics** (lição **Generics**): o resultado já é tipado.
- O `Get` recebe a requisição `r`, que leva o `context` (cancelamento e prazo).
- Em vez de exceção, volta `err` (lição **Tratamento de erros**).

### Migrações

`laravel migrate` roda as migrações, como `php artisan migrate`.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-go-validacao',
        'level' => 'laravel',
        'title' => 'Laravel Go: validação',
        'summary' => 'Form requests com structs e regras tipadas.',
        'runnable' => false,
        'docs' => 'https://laravel.com/go/docs/validation',
        'content' => <<<'MD'
A entrada é um **struct com tags `json`** e um método `Rules`, montado com `validation.For` e `rule.Field`. É o equivalente a um Form Request.

### Laravel PHP

```php
$request->validate([
    'title' => ['required', 'max:255', 'unique:posts'],
]);
```

### Laravel Go

Dentro de `Rules`:

```go
rule.Field(&f.Title, rule.Required, rule.Max(255), model.Unique[models.Post]()),
```

E no handler:

```go
form, err := r.Validate[StorePost]()
```

Quando falha, os erros vão para `web.Fail`. Requisições do navegador voltam para o formulário; requisições de API recebem **422** em JSON, como no Laravel PHP.

### Outros recursos

- `validation.Sometimes[T]`: campos que um PATCH pode omitir.
- Tags `transform`: normalizam o texto antes das regras.
- `rule.Bail`: para no primeiro erro do campo.
- `Authorize` e `Rules(r)`: autorização e regras que dependem da requisição.

Repare em `&f.Title`: a regra recebe um **ponteiro** para o campo. É assim que ela sabe qual campo validar e consegue preenchê-lo.
MD.$aviso,
    ],

    [
        'slug' => 'laravel-go-filas',
        'level' => 'laravel',
        'title' => 'Laravel Go: filas e jobs',
        'summary' => 'Jobs como structs com Handle(ctx).',
        'runnable' => false,
        'docs' => 'https://laravel.com/go/docs/queues',
        'content' => <<<'MD'
Filas tiram o trabalho lento da requisição: o usuário recebe a resposta na hora e um **worker** processa o job depois.

### Criando um job

```bash
laravel make:job ProcessPodcast
```

Um job é um **struct** com o método `Handle(ctx context.Context) error`. Aqui entram `context` (lição **Mutex, context e worker pool**) e erros como valor.

### Despachando

```php
ProcessPodcast::dispatch($podcast);
```

```go
queue.Dispatch(r, jobs.ProcessPodcast{PodcastID: podcast.ID})
```

### Rodando o worker

```bash
laravel queue:work --queue=high,default
```

Em desenvolvimento, `laravel dev` já sobe um worker.

### Conexões e filas

- **Conexão** é o backend: `database`, `redis`, `sqs`, `cloud`, `sync`, `discard` (`QUEUE_CONNECTION` no `.env`).
- **Fila** é uma lista com nome dentro da conexão, como `high` ou `default`.
- Campos com a tag `queue:"model"` guardam só o ID do model e o recarregam antes do `Handle`, como o `SerializesModels`.

Chains, batches, middleware de job e jobs com falha também existem. Veja a doc.

### Conclusão da trilha Go

Você saiu do `fmt.Println` e chegou a goroutines, `net/http` e às peças do Laravel Go. Próximo passo: crie um projeto real com `laravel new --go` e reescreva nele um CRUD que você já tem em PHP.
MD.$aviso,
    ],
];
