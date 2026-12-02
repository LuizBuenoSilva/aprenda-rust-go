<?php

return [
    [
        'slug' => 'structs-e-metodos',
        'level' => 'intermediario',
        'title' => 'Structs e métodos',
        'summary' => 'O lugar das classes: structs, métodos, embedding e tags JSON.',
        'content' => <<<'MD'
Go não tem classes nem herança. No lugar delas existem **structs** (dados) e **métodos** (funções ligadas a um tipo).

```go
type Usuario struct {
    Nome  string
    Email string
}

func (u Usuario) Saudacao() string { // receiver por valor
    return "Olá, " + u.Nome
}
```

### Valor ou ponteiro?

- `func (u Usuario)` recebe uma **cópia**: alterações não saem do método.
- `func (u *Usuario)` recebe um **ponteiro**: pode alterar o original. Use quando o método muda o struct.

### Construtores são só funções

Por convenção: `func NovoUsuario(nome string) *Usuario { ... }`. É o seu `__construct`.

### Público x privado

Nome com **letra maiúscula** é exportado (público) para outros pacotes. Minúscula é privado ao pacote. Vale para tipos, campos, funções e métodos.

### Embedding (composição)

Colocar um struct dentro de outro sem nome de campo "promove" os métodos dele. Parece herança, mas é composição.

### Tags

`json:"email"` diz ao `encoding/json` como serializar o campo, parecido com os `$casts` e `toArray()` de um Model.
MD,
        'code' => <<<'GO'
package main

import (
	"encoding/json"
	"fmt"
)

type Timestamps struct {
	CriadoEm string `json:"criado_em"`
}

func (t Timestamps) Criado() string { return "criado em " + t.CriadoEm }

type Post struct {
	Timestamps        // embedding
	ID         int    `json:"id"`
	Titulo     string `json:"titulo"`
	Votos      int    `json:"votos"`
	rascunho   bool   // minúsculo: privado, o JSON ignora
}

func NovoPost(id int, titulo string) *Post {
	return &Post{ID: id, Titulo: titulo, Timestamps: Timestamps{"2026-12-02"}}
}

func (p *Post) Votar() { p.Votos++ } // ponteiro: altera o original

func (p Post) Resumo() string {
	return fmt.Sprintf("#%d %s (%d votos)", p.ID, p.Titulo, p.Votos)
}

func main() {
	p := NovoPost(1, "Aprendendo Go")
	p.Votar()
	p.Votar()
	fmt.Println(p.Resumo())
	fmt.Println(p.Criado()) // método promovido do embedding

	dados, _ := json.Marshal(p)
	fmt.Println(string(dados))
}
GO,
        'exercise' => [
            'prompt' => 'Complete o `Carrinho`: `Adicionar` precisa de receiver ponteiro, e `Total` soma `Preco * Qtd` de cada item.',
            'expected' => "Itens: 2\nTotal: 59.80",
            'starter' => <<<'GO'
package main

import "fmt"

type Item struct {
	Nome  string
	Preco float64
	Qtd   int
}

type Carrinho struct {
	Itens []Item
}

func (c Carrinho) Adicionar(i Item) { // TODO: algo errado aqui
	c.Itens = append(c.Itens, i)
}

func (c Carrinho) Total() float64 {
	// TODO
	return 0
}

func main() {
	c := &Carrinho{}
	c.Adicionar(Item{"Caneta", 2.5, 4})
	c.Adicionar(Item{"Caderno", 49.8, 1})
	fmt.Println("Itens:", len(c.Itens))
	fmt.Printf("Total: %.2f\n", c.Total())
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

type Item struct {
	Nome  string
	Preco float64
	Qtd   int
}

type Carrinho struct {
	Itens []Item
}

func (c *Carrinho) Adicionar(i Item) {
	c.Itens = append(c.Itens, i)
}

func (c Carrinho) Total() float64 {
	t := 0.0
	for _, i := range c.Itens {
		t += i.Preco * float64(i.Qtd)
	}
	return t
}

func main() {
	c := &Carrinho{}
	c.Adicionar(Item{"Caneta", 2.5, 4})
	c.Adicionar(Item{"Caderno", 49.8, 1})
	fmt.Println("Itens:", len(c.Itens))
	fmt.Printf("Total: %.2f\n", c.Total())
}
GO,
        ],
    ],

    [
        'slug' => 'ponteiros',
        'level' => 'intermediario',
        'title' => 'Ponteiros',
        'summary' => '& e *, passagem por valor e quando usar ponteiros.',
        'content' => <<<'MD'
Em Go **tudo é passado por valor** (cópia). Para uma função alterar algo de fora, ela recebe um **ponteiro**: o endereço da variável.

```go
x := 10
p := &x   // & pega o endereço  -> p é *int
*p = 20   // * acessa o valor   -> x agora é 20
```

No PHP você faria `function dobrar(&$n)`. Em Go a intenção fica explícita no tipo: `func dobrar(n *int)`.

### nil

Um ponteiro sem destino vale `nil`. Acessar `*p` com `p == nil` causa **panic**. Sempre confira antes quando o valor pode faltar.

### Quando usar

- Para o método/função **alterar** o valor.
- Para evitar copiar structs grandes.
- Para representar "pode estar ausente" (`*string` é `string` ou `nil`, o `?string` do PHP).

### Pegadinha: slices e maps

Slices e maps já carregam uma referência por dentro: alterar `s[0]` dentro de uma função altera o original. Mas `append` pode criar um array novo. Por isso o padrão é sempre `s = append(s, x)`.

> Não existe aritmética de ponteiros em Go (`p++` não compila). E o garbage collector cuida da memória.
MD,
        'code' => <<<'GO'
package main

import "fmt"

func dobrarCopia(n int) { n *= 2 }
func dobrar(n *int)     { *n *= 2 }

type Config struct {
	Debug   bool
	Apelido *string // opcional: pode ser nil
}

func main() {
	x := 10
	dobrarCopia(x)
	fmt.Println("depois da cópia:", x)
	dobrar(&x)
	fmt.Println("depois do ponteiro:", x)

	c := Config{}
	if c.Apelido == nil {
		fmt.Println("sem apelido")
	}
	nome := "gopher"
	c.Apelido = &nome
	fmt.Println("apelido:", *c.Apelido)

	nums := []int{1, 2, 3}
	zerarPrimeiro(nums)
	fmt.Println("slice alterado:", nums)
}

func zerarPrimeiro(s []int) { s[0] = 0 }
GO,
        'exercise' => [
            'prompt' => 'Mude as assinaturas para que `ativar` e `trocarEmail` alterem o usuário original. O `main` também precisa passar ponteiros.',
            'expected' => "ativo: true\nemail: novo@exemplo.com",
            'starter' => <<<'GO'
package main

import "fmt"

type Usuario struct {
	Email string
	Ativo bool
}

func ativar(u Usuario) {
	u.Ativo = true
}

func trocarEmail(u Usuario, email string) {
	u.Email = email
}

func main() {
	u := Usuario{Email: "antigo@exemplo.com"}
	ativar(u)
	trocarEmail(u, "novo@exemplo.com")
	fmt.Println("ativo:", u.Ativo)
	fmt.Println("email:", u.Email)
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

type Usuario struct {
	Email string
	Ativo bool
}

func ativar(u *Usuario) {
	u.Ativo = true
}

func trocarEmail(u *Usuario, email string) {
	u.Email = email
}

func main() {
	u := Usuario{Email: "antigo@exemplo.com"}
	ativar(&u)
	trocarEmail(&u, "novo@exemplo.com")
	fmt.Println("ativo:", u.Ativo)
	fmt.Println("email:", u.Email)
}
GO,
        ],
    ],

    [
        'slug' => 'tratamento-de-erros',
        'level' => 'intermediario',
        'title' => 'Tratamento de erros',
        'summary' => 'Erros são valores: error, %w, errors.Is e errors.As.',
        'content' => <<<'MD'
Go não tem `try/catch`. Uma função que pode falhar **devolve um erro** como último retorno, e quem chama confere:

```go
n, err := strconv.Atoi("abc")
if err != nil {
    return fmt.Errorf("lendo idade: %w", err)
}
```

Você vai escrever `if err != nil` muitas vezes. É de propósito: todo caminho de falha fica visível.

### Criando erros

- `errors.New("mensagem")`: um erro simples.
- **Erro sentinela**: `var ErrNaoEncontrado = errors.New("não encontrado")`, para comparar depois.
- `fmt.Errorf("contexto: %w", err)` **embrulha** o erro, mantendo o original dentro.

### Inspecionando

- `errors.Is(err, ErrNaoEncontrado)` procura na cadeia (como `catch (ModelNotFoundException $e)`).
- `errors.As(err, &alvo)` extrai um tipo de erro específico.

### Erros customizados

Qualquer tipo com o método `Error() string` é um `error`.

### panic

`panic` existe, mas é para bugs (índice fora do slice, nil). Não use para fluxo normal.
MD,
        'code' => <<<'GO'
package main

import (
	"errors"
	"fmt"
)

var ErrNaoEncontrado = errors.New("registro não encontrado")

type ErroValidacao struct {
	Campo string
}

func (e *ErroValidacao) Error() string {
	return "campo inválido: " + e.Campo
}

func buscarUsuario(id int) (string, error) {
	switch {
	case id <= 0:
		return "", &ErroValidacao{Campo: "id"}
	case id > 100:
		return "", fmt.Errorf("buscarUsuario(%d): %w", id, ErrNaoEncontrado)
	}
	return "Usuário " + fmt.Sprint(id), nil
}

func main() {
	for _, id := range []int{7, 500, -1} {
		nome, err := buscarUsuario(id)

		var ev *ErroValidacao
		switch {
		case errors.Is(err, ErrNaoEncontrado):
			fmt.Println("404 →", err)
		case errors.As(err, &ev):
			fmt.Println("422 → campo", ev.Campo)
		case err != nil:
			fmt.Println("500 →", err)
		default:
			fmt.Println("200 →", nome)
		}
	}
}
GO,
        'exercise' => [
            'prompt' => 'Implemente `dividir`: quando `b == 0` devolva o erro sentinela `ErrDivisaoPorZero`. O `main` já trata o erro.',
            'expected' => "10 / 2 = 5\nerro: divisão por zero\né ErrDivisaoPorZero? true",
            'starter' => <<<'GO'
package main

import (
	"errors"
	"fmt"
)

var ErrDivisaoPorZero = errors.New("divisão por zero")

func dividir(a, b float64) (float64, error) {
	// TODO
	return a / b, nil
}

func main() {
	r, err := dividir(10, 2)
	if err == nil {
		fmt.Println("10 / 2 =", r)
	}

	_, err = dividir(1, 0)
	if err != nil {
		fmt.Println("erro:", err)
	}
	fmt.Println("é ErrDivisaoPorZero?", errors.Is(err, ErrDivisaoPorZero))
}
GO,
            'solution' => <<<'GO'
package main

import (
	"errors"
	"fmt"
)

var ErrDivisaoPorZero = errors.New("divisão por zero")

func dividir(a, b float64) (float64, error) {
	if b == 0 {
		return 0, ErrDivisaoPorZero
	}
	return a / b, nil
}

func main() {
	r, err := dividir(10, 2)
	if err == nil {
		fmt.Println("10 / 2 =", r)
	}

	_, err = dividir(1, 0)
	if err != nil {
		fmt.Println("erro:", err)
	}
	fmt.Println("é ErrDivisaoPorZero?", errors.Is(err, ErrDivisaoPorZero))
}
GO,
        ],
    ],

    [
        'slug' => 'interfaces',
        'level' => 'intermediario',
        'title' => 'Interfaces',
        'summary' => 'Interfaces implícitas, type switch e any.',
        'content' => <<<'MD'
Uma interface lista métodos. A grande diferença para o PHP: **não existe `implements`**. Se o tipo tem os métodos, ele satisfaz a interface automaticamente.

```go
type Notificavel interface {
    Notificar(msg string) error
}
```

Qualquer struct com `Notificar(string) error` serve: `Email`, `SMS`, `Slack`... Isso facilita testes: crie um fake com o mesmo método.

### Interfaces pequenas

A biblioteca padrão prefere interfaces de 1 método: `io.Reader`, `io.Writer`, `fmt.Stringer` (`String() string`, o `__toString` de Go).

### any

`any` (alias de `interface{}`) aceita qualquer valor, como `mixed`. Para usar, recupere o tipo:

```go
v, ok := x.(string)   // type assertion
switch t := x.(type) { // type switch
case int:    ...
case string: ...
}
```

> Regra prática: **aceite interfaces, devolva structs**.
MD,
        'code' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

type Notificador interface {
	Notificar(msg string) string
}

type Email struct{ Para string }
type SMS struct{ Numero string }

func (e Email) Notificar(msg string) string { return "email para " + e.Para + ": " + msg }
func (s SMS) Notificar(msg string) string   { return "sms para " + s.Numero + ": " + strings.ToUpper(msg) }

// fmt.Stringer
type Moeda float64

func (m Moeda) String() string { return fmt.Sprintf("R$ %.2f", float64(m)) }

func descrever(x any) string {
	switch v := x.(type) {
	case int:
		return fmt.Sprintf("inteiro %d", v)
	case string:
		return "texto " + v
	case fmt.Stringer:
		return "stringer " + v.String()
	default:
		return fmt.Sprintf("outro %T", v)
	}
}

func main() {
	canais := []Notificador{Email{"ana@ex.com"}, SMS{"1199999"}}
	for _, c := range canais {
		fmt.Println(c.Notificar("pedido enviado"))
	}

	fmt.Println(Moeda(19.9))
	for _, x := range []any{42, "oi", Moeda(5), 3.5} {
		fmt.Println(descrever(x))
	}
}
GO,
        'exercise' => [
            'prompt' => 'Crie os tipos `Retangulo` (Largura, Altura) e `Circulo` (Raio) para que satisfaçam a interface `Forma`. Use `math.Pi`.',
            'expected' => "retângulo: 12.00\ncírculo: 3.14\nTotal: 15.14",
            'starter' => <<<'GO'
package main

import (
	"fmt"
)

type Forma interface {
	Area() float64
	Nome() string
}

// TODO: defina Retangulo e Circulo com os métodos Area e Nome

func main() {
	formas := []Forma{
		// Retangulo{Largura: 3, Altura: 4},
		// Circulo{Raio: 1},
	}
	total := 0.0
	for _, f := range formas {
		fmt.Printf("%s: %.2f\n", f.Nome(), f.Area())
		total += f.Area()
	}
	fmt.Printf("Total: %.2f\n", total)
}
GO,
            'solution' => <<<'GO'
package main

import (
	"fmt"
	"math"
)

type Forma interface {
	Area() float64
	Nome() string
}

type Retangulo struct{ Largura, Altura float64 }
type Circulo struct{ Raio float64 }

func (r Retangulo) Area() float64 { return r.Largura * r.Altura }
func (r Retangulo) Nome() string  { return "retângulo" }
func (c Circulo) Area() float64   { return math.Pi * c.Raio * c.Raio }
func (c Circulo) Nome() string    { return "círculo" }

func main() {
	formas := []Forma{
		Retangulo{Largura: 3, Altura: 4},
		Circulo{Raio: 1},
	}
	total := 0.0
	for _, f := range formas {
		fmt.Printf("%s: %.2f\n", f.Nome(), f.Area())
		total += f.Area()
	}
	fmt.Printf("Total: %.2f\n", total)
}
GO,
        ],
    ],

    [
        'slug' => 'generics',
        'level' => 'intermediario',
        'title' => 'Generics',
        'summary' => 'Funções e tipos com parâmetros de tipo.',
        'content' => <<<'MD'
Desde o Go 1.18 dá para escrever código que funciona com vários tipos sem perder a checagem do compilador.

```go
func Primeiro[T any](s []T) T { return s[0] }

Primeiro([]int{1, 2})        // T = int
Primeiro([]string{"a"})      // T = string
```

### Restrições (constraints)

`T any` aceita tudo, mas você não pode somar ou comparar. Restrinja:

- `comparable`: permite `==` (útil para chaves de map).
- `cmp.Ordered`: permite `<` e `>` (números e strings).
- Sua própria: `type Numero interface { ~int | ~float64 }`.

### Tipos genéricos

```go
type Pilha[T any] struct { itens []T }
```

### Na prática

É como uma `Collection` do Laravel, mas tipada: `Map`, `Filter` e `Reduce` funcionam para qualquer tipo, e o compilador garante que você não mistura `User` com `Post`. O Laravel Go usa isso em `model.Query[models.Post]()`.
MD,
        'code' => <<<'GO'
package main

import (
	"cmp"
	"fmt"
)

type Numero interface {
	~int | ~int64 | ~float64
}

func Somar[T Numero](nums []T) T {
	var total T
	for _, n := range nums {
		total += n
	}
	return total
}

func Maior[T cmp.Ordered](a, b T) T {
	if a > b {
		return a
	}
	return b
}

type Pilha[T any] struct{ itens []T }

func (p *Pilha[T]) Empilhar(v T) { p.itens = append(p.itens, v) }

func (p *Pilha[T]) Desempilhar() (T, bool) {
	var zero T
	if len(p.itens) == 0 {
		return zero, false
	}
	v := p.itens[len(p.itens)-1]
	p.itens = p.itens[:len(p.itens)-1]
	return v, true
}

func main() {
	fmt.Println(Somar([]int{1, 2, 3}))
	fmt.Println(Somar([]float64{1.5, 2.5}))
	fmt.Println(Maior("go", "rust"), Maior(3, 9))

	p := &Pilha[string]{}
	p.Empilhar("a")
	p.Empilhar("b")
	v, _ := p.Desempilhar()
	fmt.Println("desempilhou:", v)
}
GO,
        'exercise' => [
            'prompt' => 'Implemente as funções genéricas `Filter` e `Map`, como `collect()->filter()->map()` do Laravel.',
            'expected' => "[2 4 6]\n[4 16 36]\n[GO RUST]",
            'starter' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func Filter[T any](s []T, f func(T) bool) []T {
	// TODO
	return s
}

func Map[T, U any](s []T, f func(T) U) []U {
	// TODO
	return nil
}

func main() {
	nums := []int{1, 2, 3, 4, 5, 6}
	pares := Filter(nums, func(n int) bool { return n%2 == 0 })
	fmt.Println(pares)
	fmt.Println(Map(pares, func(n int) int { return n * n }))
	fmt.Println(Map([]string{"go", "rust"}, strings.ToUpper))
}
GO,
            'solution' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func Filter[T any](s []T, f func(T) bool) []T {
	var out []T
	for _, v := range s {
		if f(v) {
			out = append(out, v)
		}
	}
	return out
}

func Map[T, U any](s []T, f func(T) U) []U {
	out := make([]U, 0, len(s))
	for _, v := range s {
		out = append(out, f(v))
	}
	return out
}

func main() {
	nums := []int{1, 2, 3, 4, 5, 6}
	pares := Filter(nums, func(n int) bool { return n%2 == 0 })
	fmt.Println(pares)
	fmt.Println(Map(pares, func(n int) int { return n * n }))
	fmt.Println(Map([]string{"go", "rust"}, strings.ToUpper))
}
GO,
        ],
    ],

    [
        'slug' => 'pacotes-modulos-testes',
        'level' => 'intermediario',
        'title' => 'Pacotes, módulos e testes',
        'summary' => 'go.mod, organização em pacotes e go test.',
        'content' => <<<'MD'
### Módulo = projeto

`go mod init github.com/voce/app` cria o `go.mod`, o equivalente ao `composer.json`. Dependências:

```bash
go get github.com/alguem/pacote   # composer require
go mod tidy                       # limpa e baixa o que falta
```

O `go.sum` guarda os hashes, como o `composer.lock`.

### Pacote = pasta

Cada pasta é um pacote. Todos os arquivos da pasta começam com o mesmo `package nome`. Você importa pelo caminho do módulo:

```go
import "github.com/voce/app/handlers"
handlers.Index(...) // só nomes com letra Maiúscula são visíveis
```

### Testes

Arquivos `*_test.go`, funções `TestXxx(t *testing.T)`. O padrão da comunidade é a **tabela de casos**:

```go
func TestSlug(t *testing.T) {
    casos := []struct{ entrada, esperado string }{
        {"Olá Mundo", "olá-mundo"},
        {"  Go  ", "go"},
    }
    for _, c := range casos {
        if got := Slug(c.entrada); got != c.esperado {
            t.Errorf("Slug(%q) = %q, quero %q", c.entrada, got, c.esperado)
        }
    }
}
```

Rode com `go test ./...`. Não precisa de PHPUnit: o `testing` já vem na linguagem. Benchmarks (`BenchmarkXxx`) e fuzzing também.

No editor abaixo simulamos a tabela de casos dentro do `main`.
MD,
        'code' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func Capitalizar(s string) string {
	if s == "" {
		return s
	}
	return strings.ToUpper(s[:1]) + s[1:]
}

func main() {
	casos := []struct {
		entrada, esperado string
	}{
		{"laravel", "Laravel"},
		{"go", "Go"},
		{"", ""},
	}
	for _, c := range casos {
		got := Capitalizar(c.entrada)
		status := "ok"
		if got != c.esperado {
			status = "FALHOU"
		}
		fmt.Printf("%-8q → %-10q %s\n", c.entrada, got, status)
	}
}
GO,
        'exercise' => [
            'prompt' => 'Implemente `Slug`, parecido com `Str::slug`: minúsculas, espaços extras removidos e palavras unidas por `-`. A tabela de casos precisa passar inteira.',
            'expected' => "aprendendo-go-com-laravel ok\nrust-e-go ok\nphp ok",
            'starter' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func Slug(s string) string {
	// TODO: dica: strings.Fields, strings.Join, strings.ToLower
	return strings.TrimSpace(s)
}

func main() {
	casos := []struct{ entrada, esperado string }{
		{"Aprendendo Go com Laravel", "aprendendo-go-com-laravel"},
		{"  Rust   e  Go  ", "rust-e-go"},
		{"PHP", "php"},
	}
	for _, c := range casos {
		got := Slug(c.entrada)
		status := "ok"
		if got != c.esperado {
			status = "FALHOU"
		}
		fmt.Println(got, status)
	}
}
GO,
            'solution' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func Slug(s string) string {
	return strings.Join(strings.Fields(strings.ToLower(s)), "-")
}

func main() {
	casos := []struct{ entrada, esperado string }{
		{"Aprendendo Go com Laravel", "aprendendo-go-com-laravel"},
		{"  Rust   e  Go  ", "rust-e-go"},
		{"PHP", "php"},
	}
	for _, c := range casos {
		got := Slug(c.entrada)
		status := "ok"
		if got != c.esperado {
			status = "FALHOU"
		}
		fmt.Println(got, status)
	}
}
GO,
        ],
    ],
];
