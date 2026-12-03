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
 * Comando `fsmaker upgrade-bs5`: migra las clases de Bootstrap 4 a Bootstrap 5 en los archivos del plugin.
 */
#[AsCommand(
    name: 'upgrade-bs5',
    description: 'Actualiza las vistas XML de Bootstrap 4 a Bootstrap 5'
)]
class UpgradeBs5Command extends BaseCommand
{
    /**
     * Migra el plugin a Bootstrap 5.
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

        FileUpdater::upgradeBootstrap5();
        return Command::SUCCESS;
    }
}
