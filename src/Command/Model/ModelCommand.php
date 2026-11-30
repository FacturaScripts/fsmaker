<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Model;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Command\Controller\CreatesControllers;
use fsmaker\Console\BaseCommand;
use fsmaker\FileGenerator;
use fsmaker\Utils;

/**
 * Crea un modelo con su tabla XML y, opcionalmente, su EditController y ListController con sus XMLView.
 *
 * Cada dato se lee de su opción o se pregunta. Sin terminal o con -n no se pregunta nada, por ejemplo:
 * fsmaker model --name=Cliente --table=clientes --fields="id:serial,nombre:string(100)!" --list-controller --edit-controller
 */
#[AsCommand(
    name: 'model',
    description: 'Crea un nuevo modelo con su tabla XML'
)]
class ModelCommand extends BaseCommand
{
    use CreatesControllers;

    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nombre del modelo (singular, empieza por mayúscula)')
            ->addOption('table', null, InputOption::VALUE_REQUIRED, 'Nombre de la tabla (plural, en minúsculas)');
        $this->addFieldsOptions();
        $this->addOption('edit-controller', null, InputOption::VALUE_NONE, 'Crea también el EditController y su XMLView')
            ->addOption('list-controller', null, InputOption::VALUE_NONE, 'Crea también el ListController y su XMLView');
        $this->addControllerOptions();
    }

    /**
     * Crea el modelo, la tabla y los controladores pedidos.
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

        $name = $this->askText(
            input: $input,
            option: 'name',
            label: 'Nombre del modelo (singular)',
            placeholder: 'Ej: Cliente',
            hint: 'El nombre debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.',
            regex: '/^[A-Z][a-zA-Z0-9_]*$/',
            errorMessage: 'Inválido, debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.'
        );

        $tableName = $this->askText(
            input: $input,
            option: 'table',
            label: 'Nombre de la tabla (plural)',
            placeholder: 'Ej: facturascli',
            hint: 'El nombre debe empezar por minuscula y solo puede contener minusculas, números y guiones bajos.',
            regex: '/^[a-z][a-z0-9_]*$/',
            errorMessage: 'Inválido, debe empezar por minuscula y solo puede contener minusculas, números y guiones bajos.'
        );

        $filePath = Utils::isCoreFolder() ? 'Core/Model/' : 'Model/';
        $fileName = $filePath . $name . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* El modelo " . $name . " YA EXISTE.\n");
            return Command::FAILURE;
        }

        // se piden los campos antes de crear nada, para no dejar archivos a medias si no son válidos
        $fields = $this->askFields($input);

        Utils::createFolder($filePath);
        FileGenerator::createModelByFields($fileName, $tableName, $fields, $name, Utils::getNamespace());
        Utils::echo('* ' . $fileName . " -> OK.\n");

        $tablePath = Utils::isCoreFolder() ? 'Core/Table/' : 'Table/';
        $tableFilename = $tablePath . $tableName . '.xml';
        Utils::createFolder($tablePath);
        if (false === file_exists($tableFilename)) {
            FileGenerator::createTableXmlByFields($tableFilename, $tableName, $fields);
            Utils::echo('* ' . $tableFilename . " -> OK.\n");
        } else {
            Utils::echo("\n" . '* ' . $tableFilename . " YA EXISTE");
        }

        Utils::echo("\n");
        if ($this->askFlag($input, 'edit-controller', '¿Crear EditController? (No - predeterminado)')) {
            $this->createEditController($input, $name, $fields);
        }

        Utils::echo("\n");
        if ($this->askFlag($input, 'list-controller', '¿Crear ListController? (No - predeterminado)')) {
            $this->createListController($input, $name, $fields);
        }

        return Command::SUCCESS;
    }
}
