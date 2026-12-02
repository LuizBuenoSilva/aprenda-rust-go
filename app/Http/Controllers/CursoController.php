<?php

namespace App\Http\Controllers;

use App\Models\LessonProgress;
use App\Support\CodeRunner;
use App\Support\Curriculum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CursoController extends Controller
{
    public function home()
    {
        $trilhas = [];
        foreach (Curriculum::LANGS as $lang => $info) {
            $total = count(Curriculum::lessons($lang));
            $feitas = count(LessonProgress::concluidas($lang));
            $trilhas[$lang] = $info + ['total' => $total, 'feitas' => $feitas];
        }

        return view('home', compact('trilhas'));
    }

    public function trilha(string $lang)
    {
        abort_unless(Curriculum::isLang($lang), 404);

        return view('trilha', [
            'lang' => $lang,
            'info' => Curriculum::LANGS[$lang],
            'niveis' => Curriculum::byLevel($lang),
            'concluidas' => LessonProgress::concluidas($lang),
            'total' => count(Curriculum::lessons($lang)),
        ]);
    }

    public function licao(string $lang, string $slug)
    {
        abort_unless(Curriculum::isLang($lang), 404);
        $licao = Curriculum::find($lang, $slug);
        abort_unless($licao, 404);

        $progresso = LessonProgress::where(compact('lang', 'slug'))->first();

        return view('licao', [
            'lang' => $lang,
            'info' => Curriculum::LANGS[$lang],
            'licao' => $licao,
            'progresso' => $progresso,
            'total' => count(Curriculum::lessons($lang)),
        ]);
    }

    public function playground(string $lang)
    {
        abort_unless(Curriculum::isLang($lang), 404);

        $codigo = $lang === 'go'
            ? "package main\n\nimport \"fmt\"\n\nfunc main() {\n\tfmt.Println(\"Olá do playground Go!\")\n}\n"
            : "fn main() {\n    println!(\"Olá do playground Rust!\");\n}\n";

        return view('playground', ['lang' => $lang, 'info' => Curriculum::LANGS[$lang], 'codigo' => $codigo]);
    }

    public function executar(Request $request, CodeRunner $runner): JsonResponse
    {
        $dados = $request->validate([
            'lang' => ['required', Rule::in(array_keys(Curriculum::LANGS))],
            'code' => ['required', 'string', 'max:50000'],
        ]);

        return response()->json($runner->run($dados['lang'], $dados['code']));
    }

    public function verificar(Request $request, CodeRunner $runner): JsonResponse
    {
        $dados = $request->validate([
            'lang' => ['required', Rule::in(array_keys(Curriculum::LANGS))],
            'slug' => ['required', 'string'],
            'code' => ['required', 'string', 'max:50000'],
        ]);

        $licao = Curriculum::find($dados['lang'], $dados['slug']);
        abort_unless($licao && isset($licao['exercise']), 404);

        $resultado = $runner->run($dados['lang'], $dados['code']);
        $passou = $resultado['ok'] && CodeRunner::saidaConfere($resultado['stdout'], $licao['exercise']['expected']);

        $progresso = LessonProgress::firstOrNew(['lang' => $dados['lang'], 'slug' => $dados['slug']]);
        $progresso->code = $dados['code'];
        if ($passou && ! $progresso->completed_at) {
            $progresso->completed_at = now();
        }
        $progresso->save();

        return response()->json($resultado + [
            'passed' => $passou,
            'expected' => $licao['exercise']['expected'],
        ]);
    }

    public function marcarLida(Request $request, string $lang, string $slug)
    {
        abort_unless(Curriculum::isLang($lang) && Curriculum::find($lang, $slug), 404);

        LessonProgress::updateOrCreate(compact('lang', 'slug'), ['completed_at' => now()]);

        return back();
    }

    public function resetar(Request $request)
    {
        LessonProgress::query()->delete();

        return redirect()->route('home');
    }
}
