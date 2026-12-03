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
use fsmaker\ZipGenerator;

/**
 * Comando `fsmaker zip`: genera el ZIP del plugin respetando .zipignore.
 */
#[AsCommand(
    name: 'zip',
    description: 'Genera un archivo ZIP del plugin actual'
)]
class ZipCommand extends BaseCommand
{
    /**
     * Genera el ZIP del plugin.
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

        ZipGenerator::generate();
        return Command::SUCCESS;
    }
}
