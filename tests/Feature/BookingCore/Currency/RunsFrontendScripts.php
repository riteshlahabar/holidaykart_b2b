<?php

namespace Tests\Feature\BookingCore\Currency;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/** Runs the real browser scripts in Node, so a test checks what they do and not how they are written. */
trait RunsFrontendScripts
{
    /** @param list<string> $scripts file names in public/assets/js */
    protected function runScripts(array $scripts, string $code, array $input = []): mixed
    {
        $node = (new ExecutableFinder)->find('node') ?? $this->markTestSkipped('Node is not installed.');
        $source = 'global.window = global; const input = '.json_encode($input).';';

        foreach ($scripts as $script) {
            $source .= "\n".file_get_contents(public_path('assets/js/'.$script)).';';
        }

        $process = new Process([$node, '-'], input: $source."\nconsole.log(JSON.stringify((function () { {$code} })()));");

        return json_decode($process->mustRun()->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }
}
