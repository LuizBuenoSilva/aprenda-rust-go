@extends('layout')

@section('title', 'Playground '.$info['name'])

@section('content')
    <section class="hero">
        <h1>Playground {{ $info['name'] }}</h1>
        <p>Um editor livre para testar o que quiser. Só a biblioteca padrão está disponível (sem pacotes externos).</p>
    </section>

    <section class="bloco">
        <div class="editor alto" data-lang="{{ $lang }}">
            <textarea spellcheck="false" class="codigo">{{ $codigo }}</textarea>
            <div class="acoes">
                <button type="button" class="botao" data-acao="executar">Executar</button>
                <button type="button" class="botao secundario" data-acao="restaurar">Limpar</button>
                <span class="status"></span>
            </div>
            <pre class="saida" hidden></pre>
            <template class="original">{{ $codigo }}</template>
        </div>
    </section>
@endsection
