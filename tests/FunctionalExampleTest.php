<?php

namespace Clue\Tests\React\SQLite;

use PHPUnit\Framework\TestCase;

class FunctionalExampleTest extends TestCase
{
    public function testQueryExampleReturnsDefaultValue()
    {
        $output = $this->execExample(escapeshellarg(PHP_BINARY) . ' query.php');

        $this->assertEquals('value' . "\n" . '42' . "\n", $output);
    }

    public function testQueryExampleReturnsCalculatedValueFromPlaceholderVariables()
    {
        $output = $this->execExample(escapeshellarg(PHP_BINARY) . ' query.php "SELECT ?+? AS result" 1 2');

        $this->assertEquals('result' . "\n" . '3' . "\n", $output);
    }

    public function testQueryExampleExecutedWithCgiReturnsDefaultValueAfterContentTypeHeader()
    {
        if (!$this->canExecute('php-cgi --version')) {
            $this->markTestSkipped('Unable to execute "php-cgi"');
        }

        $output = $this->execExample('php-cgi -dopcache.jit=off query.php');

        $this->assertStringEndsWith("\n\n" . 'value' . "\n" . '42' . "\n", $output);
    }

    public function testQueryExampleWithOpenBasedirRestrictedReturnsDefaultValue()
    {
        if (DIRECTORY_SEPARATOR === '\\' && !$this->canExecute(escapeshellarg(PHP_BINARY) . ' -dopen_basedir=' . escapeshellarg(dirname(__DIR__)) . ' -r "exit(@fopen(\'nul\', \'r\') ? 0 : 1);"')) {
            $this->markTestSkipped('Not supported on Windows due to https://github.com/php/php-src/security/advisories/GHSA-9f67-6fw4-hpfp');
        }

        $output = $this->execExample(escapeshellarg(PHP_BINARY) . ' -dopen_basedir=' . escapeshellarg(dirname(__DIR__)) . ' query.php');

        $this->assertEquals('value' . "\n" . '42' . "\n", $output);
    }

    public function testQueryExampleWithOpenBasedirRestrictedAndAdditionalFileDescriptorReturnsDefaultValue()
    {
        if (DIRECTORY_SEPARATOR === '\\') {
            $this->markTestSkipped('Not supported on Windows');
        }

        $output = $this->execExample(escapeshellarg(PHP_BINARY) . ' -dopen_basedir=' . escapeshellarg(dirname(__DIR__)) . ' query.php 3</dev/null');

        $this->assertEquals('value' . "\n" . '42' . "\n", $output);
    }

    public function testQueryExampleExecutedWithCgiAndOpenBasedirRestrictedRunsDefaultPhpAndReturnsDefaultValueAfterContentTypeHeader()
    {
        if (!$this->canExecute('php-cgi --version') || !$this->canExecute('php --version')) {
            $this->markTestSkipped('Unable to execute "php-cgi" or "php"');
        }

        if (DIRECTORY_SEPARATOR === '\\' && !$this->canExecute(escapeshellarg(PHP_BINARY) . ' -dopen_basedir=' . escapeshellarg(dirname(__DIR__)) . ' -r "exit(@fopen(\'nul\', \'r\') ? 0 : 1);"')) {
            $this->markTestSkipped('Not supported on Windows due to https://github.com/php/php-src/security/advisories/GHSA-9f67-6fw4-hpfp');
        }

        $output = $this->execExample('php-cgi -dopcache.jit=off -dopen_basedir=' . escapeshellarg(dirname(__DIR__)) . ' query.php');

        $this->assertStringEndsWith("\n\n" . 'value' . "\n" . '42' . "\n", $output);
    }

    private function canExecute($command)
    {
        $code = 1;
        $null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
        system("$command >$null 2>$null", $code);

        return $code === 0;
    }

    private function execExample($command)
    {
        chdir(__DIR__ . '/../examples/');

        return str_replace("\r\n", "\n", shell_exec($command));
    }
}
