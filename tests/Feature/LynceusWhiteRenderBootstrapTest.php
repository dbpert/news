<?php

namespace Tests\Feature;

use Tests\TestCase;

class LynceusWhiteRenderBootstrapTest extends TestCase
{
    public function test_partial_gate_bootstrap_can_finish_before_white_render(): void
    {
        $script = sys_get_temp_dir().'/lynceus-white-bootstrap-'.bin2hex(random_bytes(4)).'.php';
        $root = base_path();

        file_put_contents($script, <<<PHP
<?php
require {$this->exportPath($root.'/vendor/autoload.php')};
\$app = require {$this->exportPath($root.'/bootstrap/app.php')};
\$app->bootstrapWith([
    Illuminate\\Foundation\\Bootstrap\\LoadEnvironmentVariables::class,
    Illuminate\\Foundation\\Bootstrap\\LoadConfiguration::class,
]);
if (\$app->bound('view')) {
    fwrite(STDERR, "view bound too early\\n");
    exit(2);
}
App\\Support\\LynceusGate::bootLaravelForWhiteRender();
if (! \$app->bound('view')) {
    fwrite(STDERR, "view missing\\n");
    exit(3);
}
echo Illuminate\\Support\\Facades\\Facade::getFacadeApplication() ? 'OK' : 'NO_FACADE';
PHP);

        $output = [];
        $exit_code = 0;
        $php = str_contains(strtolower(basename(PHP_BINARY)), 'php')
            ? PHP_BINARY
            : '/usr/bin/php';
        exec(escapeshellarg($php).' '.escapeshellarg($script).' 2>&1', $output, $exit_code);
        @unlink($script);

        $joined = implode("\n", $output);
        $this->assertSame(0, $exit_code, $joined);
        $this->assertStringContainsString('OK', $joined);
    }

    private function exportPath(string $path): string
    {
        return var_export($path, true);
    }
}
