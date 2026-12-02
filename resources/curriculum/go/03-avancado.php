<?php

return [
    [
        'slug' => 'goroutines-e-channels',
        'level' => 'avancado',
        'title' => 'Goroutines e channels',
        'summary' => 'Concorrência de verdade com go, WaitGroup, channels e select.',
        'content' => <<<'MD'
No PHP, cada requisição roda isolada e trabalho paralelo vai para uma **fila** (`dispatch(new Job)`). Em Go a concorrência está na linguagem.

### Goroutine

`go funcao()` roda a função **em paralelo**, numa "thread leve" que custa poucos KB. Dá para ter centenas de milhares. Cada requisição HTTP no Laravel Go roda na sua própria goroutine.

### Esperando terminar: sync.WaitGroup

```go
var wg sync.WaitGroup
for i := range 3 {
    wg.Go(func() { trabalhar(i) }) // Go 1.25+: Add + Done automáticos
}
wg.Wait()
```

### Channels: comunicação entre goroutines

> "Não comunique compartilhando memória; compartilhe memória comunicando."

```go
ch := make(chan int)      // sem buffer: envio espera alguém receber
ch := make(chan int, 10)  // com buffer de 10
ch <- 42                  // envia
v := <-ch                 // recebe
close(ch)                 // avisa que acabou; range para de ler
```

### select

Espera vários channels ao mesmo tempo: o primeiro que ficar pronto vence. Com `time.After` vira um timeout.

> A ordem de execução das goroutines **não é garantida**. Se a saída precisa de ordem, organize os resultados (por índice ou ordenando).
MD,
        'code' => <<<'GO'
package main

import (
	"fmt"
	"sync"
	"time"
)

func quadrado(n int) int {
	time.Sleep(10 * time.Millisecond) // simula trabalho lento
	return n * n
}

func main() {
	// 1) WaitGroup + resultados por índice (ordem garantida)
	nums := []int{1, 2, 3, 4, 5}
	res := make([]int, len(nums))
	var wg sync.WaitGroup
	inicio := time.Now()
	for i, n := range nums {
		wg.Go(func() { res[i] = quadrado(n) })
	}
	wg.Wait()
	fmt.Println("quadrados:", res)
	fmt.Println("rodou em paralelo?", time.Since(inicio) < 40*time.Millisecond)

	// 2) Produtor e consumidor com channel
	ch := make(chan string, 3)
	go func() {
		for _, msg := range []string{"pedido criado", "pago", "enviado"} {
			ch <- msg
		}
		close(ch)
	}()
	for msg := range ch {
		fmt.Println("evento:", msg)
	}

	// 3) select com timeout
	lento := make(chan string)
	go func() {
		time.Sleep(200 * time.Millisecond)
		lento <- "resposta"
	}()
	select {
	case r := <-lento:
		fmt.Println(r)
	case <-time.After(50 * time.Millisecond):
		fmt.Println("timeout! desisti de esperar")
	}
}
GO,
        'exercise' => [
            'prompt' => 'Divida os números de 1 a 100 em 4 partes. Cada parte deve ser somada em uma **goroutine** que envia o resultado por um channel. O `main` soma os 4 resultados.',
            'expected' => 'Total: 5050',
            'starter' => <<<'GO'
package main

import "fmt"

func somar(nums []int, ch chan<- int) {
	// TODO: some e envie para ch
}

func main() {
	nums := make([]int, 100)
	for i := range nums {
		nums[i] = i + 1
	}

	ch := make(chan int)
	// TODO: dispare 4 goroutines, cada uma com 25 números
	// TODO: receba 4 valores do channel e some

	total := 0
	fmt.Println("Total:", total)
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

func somar(nums []int, ch chan<- int) {
	t := 0
	for _, n := range nums {
		t += n
	}
	ch <- t
}

func main() {
	nums := make([]int, 100)
	for i := range nums {
		nums[i] = i + 1
	}

	ch := make(chan int)
	for p := range 4 {
		go somar(nums[p*25:(p+1)*25], ch)
	}

	total := 0
	for range 4 {
		total += <-ch
	}
	fmt.Println("Total:", total)
}
GO,
        ],
    ],

    [
        'slug' => 'sync-context-worker-pool',
        'level' => 'avancado',
        'title' => 'Mutex, context e worker pool',
        'summary' => 'Estado compartilhado com segurança, cancelamento e padrões reais.',
        'content' => <<<'MD'
### Race condition

Duas goroutines alterando a mesma variável ao mesmo tempo corrompem o valor. Rode `go run -race` para o Go detectar isso.

### sync.Mutex

```go
var mu sync.Mutex
mu.Lock()
contador++
mu.Unlock()
```

Também existem `sync.RWMutex` (vários leitores, um escritor), `sync.Once` (executa uma vez só) e `sync/atomic` (contadores sem lock).

### context.Context

Leva **prazo e cancelamento** por toda a cadeia de chamadas. Se o usuário fecha o navegador, o contexto da requisição é cancelado e as queries em andamento podem parar.

```go
ctx, cancel := context.WithTimeout(context.Background(), 2*time.Second)
defer cancel()
```

Os jobs do Laravel Go recebem `ctx context.Context` no método `Handle`.

### Worker pool

N goroutines fixas consumindo um channel de tarefas. É exatamente o que um `php artisan queue:work --workers=N` faria, só que dentro de um processo.
MD,
        'code' => <<<'GO'
package main

import (
	"context"
	"fmt"
	"slices"
	"sync"
	"time"
)

type Resultado struct {
	Tarefa int
	Saida  string
}

func worker(id int, tarefas <-chan int, saida chan<- Resultado, wg *sync.WaitGroup) {
	defer wg.Done()
	for t := range tarefas {
		saida <- Resultado{t, fmt.Sprintf("tarefa %d processada", t)}
	}
}

func operacaoLenta(ctx context.Context) error {
	select {
	case <-time.After(time.Second):
		return nil
	case <-ctx.Done():
		return ctx.Err()
	}
}

func main() {
	tarefas := make(chan int, 10)
	saida := make(chan Resultado, 10)
	var wg sync.WaitGroup

	for id := 1; id <= 3; id++ {
		wg.Add(1)
		go worker(id, tarefas, saida, &wg)
	}
	for t := 1; t <= 5; t++ {
		tarefas <- t
	}
	close(tarefas)
	wg.Wait()
	close(saida)

	var todos []Resultado
	for r := range saida {
		todos = append(todos, r)
	}
	slices.SortFunc(todos, func(a, b Resultado) int { return a.Tarefa - b.Tarefa })
	for _, r := range todos {
		fmt.Println(r.Saida)
	}

	ctx, cancel := context.WithTimeout(context.Background(), 50*time.Millisecond)
	defer cancel()
	fmt.Println("operação lenta:", operacaoLenta(ctx))
}
GO,
        'exercise' => [
            'prompt' => '100 goroutines incrementam o contador 10 vezes cada. Sem proteção o resultado varia. Use `sync.Mutex` para sempre dar 1000.',
            'expected' => 'Contador: 1000',
            'starter' => <<<'GO'
package main

import (
	"fmt"
	"sync"
)

type Contador struct {
	// TODO: adicione um sync.Mutex
	valor int
}

func (c *Contador) Incrementar() {
	c.valor++
}

func main() {
	c := &Contador{}
	var wg sync.WaitGroup
	for range 100 {
		wg.Go(func() {
			for range 10 {
				c.Incrementar()
			}
		})
	}
	wg.Wait()
	fmt.Println("Contador:", c.valor)
}
GO,
            'solution' => <<<'GO'
package main

import (
	"fmt"
	"sync"
)

type Contador struct {
	mu    sync.Mutex
	valor int
}

func (c *Contador) Incrementar() {
	c.mu.Lock()
	defer c.mu.Unlock()
	c.valor++
}

func main() {
	c := &Contador{}
	var wg sync.WaitGroup
	for range 100 {
		wg.Go(func() {
			for range 10 {
				c.Incrementar()
			}
		})
	}
	wg.Wait()
	fmt.Println("Contador:", c.valor)
}
GO,
        ],
    ],

    [
        'slug' => 'http-com-net-http',
        'level' => 'avancado',
        'title' => 'HTTP com net/http',
        'summary' => 'Rotas, parâmetros e JSON só com a biblioteca padrão.',
        'content' => <<<'MD'
Go já vem com um servidor HTTP de produção. O Laravel Go é construído em cima dele, então vale entender a base.

### Rotas com método e parâmetro (Go 1.22+)

```go
mux := http.NewServeMux()
mux.HandleFunc("GET /posts/{id}", func(w http.ResponseWriter, r *http.Request) {
    id := r.PathValue("id") // como $request->route('id')
    fmt.Fprintf(w, "post %s", id)
})
http.ListenAndServe(":8000", mux)
```

- `w http.ResponseWriter`: onde você escreve a resposta (status, headers, corpo).
- `r *http.Request`: a requisição (URL, headers, body, `Context()`).

### JSON

```go
w.Header().Set("Content-Type", "application/json")
json.NewEncoder(w).Encode(map[string]any{"ok": true})
```

### Middleware

É só uma função que embrulha um `http.Handler`, como os middlewares do Laravel:

```go
func logar(next http.Handler) http.Handler {
    return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
        log.Println(r.Method, r.URL.Path)
        next.ServeHTTP(w, r)
    })
}
```

### Testando sem abrir porta

`httptest.NewRecorder()` captura a resposta, como `$this->get('/posts/1')` nos testes do Laravel. É o que usamos aqui, já que o editor não abre portas.
MD,
        'code' => <<<'GO'
package main

import (
	"encoding/json"
	"fmt"
	"net/http"
	"net/http/httptest"
	"strings"
)

type Post struct {
	ID     string `json:"id"`
	Titulo string `json:"titulo"`
}

func rotas() *http.ServeMux {
	mux := http.NewServeMux()

	mux.HandleFunc("GET /posts/{id}", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(Post{ID: r.PathValue("id"), Titulo: "Olá Go"})
	})

	mux.HandleFunc("POST /posts", func(w http.ResponseWriter, r *http.Request) {
		var p Post
		if err := json.NewDecoder(r.Body).Decode(&p); err != nil || p.Titulo == "" {
			http.Error(w, `{"erro":"titulo obrigatório"}`, http.StatusUnprocessableEntity)
			return
		}
		w.WriteHeader(http.StatusCreated)
		fmt.Fprintf(w, "criado: %s", p.Titulo)
	})

	return mux
}

func chamar(mux http.Handler, metodo, url, corpo string) {
	req := httptest.NewRequest(metodo, url, strings.NewReader(corpo))
	rec := httptest.NewRecorder()
	mux.ServeHTTP(rec, req)
	fmt.Printf("%s %s → %d %s\n", metodo, url, rec.Code, strings.TrimSpace(rec.Body.String()))
}

func main() {
	mux := rotas()
	chamar(mux, "GET", "/posts/7", "")
	chamar(mux, "POST", "/posts", `{"titulo":"Novo post"}`)
	chamar(mux, "POST", "/posts", `{}`)
	chamar(mux, "DELETE", "/posts/7", "")
}
GO,
        'exercise' => [
            'prompt' => 'Registre a rota `GET /ola/{nome}` que responde JSON `{"mensagem":"Olá, <nome>!"}`. O `main` já faz a chamada de teste.',
            'expected' => "200\n{\"mensagem\":\"Olá, Ana!\"}",
            'starter' => <<<'GO'
package main

import (
	"encoding/json"
	"fmt"
	"net/http"
	"net/http/httptest"
)

type Resposta struct {
	Mensagem string `json:"mensagem"`
}

func rotas() *http.ServeMux {
	mux := http.NewServeMux()
	// TODO: mux.HandleFunc("GET /ola/{nome}", ...)
	_ = json.NewEncoder
	return mux
}

func main() {
	rec := httptest.NewRecorder()
	rotas().ServeHTTP(rec, httptest.NewRequest("GET", "/ola/Ana", nil))
	fmt.Println(rec.Code)
	fmt.Print(rec.Body.String())
}
GO,
            'solution' => <<<'GO'
package main

import (
	"encoding/json"
	"fmt"
	"net/http"
	"net/http/httptest"
)

type Resposta struct {
	Mensagem string `json:"mensagem"`
}

func rotas() *http.ServeMux {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /ola/{nome}", func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(Resposta{Mensagem: "Olá, " + r.PathValue("nome") + "!"})
	})
	return mux
}

func main() {
	rec := httptest.NewRecorder()
	rotas().ServeHTTP(rec, httptest.NewRequest("GET", "/ola/Ana", nil))
	fmt.Println(rec.Code)
	fmt.Print(rec.Body.String())
}
GO,
        ],
    ],
];
