<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** A PHP file that does not parse breaks its screen with a 500 (this once happened in the admin settings). */
class CodeHealthTest extends TestCase
{
    public function test_every_php_file_in_the_project_parses(): void
    {
        $root = dirname(__DIR__, 2);
        $n = 0;
        foreach (['app', 'routes', 'config', 'database', 'tests'] as $dir) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", RecursiveDirectoryIterator::SKIP_DOTS)) as $f) {
                if ($f->getExtension() !== 'php') {
                    continue;
                }
                try {
                    token_get_all(file_get_contents($f->getPathname()), TOKEN_PARSE);
                } catch (\ParseError $e) {
                    $this->fail($f->getPathname().': '.$e->getMessage().' on line '.$e->getLine());
                }
                $n++;
            }
        }
        $this->assertGreaterThan(50, $n);
    }

}
