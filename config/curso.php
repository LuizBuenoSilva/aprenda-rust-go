<?php

$goPadrao = 'C:\\Program Files\\Go\\bin\\go.exe';

return [
    // Caminhos dos compiladores. Se não estiverem no PATH do servidor, defina GO_BIN / RUSTC_BIN no .env.
    'go_bin' => env('GO_BIN', is_file($goPadrao) ? $goPadrao : 'go'),
    'rustc_bin' => env('RUSTC_BIN', 'rustc'),
    'rust_edition' => env('RUST_EDITION', '2024'),

    // Limites de execução (segundos)
    'compile_timeout' => (int) env('CURSO_COMPILE_TIMEOUT', 90),
    'run_timeout' => (int) env('CURSO_RUN_TIMEOUT', 10),

    // Tamanho máximo de saída mostrado (bytes)
    'max_output' => 64 * 1024,
];
