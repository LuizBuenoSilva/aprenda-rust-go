@extends('layout')

@section('title', 'Trilha '.$info['name'])

@section('content')
    @php($feitas = count($concluidas))
    <section class="hero">
        <h1>{{ $lang === 'go' ? '🐹' : '🦀' }} Trilha {{ $info['name'] }}</h1>
        <p>{{ $info['tagline'] }}</p>
        <div class="barra grande"><span style="width: {{ $total ? round($feitas / $total * 100) : 0 }}%"></span></div>
        <small>{{ $feitas }} de {{ $total }} lições concluídas</small>
    </section>

    @foreach (\App\Support\Curriculum::LEVELS as $nivel => $rotulo)
        @continue(empty($niveis[$nivel]))
        <section class="nivel">
            <h2><span class="selo selo-{{ $nivel }}">{{ $rotulo }}</span></h2>
            <ol class="lista-licoes">
                @foreach ($niveis[$nivel] as $l)
                    <li>
                        <a href="{{ route('licao', [$lang, $l['slug']]) }}" @class(['feita' => isset($concluidas[$l['slug']])])>
                            <span class="numero">{{ isset($concluidas[$l['slug']]) ? '✓' : $l['number'] }}</span>
                            <span>
                                <strong>{{ $l['title'] }}</strong>
                                <small>{{ $l['summary'] }}</small>
                            </span>
                            @unless ($l['runnable'])
                                <em class="tag">leitura</em>
                            @endunless
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>
    @endforeach
@endsection
