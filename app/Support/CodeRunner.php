<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Compila e executa trechos de Go/Rust localmente.
 * Atenção: executa código arbitrário na sua máquina — o app deve ficar só em 127.0.0.1.
 */
class CodeRunner
{
    public function run(string $lang, string $code): array
    {
        $base = storage_path('app/runner');
        $this->limparAntigos($base);

        $dir = $base.DIRECTORY_SEPARATOR.Str::uuid();
        File::ensureDirectoryExists($dir);

        $inicio = microtime(true);

        try {
            $result = match ($lang) {
                'go' => $this->runGo($dir, $code),
                'rust' => $this->runRust($dir, $code),
                default => throw new \InvalidArgumentException("Linguagem desconhecida: {$lang}"),
            };
        } finally {
            // No Windows o .exe pode ficar travado por alguns ms após terminar.
            try {
                File::deleteDirectory($dir);
            } catch (\Throwable) {
            }
        }

        $result['duration_ms'] = (int) round((microtime(true) - $inicio) * 1000);

        return $result;
    }

    private function runGo(string $dir, string $code): array
    {
        File::put($dir.'/main.go', $code);
        File::put($dir.'/go.mod', "module playground\n\ngo 1.27\n");

        $exe = $dir.DIRECTORY_SEPARATOR.'main'.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');

        return $this->compileAndRun(
            [config('curso.go_bin'), 'build', '-o', $exe, '.'],
            $dir,
            $exe,
        );
    }

    private function runRust(string $dir, string $code): array
    {
        File::put($dir.'/main.rs', $code);

        $exe = $dir.DIRECTORY_SEPARATOR.'main'.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');

        return $this->compileAndRun(
            [config('curso.rustc_bin'), '--edition', config('curso.rust_edition'), '-o', $exe, 'main.rs'],
            $dir,
            $exe,
        );
    }

    /**
     * Dentro de um servidor web, o Symfony Process só repassa as variáveis de ambiente
     * que também aparecem em $_SERVER. Sem TEMP, ProgramFiles(x86) etc. o rustc não acha
     * o linker do Visual Studio e o Go não acha onde compilar. Por isso repassamos
     * o ambiente inteiro do processo e completamos o que faltar.
     */
    private function ambiente(): array
    {
        $cache = storage_path('app/runner-cache');
        $env = getenv();

        $faltando = fn (string $k) => getenv($k) === false || getenv($k) === '';

        if (PHP_OS_FAMILY === 'Windows') {
            foreach ([
                'SystemRoot' => 'C:\\Windows',
                'SystemDrive' => 'C:',
                'ProgramFiles' => 'C:\\Program Files',
                'ProgramFiles(x86)' => 'C:\\Program Files (x86)',
                'ProgramData' => 'C:\\ProgramData',
                'TEMP' => $cache.'\\tmp',
                'TMP' => $cache.'\\tmp',
            ] as $k => $v) {
                if ($faltando($k)) {
                    $env[$k] = $v;
                }
            }
        }

        if ($faltando('GOCACHE') && $faltando('LOCALAPPDATA') && $faltando('HOME')) {
            $env['GOCACHE'] = $cache.DIRECTORY_SEPARATOR.'go-build';
        }
        if ($faltando('GOPATH') && $faltando('USERPROFILE') && $faltando('HOME')) {
            $env['GOPATH'] = $cache.DIRECTORY_SEPARATOR.'gopath';
        }
        $env['GOTOOLCHAIN'] = 'local';
        $env['GOTELEMETRY'] = 'off';

        foreach (['TEMP', 'GOCACHE', 'GOPATH'] as $k) {
            if (isset($env[$k])) {
                File::ensureDirectoryExists($env[$k]);
            }
        }

        return $env;
    }

    private function compileAndRun(array $compileCmd, string $dir, string $exe): array
    {
        $compile = new Process($compileCmd, $dir, $this->ambiente());
        $compile->setTimeout(config('curso.compile_timeout'));

        try {
            $compile->run();
        } catch (ProcessTimedOutException) {
            return $this->resultado(false, '', 'Tempo de compilação esgotado.', 'compile_timeout');
        } catch (\Throwable $e) {
            return $this->resultado(false, '', 'Não consegui iniciar o compilador: '.$e->getMessage(), 'compiler_missing');
        }

        $compileOutput = $this->limpar($compile->getOutput().$compile->getErrorOutput(), $dir);

        if (! $compile->isSuccessful() || ! is_file($exe)) {
            return $this->resultado(false, '', $compileOutput, 'compile_error');
        }

        $run = new Process([$exe], $dir, $this->ambiente());
        $run->setTimeout(config('curso.run_timeout'));
        $run->setInput('');

        try {
            $run->run();
        } catch (ProcessTimedOutException) {
            return $this->resultado(false, $this->corta($run->getOutput()), 'Tempo de execução esgotado ('.config('curso.run_timeout').'s). Loop infinito?', 'timeout', $compileOutput);
        }

        return $this->resultado(
            $run->isSuccessful(),
            $this->corta($run->getOutput()),
            $this->limpar($run->getErrorOutput(), $dir),
            $run->isSuccessful() ? null : 'runtime_error',
            $compileOutput,
            $run->getExitCode(),
        );
    }

    private function resultado(bool $ok, string $stdout, string $stderr, ?string $erro, string $warnings = '', ?int $exit = null): array
    {
        return [
            'ok' => $ok,
            'stdout' => $this->normaliza($stdout),
            'stderr' => $this->normaliza($stderr),
            'warnings' => $this->normaliza($warnings),
            'error_type' => $erro,
            'exit_code' => $exit,
        ];
    }

    private function limpar(string $texto, string $dir): string
    {
        // Esconde o caminho temporário nas mensagens do compilador.
        $texto = str_replace([$dir.DIRECTORY_SEPARATOR, $dir.'/', $dir], '', $texto);

        return $this->corta($texto);
    }

    private function corta(string $texto): string
    {
        $max = config('curso.max_output');

        return strlen($texto) > $max ? substr($texto, 0, $max)."\n… (saída cortada)" : $texto;
    }

    private function normaliza(string $texto): string
    {
        return str_replace("\r\n", "\n", $texto);
    }

    private function limparAntigos(string $base): void
    {
        if (! is_dir($base)) {
            return;
        }

        foreach (File::directories($base) as $d) {
            if (filemtime($d) < time() - 600) {
                try {
                    File::deleteDirectory($d);
                } catch (\Throwable) {
                }
            }
        }
    }

    /** Compara a saída do aluno com a esperada, ignorando espaços no fim das linhas. */
    public static function saidaConfere(string $obtida, string $esperada): bool
    {
        $norm = fn (string $s) => implode("\n", array_map('rtrim', explode("\n", trim(str_replace("\r\n", "\n", $s)))));

        return $norm($obtida) === $norm($esperada);
    }
}
