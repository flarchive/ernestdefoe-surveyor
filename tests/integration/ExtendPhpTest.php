<?php

namespace ErnestDefoe\Surveyor\Tests\integration;

use ErnestDefoe\Surveyor\Settings;
use Flarum\Settings\SettingsRepositoryInterface;
use PHPUnit\Framework\Attributes\Test;

/**
 * extend.php runs on every request. Reading one of Surveyor's own classes
 * there autoloads it at boot, which can take every request down while a
 * deploy is updating Composer's files. These keep extend.php free of them
 * and its string literals in step with Settings::DEFAULTS.
 */
class ExtendPhpTest extends SurveyorTestCase
{
    #[Test]
    public function extend_php_never_reads_the_settings_class(): void
    {
        $code = '';
        foreach (token_get_all((string) file_get_contents(__DIR__.'/../../extend.php')) as $token) {
            // Comments may name it; code may not.
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($token) ? $token[1] : $token;
        }

        $this->assertDoesNotMatchRegularExpression('/\bSettings::/', $code);
        $this->assertStringNotContainsString('ErnestDefoe\Surveyor\Settings', $code);
    }

    #[Test]
    public function every_default_in_settings_is_registered_with_the_same_value(): void
    {
        $settings = $this->app()->getContainer()->make(SettingsRepositoryInterface::class);

        foreach (Settings::DEFAULTS as $name => $value) {
            $this->assertSame($value, (string) $settings->get(Settings::key($name)), "default for $name");
        }
    }
}
