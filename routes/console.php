<?php

use App\Support\CodeRunner;
use App\Support\Curriculum;
use Illuminate\Support\Facades\Artisan;

/*
 * Compila e executa todos os exemplos e soluções do curso,
 * conferindo se cada solução gera exatamente a saída esperada.
 */
Artisan::command('curso:verificar {lang?} {--slug=}', function (CodeRunner $runner) {
    $langs = $this->argument('lang') ? [$this->argument('lang')] : array_keys(Curriculum::LANGS);
    $falhas = 0;

    foreach ($langs as $lang) {
        foreach (Curriculum::lessons($lang) as $l) {
            if ($this->option('slug') && $this->option('slug') !== $l['slug']) {
                continue;
            }
            if (! $l['runnable']) {
                $this->line("  <fg=gray>-</> {$lang}/{$l['slug']} (leitura)");
                continue;
            }

            $ex = $runner->run($lang, $l['code']);
            $okEx = $ex['ok'];

            $okSol = true;
            $sol = null;
            if (isset($l['exercise'])) {
                $sol = $runner->run($lang, $l['exercise']['solution']);
                $okSol = $sol['ok'] && CodeRunner::saidaConfere($sol['stdout'], $l['exercise']['expected']);
            }

            if ($okEx && $okSol) {
                $this->line("  <fg=green>✓</> {$lang}/{$l['slug']}");
                continue;
            }

            $falhas++;
            $this->line("  <fg=red>✗</> {$lang}/{$l['slug']}");
            if (! $okEx) {
                $this->line('    exemplo: '.trim($ex['stderr'] ?: $ex['stdout']));
            }
            if (! $okSol) {
                $this->line('    solução: '.trim($sol['stderr']));
                $this->line("    obtido:\n".$sol['stdout']);
                $this->line("    esperado:\n".$l['exercise']['expected']);
            }
        }
    }

    $falhas ? $this->error("{$falhas} lição(ões) com problema.") : $this->info('Tudo certo!');

    return $falhas ? 1 : 0;
})->purpose('Testa todos os exemplos e soluções do curso');

/*
 * Gera a versão estática do curso (HTML + JS + JSON), que roda o código
 * nos playgrounds oficiais do Go e do Rust. Pode ser hospedada em qualquer lugar.
 */
Artisan::command('curso:exportar {--dir=docs}', function () {
    $dir = base_path($this->option('dir'));
    \Illuminate\Support\Facades\File::ensureDirectoryExists($dir);

    $dados = ['langs' => Curriculum::LANGS, 'levels' => Curriculum::LEVELS, 'lessons' => []];

    foreach (array_keys(Curriculum::LANGS) as $lang) {
        foreach (Curriculum::lessons($lang) as $l) {
            $item = [
                'slug' => $l['slug'],
                'level' => $l['level'],
                'title' => $l['title'],
                'summary' => $l['summary'],
                'number' => $l['number'],
                'runnable' => $l['runnable'],
                'docs' => $l['docs'] ?? null,
                'content_html' => Curriculum::markdown($l['content']),
                'code' => $l['code'] ?? null,
            ];
            if (isset($l['exercise'])) {
                $item['exercise'] = [
                    'prompt_html' => Curriculum::markdown($l['exercise']['prompt']),
                    'expected' => $l['exercise']['expected'],
                    'starter' => $l['exercise']['starter'],
                    'solution' => $l['exercise']['solution'],
                ];
            }
            $dados['lessons'][$lang][] = $item;
        }
    }

    file_put_contents($dir.'/data.json', json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    foreach (['index.html', 'app.js', 'runner.js', 'site.css'] as $f) {
        copy(resource_path('static/'.$f), $dir.'/'.$f);
    }
    copy(public_path('css/curso.css'), $dir.'/curso.css');
    file_put_contents($dir.'/.nojekyll', ''); // GitHub Pages: servir os arquivos como estão

    $total = 0;
    foreach (glob($dir.'/*') as $f) {
        $total += filesize($f);
        $this->line(sprintf('  %-12s %6.1f KB', basename($f), filesize($f) / 1024));
    }
    $this->info(sprintf('Site gerado em %s (%.1f KB)', $dir, $total / 1024));
})->purpose('Gera a versão estática do curso para publicar');
