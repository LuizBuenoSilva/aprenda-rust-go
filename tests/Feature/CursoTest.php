<?php

namespace Tests\Feature;

use App\Support\Curriculum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CursoTest extends TestCase
{
    use RefreshDatabase;

    public function test_paginas_principais_abrem(): void
    {
        $this->get('/')->assertOk()->assertSee('Rust e Go do básico ao avançado');
        foreach (['go', 'rust'] as $lang) {
            $this->get("/{$lang}")->assertOk();
            $this->get("/{$lang}/playground")->assertOk();
        }
        $this->get('/php')->assertNotFound();
        $this->get('/go/nao-existe')->assertNotFound();
    }

    public function test_todas_as_licoes_renderizam(): void
    {
        foreach (array_keys(Curriculum::LANGS) as $lang) {
            foreach (Curriculum::lessons($lang) as $l) {
                $this->get("/{$lang}/{$l['slug']}")->assertOk()->assertSee($l['title']);
            }
        }
    }

    public function test_slugs_sao_unicos_e_niveis_validos(): void
    {
        foreach (array_keys(Curriculum::LANGS) as $lang) {
            $slugs = array_column(Curriculum::lessons($lang), 'slug');
            $this->assertSame(count($slugs), count(array_unique($slugs)), "slug repetido em {$lang}");
            foreach (Curriculum::lessons($lang) as $l) {
                $this->assertArrayHasKey($l['level'], Curriculum::LEVELS);
            }
        }
    }

    public function test_verificar_marca_progresso_quando_acerta(): void
    {
        $licao = Curriculum::find('go', 'ola-mundo');

        $this->postJson('/api/verificar', ['lang' => 'go', 'slug' => 'ola-mundo', 'code' => $licao['exercise']['starter']])
            ->assertOk()->assertJson(['ok' => true, 'passed' => false]);
        $this->assertDatabaseHas('lesson_progress', ['lang' => 'go', 'slug' => 'ola-mundo', 'completed_at' => null]);

        $this->postJson('/api/verificar', ['lang' => 'go', 'slug' => 'ola-mundo', 'code' => $licao['exercise']['solution']])
            ->assertOk()->assertJson(['passed' => true]);
        $this->assertDatabaseMissing('lesson_progress', ['lang' => 'go', 'slug' => 'ola-mundo', 'completed_at' => null]);
    }

    public function test_erro_de_compilacao_e_reportado(): void
    {
        $this->postJson('/api/executar', ['lang' => 'rust', 'code' => 'fn main() { let x: i32 = "a"; }'])
            ->assertOk()->assertJson(['ok' => false, 'error_type' => 'compile_error']);
    }

    public function test_linguagem_invalida_e_rejeitada(): void
    {
        $this->postJson('/api/executar', ['lang' => 'php', 'code' => 'echo 1;'])->assertUnprocessable();
    }

    public function test_marcar_licao_de_leitura(): void
    {
        $this->post('/rust/laravel-rust-rotas/lida')->assertRedirect();
        $this->assertDatabaseHas('lesson_progress', ['lang' => 'rust', 'slug' => 'laravel-rust-rotas']);
    }
}
