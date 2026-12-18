<?php

namespace Tests\Feature\Settings;

use Tests\TestCase;

class AppearanceTest extends TestCase
{
    public function test_dune_theme_renders_as_dark_with_its_own_class(): void
    {
        $this->withUnencryptedCookie('appearance', 'dune')
            ->get(route('login'))
            ->assertOk()
            ->assertSee('class="dark dune"', false);
    }

    public function test_dark_theme_does_not_get_the_dune_class(): void
    {
        $this->withUnencryptedCookie('appearance', 'dark')
            ->get(route('login'))
            ->assertOk()
            ->assertSee('class="dark"', false)
            ->assertDontSee('dune"', false);
    }
}
