import { executar, saidaConfere } from './runner.js';

const app = document.getElementById('app');
const dados = await (await fetch('data.json')).json();
const LANGS = dados.langs;
const LEVELS = dados.levels;
const ICONE = { go: '🐹', rust: '🦀' };

// ---------- progresso (localStorage) ----------
const CHAVE = 'aprenda-rust-go:progresso';
const lerProgresso = () => JSON.parse(localStorage.getItem(CHAVE) || '{"go":{},"rust":{}}');
const concluidas = (lang) => lerProgresso()[lang] || {};
function concluir(lang, slug) {
    const p = lerProgresso();
    (p[lang] ||= {})[slug] = true;
    localStorage.setItem(CHAVE, JSON.stringify(p));
}
const chaveCodigo = (lang, slug) => `aprenda-rust-go:codigo:${lang}:${slug}`;

// ---------- utilidades ----------
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const licoes = (lang) => dados.lessons[lang];
const pct = (lang) => {
    const total = licoes(lang).length;
    const feitas = licoes(lang).filter((l) => concluidas(lang)[l.slug]).length;
    return { total, feitas, pct: total ? Math.round((feitas / total) * 100) : 0 };
};

function definirTema(lang) {
    document.body.className = `tema-${lang || 'neutro'}`;
    document.querySelectorAll('#menu a[data-lang]').forEach((a) => a.classList.toggle('ativo', a.dataset.lang === lang));
    const pg = document.getElementById('link-playground');
    pg.hidden = !lang;
    if (lang) pg.href = `#/${lang}/playground`;
}

// ---------- páginas ----------
function home() {
    definirTema(null);
    document.title = 'Aprenda Rust & Go';
    const cartoes = Object.entries(LANGS).map(([lang, info]) => {
        const p = pct(lang);
        return `
            <a class="cartao-trilha trilha-${lang}" href="#/${lang}">
                <span class="icone">${ICONE[lang]}</span>
                <h2>${esc(info.name)}</h2>
                <p>${esc(info.tagline)}</p>
                <div class="barra"><span style="width:${p.pct}%"></span></div>
                <small>${p.feitas} de ${p.total} lições concluídas</small>
            </a>`;
    }).join('');

    app.innerHTML = `
        <section class="hero">
            <h1>Rust e Go do básico ao avançado</h1>
            <p>Feito para quem vem do PHP e do Laravel. Cada lição compara com o que você já conhece, traz um exemplo que você edita e executa aqui mesmo e termina com um exercício corrigido automaticamente. A última parte de cada trilha mostra o <strong>Laravel Go</strong> e o <strong>Laravel Rust</strong>.</p>
        </section>
        <section class="trilhas">${cartoes}</section>
        <section class="dicas">
            <h3>Por onde começar?</h3>
            <ul>
                <li><strong>Go</strong> é mais simples de aprender: poucos conceitos, compila rápido. Ótimo primeiro passo.</li>
                <li><strong>Rust</strong> exige mais no começo (ownership), mas o compilador te ensina e pega bugs antes de rodar.</li>
                <li>Dá para fazer as duas trilhas em paralelo: as lições têm a mesma ordem e os mesmos exercícios, então você compara as soluções.</li>
                <li>Seu progresso fica salvo <strong>neste navegador</strong>.</li>
            </ul>
            <button class="botao-link" id="zerar" type="button">Zerar progresso</button>
        </section>`;

    document.getElementById('zerar').onclick = () => {
        if (!confirm('Apagar todo o progresso e os códigos salvos?')) return;
        Object.keys(localStorage).filter((k) => k.startsWith('aprenda-rust-go:')).forEach((k) => localStorage.removeItem(k));
        home();
    };
}

function trilha(lang) {
    definirTema(lang);
    const info = LANGS[lang];
    document.title = `Trilha ${info.name} · Aprenda Rust & Go`;
    const p = pct(lang);
    const feitas = concluidas(lang);

    const niveis = Object.entries(LEVELS).map(([nivel, rotulo]) => {
        const ls = licoes(lang).filter((l) => l.level === nivel);
        if (!ls.length) return '';
        return `
            <section class="nivel">
                <h2><span class="selo selo-${nivel}">${esc(rotulo)}</span></h2>
                <ol class="lista-licoes">
                    ${ls.map((l) => `
                        <li><a href="#/${lang}/${l.slug}" class="${feitas[l.slug] ? 'feita' : ''}">
                            <span class="numero">${feitas[l.slug] ? '✓' : l.number}</span>
                            <span><strong>${esc(l.title)}</strong><small>${esc(l.summary)}</small></span>
                            ${l.runnable ? '' : '<em class="tag">leitura</em>'}
                        </a></li>`).join('')}
                </ol>
            </section>`;
    }).join('');

    app.innerHTML = `
        <section class="hero">
            <h1>${ICONE[lang]} Trilha ${esc(info.name)}</h1>
            <p>${esc(info.tagline)}</p>
            <div class="barra grande"><span style="width:${p.pct}%"></span></div>
            <small>${p.feitas} de ${p.total} lições concluídas</small>
        </section>
        ${niveis}`;
}

function editorHtml({ lang, codigo, slug = '', exercicio = false, alto = false }) {
    const botoes = exercicio
        ? `<button type="button" class="botao" data-acao="verificar">Verificar resposta</button>
           <button type="button" class="botao secundario" data-acao="executar">Só executar</button>
           <button type="button" class="botao secundario" data-acao="restaurar">Recomeçar</button>
           <button type="button" class="botao secundario" data-acao="solucao">Ver solução</button>`
        : `<button type="button" class="botao" data-acao="executar">Executar</button>
           <button type="button" class="botao secundario" data-acao="restaurar">Restaurar</button>`;
    return `
        <div class="editor${alto ? ' alto' : ''}" data-lang="${lang}" data-slug="${esc(slug)}">
            <textarea spellcheck="false" class="codigo">${esc(codigo)}</textarea>
            <div class="acoes">${botoes}<span class="status"></span></div>
            <pre class="saida" hidden></pre>
        </div>`;
}

function licao(lang, slug) {
    const lista = licoes(lang);
    const i = lista.findIndex((l) => l.slug === slug);
    if (i === -1) return naoEncontrado();
    const l = lista[i];
    const ant = lista[i - 1];
    const prox = lista[i + 1];
    const info = LANGS[lang];
    const feita = concluidas(lang)[slug];
    definirTema(lang);
    document.title = `${l.title} (${info.name}) · Aprenda Rust & Go`;

    let exemplo = '';
    if (l.runnable) {
        exemplo = `
            <section class="bloco">
                <h2>▶ Exemplo para executar</h2>
                <p class="ajuda">Edite à vontade e execute. <kbd>Ctrl</kbd> + <kbd>Enter</kbd> também roda.</p>
                ${editorHtml({ lang, codigo: l.code })}
            </section>`;
    }

    let exercicio = '';
    if (l.exercise) {
        const salvo = localStorage.getItem(chaveCodigo(lang, slug));
        exercicio = `
            <section class="bloco exercicio">
                <h2>🏋️ Exercício</h2>
                <div class="markdown">${l.exercise.prompt_html}</div>
                <details class="esperado"><summary>Saída esperada</summary><pre>${esc(l.exercise.expected)}</pre></details>
                ${editorHtml({ lang, codigo: salvo ?? l.exercise.starter, slug, exercicio: true })}
            </section>`;
    } else if (!feita) {
        exercicio = `<div class="bloco"><button class="botao" id="marcar-lida" type="button">✓ Marcar como lida</button></div>`;
    }

    const outra = lang === 'go' ? 'rust' : 'go';
    app.innerHTML = `
        <nav class="migalhas"><a href="#/${lang}">${esc(info.name)}</a> › ${esc(LEVELS[l.level])} › Lição ${l.number} de ${lista.length}</nav>
        <article class="licao">
            <h1>${esc(l.title)} ${feita ? '<span class="concluida">✓ concluída</span>' : ''}</h1>
            <p class="resumo">${esc(l.summary)}</p>
            <div class="markdown">${l.content_html}</div>
            ${l.docs ? `<p class="doc-link">📖 Documentação oficial: <a href="${esc(l.docs)}" target="_blank" rel="noopener">${esc(l.docs)}</a></p>` : ''}
        </article>
        ${exemplo}
        ${exercicio}
        <nav class="paginacao">
            ${ant ? `<a href="#/${lang}/${ant.slug}">← ${esc(ant.title)}</a>` : '<span></span>'}
            ${prox ? `<a href="#/${lang}/${prox.slug}">${esc(prox.title)} →</a>` : `<a href="#/${outra}">Ir para a trilha ${esc(LANGS[outra].name)} →</a>`}
        </nav>`;

    document.getElementById('marcar-lida')?.addEventListener('click', () => {
        concluir(lang, slug);
        licao(lang, slug);
    });

    ligarEditores(l);
}

function playground(lang) {
    definirTema(lang);
    const info = LANGS[lang];
    document.title = `Playground ${info.name} · Aprenda Rust & Go`;
    const codigo = lang === 'go'
        ? 'package main\n\nimport "fmt"\n\nfunc main() {\n\tfmt.Println("Olá do playground Go!")\n}\n'
        : 'fn main() {\n    println!("Olá do playground Rust!");\n}\n';
    app.innerHTML = `
        <section class="hero">
            <h1>Playground ${esc(info.name)}</h1>
            <p>Um editor livre para testar o que quiser.</p>
        </section>
        <section class="bloco">${editorHtml({ lang, codigo, alto: true })}</section>`;
    ligarEditores(null, codigo);
}

function naoEncontrado() {
    definirTema(null);
    app.innerHTML = '<section class="hero"><h1>Página não encontrada</h1><p><a href="#/">Voltar ao início</a></p></section>';
}

// ---------- editores ----------
function mostrar(editor, r, modo, esperado) {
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
    } else {
        html += '<span class="rotulo">Saída:</span>' + (r.stdout ? esc(r.stdout) : '<em>(nada impresso)</em>');
        if (r.stderr) html += '\n<span class="rotulo">stderr:</span><span class="erro">' + esc(r.stderr) + '</span>';
        if (r.warnings && r.warnings.trim()) html += '\n<span class="rotulo">Avisos do compilador:</span><span class="aviso">' + esc(r.warnings) + '</span>';
    }

    if (modo === 'verificar' && !r.passed && r.ok) {
        html += '\n<span class="rotulo">Esperado:</span>' + esc(esperado);
    }
    saida.innerHTML = html;
}

function ligarEditores(l, codigoPlayground) {
    app.querySelectorAll('.editor').forEach((editor) => {
        const area = editor.querySelector('textarea');
        const status = editor.querySelector('.status');
        const lang = editor.dataset.lang;
        const slug = editor.dataset.slug;
        const ehExercicio = !!slug;
        const original = ehExercicio ? l.exercise.starter : (l ? l.code : codigoPlayground);
        const botoes = editor.querySelectorAll('button');

        async function rodar(modo) {
            botoes.forEach((b) => (b.disabled = true));
            status.textContent = lang === 'rust' ? 'Compilando no Rust Playground…' : 'Compilando no Go Playground…';
            try {
                const r = await executar(lang, area.value);
                if (modo === 'verificar') {
                    localStorage.setItem(chaveCodigo(lang, slug), area.value);
                    r.passed = r.ok && saidaConfere(r.stdout, l.exercise.expected);
                    if (r.passed) {
                        concluir(lang, slug);
                        const h1 = app.querySelector('.licao h1');
                        if (h1 && !h1.querySelector('.concluida')) h1.insertAdjacentHTML('beforeend', ' <span class="concluida">✓ concluída</span>');
                    }
                }
                mostrar(editor, r, modo, l?.exercise?.expected);
                status.textContent = `${(r.duration_ms / 1000).toFixed(1)}s`;
            } catch (e) {
                status.textContent = 'Falha ao falar com o playground (' + e.message + '). Verifique a internet e tente de novo.';
            } finally {
                botoes.forEach((b) => (b.disabled = false));
            }
        }

        editor.addEventListener('click', (ev) => {
            const acao = ev.target.dataset?.acao;
            if (!acao) return;
            if (acao === 'executar') rodar('executar');
            if (acao === 'verificar') rodar('verificar');
            if (acao === 'restaurar' && confirm('Voltar ao código original?')) area.value = original;
            if (acao === 'solucao' && confirm('Mostrar a solução? Tente mais um pouco antes 😉')) area.value = l.exercise.solution;
        });

        if (ehExercicio) {
            area.addEventListener('input', () => localStorage.setItem(chaveCodigo(lang, slug), area.value));
        }

        area.addEventListener('keydown', (ev) => {
            const recuoPadrao = lang === 'go' ? '\t' : '    ';
            if (ev.key === 'Tab') {
                ev.preventDefault();
                area.setRangeText(recuoPadrao, area.selectionStart, area.selectionEnd, 'end');
            } else if (ev.key === 'Enter' && (ev.ctrlKey || ev.metaKey)) {
                ev.preventDefault();
                rodar(ehExercicio ? 'verificar' : 'executar');
            } else if (ev.key === 'Enter') {
                const i = area.selectionStart;
                const linha = area.value.slice(area.value.lastIndexOf('\n', i - 1) + 1, i);
                const recuo = linha.match(/^\s*/)[0];
                const extra = /[{(\[]\s*$/.test(linha) ? recuoPadrao : '';
                ev.preventDefault();
                area.setRangeText('\n' + recuo + extra, i, area.selectionEnd, 'end');
            }
        });
    });
}

// ---------- rotas (#/go, #/go/slug, #/go/playground) ----------
function rotear() {
    const partes = location.hash.replace(/^#\/?/, '').split('/').filter(Boolean);
    const [lang, slug] = partes;
    if (!lang) home();
    else if (!LANGS[lang]) naoEncontrado();
    else if (!slug) trilha(lang);
    else if (slug === 'playground') playground(lang);
    else licao(lang, slug);
    window.scrollTo(0, 0);
}

window.addEventListener('hashchange', rotear);
rotear();
