<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Generator;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\FileUpdater;

/**
 * Comando `fsmaker upgrade`: actualiza los archivos PHP, XML, Twig e INI del plugin a la versión actual de FacturaScripts.
 */
#[AsCommand(
    name: 'upgrade',
    description: 'Actualiza archivos PHP, XML, Twig e INI del plugin'
)]
class UpgradeCommand extends BaseCommand
{
    /**
     * Actualiza los archivos PHP, Twig, XML e INI del plugin.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Command::SUCCESS, o Command::FAILURE si no se puede ejecutar
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->requirePlugin()) {
            return Command::FAILURE;
        }

        FileUpdater::upgradePhpFiles();
        FileUpdater::upgradeXmlFiles();
        FileUpdater::upgradeTwigFiles();
        FileUpdater::upgradeIniFile();
        FileUpdater::flushWarnings();

        return Command::SUCCESS;
    }
}
