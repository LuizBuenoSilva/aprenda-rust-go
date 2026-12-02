@extends('layout')

@section('title', 'Início')

@section('content')
    <section class="hero">
        <h1>Rust e Go do básico ao avançado</h1>
        <p>Feito para quem vem do PHP e do Laravel. Cada lição compara com o que você já conhece, traz um exemplo que você edita e executa aqui mesmo e termina com um exercício corrigido automaticamente. A última parte de cada trilha mostra o <strong>Laravel Go</strong> e o <strong>Laravel Rust</strong>.</p>
    </section>

    <section class="trilhas">
        @foreach ($trilhas as $lang => $t)
            @php($pct = $t['total'] ? round($t['feitas'] / $t['total'] * 100) : 0)
            <a class="cartao-trilha trilha-{{ $lang }}" href="{{ route('trilha', $lang) }}">
                <span class="icone">{{ $lang === 'go' ? '🐹' : '🦀' }}</span>
                <h2>{{ $t['name'] }}</h2>
                <p>{{ $t['tagline'] }}</p>
                <div class="barra"><span style="width: {{ $pct }}%"></span></div>
                <small>{{ $t['feitas'] }} de {{ $t['total'] }} lições concluídas</small>
            </a>
        @endforeach
    </section>

    <section class="dicas">
        <h3>Por onde começar?</h3>
        <ul>
            <li><strong>Go</strong> é mais simples de aprender: poucos conceitos, compila rápido. Ótimo primeiro passo.</li>
            <li><strong>Rust</strong> exige mais no começo (ownership), mas o compilador te ensina e pega bugs antes de rodar.</li>
            <li>Dá para fazer as duas trilhas em paralelo: as lições têm a mesma ordem e os mesmos exercícios, então você compara as soluções.</li>
        </ul>
        <form method="POST" action="{{ route('resetar') }}" onsubmit="return confirm('Apagar todo o progresso?')">
            @csrf
            <button class="botao-link" type="submit">Zerar progresso</button>
        </form>
    </section>
@endsection
