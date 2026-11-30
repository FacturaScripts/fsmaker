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
use fsmaker\Utils;

/**
 * Lanza con "gh workflow run" uno de los workflows de .github/workflows, indicado con --workflow o elegido de la lista.
 */
#[AsCommand(
    name: 'github-run',
    description: 'Ejecuta un workflow de GitHub Actions con gh workflow run'
)]
class GithubRunCommand extends BaseCommand
{
    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('workflow', null, InputOption::VALUE_REQUIRED, 'Archivo del workflow de .github/workflows a ejecutar (Ej: tests.yml)');
    }

    /**
     * Ejecuta el workflow elegido.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $workflowsPath = Utils::getFolder() . DIRECTORY_SEPARATOR . '.github' . DIRECTORY_SEPARATOR . 'workflows';

        if (!is_dir($workflowsPath)) {
            Utils::echo("* No se encontró la carpeta .github/workflows en este directorio.\n");
            return Command::FAILURE;
        }

        $files = array_values(array_filter(
            scandir($workflowsPath),
            fn($f) => str_ends_with($f, '.yml') || str_ends_with($f, '.yaml')
        ));

        if (empty($files)) {
            Utils::echo("* No se encontraron archivos de workflow en .github/workflows.\n");
            return Command::FAILURE;
        }

        $workflowName = $this->askChoice(
            input: $input,
            option: 'workflow',
            label: 'Selecciona el workflow a ejecutar',
            choices: array_combine($files, $files)
        );

        passthru('gh workflow run ' . escapeshellarg($workflowName), $exitCode);

        return $exitCode === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
