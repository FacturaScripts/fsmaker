<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Generator;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\FileGenerator;

/**
 * Crea los workflows de GitHub Actions del plugin: tests, release o ambos.
 *
 * El tipo se lee de --type o se pregunta; sin terminal o con -n, por defecto se crean todos.
 */
#[AsCommand(
    name: 'github-action',
    description: 'Gestiona archivos de GitHub Actions para el plugin'
)]
class GithubActionCommand extends BaseCommand
{
    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('type', null, InputOption::VALUE_REQUIRED, 'Acciones a crear: all, test o release. Por defecto: all');
    }

    /**
     * Crea los workflows elegidos.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->requirePlugin()) {
            return Command::FAILURE;
        }

        $option = $this->askChoice(
            input: $input,
            option: 'type',
            label: 'Selecciona qué archivo(s) de GitHub Actions crear',
            choices: [
                'all' => '0 - Crear todas las acciones disponibles',
                'test' => '1 - Crear acción de tests',
                'release' => '2 - Crear acción de release',
            ],
            default: 'all',
            useDefaultWhenNotInteractive: true
        );

        switch ($option) {
            case 'all':
                FileGenerator::createGithubActionTest();
                FileGenerator::createGithubActionRelease();
                break;

            case 'test':
                FileGenerator::createGithubActionTest();
                break;

            case 'release':
                FileGenerator::createGithubActionRelease();
                break;
        }

        return Command::SUCCESS;
    }
}
