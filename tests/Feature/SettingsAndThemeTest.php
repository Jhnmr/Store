<?php

namespace Tests\Feature;

use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsAndThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_fall_back_to_config_defaults(): void
    {
        $settings = app(Settings::class);

        $this->assertSame('Mi Tienda', $settings->get('name'));
        $this->assertSame('#0d6efd', $settings->get('theme.primary_color'));
    }

    public function test_stored_settings_override_defaults_and_merge_into_groups(): void
    {
        $settings = app(Settings::class);
        $settings->setMany(['theme.primary_color' => '#e91e63', 'business_type' => 'services']);

        $this->assertSame('services', $settings->get('business_type'));

        $theme = $settings->group('theme');
        $this->assertSame('#e91e63', $theme['primary_color']);
        $this->assertSame('#6c757d', $theme['secondary_color']);
    }

    public function test_theme_outputs_css_variables(): void
    {
        app(Settings::class)->set('theme.primary_color', '#E91E63');

        $variables = app(Theme::class)->variables();

        $this->assertSame('#e91e63', $variables['--bs-primary']);
        $this->assertSame('233, 30, 99', $variables['--bs-primary-rgb']);
    }

    public function test_theme_ignores_unsafe_values(): void
    {
        app(Settings::class)->setMany([
            'theme.primary_color' => 'red;}</style><script>alert(1)</script>',
            'theme.border_radius' => '1rem;background:url(x)',
            'theme.font_family' => 'Arial;}</style>',
        ]);

        $css = app(Theme::class)->css();

        $this->assertStringNotContainsString('<', $css);
        $this->assertStringContainsString('--bs-primary: #0d6efd;', $css);
        $this->assertStringContainsString('--bs-border-radius: 0.5rem;', $css);
    }
}
