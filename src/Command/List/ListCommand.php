<?php
namespace fsmaker\Command\List;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\ListCommand as BaseListCommand;

/**
 * Comando `fsmaker list`: lista los comandos disponibles, con la descripción en español.
 */
#[AsCommand(
    name: 'list',
    description: 'Muestra este mensaje de ayuda',
)]
class ListCommand extends BaseListCommand
{
    /**
     * Mantiene la configuración del comando list de Symfony con la descripción en español.
     *
     * @return void
     */
    protected function configure(): void
    {
        parent::configure();
        $this->setDescription('Muestra este mensaje de ayuda');
    }
}
