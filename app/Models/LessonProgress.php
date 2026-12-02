<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    protected $fillable = ['lang', 'slug', 'code', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    /** @return array<string, bool> slug => concluída */
    public static function concluidas(string $lang): array
    {
        return static::where('lang', $lang)
            ->whereNotNull('completed_at')
            ->pluck('slug')
            ->flip()
            ->map(fn () => true)
            ->all();
    }
}
