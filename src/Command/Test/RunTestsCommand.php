<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Test;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\RunTests;

/**
 * Comando `fsmaker run-tests`: ejecuta con PHPUnit los tests del plugin usando una instalación de FacturaScripts (argumento path).
 */
#[AsCommand(
    name: 'run-tests',
    description: 'Ejecuta los tests de FacturaScripts'
)]
class RunTestsCommand extends BaseCommand
{
    /**
     * Define el argumento opcional path con la ruta a la instalación de FacturaScripts.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addArgument(
            'path',
            InputArgument::OPTIONAL,
            'Ruta a la instalación de FacturaScripts',
            ''
        );
    }

    /**
     * Ejecuta los tests del plugin con la instalación indicada en el argumento path.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Command::SUCCESS, o Command::FAILURE si no se puede ejecutar
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $path = $input->getArgument('path');
        RunTests::run($path);
        return Command::SUCCESS;
    }
}
