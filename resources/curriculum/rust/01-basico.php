<?php

return [
    [
        'slug' => 'ola-mundo',
        'level' => 'basico',
        'title' => 'Olá, mundo',
        'summary' => 'fn main, println! e o que o compilador faz por você.',
        'content' => <<<'MD'
Rust é **compilada**, tem **tipagem estática** e **não tem garbage collector**: a memória é liberada no momento certo graças a regras checadas pelo compilador (o famoso *ownership*, que você verá adiante). Resultado: velocidade de C com segurança de memória.

### Anatomia

```rust
fn main() {
    println!("Olá, mundo!");
}
```

- `fn main()` é o ponto de entrada.
- `println!` tem `!` porque é uma **macro**, não uma função. Macros geram código na compilação.
- Toda instrução termina com `;`.

### Formatação

| Rust | Significado |
|---|---|
| `{}` | exibe o valor (trait `Display`) |
| `{:?}` | exibe para debug (como `var_dump`) |
| `{nome}` | usa a variável `nome` direto |
| `{:.2}` | duas casas decimais |

### Na sua máquina

```bash
cargo new meuapp   # cria projeto (Cargo = Composer + Artisan do Rust)
cargo run          # compila e roda
cargo build --release
```

### Comparando com PHP

```php
<?php
echo "Olá, mundo!\n";
printf("%s tem %d anos\n", "Rust", 2026 - 2015);
```

> Dica: **Ctrl+Enter** executa o código. A primeira compilação de Rust leva alguns segundos.
MD,
        'code' => <<<'RS'
fn main() {
    println!("Olá, mundo!");

    let linguagem = "Rust";
    let idade = 2026 - 2015;
    println!("{} tem {} anos", linguagem, idade);
    println!("{linguagem} tem {idade} anos"); // variável direto na string

    println!("Debug: {:?}", ("tupla", 1, true));
    println!("Pi: {:.2}", 3.14159);
}
RS,
        'exercise' => [
            'prompt' => 'Imprima exatamente as duas linhas abaixo. Na segunda, deixe o Rust calcular a soma.',
            'expected' => "Estou aprendendo Rust\n7 + 5 = 12",
            'starter' => <<<'RS'
fn main() {
    println!("troque esta linha");
}
RS,
            'solution' => <<<'RS'
fn main() {
    println!("Estou aprendendo Rust");
    println!("{} + {} = {}", 7, 5, 7 + 5);
}
RS,
        ],
    ],

    [
        'slug' => 'variaveis-e-tipos',
        'level' => 'basico',
        'title' => 'Variáveis e tipos',
        'summary' => 'let, mut, shadowing, tipos numéricos, tuplas e as.',
        'content' => <<<'MD'
### Imutável por padrão

```rust
let x = 5;
x = 6;        // ERRO: x é imutável
let mut y = 5;
y = 6;        // ok
```

Isso é o contrário do PHP, onde tudo pode mudar. Em Rust você **pede** mutabilidade com `mut`.

### Shadowing

Dá para declarar de novo com o mesmo nome, até com outro tipo:

```rust
let entrada = "42";
let entrada: i32 = entrada.parse().unwrap();
```

### Tipos

| Categoria | Tipos |
|---|---|
| inteiros com sinal | `i8` `i16` `i32` `i64` `i128` `isize` |
| inteiros sem sinal | `u8` `u16` `u32` `u64` `u128` `usize` |
| decimais | `f32` `f64` |
| outros | `bool`, `char` (um caractere Unicode) |
| compostos | tupla `(i32, &str)`, array `[i32; 3]` |

### Conversão com `as`

Rust nunca converte sozinho: `quantidade as f64 * preco`.

### Constantes

`const TAXA: f64 = 0.1;` sempre com tipo e em MAIÚSCULAS.

> Variável sem uso gera **aviso** (não erro). Comece o nome com `_` para silenciar.
MD,
        'code' => <<<'RS'
const PI: f64 = 3.14159;

fn main() {
    let nome = "Laravel";
    let versao: u32 = 12;
    let mut preco = 19.9;
    preco += 0.1;

    println!("{nome} {versao} {preco}");

    // conversão explícita
    let total = versao as f64 * preco;
    println!("Total: {:.2}", total);
    println!("Pi: {PI}");

    // shadowing
    let entrada = "42";
    let entrada: i32 = entrada.parse().unwrap();
    println!("entrada + 1 = {}", entrada + 1);

    // tuplas e desestruturação
    let ponto = (3, 4);
    let (x, y) = ponto;
    println!("x={x} y={y} | primeiro={}", ponto.0);

    let letra: char = 'ç';
    let array = [10, 20, 30];
    println!("{letra} {:?} tamanho {}", array, array.len());
}
RS,
        'exercise' => [
            'prompt' => 'Calcule `preco * quantidade` com 10% de desconto e imprima com duas casas decimais. Atenção: `quantidade` é inteiro.',
            'expected' => 'Total com desconto: 134.73',
            'starter' => <<<'RS'
fn main() {
    let preco = 49.9;
    let quantidade = 3;
    // TODO: calcule o total com 10% de desconto
    // e imprima: Total com desconto: 134.73
    println!("{preco} {quantidade}");
}
RS,
            'solution' => <<<'RS'
fn main() {
    let preco = 49.9;
    let quantidade = 3;
    let total = preco * quantidade as f64 * 0.9;
    println!("Total com desconto: {:.2}", total);
}
RS,
        ],
    ],

    [
        'slug' => 'controle-de-fluxo',
        'level' => 'basico',
        'title' => 'Controle de fluxo',
        'summary' => 'if como expressão, loop, while, for e match.',
        'content' => <<<'MD'
### Quase tudo é expressão

Em Rust, `if` **devolve valor** (sem ternário, porque não precisa):

```rust
let status = if idade >= 18 { "maior" } else { "menor" };
```

Repare: a última linha do bloco, **sem `;`**, é o valor devolvido.

### Laços

```rust
loop { break; }              // infinito; break pode devolver valor
while n < 10 { n += 1; }
for i in 1..=5 { }           // 1 a 5 (inclusive)
for i in 0..5 { }            // 0 a 4
for item in &lista { }       // como foreach
```

### match: o switch turbinado

```rust
match nota {
    9..=10 => "A",
    7 | 8 => "B",
    n if n < 0 => "inválida",
    _ => "C",          // _ = qualquer outro (obrigatório cobrir tudo)
}
```

O `match` do PHP 8 se inspirou nele. A diferença é que Rust **obriga** a tratar todos os casos possíveis; esquecer um é erro de compilação.
MD,
        'code' => <<<'RS'
fn main() {
    let idade = 20;
    let status = if idade >= 18 { "maior" } else { "menor" };
    println!("status: {status}");

    let mut tentativas = 0;
    let resultado = loop {
        tentativas += 1;
        if tentativas == 3 {
            break tentativas * 10; // loop devolve valor
        }
    };
    println!("resultado: {resultado}");

    for i in (1..=3).rev() {
        println!("contagem: {i}");
    }

    let frutas = ["maçã", "banana", "uva"];
    for (i, f) in frutas.iter().enumerate() {
        println!("{i}: {f}");
    }

    for nota in [10, 8, 5, -1] {
        let conceito = match nota {
            9..=10 => "A",
            7 | 8 => "B",
            n if n < 0 => "inválida",
            _ => "C",
        };
        println!("nota {nota} → {conceito}");
    }
}
RS,
        'exercise' => [
            'prompt' => 'Faça o **FizzBuzz** de 1 a 15 usando `match` sobre a tupla `(i % 3, i % 5)`.',
            'expected' => "1\n2\nFizz\n4\nBuzz\nFizz\n7\n8\nFizz\nBuzz\n11\nFizz\n13\n14\nFizzBuzz",
            'starter' => <<<'RS'
fn main() {
    for i in 1..=15 {
        // TODO: match (i % 3, i % 5) { (0, 0) => ..., }
        println!("{i}");
    }
}
RS,
            'solution' => <<<'RS'
fn main() {
    for i in 1..=15 {
        match (i % 3, i % 5) {
            (0, 0) => println!("FizzBuzz"),
            (0, _) => println!("Fizz"),
            (_, 0) => println!("Buzz"),
            _ => println!("{i}"),
        }
    }
}
RS,
        ],
    ],

    [
        'slug' => 'funcoes-e-closures',
        'level' => 'basico',
        'title' => 'Funções e closures',
        'summary' => 'Assinaturas, retorno por expressão, tuplas e closures.',
        'content' => <<<'MD'
### Assinatura

```rust
fn soma(a: i32, b: i32) -> i32 {
    a + b      // sem ; = valor de retorno
}
```

Os tipos dos parâmetros são **obrigatórios**. `return` existe, mas é usado só para sair mais cedo.

### Vários valores? Tupla

```rust
fn dividir(a: i32, b: i32) -> (i32, i32) {
    (a / b, a % b)
}
let (q, r) = dividir(7, 2);
```

### Closures

```rust
let dobro = |x| x * 2;
let taxa = 0.1;
let com_taxa = |v: f64| v * (1.0 + taxa); // captura `taxa`
```

São como `fn ($x) => $x * 2` do PHP. Com `move |x| ...` a closure **toma posse** das variáveis capturadas, o que é importante para threads.

### Rust não tem

- parâmetros opcionais / valor padrão (use `Option` ou o padrão builder)
- sobrecarga de funções
- funções variádicas (use um slice `&[i32]`)
MD,
        'code' => <<<'RS'
fn dividir(a: i32, b: i32) -> (i32, i32) {
    (a / b, a % b)
}

fn somar(nums: &[i32]) -> i32 {
    let mut total = 0;
    for n in nums {
        total += n;
    }
    total
}

fn aplicar<F: Fn(i32) -> i32>(f: F, valor: i32) -> i32 {
    f(valor)
}

fn main() {
    let (q, r) = dividir(17, 5);
    println!("17/5 = {q} resto {r}");

    println!("soma: {}", somar(&[1, 2, 3]));

    let fator = 3;
    let triplo = |x| x * fator; // captura `fator`
    println!("triplo de 7: {}", aplicar(triplo, 7));

    let mut contador = 0;
    let mut incrementar = || contador += 1; // closure que altera: FnMut
    incrementar();
    incrementar();
    println!("contador: {contador}");
}
RS,
        'exercise' => [
            'prompt' => 'Implemente `estatisticas(nums: &[i32]) -> (i32, i32, f64)` devolvendo mínimo, máximo e média.',
            'expected' => 'min=4 max=42 media=18.00',
            'starter' => <<<'RS'
fn estatisticas(nums: &[i32]) -> (i32, i32, f64) {
    // TODO
    (0, 0, 0.0)
}

fn main() {
    let (mn, mx, md) = estatisticas(&[4, 8, 15, 16, 23, 42]);
    println!("min={mn} max={mx} media={md:.2}");
}
RS,
            'solution' => <<<'RS'
fn estatisticas(nums: &[i32]) -> (i32, i32, f64) {
    let mut min = nums[0];
    let mut max = nums[0];
    let mut soma = 0;
    for &n in nums {
        if n < min {
            min = n;
        }
        if n > max {
            max = n;
        }
        soma += n;
    }
    (min, max, soma as f64 / nums.len() as f64)
}

fn main() {
    let (mn, mx, md) = estatisticas(&[4, 8, 15, 16, 23, 42]);
    println!("min={mn} max={mx} media={md:.2}");
}
RS,
        ],
    ],

    [
        'slug' => 'colecoes-e-iteradores',
        'level' => 'basico',
        'title' => 'Coleções e iteradores',
        'summary' => 'Vec, HashMap, BTreeMap e a cadeia iter → map → collect.',
        'content' => <<<'MD'
| PHP | Rust |
|---|---|
| `[1, 2, 3]` | `Vec<i32>`: `vec![1, 2, 3]` |
| `['a' => 1]` | `HashMap<String, i32>` (sem ordem) |
| `ksort($arr)` | `BTreeMap` (sempre ordenado pela chave) |

### Vec

```rust
let mut v = vec![3, 1, 2];
v.push(4);
v.sort();
v.len();
v.get(10)   // Option: None em vez de erro
```

### Iteradores: a sua Collection

O Rust tem o encadeamento que você usa no `collect()` do Laravel, e com custo zero:

```php
collect($nums)->filter(fn ($n) => $n % 2 == 0)->map(fn ($n) => $n * $n)->sum();
```

```rust
nums.iter().filter(|n| *n % 2 == 0).map(|n| n * n).sum::<i32>()
```

Iteradores são **preguiçosos**: nada roda até um consumidor como `sum`, `collect`, `count` ou `for`.

### HashMap e entry

```rust
*contagem.entry(palavra).or_insert(0) += 1;
```

"Pega a entrada; se não existir, insere 0; soma 1." É o padrão para contar coisas.
MD,
        'code' => <<<'RS'
use std::collections::HashMap;

fn main() {
    let mut nums = vec![5, 3, 8, 1, 4, 6];
    nums.push(2);
    nums.sort();
    println!("{:?} (len {})", nums, nums.len());
    println!("fatia [1..3]: {:?}", &nums[1..3]);
    println!("get(99): {:?}", nums.get(99));

    let soma_quadrados_pares: i32 = nums.iter().filter(|n| *n % 2 == 0).map(|n| n * n).sum();
    println!("soma dos quadrados pares: {soma_quadrados_pares}");

    let dobrados: Vec<i32> = nums.iter().map(|n| n * 2).collect();
    println!("dobrados: {:?}", dobrados);

    let mut estoque: HashMap<&str, u32> = HashMap::new();
    estoque.insert("caneta", 10);
    estoque.insert("caderno", 3);
    if let Some(qtd) = estoque.get("caneta") {
        println!("canetas: {qtd}");
    }
    println!("tem borracha? {}", estoque.contains_key("borracha"));
}
RS,
        'exercise' => [
            'prompt' => 'Conte as palavras do texto e imprima em ordem alfabética no formato `palavra: n`. Use `BTreeMap` (já ordenado) e `split_whitespace()`.',
            'expected' => "go: 3\nrápido: 1\nsimples: 1\né: 2",
            'starter' => <<<'RS'
use std::collections::BTreeMap;

fn main() {
    let texto = "go é simples go é rápido go";
    let mut contagem: BTreeMap<&str, u32> = BTreeMap::new();
    // TODO: percorra texto.split_whitespace() e conte
    for (palavra, n) in &contagem {
        println!("{palavra}: {n}");
    }
    println!("{texto}");
}
RS,
            'solution' => <<<'RS'
use std::collections::BTreeMap;

fn main() {
    let texto = "go é simples go é rápido go";
    let mut contagem: BTreeMap<&str, u32> = BTreeMap::new();
    for palavra in texto.split_whitespace() {
        *contagem.entry(palavra).or_insert(0) += 1;
    }
    for (palavra, n) in &contagem {
        println!("{palavra}: {n}");
    }
}
RS,
        ],
    ],

    [
        'slug' => 'strings',
        'level' => 'basico',
        'title' => 'String e &str',
        'summary' => 'Os dois tipos de texto e por que existem.',
        'content' => <<<'MD'
Rust tem dois tipos de texto, e isso confunde todo iniciante:

| Tipo | O que é | Analogia |
|---|---|---|
| `String` | texto **dono** dos dados, pode crescer | um arquivo que é seu |
| `&str` | **referência** emprestada a um texto | um link para o arquivo |

```rust
let literal: &str = "olá";          // literais são &str
let mut dono: String = String::from("olá");
dono.push_str(", mundo");           // só String pode crescer
let emprestado: &str = &dono;       // String vira &str de graça
```

**Regra prática:** parâmetros de função recebem `&str`; structs que guardam texto usam `String`.

### Bytes x caracteres

Como em Go, `len()` conta **bytes** UTF-8: `"olá".len()` é 4. Para caracteres use `.chars().count()`. E `s[0]` não compila: indexar texto UTF-8 por byte poderia cortar um caractere ao meio.

### Úteis

`to_uppercase`, `trim`, `split`, `replace`, `contains`, `starts_with`, `format!` (o `sprintf`), `parse::<i32>()`, `chars().rev()`.
MD,
        'code' => <<<'RS'
fn saudar(nome: &str) -> String {
    format!("Olá, {nome}!")
}

fn main() {
    let s = "Olá, Rustacean";
    println!("bytes: {} | caracteres: {}", s.len(), s.chars().count());

    let mut dono = String::from("Laravel");
    dono.push_str(" + Rust");
    dono.push('!');
    println!("{dono}");

    println!("{}", saudar("Ana"));    // &str literal
    println!("{}", saudar(&dono));    // &String vira &str

    for (i, c) in "Olá".char_indices() {
        println!("byte {i}: {c}");
    }

    let partes: Vec<&str> = "a,b,c".split(',').collect();
    println!("{:?} | {}", partes, partes.join(" | "));
    println!("{}", "  espaços  ".trim());

    let n: i32 = "42".parse().unwrap();
    println!("{}", n + 1);
}
RS,
        'exercise' => [
            'prompt' => 'Implemente `inverter` por caracteres (sem quebrar o acento) e imprima a palavra em maiúsculas.',
            'expected' => "álo\nOLÁ",
            'starter' => <<<'RS'
fn inverter(s: &str) -> String {
    // TODO: dica: s.chars().rev().collect()
    s.to_string()
}

fn main() {
    let palavra = "olá";
    println!("{}", inverter(palavra));
    println!("{}", palavra.to_lowercase()); // TODO: maiúsculas
}
RS,
            'solution' => <<<'RS'
fn inverter(s: &str) -> String {
    s.chars().rev().collect()
}

fn main() {
    let palavra = "olá";
    println!("{}", inverter(palavra));
    println!("{}", palavra.to_uppercase());
}
RS,
        ],
    ],
];
