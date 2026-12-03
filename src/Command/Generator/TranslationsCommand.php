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
use fsmaker\UpdateTranslations;

/**
 * Comando `fsmaker translations`: descarga los archivos de traducción del plugin o del core desde facturascripts.com.
 */
#[AsCommand(
    name: 'translations',
    description: 'Actualiza los archivos de traducción'
)]
class TranslationsCommand extends BaseCommand
{
    /**
     * Actualiza los archivos de traducción.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Command::SUCCESS, o Command::FAILURE si no se puede ejecutar
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->requirePluginOrCore()) {
            return Command::FAILURE;
        }

        UpdateTranslations::run();
        return Command::SUCCESS;
    }
}
