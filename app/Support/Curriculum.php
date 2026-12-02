<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Carrega as lições de resources/curriculum/{go,rust}/*.php (em ordem de nome de arquivo).
 */
class Curriculum
{
    public const LANGS = [
        'go' => ['name' => 'Go', 'ext' => 'go', 'tagline' => 'Simples, rápido e feito para concorrência.'],
        'rust' => ['name' => 'Rust', 'ext' => 'rs', 'tagline' => 'Desempenho e segurança de memória sem garbage collector.'],
    ];

    public const LEVELS = [
        'basico' => 'Básico',
        'intermediario' => 'Intermediário',
        'avancado' => 'Avançado',
        'laravel' => 'Laravel',
    ];

    private static array $cache = [];

    public static function isLang(string $lang): bool
    {
        return array_key_exists($lang, self::LANGS);
    }

    /** @return array<int, array> */
    public static function lessons(string $lang): array
    {
        if (isset(self::$cache[$lang])) {
            return self::$cache[$lang];
        }

        $files = glob(resource_path("curriculum/{$lang}/*.php")) ?: [];
        sort($files);

        $lessons = [];
        foreach ($files as $file) {
            foreach (require $file as $lesson) {
                $lesson['lang'] = $lang;
                $lesson['number'] = count($lessons) + 1;
                $lesson['runnable'] = $lesson['runnable'] ?? true;
                $lessons[] = $lesson;
            }
        }

        return self::$cache[$lang] = $lessons;
    }

    /** Lições agrupadas por nível. */
    public static function byLevel(string $lang): array
    {
        $grupos = [];
        foreach (self::lessons($lang) as $lesson) {
            $grupos[$lesson['level']][] = $lesson;
        }

        return $grupos;
    }

    public static function find(string $lang, string $slug): ?array
    {
        foreach (self::lessons($lang) as $i => $lesson) {
            if ($lesson['slug'] === $slug) {
                $all = self::lessons($lang);
                $lesson['prev'] = $all[$i - 1] ?? null;
                $lesson['next'] = $all[$i + 1] ?? null;

                return $lesson;
            }
        }

        return null;
    }

    public static function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }
}
