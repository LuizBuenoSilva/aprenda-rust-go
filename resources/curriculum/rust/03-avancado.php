<?php

return [
    [
        'slug' => 'lifetimes-e-smart-pointers',
        'level' => 'avancado',
        'title' => 'Lifetimes e smart pointers',
        'summary' => "'a, Box, Rc e RefCell.",
        'content' => <<<'MD'
### Lifetimes

Uma referência nunca pode viver mais que o valor ao qual aponta. Quase sempre o compilador deduz isso. Quando uma função recebe **várias** referências e devolve uma, você precisa dizer de qual ela vem:

```rust
fn maior<'a>(a: &'a str, b: &'a str) -> &'a str {
    if a.len() >= b.len() { a } else { b }
}
```

Leia `'a` como "o retorno vive enquanto `a` **e** `b` viverem". Lifetimes não mudam quanto o valor vive: só **descrevem** a relação para o compilador conferir.

Structs que guardam referências também precisam: `struct Trecho<'a> { texto: &'a str }`.

### Smart pointers

| Tipo | Para quê |
|---|---|
| `Box<T>` | guarda no heap; tipos recursivos e `dyn Trait` |
| `Rc<T>` | **vários donos** do mesmo valor (contagem de referências), uma thread |
| `Arc<T>` | igual ao `Rc`, mas seguro entre threads |
| `RefCell<T>` | mutabilidade conferida em **execução** (`borrow_mut()`) |
| `Mutex<T>` | mutabilidade entre threads com trava |

O combo `Rc<RefCell<T>>` aparece quando vários pedaços do código precisam ler **e** alterar o mesmo valor. O equivalente multi-thread é `Arc<Mutex<T>>`, que você verá na próxima lição.
MD,
        'code' => <<<'RS'
use std::cell::RefCell;
use std::rc::Rc;

fn maior<'a>(a: &'a str, b: &'a str) -> &'a str {
    if a.len() >= b.len() { a } else { b }
}

struct Trecho<'a> {
    texto: &'a str,
}

impl<'a> Trecho<'a> {
    fn primeira_palavra(&self) -> &'a str {
        self.texto.split_whitespace().next().unwrap_or("")
    }
}

// Box em tipo recursivo
#[derive(Debug)]
enum Lista {
    No(i32, Box<Lista>),
    Fim,
}

fn main() {
    println!("{}", maior("laravel", "go"));

    let artigo = String::from("Ownership é o coração de Rust");
    let t = Trecho { texto: &artigo };
    println!("primeira palavra: {}", t.primeira_palavra());

    let lista = Lista::No(1, Box::new(Lista::No(2, Box::new(Lista::Fim))));
    println!("{:?}", lista);

    // Rc + RefCell: dois donos alterando o mesmo carrinho
    let carrinho = Rc::new(RefCell::new(Vec::<String>::new()));
    let sessao = Rc::clone(&carrinho);
    let checkout = Rc::clone(&carrinho);

    sessao.borrow_mut().push("caneta".into());
    checkout.borrow_mut().push("caderno".into());

    println!("itens: {:?}", carrinho.borrow());
    println!("donos: {}", Rc::strong_count(&carrinho));
}
RS,
        'exercise' => [
            'prompt' => 'Implemente `maior_palavra`, que devolve uma **referência** à maior palavra do texto (sem alocar `String`). Em empate, fica a primeira. Você vai precisar de uma lifetime.',
            'expected' => "aprendendo\nownership",
            'starter' => <<<'RS'
// TODO: adicione a lifetime e implemente
fn maior_palavra(texto: &str) -> &str {
    texto
}

fn main() {
    println!("{}", maior_palavra("estou aprendendo rust"));
    let s = String::from("ownership e borrowing");
    println!("{}", maior_palavra(&s));
}
RS,
            'solution' => <<<'RS'
fn maior_palavra<'a>(texto: &'a str) -> &'a str {
    let mut maior = "";
    for p in texto.split_whitespace() {
        if p.len() > maior.len() {
            maior = p;
        }
    }
    maior
}

fn main() {
    println!("{}", maior_palavra("estou aprendendo rust"));
    let s = String::from("ownership e borrowing");
    println!("{}", maior_palavra(&s));
}
RS,
        ],
    ],

    [
        'slug' => 'concorrencia',
        'level' => 'avancado',
        'title' => 'Concorrência sem medo',
        'summary' => 'Threads, move, channels, Arc<Mutex> e thread::scope.',
        'content' => <<<'MD'
Rust chama isso de *fearless concurrency*: as regras de ownership **impedem data races na compilação**. Se compilou, duas threads não alteram o mesmo dado sem proteção.

### Threads

```rust
let h = thread::spawn(move || {   // move: a thread toma posse do que usa
    trabalho_pesado()
});
let resultado = h.join().unwrap(); // espera e pega o retorno
```

### Channels (mpsc)

*Multiple producer, single consumer*: várias threads enviam, uma recebe. É o mesmo modelo dos channels de Go.

```rust
let (tx, rx) = mpsc::channel();
let tx2 = tx.clone();      // mais um produtor
tx.send(42).unwrap();
for v in rx { ... }        // termina quando todos os tx forem descartados
```

### Estado compartilhado: Arc<Mutex<T>>

- `Arc` permite vários donos entre threads.
- `Mutex` garante um por vez: `*m.lock().unwrap() += 1`.
- A trava é liberada sozinha quando o *guard* sai de escopo (sem `unlock` esquecido).

### thread::scope

Threads com escopo podem **emprestar** dados locais sem `Arc`, porque o Rust garante que todas terminam antes do fim do bloco.

> Para milhares de tarefas de I/O (requisições HTTP, banco), o caminho é **async/await** com Tokio. Veja a próxima lição.
MD,
        'code' => <<<'RS'
use std::sync::{mpsc, Arc, Mutex};
use std::thread;

fn main() {
    // 1) spawn + join com retorno
    let handles: Vec<_> = (1..=3)
        .map(|i| thread::spawn(move || i * i))
        .collect();
    let quadrados: Vec<i32> = handles.into_iter().map(|h| h.join().unwrap()).collect();
    println!("quadrados: {:?}", quadrados);

    // 2) channel com vários produtores
    let (tx, rx) = mpsc::channel();
    for id in 1..=3 {
        let tx = tx.clone();
        thread::spawn(move || {
            tx.send(format!("worker {id} terminou")).unwrap();
        });
    }
    drop(tx); // descarta o original para o for terminar
    let mut msgs: Vec<String> = rx.iter().collect();
    msgs.sort(); // threads terminam em qualquer ordem
    for m in msgs {
        println!("{m}");
    }

    // 3) Arc<Mutex<T>>
    let visitas = Arc::new(Mutex::new(0));
    let mut hs = vec![];
    for _ in 0..8 {
        let v = Arc::clone(&visitas);
        hs.push(thread::spawn(move || {
            for _ in 0..100 {
                *v.lock().unwrap() += 1;
            }
        }));
    }
    for h in hs {
        h.join().unwrap();
    }
    println!("visitas: {}", *visitas.lock().unwrap());

    // 4) scope: empresta `dados` sem Arc
    let dados = vec![1, 2, 3, 4];
    let (a, b) = dados.split_at(2);
    thread::scope(|s| {
        s.spawn(|| println!("metade A soma {}", a.iter().sum::<i32>()));
    });
    println!("metade B soma {}", b.iter().sum::<i32>());
}
RS,
        'exercise' => [
            'prompt' => 'Some 1..=100 em **4 threads** (25 números cada). Cada thread envia a soma parcial por um channel, e o `main` soma tudo.',
            'expected' => 'Total: 5050',
            'starter' => <<<'RS'
use std::sync::mpsc;
use std::thread;

fn main() {
    let numeros: Vec<u64> = (1..=100).collect();
    let (tx, rx) = mpsc::channel::<u64>();

    for parte in numeros.chunks(25) {
        let parte = parte.to_vec(); // cópia para a thread ser dona
        let tx = tx.clone();
        // TODO: thread::spawn(move || { ... tx.send(soma) ... });
        let _ = (parte, tx);
    }
    drop(tx);

    let total: u64 = 0; // TODO: some o que chegar em rx
    let _ = &rx;
    println!("Total: {total}");
}
RS,
            'solution' => <<<'RS'
use std::sync::mpsc;
use std::thread;

fn main() {
    let numeros: Vec<u64> = (1..=100).collect();
    let (tx, rx) = mpsc::channel::<u64>();

    for parte in numeros.chunks(25) {
        let parte = parte.to_vec();
        let tx = tx.clone();
        thread::spawn(move || {
            let soma: u64 = parte.iter().sum();
            tx.send(soma).unwrap();
        });
    }
    drop(tx);

    let total: u64 = rx.iter().sum();
    println!("Total: {total}");
}
RS,
        ],
    ],

    [
        'slug' => 'async-e-http',
        'level' => 'avancado',
        'title' => 'Async e HTTP',
        'summary' => 'async/await, Tokio, Axum e um servidor HTTP à mão.',
        'content' => <<<'MD'
### Por que async?

Threads do sistema são caras (MBs cada). Um servidor web passa a maior parte do tempo **esperando** banco e rede. Com `async`, milhares de tarefas dividem poucas threads: enquanto uma espera, outra roda.

```rust
async fn buscar_usuario(id: u64) -> Usuario { ... }

let u = buscar_usuario(1).await; // espera sem travar a thread
```

Uma `async fn` devolve uma **Future**, que só faz algo quando alguém dá `.await`. Quem executa as futures é um **runtime**. O padrão do ecossistema é o **Tokio**:

```toml
# Cargo.toml
[dependencies]
tokio = { version = "1", features = ["full"] }
```

```rust
#[tokio::main]
async fn main() {
    let (a, b) = tokio::join!(tarefa_a(), tarefa_b()); // em paralelo
}
```

### Axum

O framework web mais popular sobre Tokio. O **Laravel Rust é construído sobre Axum e Tokio**: por isso os handlers são `async fn`.

### O que fica por baixo

O editor deste curso compila um arquivo só, sem crates externas, então não roda Tokio. Para entender o que um framework faz por você, o exemplo abaixo cria um servidor HTTP **só com a biblioteca padrão**: abre uma porta, faz uma requisição para ela mesma e lê a resposta.
MD,
        'code' => <<<'RS'
use std::io::{BufRead, BufReader, Read, Write};
use std::net::{TcpListener, TcpStream};
use std::thread;

fn tratar(mut stream: TcpStream) {
    let mut linha = String::new();
    {
        let mut leitor = BufReader::new(&stream);
        leitor.read_line(&mut linha).unwrap();
        // lê e descarta os headers até a linha em branco
        loop {
            let mut h = String::new();
            if leitor.read_line(&mut h).unwrap() == 0 || h == "\r\n" {
                break;
            }
        }
    }
    // linha = "GET /posts/7 HTTP/1.1"
    let caminho = linha.split_whitespace().nth(1).unwrap_or("/");

    let (status, corpo) = match caminho.strip_prefix("/posts/") {
        Some(id) => ("200 OK", format!("{{\"id\":{id}}}")),
        None => ("404 Not Found", "{\"erro\":\"não encontrado\"}".to_string()),
    };
    let resposta = format!(
        "HTTP/1.1 {status}\r\nContent-Type: application/json\r\nContent-Length: {}\r\nConnection: close\r\n\r\n{corpo}",
        corpo.len()
    );
    stream.write_all(resposta.as_bytes()).unwrap();
}

fn requisitar(porta: u16, caminho: &str) -> String {
    let mut s = TcpStream::connect(("127.0.0.1", porta)).unwrap();
    write!(s, "GET {caminho} HTTP/1.1\r\nHost: localhost\r\n\r\n").unwrap();
    let mut resp = String::new();
    s.read_to_string(&mut resp).unwrap();
    let status = resp.lines().next().unwrap_or("").to_string();
    let corpo = resp.split("\r\n\r\n").nth(1).unwrap_or("");
    format!("{status} → {corpo}")
}

fn main() {
    let listener = TcpListener::bind("127.0.0.1:0").unwrap(); // porta livre qualquer
    let porta = listener.local_addr().unwrap().port();

    let servidor = thread::spawn(move || {
        for stream in listener.incoming().take(2) {
            tratar(stream.unwrap());
        }
    });

    println!("{}", requisitar(porta, "/posts/7"));
    println!("{}", requisitar(porta, "/usuarios"));
    servidor.join().unwrap();
}
RS,
        'exercise' => [
            'prompt' => 'Escreva o "roteador" `rotear`, que recebe a linha da requisição e devolve `(status, corpo)`. `GET /ola/{nome}` responde `200` com `Olá, {nome}!`; qualquer outra coisa responde `404` com `Não encontrado`.',
            'expected' => "200 Olá, Ana!\n404 Não encontrado\n404 Não encontrado",
            'starter' => <<<'RS'
fn rotear(linha: &str) -> (u16, String) {
    // TODO: separe método e caminho com split_whitespace
    // e use strip_prefix("/ola/")
    let _ = linha;
    (404, "Não encontrado".to_string())
}

fn main() {
    for linha in ["GET /ola/Ana HTTP/1.1", "GET /tchau HTTP/1.1", "POST /ola/Ana HTTP/1.1"] {
        let (status, corpo) = rotear(linha);
        println!("{status} {corpo}");
    }
}
RS,
            'solution' => <<<'RS'
fn rotear(linha: &str) -> (u16, String) {
    let mut partes = linha.split_whitespace();
    let metodo = partes.next().unwrap_or("");
    let caminho = partes.next().unwrap_or("");

    match (metodo, caminho.strip_prefix("/ola/")) {
        ("GET", Some(nome)) if !nome.is_empty() => (200, format!("Olá, {nome}!")),
        _ => (404, "Não encontrado".to_string()),
    }
}

fn main() {
    for linha in ["GET /ola/Ana HTTP/1.1", "GET /tchau HTTP/1.1", "POST /ola/Ana HTTP/1.1"] {
        let (status, corpo) = rotear(linha);
        println!("{status} {corpo}");
    }
}
RS,
        ],
    ],
];
