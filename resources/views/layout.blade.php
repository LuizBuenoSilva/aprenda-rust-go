<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aprenda Rust & Go') · Aprenda Rust & Go</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/styles/github-dark.min.css">
    <link rel="stylesheet" href="{{ asset('css/curso.css') }}">
</head>
<body class="tema-{{ $lang ?? 'neutro' }}">
<header class="topo">
    <a href="{{ route('home') }}" class="marca">🦀 Aprenda Rust &amp; Go 🐹</a>
    <nav>
        <a href="{{ route('trilha', 'go') }}" @class(['ativo' => ($lang ?? null) === 'go'])>Go</a>
        <a href="{{ route('trilha', 'rust') }}" @class(['ativo' => ($lang ?? null) === 'rust'])>Rust</a>
        @isset($lang)
            <a href="{{ route('playground', $lang) }}">Playground</a>
        @endisset
    </nav>
</header>

<main class="conteudo">
    @yield('content')
</main>

<footer class="rodape">
    Feito com Laravel {{ app()->version() }} · O código roda localmente com <code>go</code> e <code>rustc</code>.
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/highlight.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/go.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/languages/rust.min.js"></script>
<script src="{{ asset('js/curso.js') }}"></script>
</body>
</html>
