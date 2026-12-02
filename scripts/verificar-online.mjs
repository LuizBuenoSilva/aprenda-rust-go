// Confere todas as lições nos playgrounds oficiais, com o mesmo código que o site usa.
// Uso: php artisan curso:exportar && node scripts/verificar-online.mjs [go|rust]
// (docs/runner.js é ESM; o Node 22+ detecta isso sozinho)
import { readFileSync } from 'node:fs';
import { executar, saidaConfere } from '../docs/runner.js';

const dados = JSON.parse(readFileSync(new URL('../docs/data.json', import.meta.url), 'utf8'));
const langs = process.argv[2] ? [process.argv[2]] : Object.keys(dados.langs);
let falhas = 0;

for (const lang of langs) {
    for (const l of dados.lessons[lang]) {
        if (!l.runnable) continue;
        const ex = await executar(lang, l.code);
        let okSol = true;
        let sol = null;
        if (l.exercise) {
            sol = await executar(lang, l.exercise.solution);
            okSol = sol.ok && saidaConfere(sol.stdout, l.exercise.expected);
        }
        if (ex.ok && okSol) {
            console.log(`  ✓ ${lang}/${l.slug} (${ex.duration_ms}ms)`);
            continue;
        }
        falhas++;
        console.log(`  ✗ ${lang}/${l.slug}`);
        if (!ex.ok) console.log('    exemplo:', ex.error_type, ex.stderr.slice(0, 600), '\n    stdout:', ex.stdout.slice(0, 300));
        if (!okSol) console.log('    solução:', sol.error_type, sol.stderr.slice(0, 600), '\n    obtido:', JSON.stringify(sol.stdout));
    }
}

console.log(falhas ? `${falhas} com problema` : 'Tudo certo!');
process.exit(falhas ? 1 : 0);
