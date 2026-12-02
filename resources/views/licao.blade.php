@extends('layout')

@section('title', $licao['title'].' ('.$info['name'].')')

@section('content')
    <nav class="migalhas">
        <a href="{{ route('trilha', $lang) }}">{{ $info['name'] }}</a> ›
        {{ \App\Support\Curriculum::LEVELS[$licao['level']] }} ›
        Lição {{ $licao['number'] }} de {{ $total }}
    </nav>

    <article class="licao">
        <h1>
            {{ $licao['title'] }}
            @if ($progresso?->completed_at)
                <span class="concluida">✓ concluída</span>
            @endif
        </h1>
        <p class="resumo">{{ $licao['summary'] }}</p>

        <div class="markdown">
            {!! \App\Support\Curriculum::markdown($licao['content']) !!}
        </div>

        @if (! empty($licao['docs']))
            <p class="doc-link">📖 Documentação oficial: <a href="{{ $licao['docs'] }}" target="_blank" rel="noopener">{{ $licao['docs'] }}</a></p>
        @endif
    </article>

    @if ($licao['runnable'])
        <section class="bloco">
            <h2>▶ Exemplo para executar</h2>
            <p class="ajuda">Edite à vontade e execute. <kbd>Ctrl</kbd> + <kbd>Enter</kbd> também roda.</p>
            <div class="editor" data-lang="{{ $lang }}">
                <textarea spellcheck="false" class="codigo">{{ $licao['code'] }}</textarea>
                <div class="acoes">
                    <button type="button" class="botao" data-acao="executar">Executar</button>
                    <button type="button" class="botao secundario" data-acao="restaurar">Restaurar</button>
                    <span class="status"></span>
                </div>
                <pre class="saida" hidden></pre>
                <template class="original">{{ $licao['code'] }}</template>
            </div>
        </section>
    @endif

    @isset($licao['exercise'])
        @php($ex = $licao['exercise'])
        <section class="bloco exercicio">
            <h2>🏋️ Exercício</h2>
            <div class="markdown">{!! \App\Support\Curriculum::markdown($ex['prompt']) !!}</div>
            <details class="esperado">
                <summary>Saída esperada</summary>
                <pre>{{ $ex['expected'] }}</pre>
            </details>
            <div class="editor" data-lang="{{ $lang }}" data-slug="{{ $licao['slug'] }}">
                <textarea spellcheck="false" class="codigo">{{ $progresso?->code ?? $ex['starter'] }}</textarea>
                <div class="acoes">
                    <button type="button" class="botao" data-acao="verificar">Verificar resposta</button>
                    <button type="button" class="botao secundario" data-acao="executar">Só executar</button>
                    <button type="button" class="botao secundario" data-acao="restaurar">Recomeçar</button>
                    <button type="button" class="botao secundario" data-acao="solucao">Ver solução</button>
                    <span class="status"></span>
                </div>
                <pre class="saida" hidden></pre>
                <template class="original">{{ $ex['starter'] }}</template>
                <template class="solucao">{{ $ex['solution'] }}</template>
            </div>
        </section>
    @else
        @unless ($progresso?->completed_at)
            <form method="POST" action="{{ route('lida', [$lang, $licao['slug']]) }}" class="bloco">
                @csrf
                <button class="botao" type="submit">✓ Marcar como lida</button>
            </form>
        @endunless
    @endisset

    <nav class="paginacao">
        @if ($licao['prev'])
            <a href="{{ route('licao', [$lang, $licao['prev']['slug']]) }}">← {{ $licao['prev']['title'] }}</a>
        @else
            <span></span>
        @endif
        @if ($licao['next'])
            <a href="{{ route('licao', [$lang, $licao['next']['slug']]) }}">{{ $licao['next']['title'] }} →</a>
        @else
            <a href="{{ route('trilha', $lang === 'go' ? 'rust' : 'go') }}">Ir para a trilha {{ $lang === 'go' ? 'Rust' : 'Go' }} →</a>
        @endif
    </nav>
@endsection
