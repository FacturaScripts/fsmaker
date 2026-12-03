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
use fsmaker\FileGenerator;

/**
 * Comando `fsmaker gitignore`: crea el archivo .gitignore a partir de la plantilla si no existe.
 */
#[AsCommand(
    name: 'gitignore',
    description: 'Crea un archivo .gitignore para FacturaScripts'
)]
class GitignoreCommand extends BaseCommand
{
    /**
     * Crea .gitignore.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Command::SUCCESS, o Command::FAILURE si no se puede ejecutar
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        FileGenerator::createGitIgnore();
        return Command::SUCCESS;
    }
}
