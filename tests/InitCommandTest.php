<?php

namespace fsmaker\Tests;

use Symfony\Component\Console\Command\Command;

/**
 * Tests del comando init, que crea Init.php.
 */
class InitCommandTest extends CommandTestCase
{
    /**
     * El comando falla si Init.php ya existe.
     */
    public function testFallaSiInitYaExiste(): void
    {
        $this->makePluginIni();
        file_put_contents('Init.php', '<?php // existente');

        $tester = $this->runCommand('init');

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertSame('<?php // existente', file_get_contents('Init.php'));
    }

    /**
     * Crea Init.php con el espacio de nombres del plugin.
     */
    public function testGeneraInitPhp(): void
    {
        $this->makePluginIni();

        $tester = $this->runCommand('init');

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileExists('Init.php');

        $init = file_get_contents('Init.php');
        $this->assertStringContainsString('namespace FacturaScripts\Plugins\TestPlugin;', $init);
        $this->assertStringContainsString('class Init extends InitClass', $init);
    }
}
