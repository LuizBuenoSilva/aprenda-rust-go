<?php

return [
    [
        'slug' => 'ola-mundo',
        'level' => 'basico',
        'title' => 'Olá, mundo',
        'summary' => 'Como um programa Go é organizado, compilado e executado.',
        'content' => <<<'MD'
Go é uma linguagem **compilada** e de **tipagem estática**, criada no Google em 2009. Diferente do PHP, que é interpretado a cada requisição, um programa Go vira um **único binário** que roda sozinho, sem servidor web nem runtime extra.

### Anatomia de um programa

- `package main` diz que o arquivo gera um executável.
- `import "fmt"` traz o pacote de formatação (como um `use` do PHP).
- `func main()` é o ponto de entrada: a primeira função a rodar.

### Rodando na sua máquina

```bash
go mod init meuapp   # cria o go.mod (parecido com o composer.json)
go run main.go       # compila e executa
go build             # gera o binário
```

### Comparando com PHP

```php
<?php
echo "Olá, mundo!\n";
printf("%s tem %d anos\n", "Go", 2026 - 2009);
```

Em Go, `fmt.Println` imprime e pula linha. `fmt.Printf` usa verbos como `%s` (texto), `%d` (inteiro) e `%v` (qualquer valor).

> Dica: use **Ctrl+Enter** no editor para executar.
MD,
        'code' => <<<'GO'
package main

import "fmt"

func main() {
	fmt.Println("Olá, mundo!")
	fmt.Println("Go", "é", "compilado")
	fmt.Printf("%s tem %d anos\n", "Go", 2026-2009)
	fmt.Printf("Qualquer valor com %%v: %v %v\n", 42, true)
}
GO,
        'exercise' => [
            'prompt' => 'Imprima exatamente as duas linhas abaixo. Na segunda, use `Printf` e deixe o Go calcular a soma.',
            'expected' => "Estou aprendendo Go\n7 + 5 = 12",
            'starter' => <<<'GO'
package main

import "fmt"

func main() {
	fmt.Println("troque esta linha")
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

func main() {
	fmt.Println("Estou aprendendo Go")
	fmt.Printf("%d + %d = %d\n", 7, 5, 7+5)
}
GO,
        ],
    ],

    [
        'slug' => 'variaveis-e-tipos',
        'level' => 'basico',
        'title' => 'Variáveis e tipos',
        'summary' => 'var, :=, constantes, zero values e conversões.',
        'content' => <<<'MD'
Em PHP uma variável pode mudar de tipo. Em Go **o tipo é fixo** e o compilador confere tudo antes de rodar.

### Três jeitos de declarar

```go
var nome string = "Laravel" // tipo explícito
var versao = 12             // tipo inferido
ativo := true               // forma curta (só dentro de funções)
```

### Zero values

Toda variável começa com um valor padrão. Não existe `null` para tipos básicos:

| Tipo | Zero value |
|---|---|
| `int`, `float64` | `0` |
| `string` | `""` |
| `bool` | `false` |
| ponteiros, slices, maps | `nil` |

### Conversão é sempre explícita

Go **não** converte tipos sozinho. `int * float64` não compila; escreva `float64(n) * preco`.

### Constantes

`const Pi = 3.14159` é calculada na compilação e não pode mudar.

> Atenção: variável declarada e não usada é **erro de compilação** em Go. Isso evita lixo no código.
MD,
        'code' => <<<'GO'
package main

import "fmt"

const Pi = 3.14159

func main() {
	var nome string = "Laravel"
	versao := 12
	var ativo bool // zero value: false
	var preco float64 = 19.9

	fmt.Println(nome, versao, ativo, preco)
	fmt.Printf("Tipos: %T %T %T %T\n", nome, versao, ativo, preco)

	// conversão explícita
	total := float64(versao) * preco
	fmt.Printf("Total: %.2f\n", total)
	fmt.Println("Pi:", Pi)

	// troca de valores sem variável auxiliar
	a, b := 1, 2
	a, b = b, a
	fmt.Println(a, b)
}
GO,
        'exercise' => [
            'prompt' => 'Calcule `preco * quantidade` com 10% de desconto e imprima com duas casas decimais.',
            'expected' => 'Total com desconto: 134.73',
            'starter' => <<<'GO'
package main

import "fmt"

func main() {
	preco := 49.9
	quantidade := 3
	// TODO: calcule o total com 10% de desconto
	// e imprima: Total com desconto: 134.73
	fmt.Println(preco, quantidade)
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

func main() {
	preco := 49.9
	quantidade := 3
	total := preco * float64(quantidade) * 0.9
	fmt.Printf("Total com desconto: %.2f\n", total)
}
GO,
        ],
    ],

    [
        'slug' => 'controle-de-fluxo',
        'level' => 'basico',
        'title' => 'Controle de fluxo',
        'summary' => 'if, for (o único laço de Go) e switch.',
        'content' => <<<'MD'
### if sem parênteses

```go
if idade >= 18 {
    fmt.Println("maior")
} else if idade > 12 {
    fmt.Println("adolescente")
}
```

O `if` aceita uma instrução antes da condição: `if n := len(nome); n > 3 { ... }`. A variável `n` só existe dentro do bloco.

### for é o único laço

Go não tem `while` nem `foreach`. O `for` faz tudo:

```go
for i := 0; i < 3; i++ { }      // clássico
for cont < 10 { }               // como while
for { }                         // infinito (use break)
for i, v := range lista { }     // como foreach ($lista as $i => $v)
```

### switch

Não precisa de `break`: cada `case` para sozinho. Um `case` aceita vários valores, e um `switch` sem expressão funciona como um `if/else` encadeado.

> PHP 8 tem `match`, que se parece mais com o `switch` de Go do que com o `switch` antigo do PHP.
MD,
        'code' => <<<'GO'
package main

import "fmt"

func main() {
	for i := 1; i <= 3; i++ {
		fmt.Println("volta", i)
	}

	frutas := []string{"maçã", "banana", "uva"}
	for i, f := range frutas {
		fmt.Printf("%d: %s\n", i, f)
	}

	n := 0
	for n < 3 { // "while"
		n++
	}
	fmt.Println("n =", n)

	dia := "sab"
	switch dia {
	case "sab", "dom":
		fmt.Println("fim de semana")
	default:
		fmt.Println("dia útil")
	}

	nota := 7.5
	switch {
	case nota >= 9:
		fmt.Println("A")
	case nota >= 7:
		fmt.Println("B")
	default:
		fmt.Println("C")
	}
}
GO,
        'exercise' => [
            'prompt' => 'Faça o clássico **FizzBuzz** de 1 a 15: múltiplos de 3 imprimem `Fizz`, de 5 imprimem `Buzz`, de ambos `FizzBuzz`, e os outros imprimem o número.',
            'expected' => "1\n2\nFizz\n4\nBuzz\nFizz\n7\n8\nFizz\nBuzz\n11\nFizz\n13\n14\nFizzBuzz",
            'starter' => <<<'GO'
package main

import "fmt"

func main() {
	for i := 1; i <= 15; i++ {
		// TODO: use switch sem expressão
		fmt.Println(i)
	}
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

func main() {
	for i := 1; i <= 15; i++ {
		switch {
		case i%15 == 0:
			fmt.Println("FizzBuzz")
		case i%3 == 0:
			fmt.Println("Fizz")
		case i%5 == 0:
			fmt.Println("Buzz")
		default:
			fmt.Println(i)
		}
	}
}
GO,
        ],
    ],

    [
        'slug' => 'funcoes',
        'level' => 'basico',
        'title' => 'Funções',
        'summary' => 'Múltiplos retornos, variádicas, closures e defer.',
        'content' => <<<'MD'
### Tipos depois do nome

```go
func soma(a int, b int) int { return a + b }
func soma2(a, b int) int    { return a + b } // mesmo tipo: agrupa
```

### Múltiplos retornos

É o recurso mais usado em Go, inclusive para erros (veremos depois):

```go
func dividir(a, b int) (int, int) {
    return a / b, a % b
}
q, r := dividir(7, 2)
_, r2 := dividir(9, 4) // _ descarta um valor
```

### Variádicas

`func somar(nums ...int)` recebe quantos `int` quiser, como `...$nums` no PHP. Para passar um slice: `somar(lista...)`.

### Closures

Funções são valores. Uma função anônima captura as variáveis ao redor, como `fn () =>` no PHP, só que **por referência**.

### defer

`defer` agenda uma chamada para quando a função terminar. É usado para fechar arquivos e conexões, como um `finally`.
MD,
        'code' => <<<'GO'
package main

import "fmt"

func dividir(a, b int) (quociente, resto int) {
	quociente = a / b
	resto = a % b
	return // retorno "nomeado"
}

func somar(nums ...int) int {
	total := 0
	for _, n := range nums {
		total += n
	}
	return total
}

func contador() func() int {
	c := 0
	return func() int {
		c++
		return c
	}
}

func main() {
	defer fmt.Println("isso roda por último (defer)")

	q, r := dividir(17, 5)
	fmt.Println("17/5 =", q, "resto", r)

	fmt.Println("soma:", somar(1, 2, 3))
	lista := []int{10, 20, 30}
	fmt.Println("soma da lista:", somar(lista...))

	proximo := contador()
	proximo()
	proximo()
	fmt.Println("contador:", proximo())
}
GO,
        'exercise' => [
            'prompt' => 'Implemente `estatisticas(nums ...int)` retornando mínimo, máximo e média. O `main` já está pronto.',
            'expected' => 'min=4 max=42 media=18.00',
            'starter' => <<<'GO'
package main

import "fmt"

func estatisticas(nums ...int) (min, max int, media float64) {
	// TODO
	return
}

func main() {
	mn, mx, md := estatisticas(4, 8, 15, 16, 23, 42)
	fmt.Printf("min=%d max=%d media=%.2f\n", mn, mx, md)
}
GO,
            'solution' => <<<'GO'
package main

import "fmt"

func estatisticas(nums ...int) (min, max int, media float64) {
	min, max = nums[0], nums[0]
	soma := 0
	for _, n := range nums {
		if n < min {
			min = n
		}
		if n > max {
			max = n
		}
		soma += n
	}
	media = float64(soma) / float64(len(nums))
	return
}

func main() {
	mn, mx, md := estatisticas(4, 8, 15, 16, 23, 42)
	fmt.Printf("min=%d max=%d media=%.2f\n", mn, mx, md)
}
GO,
        ],
    ],

    [
        'slug' => 'slices-e-maps',
        'level' => 'basico',
        'title' => 'Slices e maps',
        'summary' => 'As coleções do dia a dia: o "array" do PHP dividido em dois.',
        'content' => <<<'MD'
O `array` do PHP serve para tudo. Em Go ele vira dois tipos:

| PHP | Go |
|---|---|
| `[1, 2, 3]` | slice: `[]int{1, 2, 3}` |
| `['a' => 1]` | map: `map[string]int{"a": 1}` |

### Slices

- `append(s, x)` adiciona e **devolve** o slice novo: `s = append(s, x)`.
- `len(s)` dá o tamanho; `s[1:3]` recorta (do índice 1 até o 2).
- Arrays de tamanho fixo (`[3]int`) existem, mas quase sempre você usa slices.

### Maps

```go
idades := map[string]int{"ana": 30}
idades["bia"] = 25
v, ok := idades["zé"] // ok = false se a chave não existe
delete(idades, "ana")
```

> A ordem de um `range` sobre map é **aleatória** de propósito. Para ordem estável, ordene as chaves com `slices.Sorted(maps.Keys(m))`.
MD,
        'code' => <<<'GO'
package main

import (
	"fmt"
	"maps"
	"slices"
)

func main() {
	nums := []int{3, 1, 2}
	nums = append(nums, 5, 4)
	fmt.Println(nums, "len:", len(nums))
	fmt.Println("recorte [1:3]:", nums[1:3])

	slices.Sort(nums)
	fmt.Println("ordenado:", nums)
	fmt.Println("tem 5?", slices.Contains(nums, 5))

	estoque := map[string]int{"caneta": 10, "caderno": 3}
	estoque["lápis"] = 7
	delete(estoque, "caneta")

	if qtd, ok := estoque["borracha"]; !ok {
		fmt.Println("borracha não cadastrada, qtd =", qtd)
	}

	for _, item := range slices.Sorted(maps.Keys(estoque)) {
		fmt.Printf("%s: %d\n", item, estoque[item])
	}
}
GO,
        'exercise' => [
            'prompt' => 'Conte quantas vezes cada palavra aparece no texto e imprima em ordem alfabética, no formato `palavra: n`. Dica: `strings.Fields` separa por espaços.',
            'expected' => "go: 3\nrápido: 1\nsimples: 1\né: 2",
            'starter' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func main() {
	texto := "go é simples go é rápido go"
	palavras := strings.Fields(texto)
	// TODO: conte em um map[string]int e imprima ordenado
	fmt.Println(palavras)
}
GO,
            'solution' => <<<'GO'
package main

import (
	"fmt"
	"maps"
	"slices"
	"strings"
)

func main() {
	texto := "go é simples go é rápido go"
	contagem := map[string]int{}
	for _, p := range strings.Fields(texto) {
		contagem[p]++
	}
	for _, p := range slices.Sorted(maps.Keys(contagem)) {
		fmt.Printf("%s: %d\n", p, contagem[p])
	}
}
GO,
        ],
    ],

    [
        'slug' => 'strings-e-runes',
        'level' => 'basico',
        'title' => 'Strings e runes',
        'summary' => 'Bytes x caracteres, o pacote strings e strconv.',
        'content' => <<<'MD'
Uma `string` em Go é uma sequência de **bytes** em UTF-8, imutável. Isso pega muita gente com acentos:

```go
s := "olá"
len(s)                   // 4 (bytes!), "á" ocupa 2
len([]rune(s))           // 3 caracteres
```

É o mesmo problema de `strlen` x `mb_strlen` no PHP.

### rune = um caractere Unicode

`for i, r := range s` percorre por **caractere** (`rune`), não por byte.

### Pacotes úteis

- `strings`: `ToUpper`, `Contains`, `Split`, `Join`, `Replace`, `TrimSpace`, `Fields`
- `strconv`: `Atoi` (texto → int), `Itoa` (int → texto), `ParseFloat`
- `strings.Builder`: concatena muitos pedaços sem criar uma string nova a cada `+`
- `fmt.Sprintf`: como `sprintf` do PHP, devolve a string formatada
MD,
        'code' => <<<'GO'
package main

import (
	"fmt"
	"strconv"
	"strings"
)

func main() {
	s := "Olá, Gopher"
	fmt.Println("bytes:", len(s), "| caracteres:", len([]rune(s)))

	for i, r := range "Olá" {
		fmt.Printf("posição %d: %c\n", i, r)
	}

	fmt.Println(strings.ToUpper(s))
	fmt.Println(strings.Split("a,b,c", ","))
	fmt.Println(strings.Join([]string{"go", "rust", "php"}, " | "))

	n, err := strconv.Atoi("42")
	fmt.Println(n+1, err)

	var b strings.Builder
	for i := range 3 {
		b.WriteString(strconv.Itoa(i))
	}
	fmt.Println("builder:", b.String())

	msg := fmt.Sprintf("%s tem %d letras", "Go", 2)
	fmt.Println(msg)
}
GO,
        'exercise' => [
            'prompt' => 'Implemente `inverter` para inverter a string **por caracteres** (sem quebrar o acento) e imprima também a palavra em maiúsculas.',
            'expected' => "álo\nOLÁ",
            'starter' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func inverter(s string) string {
	// TODO: converta para []rune, inverta e volte para string
	return s
}

func main() {
	palavra := "olá"
	fmt.Println(inverter(palavra))
	fmt.Println(strings.ToLower(palavra)) // TODO: maiúsculas
}
GO,
            'solution' => <<<'GO'
package main

import (
	"fmt"
	"strings"
)

func inverter(s string) string {
	r := []rune(s)
	for i, j := 0, len(r)-1; i < j; i, j = i+1, j-1 {
		r[i], r[j] = r[j], r[i]
	}
	return string(r)
}

func main() {
	palavra := "olá"
	fmt.Println(inverter(palavra))
	fmt.Println(strings.ToUpper(palavra))
}
GO,
        ],
    ],
];
