<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Controller;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;

/**
 * Crea un controlador: Controller básico (con vista Twig opcional), ListController o EditController con su XMLView.
 *
 * Cada dato se lee de su opción o se pregunta. Sin terminal o con -n no se pregunta nada, por ejemplo:
 * fsmaker controller --type=list --name=Producto --fields="id:serial,referencia:string(30)!" --menu=warehouse
 */
#[AsCommand(
    name: 'controller',
    description: 'Crea un nuevo controlador (Controller, ListController o EditController)'
)]
class ControllerCommand extends BaseCommand
{
    use CreatesControllers;

    /**
     * Tipos de controlador: valor de --type => texto que se muestra al preguntar.
     */
    const TYPES = [
        'controller' => 'Controller',
        'list' => 'ListController',
        'edit' => 'EditController',
    ];

    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('type', null, InputOption::VALUE_REQUIRED, 'Tipo de controlador: ' . implode(', ', array_keys(self::TYPES)))
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nombre del controlador o, en list/edit, del modelo (se crea List{Nombre} o Edit{Nombre})')
            ->addOption('view', null, InputOption::VALUE_NONE, 'Solo en controller: crea también la vista Twig');
        $this->addFieldsOptions();
        $this->addControllerOptions();
    }

    /**
     * Crea el controlador del tipo elegido.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->requirePluginOrCore()) {
            return Command::FAILURE;
        }

        $type = $this->askChoice($input, 'type', 'Elija el tipo de controlador a crear', self::TYPES, 'controller');
        $label = self::TYPES[$type];

        $name = $this->askText(
            input: $input,
            option: 'name',
            label: "Nombre del $label",
            placeholder: 'Ej: Producto',
            hint: "El nombre del $label debe empezar por mayúscula y solo puede contener letras, números y guiones bajos, luego será colocado como 'List[Nombre elegido].php' por ejemplo.",
            regex: '/^[A-Z][a-zA-Z0-9_]*$/',
            errorMessage: 'Inválido, debe empezar por mayúscula y contener solo texto, números o guiones bajos.'
        );

        switch ($type) {
            case 'list':
                $created = $this->createListController($input, $name, $this->askFields($input));
                break;

            case 'edit':
                $created = $this->createEditController($input, $name, $this->askFields($input));
                break;

            default:
                $createView = $this->askFlag($input, 'view', '¿Desea añadir la vista twig?');
                $created = $this->createController($input, $name, $createView);
                break;
        }

        return $created ? Command::SUCCESS : Command::FAILURE;
    }
}
