<?php
namespace fsmaker\Command\Help;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\HelpCommand as BaseHelpCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

use Symfony\Component\Console\Helper\DescriptorHelper;

/**
 * Muestra la ayuda de un comando (fsmaker help model o fsmaker model --help) o, sin comando, la lista de comandos.
 */
#[AsCommand(
    name: 'help',
    description: 'Muestra este mensaje de ayuda',
)]
class HelpCommand extends BaseHelpCommand
{
    /** @var Command|null Comando del que se pide ayuda con --help, indicado por la aplicación con setCommand() */
    private ?Command $helpedCommand = null;

    /**
     * Mantiene la configuración del comando de ayuda de Symfony con la descripción en español.
     *
     * @return void
     */
    protected function configure(): void
    {
        parent::configure();
        $this->setDescription('Muestra este mensaje de ayuda');
    }

    /**
     * Guarda el comando del que se pide ayuda. La aplicación lo llama con "fsmaker <comando> --help".
     *
     * @param Command $command Comando del que mostrar la ayuda
     * @return void
     */
    public function setCommand(Command $command): void
    {
        $this->helpedCommand = $command;
        parent::setCommand($command);
    }

    /**
     * Muestra la ayuda del comando indicado o, para help y list, la lista de comandos.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // "fsmaker <comando> --help": la aplicación ya ha indicado el comando
        if (null !== $this->helpedCommand) {
            $this->helpedCommand = null;
            return parent::execute($input, $output);
        }

        $commandName = $input->getArgument('command_name');

        if ($commandName === 'help' || $commandName === 'list') {
            $helper = new DescriptorHelper();
            $helper->describe($output, $this->getApplication(), [
                'format' => $input->getOption('format'),
                'raw_text' => $input->getOption('raw'),
            ]);

            return 0;
        }

        parent::setCommand($this->getApplication()->find($commandName));

        return parent::execute($input, $output);
    }
}
