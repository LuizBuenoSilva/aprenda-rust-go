(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    // Destaque de sintaxe nos blocos das lições
    if (window.hljs) {
        document.querySelectorAll('.markdown pre code').forEach((el) => window.hljs.highlightElement(el));
    }

    const esc = (s) => s.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c]);
    const lerTemplate = (editor, cls) => editor.querySelector(`template.${cls}`)?.content.textContent ?? '';

    async function chamar(url, dados) {
        const resp = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(dados),
        });
        if (!resp.ok) throw new Error(`HTTP ${resp.status}`);
        return resp.json();
    }

    function mostrar(editor, r, modo) {
        const saida = editor.querySelector('.saida');
        saida.hidden = false;
        saida.classList.remove('passou', 'falhou');
        let html = '';

        if (modo === 'verificar') {
            if (r.passed) {
                saida.classList.add('passou');
                html += '<span class="resultado-ok">✔ Correto! Lição concluída.</span>\n';
            } else {
                saida.classList.add('falhou');
                html += '<span class="resultado-falha">✘ Ainda não.</span> ';
                html += r.ok ? 'O programa rodou, mas a saída é diferente da esperada.\n' : 'Veja o erro abaixo.\n';
            }
        }

        if (r.error_type === 'compile_error') {
            html += '<span class="rotulo">Erro de compilação:</span><span class="erro">' + esc(r.stderr) + '</span>';
        } else if (r.error_type === 'compiler_missing') {
            html += '<span class="erro">' + esc(r.stderr) + '</span>';
        } else {
            html += '<span class="rotulo">Saída:</span>' + (r.stdout ? esc(r.stdout) : '<em>(nada impresso)</em>');
            if (r.stderr) html += '\n<span class="rotulo">stderr:</span><span class="erro">' + esc(r.stderr) + '</span>';
            if (r.warnings && r.warnings.trim()) html += '\n<span class="rotulo">Avisos do compilador:</span><span class="aviso">' + esc(r.warnings) + '</span>';
        }

        if (modo === 'verificar' && !r.passed && r.ok) {
            html += '\n<span class="rotulo">Esperado:</span>' + esc(r.expected);
        }

        saida.innerHTML = html;
        if (modo === 'verificar' && r.passed) {
            document.querySelectorAll('.licao h1 .concluida').length ||
                document.querySelector('.licao h1')?.insertAdjacentHTML('beforeend', ' <span class="concluida">✓ concluída</span>');
        }
    }

    document.querySelectorAll('.editor').forEach((editor) => {
        const area = editor.querySelector('textarea');
        const status = editor.querySelector('.status');
        const lang = editor.dataset.lang;
        const slug = editor.dataset.slug;
        const botoes = editor.querySelectorAll('button');

        async function rodar(modo) {
            botoes.forEach((b) => (b.disabled = true));
            status.textContent = lang === 'rust' ? 'Compilando com rustc…' : 'Compilando com go…';
            try {
                const r = modo === 'verificar'
                    ? await chamar('/api/verificar', { lang, slug, code: area.value })
                    : await chamar('/api/executar', { lang, code: area.value });
                mostrar(editor, r, modo);
                status.textContent = `${(r.duration_ms / 1000).toFixed(1)}s`;
            } catch (e) {
                status.textContent = 'Falha ao executar: ' + e.message;
            } finally {
                botoes.forEach((b) => (b.disabled = false));
            }
        }

        editor.addEventListener('click', (ev) => {
            const acao = ev.target.dataset?.acao;
            if (!acao) return;
            if (acao === 'executar') rodar('executar');
            if (acao === 'verificar') rodar('verificar');
            if (acao === 'restaurar' && confirm('Voltar ao código original?')) area.value = lerTemplate(editor, 'original');
            if (acao === 'solucao' && confirm('Mostrar a solução? Tente mais um pouco antes 😉')) area.value = lerTemplate(editor, 'solucao');
        });

        area.addEventListener('keydown', (ev) => {
            if (ev.key === 'Tab') {
                ev.preventDefault();
                const recuo = lang === 'go' ? '\t' : '    ';
                const { selectionStart: i, selectionEnd: f } = area;
                area.setRangeText(recuo, i, f, 'end');
            }
            if (ev.key === 'Enter' && (ev.ctrlKey || ev.metaKey)) {
                ev.preventDefault();
                rodar(slug ? 'verificar' : 'executar');
            } else if (ev.key === 'Enter') {
                // mantém a indentação da linha atual
                const i = area.selectionStart;
                const linha = area.value.slice(area.value.lastIndexOf('\n', i - 1) + 1, i);
                const recuo = linha.match(/^\s*/)[0];
                const extra = /[{(\[]\s*$/.test(linha) ? (lang === 'go' ? '\t' : '    ') : '';
                ev.preventDefault();
                area.setRangeText('\n' + recuo + extra, i, area.selectionEnd, 'end');
            }
        });
    });
})();
