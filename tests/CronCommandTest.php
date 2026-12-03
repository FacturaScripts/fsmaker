<?php

namespace fsmaker\Tests;

use Symfony\Component\Console\Command\Command;

/**
 * Tests del comando cron, que crea Cron.php.
 */
class CronCommandTest extends CommandTestCase
{
    /**
     * El comando falla si Cron.php ya existe.
     */
    public function testFallaSiCronYaExiste(): void
    {
        $this->makePluginIni();
        file_put_contents('Cron.php', '<?php // existente');

        $tester = $this->runCommand('cron');

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        // No se sobrescribe el archivo existente.
        $this->assertSame('<?php // existente', file_get_contents('Cron.php'));
    }

    /**
     * Crea Cron.php con el espacio de nombres del plugin.
     */
    public function testGeneraCronPhp(): void
    {
        $this->makePluginIni();

        $tester = $this->runCommand('cron');

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileExists('Cron.php');

        $cron = file_get_contents('Cron.php');
        $this->assertStringContainsString('namespace FacturaScripts\Plugins\TestPlugin;', $cron);
        $this->assertStringContainsString('class Cron extends CronClass', $cron);
    }
}
