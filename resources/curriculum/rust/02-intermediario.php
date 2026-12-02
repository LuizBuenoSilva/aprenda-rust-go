<?php

return [
    [
        'slug' => 'ownership-e-borrowing',
        'level' => 'intermediario',
        'title' => 'Ownership e borrowing',
        'summary' => 'O conceito central de Rust: dono, empréstimo e mutabilidade.',
        'content' => <<<'MD'
Esta é **a** lição de Rust. Tudo o mais se apoia nela.

### As 3 regras do ownership

1. Cada valor tem **um dono** (uma variável).
2. Só existe **um dono por vez**.
3. Quando o dono sai de escopo, o valor é **liberado** (sem garbage collector).

### Move

```rust
let a = String::from("oi");
let b = a;            // o valor MUDA de dono: a não vale mais
println!("{a}");      // ERRO: borrow of moved value
```

Passar uma `String` para uma função também **move**. Tipos simples (`i32`, `bool`, `char`, `f64`) são `Copy`: são copiados e não movidos.

### Borrowing (empréstimo)

Para usar sem tomar posse, **empreste** com `&`:

```rust
fn tamanho(s: &str) -> usize { s.len() }
tamanho(&nome);   // nome continua sendo seu
```

### As regras do empréstimo

Ao mesmo tempo você pode ter:

- **várias** referências de leitura `&T`, **ou**
- **uma única** referência mutável `&mut T`.

Nunca as duas. É isso que elimina *data races* em tempo de compilação.

### Clone

`.clone()` faz uma cópia completa. Resolve muita briga com o compilador, mas custa memória. Use quando fizer sentido.

> Leia as mensagens de erro do compilador com calma: elas dizem exatamente o que mudar.
MD,
        'code' => <<<'RS'
fn tamanho(s: &str) -> usize {
    s.len()
}

fn adicionar_tag(s: &mut String, tag: &str) {
    s.push_str(" #");
    s.push_str(tag);
}

fn consumir(s: String) -> String {
    format!("consumi '{s}'")
}

fn main() {
    let x = 5;
    let y = x; // i32 é Copy: x continua válido
    println!("x={x} y={y}");

    let mut post = String::from("Aprendendo Rust");
    println!("{} bytes", tamanho(&post)); // empréstimo de leitura

    adicionar_tag(&mut post, "rust"); // empréstimo mutável
    println!("{post}");

    let copia = post.clone();
    let msg = consumir(post); // post foi movido aqui
    println!("{msg}");
    println!("a cópia continua: {copia}");
    // println!("{post}"); // descomente: erro "borrow of moved value"
}
RS,
        'exercise' => [
            'prompt' => 'Este código **não compila**. Ajuste as assinaturas (use `&str` e `&mut String`) e as chamadas para que compile e imprima a saída esperada.',
            'expected' => "Laravel tem 7 bytes\nLaravel!",
            'starter' => <<<'RS'
fn tamanho(s: String) -> usize {
    s.len()
}

fn exclamar(s: String) {
    s.push('!');
}

fn main() {
    let nome = String::from("Laravel");
    let n = tamanho(nome);
    println!("{} tem {} bytes", nome, n);
    exclamar(nome);
    println!("{}", nome);
}
RS,
            'solution' => <<<'RS'
fn tamanho(s: &str) -> usize {
    s.len()
}

fn exclamar(s: &mut String) {
    s.push('!');
}

fn main() {
    let mut nome = String::from("Laravel");
    let n = tamanho(&nome);
    println!("{} tem {} bytes", nome, n);
    exclamar(&mut nome);
    println!("{}", nome);
}
RS,
        ],
    ],

    [
        'slug' => 'structs-e-impl',
        'level' => 'intermediario',
        'title' => 'Structs e impl',
        'summary' => 'Dados, métodos, construtores e derive.',
        'content' => <<<'MD'
Assim como Go, Rust não tem classes. Você separa **dados** (`struct`) de **comportamento** (`impl`).

```rust
struct Usuario {
    nome: String,
    ativo: bool,
}

impl Usuario {
    fn new(nome: &str) -> Self {            // "construtor" (função associada)
        Self { nome: nome.to_string(), ativo: false }
    }
    fn saudacao(&self) -> String { ... }    // lê
    fn ativar(&mut self) { self.ativo = true; } // altera
}
```

### O primeiro parâmetro diz tudo

| Assinatura | Significado |
|---|---|
| `&self` | só leitura |
| `&mut self` | pode alterar |
| `self` | consome o valor (move) |
| nenhum | função associada: `Usuario::new(...)`, como um método `static` |

### derive

Implementa comportamentos comuns automaticamente:

```rust
#[derive(Debug, Clone, PartialEq)]
struct Ponto { x: i32, y: i32 }
```

- `Debug` permite `{:?}`
- `Clone` permite `.clone()`
- `PartialEq` permite `==`

### Visibilidade

Tudo é **privado** por padrão. Use `pub` em structs, campos e métodos para expor fora do módulo.
MD,
        'code' => <<<'RS'
use std::fmt;

#[derive(Debug, Clone, PartialEq)]
struct Post {
    id: u32,
    titulo: String,
    votos: u32,
}

impl Post {
    fn new(id: u32, titulo: &str) -> Self {
        Self { id, titulo: titulo.to_string(), votos: 0 }
    }

    fn votar(&mut self) {
        self.votos += 1;
    }

    fn popular(&self) -> bool {
        self.votos >= 2
    }
}

// Display: o __toString do Rust
impl fmt::Display for Post {
    fn fmt(&self, f: &mut fmt::Formatter) -> fmt::Result {
        write!(f, "#{} {} ({} votos)", self.id, self.titulo, self.votos)
    }
}

fn main() {
    let mut p = Post::new(1, "Aprendendo Rust");
    p.votar();
    p.votar();
    println!("{p}");
    println!("popular? {}", p.popular());
    println!("{:?}", p);

    let copia = p.clone();
    println!("iguais? {}", copia == p);
}
RS,
        'exercise' => [
            'prompt' => 'Complete o `Carrinho`: `adicionar` precisa de `&mut self` e `total` soma `preco * qtd` de cada item.',
            'expected' => "Itens: 2\nTotal: 59.80",
            'starter' => <<<'RS'
struct Item {
    nome: String,
    preco: f64,
    qtd: u32,
}

struct Carrinho {
    itens: Vec<Item>,
}

impl Carrinho {
    fn new() -> Self {
        Self { itens: Vec::new() }
    }

    // TODO: fn adicionar(...)

    fn total(&self) -> f64 {
        // TODO
        0.0
    }
}

fn main() {
    let mut c = Carrinho::new();
    // c.adicionar(Item { nome: "Caneta".into(), preco: 2.5, qtd: 4 });
    // c.adicionar(Item { nome: "Caderno".into(), preco: 49.8, qtd: 1 });
    println!("Itens: {}", c.itens.len());
    println!("Total: {:.2}", c.total());
}
RS,
            'solution' => <<<'RS'
#[allow(dead_code)]
struct Item {
    nome: String,
    preco: f64,
    qtd: u32,
}

struct Carrinho {
    itens: Vec<Item>,
}

impl Carrinho {
    fn new() -> Self {
        Self { itens: Vec::new() }
    }

    fn adicionar(&mut self, item: Item) {
        self.itens.push(item);
    }

    fn total(&self) -> f64 {
        self.itens.iter().map(|i| i.preco * i.qtd as f64).sum()
    }
}

fn main() {
    let mut c = Carrinho::new();
    c.adicionar(Item { nome: "Caneta".into(), preco: 2.5, qtd: 4 });
    c.adicionar(Item { nome: "Caderno".into(), preco: 49.8, qtd: 1 });
    println!("Itens: {}", c.itens.len());
    println!("Total: {:.2}", c.total());
}
RS,
        ],
    ],

    [
        'slug' => 'enums-e-match',
        'level' => 'intermediario',
        'title' => 'Enums e pattern matching',
        'summary' => 'Enums com dados, Option e if let.',
        'content' => <<<'MD'
Os enums de Rust são muito mais poderosos que os do PHP 8.1: **cada variante pode carregar dados diferentes**.

```rust
enum Pagamento {
    Pix,
    Cartao { parcelas: u32 },
    Boleto(String), // código de barras
}
```

E o `match` obriga você a tratar **todas** as variantes. Adicionou `Cripto` amanhã? O compilador aponta cada `match` que precisa mudar.

### Option: adeus null

Rust **não tem `null`**. Um valor que pode faltar é `Option<T>`:

```rust
enum Option<T> { Some(T), None }
```

Para usar o valor você precisa tratar o `None`. Isso elimina o famoso "Call to a member function on null".

```rust
match usuario.apelido {
    Some(a) => println!("{a}"),
    None => println!("sem apelido"),
}

if let Some(a) = usuario.apelido { ... }          // só o caso que interessa
let Some(a) = usuario.apelido else { return; };   // sai cedo se faltar
let a = usuario.apelido.unwrap_or("anônimo");     // valor padrão
```
MD,
        'code' => <<<'RS'
#[derive(Debug)]
enum Status {
    Rascunho,
    Publicado { visualizacoes: u32 },
    Arquivado(String),
}

fn descrever(s: &Status) -> String {
    match s {
        Status::Rascunho => "ainda não publicado".to_string(),
        Status::Publicado { visualizacoes } if *visualizacoes > 1000 => "viral!".to_string(),
        Status::Publicado { visualizacoes } => format!("{visualizacoes} visualizações"),
        Status::Arquivado(motivo) => format!("arquivado: {motivo}"),
    }
}

fn buscar_email(id: u32) -> Option<&'static str> {
    if id == 1 { Some("ana@ex.com") } else { None }
}

fn main() {
    let todos = [
        Status::Rascunho,
        Status::Publicado { visualizacoes: 42 },
        Status::Publicado { visualizacoes: 5000 },
        Status::Arquivado("duplicado".into()),
    ];
    for s in &todos {
        println!("{:?} → {}", s, descrever(s));
    }

    if let Some(email) = buscar_email(1) {
        println!("achei: {email}");
    }
    println!("id 2: {}", buscar_email(2).unwrap_or("não encontrado"));
    println!("maiúsculo: {:?}", buscar_email(1).map(|e| e.to_uppercase()));
}
RS,
        'exercise' => [
            'prompt' => 'Implemente `taxa` com `match`: Pix não tem taxa, Cartão cobra 2% por parcela e Boleto cobra R$ 3,50 fixo.',
            'expected' => "Pix: 0.00\nCartao { parcelas: 3 }: 6.00\nBoleto: 3.50",
            'starter' => <<<'RS'
#[derive(Debug)]
enum Pagamento {
    Pix,
    Cartao { parcelas: u32 },
    Boleto,
}

fn taxa(p: &Pagamento, valor: f64) -> f64 {
    // TODO: match p { ... }
    valor * 0.0
}

fn main() {
    let valor = 100.0;
    for p in [Pagamento::Pix, Pagamento::Cartao { parcelas: 3 }, Pagamento::Boleto] {
        println!("{:?}: {:.2}", p, taxa(&p, valor));
    }
}
RS,
            'solution' => <<<'RS'
#[derive(Debug)]
enum Pagamento {
    Pix,
    Cartao { parcelas: u32 },
    Boleto,
}

fn taxa(p: &Pagamento, valor: f64) -> f64 {
    match p {
        Pagamento::Pix => 0.0,
        Pagamento::Cartao { parcelas } => valor * 0.02 * *parcelas as f64,
        Pagamento::Boleto => 3.5,
    }
}

fn main() {
    let valor = 100.0;
    for p in [Pagamento::Pix, Pagamento::Cartao { parcelas: 3 }, Pagamento::Boleto] {
        println!("{:?}: {:.2}", p, taxa(&p, valor));
    }
}
RS,
        ],
    ],

    [
        'slug' => 'tratamento-de-erros',
        'level' => 'intermediario',
        'title' => 'Tratamento de erros',
        'summary' => 'Result, o operador ? e erros customizados.',
        'content' => <<<'MD'
Assim como Go, Rust não tem exceções. Uma função que pode falhar devolve `Result`:

```rust
enum Result<T, E> { Ok(T), Err(E) }
```

### O operador `?`

É o grande atalho. `valor?` significa: "se for `Err`, devolva o erro agora; se for `Ok`, me dê o valor".

```rust
fn ler_idade(txt: &str) -> Result<u32, std::num::ParseIntError> {
    let idade = txt.trim().parse::<u32>()?;
    Ok(idade)
}
```

Compare com o `if err != nil { return err }` de Go: mesma ideia, uma letra.

### Erros customizados

O padrão é um `enum` com as variantes de erro + `impl Display`:

```rust
enum ErroCadastro { EmailInvalido, IdadeMinima(u32) }
```

### unwrap e expect

`.unwrap()` pega o valor ou **derruba o programa** (panic) se der erro. `.expect("msg")` faz o mesmo com mensagem. Use em protótipos e testes; em código real, trate o erro ou use `?`.

> Em projetos reais, as crates `thiserror` (bibliotecas) e `anyhow` (aplicações) deixam isso mais curto.
MD,
        'code' => <<<'RS'
use std::fmt;

#[derive(Debug)]
enum ErroCadastro {
    EmailInvalido(String),
    IdadeInvalida(String),
    MenorDeIdade(u32),
}

impl fmt::Display for ErroCadastro {
    fn fmt(&self, f: &mut fmt::Formatter) -> fmt::Result {
        match self {
            ErroCadastro::EmailInvalido(e) => write!(f, "e-mail inválido: {e}"),
            ErroCadastro::IdadeInvalida(t) => write!(f, "idade não é número: {t}"),
            ErroCadastro::MenorDeIdade(i) => write!(f, "precisa ter 18+, tem {i}"),
        }
    }
}

fn validar_idade(txt: &str) -> Result<u32, ErroCadastro> {
    let idade: u32 = txt.parse().map_err(|_| ErroCadastro::IdadeInvalida(txt.into()))?;
    if idade < 18 {
        return Err(ErroCadastro::MenorDeIdade(idade));
    }
    Ok(idade)
}

fn cadastrar(email: &str, idade: &str) -> Result<String, ErroCadastro> {
    if !email.contains('@') {
        return Err(ErroCadastro::EmailInvalido(email.into()));
    }
    let idade = validar_idade(idade)?; // propaga o erro
    Ok(format!("{email} cadastrado com {idade} anos"))
}

fn main() {
    let tentativas = [("ana@ex.com", "30"), ("bia", "20"), ("caio@ex.com", "abc"), ("davi@ex.com", "15")];
    for (email, idade) in tentativas {
        match cadastrar(email, idade) {
            Ok(msg) => println!("✔ {msg}"),
            Err(e) => println!("✘ {e}"),
        }
    }
}
RS,
        'exercise' => [
            'prompt' => 'Implemente `dividir` devolvendo `Err(ErroCalc::DivisaoPorZero)` quando `b == 0.0`, e o `Display` do erro com a mensagem `divisão por zero`.',
            'expected' => "10 / 2 = 5\nerro: divisão por zero",
            'starter' => <<<'RS'
use std::fmt;

#[derive(Debug)]
enum ErroCalc {
    DivisaoPorZero,
}

impl fmt::Display for ErroCalc {
    fn fmt(&self, f: &mut fmt::Formatter) -> fmt::Result {
        write!(f, "TODO")
    }
}

fn dividir(a: f64, b: f64) -> Result<f64, ErroCalc> {
    // TODO
    Ok(a / b)
}

fn main() {
    for (a, b) in [(10.0, 2.0), (1.0, 0.0)] {
        match dividir(a, b) {
            Ok(r) => println!("{a} / {b} = {r}"),
            Err(e) => println!("erro: {e}"),
        }
    }
}
RS,
            'solution' => <<<'RS'
use std::fmt;

#[derive(Debug)]
enum ErroCalc {
    DivisaoPorZero,
}

impl fmt::Display for ErroCalc {
    fn fmt(&self, f: &mut fmt::Formatter) -> fmt::Result {
        match self {
            ErroCalc::DivisaoPorZero => write!(f, "divisão por zero"),
        }
    }
}

fn dividir(a: f64, b: f64) -> Result<f64, ErroCalc> {
    if b == 0.0 {
        return Err(ErroCalc::DivisaoPorZero);
    }
    Ok(a / b)
}

fn main() {
    for (a, b) in [(10.0, 2.0), (1.0, 0.0)] {
        match dividir(a, b) {
            Ok(r) => println!("{a} / {b} = {r}"),
            Err(e) => println!("erro: {e}"),
        }
    }
}
RS,
        ],
    ],

    [
        'slug' => 'traits',
        'level' => 'intermediario',
        'title' => 'Traits',
        'summary' => 'Interfaces de Rust: impl Trait, dyn Trait e métodos padrão.',
        'content' => <<<'MD'
Uma `trait` define comportamento compartilhado, como uma `interface` do PHP. Mas pode ter **métodos com implementação padrão**, parecido com uma `trait` do PHP.

```rust
trait Notificador {
    fn enviar(&self, msg: &str) -> String;
    fn urgente(&self, msg: &str) -> String {      // padrão
        self.enviar(&msg.to_uppercase())
    }
}

impl Notificador for Email { fn enviar(...) { ... } }
```

Diferente de Go, a implementação é **explícita** (`impl X for Y`), como o `implements` do PHP.

### Usando traits como tipo

| Forma | Quando |
|---|---|
| `fn f(x: &impl Forma)` | genérico, resolvido na compilação (mais rápido) |
| `fn f<T: Forma>(x: &T)` | mesma coisa, sintaxe longa |
| `Vec<Box<dyn Forma>>` | tipos diferentes na mesma lista (decidido em execução) |

### Traits da biblioteca padrão

`Display` (`{}`), `Debug` (`{:?}`), `Clone`, `PartialEq` (`==`), `PartialOrd` (`<`), `Default`, `From`/`Into` (conversões), `Iterator`. Implementar essas traits faz seu tipo funcionar com o resto da linguagem.
MD,
        'code' => <<<'RS'
trait Notificador {
    fn canal(&self) -> String;
    fn enviar(&self, msg: &str) -> String {
        format!("[{}] {}", self.canal(), msg)
    }
}

struct Email {
    para: String,
}
struct Sms;

impl Notificador for Email {
    fn canal(&self) -> String {
        format!("email:{}", self.para)
    }
}

impl Notificador for Sms {
    fn canal(&self) -> String {
        "sms".into()
    }
    fn enviar(&self, msg: &str) -> String {
        format!("[sms] {}", &msg[..msg.len().min(10)]) // SMS corta em 10 bytes
    }
}

fn notificar_todos(canais: &[Box<dyn Notificador>], msg: &str) {
    for c in canais {
        println!("{}", c.enviar(msg));
    }
}

#[derive(Debug, Default)]
struct Config {
    debug: bool,
    tentativas: u32,
}

fn main() {
    let canais: Vec<Box<dyn Notificador>> = vec![
        Box::new(Email { para: "ana@ex.com".into() }),
        Box::new(Sms),
    ];
    notificar_todos(&canais, "pedido enviado hoje");

    let c = Config::default();
    println!("{:?}", c);
    println!("{} {}", c.debug, c.tentativas);
}
RS,
        'exercise' => [
            'prompt' => 'Crie `Retangulo { largura, altura }` e `Circulo { raio }` e implemente a trait `Forma` para os dois. Use `std::f64::consts::PI`.',
            'expected' => "retângulo: 12.00\ncírculo: 3.14\nTotal: 15.14",
            'starter' => <<<'RS'
trait Forma {
    fn area(&self) -> f64;
    fn nome(&self) -> String;
}

// TODO: structs Retangulo e Circulo + impl Forma for ...

fn main() {
    let formas: Vec<Box<dyn Forma>> = vec![
        // Box::new(Retangulo { largura: 3.0, altura: 4.0 }),
        // Box::new(Circulo { raio: 1.0 }),
    ];
    let mut total = 0.0;
    for f in &formas {
        println!("{}: {:.2}", f.nome(), f.area());
        total += f.area();
    }
    println!("Total: {:.2}", total);
}
RS,
            'solution' => <<<'RS'
use std::f64::consts::PI;

trait Forma {
    fn area(&self) -> f64;
    fn nome(&self) -> String;
}

struct Retangulo {
    largura: f64,
    altura: f64,
}

struct Circulo {
    raio: f64,
}

impl Forma for Retangulo {
    fn area(&self) -> f64 {
        self.largura * self.altura
    }
    fn nome(&self) -> String {
        "retângulo".into()
    }
}

impl Forma for Circulo {
    fn area(&self) -> f64 {
        PI * self.raio * self.raio
    }
    fn nome(&self) -> String {
        "círculo".into()
    }
}

fn main() {
    let formas: Vec<Box<dyn Forma>> = vec![
        Box::new(Retangulo { largura: 3.0, altura: 4.0 }),
        Box::new(Circulo { raio: 1.0 }),
    ];
    let mut total = 0.0;
    for f in &formas {
        println!("{}: {:.2}", f.nome(), f.area());
        total += f.area();
    }
    println!("Total: {:.2}", total);
}
RS,
        ],
    ],

    [
        'slug' => 'generics-e-iteradores',
        'level' => 'intermediario',
        'title' => 'Generics e iteradores próprios',
        'summary' => 'Trait bounds, impl Iterator e adaptadores avançados.',
        'content' => <<<'MD'
### Generics com trait bounds

```rust
fn maior<T: PartialOrd + Copy>(itens: &[T]) -> Option<T> { ... }
```

Leia: "para qualquer tipo `T` que dá para **comparar** e **copiar**". Sem o bound, o compilador não deixa usar `>`. Com muitos bounds, use `where`:

```rust
fn resumo<T>(x: T) -> String
where
    T: std::fmt::Display + Clone,
{ ... }
```

Generics em Rust têm **custo zero**: o compilador gera uma versão para cada tipo usado (monomorfização).

### Seu próprio iterador

Implemente a trait `Iterator` (só o método `next`) e ganhe de graça `map`, `filter`, `take`, `sum`, `collect`...

### Adaptadores que valem ouro

| Método | Faz |
|---|---|
| `enumerate()` | (índice, valor) |
| `zip(outro)` | junta dois iteradores em pares |
| `filter_map(f)` | filtra e transforma (descarta `None`) |
| `fold(ini, f)` | reduz a um valor (`reduce` da Collection) |
| `take(n)` / `skip(n)` | limita / pula |
| `chain(outro)` | concatena |
| `windows(n)` | janelas deslizantes em slices |
MD,
        'code' => <<<'RS'
use std::fmt::Display;

fn listar<T: Display>(itens: &[T]) -> String {
    itens.iter().map(|i| i.to_string()).collect::<Vec<_>>().join(", ")
}

// Iterador próprio: sequência de Fibonacci infinita
struct Fibonacci {
    atual: u64,
    proximo: u64,
}

impl Iterator for Fibonacci {
    type Item = u64;
    fn next(&mut self) -> Option<u64> {
        let v = self.atual;
        self.atual = self.proximo;
        self.proximo += v;
        Some(v)
    }
}

fn main() {
    println!("{}", listar(&[1, 2, 3]));
    println!("{}", listar(&["go", "rust"]));

    let fib = Fibonacci { atual: 0, proximo: 1 };
    let primeiros: Vec<u64> = fib.take(10).collect();
    println!("fibonacci: {:?}", primeiros);

    let pares_fib: u64 = Fibonacci { atual: 0, proximo: 1 }
        .take_while(|&n| n < 100)
        .filter(|n| n % 2 == 0)
        .sum();
    println!("soma dos pares < 100: {pares_fib}");

    let entradas = ["10", "x", "30"];
    let numeros: Vec<i32> = entradas.iter().filter_map(|s| s.parse().ok()).collect();
    println!("válidos: {:?}", numeros);

    let nomes = ["ana", "bia"];
    let idades = [30, 25];
    for (n, i) in nomes.iter().zip(idades) {
        println!("{n} tem {i}");
    }

    let produto = (1..=5).fold(1, |acc, n| acc * n);
    println!("5! = {produto}");
}
RS,
        'exercise' => [
            'prompt' => 'Implemente a função genérica `maior` que devolve `Some(maior item)` ou `None` para lista vazia. Ela deve funcionar com números, decimais e textos.',
            'expected' => "Some(42)\nSome(9.5)\nSome(\"rust\")\nNone",
            'starter' => <<<'RS'
fn maior<T: PartialOrd + Copy>(itens: &[T]) -> Option<T> {
    // TODO
    None
}

fn main() {
    println!("{:?}", maior(&[4, 42, 8]));
    println!("{:?}", maior(&[1.5, 9.5, 3.0]));
    println!("{:?}", maior(&["go", "rust", "php"]));
    let vazio: [i32; 0] = [];
    println!("{:?}", maior(&vazio));
}
RS,
            'solution' => <<<'RS'
fn maior<T: PartialOrd + Copy>(itens: &[T]) -> Option<T> {
    let mut it = itens.iter();
    let mut m = *it.next()?;
    for &x in it {
        if x > m {
            m = x;
        }
    }
    Some(m)
}

fn main() {
    println!("{:?}", maior(&[4, 42, 8]));
    println!("{:?}", maior(&[1.5, 9.5, 3.0]));
    println!("{:?}", maior(&["go", "rust", "php"]));
    let vazio: [i32; 0] = [];
    println!("{:?}", maior(&vazio));
}
RS,
        ],
    ],

    [
        'slug' => 'modulos-cargo-testes',
        'level' => 'intermediario',
        'title' => 'Módulos, Cargo e testes',
        'summary' => 'mod, pub, use, crates e #[test].',
        'content' => <<<'MD'
### Cargo

| Composer / Artisan | Cargo |
|---|---|
| `composer.json` | `Cargo.toml` |
| `composer.lock` | `Cargo.lock` |
| `composer require x` | `cargo add x` |
| Packagist | crates.io |
| `php artisan test` | `cargo test` |
| PHP CS Fixer / Pint | `cargo fmt` |
| PHPStan | `cargo clippy` |

### Módulos

```rust
mod texto {               // pode virar o arquivo src/texto.rs
    pub fn slug(s: &str) -> String { ... }
    fn interno() {}       // privado ao módulo
}

use texto::slug;          // como o `use` do PHP
```

Em um projeto, `mod texto;` em `main.rs` carrega `src/texto.rs`. `crate::` é a raiz do seu projeto.

### Testes ficam no mesmo arquivo

```rust
#[cfg(test)]           // só compila em `cargo test`
mod tests {
    use super::*;

    #[test]
    fn gera_slug() {
        assert_eq!(slug("Olá Mundo"), "olá-mundo");
    }
}
```

`assert!`, `assert_eq!` e `assert_ne!` são os asserts. Testes de integração ficam na pasta `tests/`.

No editor abaixo simulamos os asserts dentro do `main`.
MD,
        'code' => <<<'RS'
mod financeiro {
    pub const TAXA_PADRAO: f64 = 0.1;

    pub fn com_taxa(valor: f64) -> f64 {
        arredondar(valor * (1.0 + TAXA_PADRAO))
    }

    fn arredondar(v: f64) -> f64 {
        (v * 100.0).round() / 100.0
    }

    pub mod moeda {
        pub fn formatar(v: f64) -> String {
            format!("R$ {:.2}", v).replace('.', ",")
        }
    }
}

use financeiro::moeda::formatar;

fn main() {
    let v = financeiro::com_taxa(19.9);
    println!("{}", formatar(v));
    // financeiro::arredondar(1.0); // erro: função privada

    assert_eq!(financeiro::com_taxa(100.0), 110.0);
    assert_eq!(formatar(5.0), "R$ 5,00");
    println!("todos os asserts passaram");
}
RS,
        'exercise' => [
            'prompt' => 'Dentro do módulo `texto`, implemente a função pública `slug`: minúsculas, espaços extras removidos e palavras unidas por `-`.',
            'expected' => "aprendendo-rust-com-laravel ok\nrust-e-go ok\nphp ok",
            'starter' => <<<'RS'
mod texto {
    pub fn slug(s: &str) -> String {
        // TODO: dica: to_lowercase, split_whitespace, collect::<Vec<_>>, join
        s.trim().to_string()
    }
}

fn main() {
    let casos = [
        ("Aprendendo Rust com Laravel", "aprendendo-rust-com-laravel"),
        ("  Rust   e  Go  ", "rust-e-go"),
        ("PHP", "php"),
    ];
    for (entrada, esperado) in casos {
        let got = texto::slug(entrada);
        let status = if got == esperado { "ok" } else { "FALHOU" };
        println!("{got} {status}");
    }
}
RS,
            'solution' => <<<'RS'
mod texto {
    pub fn slug(s: &str) -> String {
        s.to_lowercase().split_whitespace().collect::<Vec<_>>().join("-")
    }
}

fn main() {
    let casos = [
        ("Aprendendo Rust com Laravel", "aprendendo-rust-com-laravel"),
        ("  Rust   e  Go  ", "rust-e-go"),
        ("PHP", "php"),
    ];
    for (entrada, esperado) in casos {
        let got = texto::slug(entrada);
        let status = if got == esperado { "ok" } else { "FALHOU" };
        println!("{got} {status}");
    }
}
RS,
        ],
    ],
];
