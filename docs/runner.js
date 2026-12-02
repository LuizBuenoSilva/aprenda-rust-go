// Executa código nos playgrounds oficiais do Go e do Rust (ambos aceitam chamadas do navegador).
// Usado pelo site estático e pelo script de verificação (Node).

export async function executar(lang, code) {
    const inicio = Date.now();
    const r = lang === 'go' ? await go(code) : await rust(code);
    r.duration_ms = Date.now() - inicio;
    return r;
}

async function go(code) {
    const body = new URLSearchParams({ version: '2', body: code, withVet: 'false' });
    const resp = await fetch('https://play.golang.org/compile', { method: 'POST', body });
    if (!resp.ok) throw new Error(`Go Playground respondeu HTTP ${resp.status}`);
    const j = await resp.json();

    if (j.Errors) {
        const timeout = /timeout/i.test(j.Errors);
        return { ok: false, stdout: '', stderr: j.Errors, warnings: '', error_type: timeout ? 'timeout' : 'compile_error' };
    }

    let stdout = '';
    let stderr = '';
    for (const e of j.Events || []) {
        if (e.Kind === 'stderr') stderr += e.Message;
        else stdout += e.Message;
    }
    const ok = (j.Status || 0) === 0;
    return { ok, stdout, stderr, warnings: '', error_type: ok ? null : 'runtime_error' };
}

async function rust(code) {
    const resp = await fetch('https://play.rust-lang.org/execute', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            channel: 'stable', mode: 'debug', edition: '2024', crateType: 'bin',
            tests: false, code, backtrace: false,
        }),
    });
    if (!resp.ok) throw new Error(`Rust Playground respondeu HTTP ${resp.status}`);
    const j = await resp.json();

    const err = j.stderr || '';
    const marca = err.search(/^\s*Running `target\/debug\/playground`\s*$/m);
    const compilou = marca !== -1;
    let compilacao = compilou ? err.slice(0, marca) : err;
    const execucao = compilou ? err.slice(marca).replace(/^\s*Running `target\/debug\/playground`\s*\n?/, '') : '';

    compilacao = compilacao
        .split('\n')
        .filter((l) => !/^\s*(Compiling playground|Finished `|warning: `playground` \(bin)/.test(l))
        .join('\n')
        .trim();

    const ok = !!j.success;
    if (!compilou) {
        return { ok: false, stdout: '', stderr: compilacao, warnings: '', error_type: 'compile_error' };
    }
    return {
        ok,
        stdout: j.stdout || '',
        stderr: execucao,
        warnings: compilacao,
        error_type: ok ? null : (/timed out|timeout/i.test(execucao) ? 'timeout' : 'runtime_error'),
    };
}

export function saidaConfere(obtida, esperada) {
    const norm = (s) => s.replace(/\r\n/g, '\n').trim().split('\n').map((l) => l.trimEnd()).join('\n');
    return norm(obtida) === norm(esperada);
}
