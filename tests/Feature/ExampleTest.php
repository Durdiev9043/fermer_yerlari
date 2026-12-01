<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_mehmon_kirish_sahifasiga_yonaltiriladi(): void
    {
        $this->get('/')->assertRedirect('/kirish');
    }

    public function test_kirish_sahifasi_ochiladi(): void
    {
        $this->get('/kirish')->assertStatus(200);
    }
}
