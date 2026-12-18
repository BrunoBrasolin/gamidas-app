<?php

namespace Tests\Feature\Settings;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function themes(): array
    {
        return [
            'dune' => ['dune'],
            'neo-tokyo' => ['neo-tokyo'],
            'mutant' => ['mutant'],
            'fantastic' => ['fantastic'],
            'doom' => ['doom'],
        ];
    }

    #[DataProvider('themes')]
    public function test_themes_render_as_dark_with_their_own_class(string $theme): void
    {
        $this->withUnencryptedCookie('appearance', $theme)
            ->get(route('login'))
            ->assertOk()
            ->assertSee('class="dark '.$theme.'"', false);
    }

    public function test_dark_theme_gets_no_theme_class(): void
    {
        $this->withUnencryptedCookie('appearance', 'dark')
            ->get(route('login'))
            ->assertOk()
            ->assertSee(' class="dark">', false);
    }

    public function test_an_unknown_appearance_falls_back_to_system(): void
    {
        $this->withUnencryptedCookie('appearance', "x'</script>")
            ->get(route('login'))
            ->assertOk()
            ->assertSee("const appearance = 'system';", false)
            ->assertDontSee('</script>\'', false);
    }
}
