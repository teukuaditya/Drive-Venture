<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleMiddlewareTest extends TestCase
{
    public function test_locale_defaults_to_english(): void
    {
        $this->get('/up')->assertOk();
        $this->assertSame('en', app()->getLocale());
    }

    public function test_locale_uses_session_value_when_supported(): void
    {
        $this->withSession(['locale' => 'id'])->get('/up')->assertOk();
        $this->assertSame('id', app()->getLocale());
    }

    public function test_locale_falls_back_to_english_for_invalid_value(): void
    {
        $this->withSession(['locale' => 'xx'])->get('/up')->assertOk();
        $this->assertSame('en', app()->getLocale());
    }
}
