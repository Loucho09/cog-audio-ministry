<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Under `--parallel` every worker compiles Blade views into the same folder, so one worker can
     * read a half-written or differently compiled view from another (flaky MailMarkdownEscapeTest,
     * SectionComponentsTest). Give each worker its own compiled-view folder before the app boots.
     */
    public function createApplication()
    {
        $token = getenv('TEST_TOKEN') ?: ($_SERVER['TEST_TOKEN'] ?? null);

        if ($token !== null && $token !== false && $token !== '') {
            $path = dirname(__DIR__).'/storage/framework/views/test_'.preg_replace('/\W/', '', (string) $token);

            if (! is_dir($path)) {
                @mkdir($path, 0755, true);
            }

            putenv("VIEW_COMPILED_PATH={$path}");
            $_ENV['VIEW_COMPILED_PATH'] = $path;
            $_SERVER['VIEW_COMPILED_PATH'] = $path;
        }

        return parent::createApplication();
    }
}
