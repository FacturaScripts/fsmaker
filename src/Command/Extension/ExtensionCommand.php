<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Extension;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\FileGenerator;
use fsmaker\InitEditor;
use fsmaker\Utils;

/**
 * Crea una extensión de tabla, modelo, controlador, XMLView o vista Twig y, si hace falta, la registra en Init.php.
 *
 * Cada dato se lee de su opción o se pregunta. Sin terminal o con -n no se pregunta nada, por ejemplo:
 * fsmaker extension --type=table --name=clientes --fields="alias:string(50),vip:boolean"
 * fsmaker extension --type=model --name=Cliente
 */
#[AsCommand(
    name: 'extension',
    description: 'Crea una extensión de tabla, modelo, controlador, XMLView o vista'
)]
class ExtensionCommand extends BaseCommand
{
    /**
     * Tipos de extensión: valor de --type => texto que se muestra al preguntar.
     */
    const TYPES = [
        'table' => 'Tabla',
        'model' => 'Modelo',
        'controller' => 'Controlador',
        'xmlview' => 'XMLView',
        'view' => 'View',
    ];

    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('type', null, InputOption::VALUE_REQUIRED, 'Tipo de extensión: ' . implode(', ', array_keys(self::TYPES)))
            ->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nombre de lo que se extiende: tabla (minúsculas), modelo, controlador, XMLView o vista (sin .html.twig)');
        // en una extensión la tabla ya tiene clave primaria: no hay campos habituales
        $this->addFieldsOptions(false);
    }

    /**
     * Crea la extensión del tipo elegido.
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

        $type = $this->askChoice($input, 'type', 'Elija el tipo de extensión', self::TYPES, 'table');

        switch ($type) {
            case 'table':
                $name = $this->askText(
                    input: $input,
                    option: 'name',
                    label: 'Nombre de la tabla (plural)',
                    placeholder: 'Ej: productos',
                    hint: 'El nombre de la tabla debe empezar por minúscula y solo puede contener minusculas, números y guiones bajos.',
                    regex: '/^[a-z][a-z0-9_]*$/',
                    errorMessage: 'Inválido, debe empezar por minúscula y solo puede contener minusculas, números y guiones bajos.'
                );
                return $this->createExtensionTable($input, $name) ? Command::SUCCESS : Command::FAILURE;

            case 'model':
                $name = $this->askPascalName($input, 'Nombre del modelo (singular)', 'Ej: Producto', 'El nombre del modelo');
                return $this->createExtensionModel($name) ? Command::SUCCESS : Command::FAILURE;

            case 'controller':
                $name = $this->askPascalName($input, 'Nombre del controlador', 'Ej: ListFacturaCliente', 'El nombre del controlador');
                return $this->createExtensionController($name) ? Command::SUCCESS : Command::FAILURE;

            case 'xmlview':
                $name = $this->askPascalName($input, 'Nombre del XMLView', 'Ej: EditContacto', 'El nombre del XMLView');
                return $this->createExtensionXMLView($input, $name) ? Command::SUCCESS : Command::FAILURE;

            default:
                $name = $this->askText(
                    input: $input,
                    option: 'name',
                    label: 'Nombre de la vista html.twig',
                    placeholder: 'Ej: MiExtension',
                    hint: 'El nombre debe empezar por mayúscula. Se autocompletará el .html.twig automáticamente.',
                    regex: '/^[A-Z][a-zA-Z0-9_]*$/',
                    errorMessage: 'Inválido, debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.'
                );
                return $this->createExtensionView($name) ? Command::SUCCESS : Command::FAILURE;
        }
    }

    /**
     * Devuelve el nombre (--name o preguntado) de un modelo, controlador o XMLView: empieza por mayúscula y solo tiene
     * letras, números y guiones bajos.
     *
     * @param InputInterface $input Entrada de la consola
     * @param string $label Pregunta
     * @param string $placeholder Ejemplo
     * @param string $subject Qué se nombra, para la ayuda (Ej: "El nombre del modelo")
     * @return string Nombre introducido
     */
    private function askPascalName(InputInterface $input, string $label, string $placeholder, string $subject): string
    {
        return $this->askText(
            input: $input,
            option: 'name',
            label: $label,
            placeholder: $placeholder,
            hint: $subject . ' debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.',
            regex: '/^[A-Z][a-zA-Z0-9_]*$/',
            errorMessage: 'Inválido, debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.'
        );
    }

    /**
     * Crea Extension/Controller/{name}.php y la carga en Init.php.
     *
     * @param string $name Nombre del controlador que se extiende
     * @return bool Si se ha creado
     */
    private function createExtensionController(string $name): bool
    {
        $folder = 'Extension/Controller/';
        Utils::createFolder($folder);

        $fileName = $folder . $name . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* La extensión del controlador " . $name . " YA EXISTE.\n");
            return false;
        }

        $samplePath = dirname(__DIR__, 3) . "/samples/ExtensionController.php.sample";
        $sample = file_get_contents($samplePath);
        $template = str_replace(['[[NAME]]', '[[NAME_SPACE]]'], [$name, Utils::getNamespace()], $sample);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . "\n");

        $newContent = InitEditor::addToInitFunction('$this->loadExtension(new Extension\Controller\\' . $name . '());');
        if ($newContent) {
            InitEditor::setInitContent($newContent);
        }

        return true;
    }

    /**
     * Crea Extension/Model/{name}.php y la carga en Init.php.
     *
     * @param string $name Nombre del modelo que se extiende
     * @return bool Si se ha creado
     */
    private function createExtensionModel(string $name): bool
    {
        $folder = 'Extension/Model/';
        Utils::createFolder($folder);

        $fileName = $folder . $name . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* La extensión del modelo " . $name . " YA EXISTE.\n");
            return false;
        }

        $samplePath = dirname(__DIR__, 3) . "/samples/ExtensionModel.php.sample";
        $sample = file_get_contents($samplePath);
        $template = str_replace(['[[NAME]]', '[[NAME_SPACE]]'], [$name, Utils::getNamespace()], $sample);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . "\n");

        $newContent = InitEditor::addToInitFunction(
            '$this->loadExtension(new Extension\Model\\' . $name . '());',
            true
        );

        if ($newContent) {
            InitEditor::setInitContent($newContent);
        }

        return true;
    }

    /**
     * Crea Extension/Table/{name}.xml con los campos de --fields o preguntados.
     *
     * @param InputInterface $input Entrada de la consola (para leer los campos)
     * @param string $name Nombre de la tabla que se extiende
     * @return bool Si se ha creado
     */
    private function createExtensionTable(InputInterface $input, string $name): bool
    {
        $folder = 'Extension/Table/';
        Utils::createFolder($folder);

        $fileName = $folder . $name . '.xml';
        if (file_exists($fileName)) {
            Utils::echo("* La extensión de la tabla " . $name . " YA EXISTE.\n");
            return false;
        }

        // En extensiones, la tabla ya existe y por tanto ya tiene una primary key
        $fields = $this->askFields($input, true);
        FileGenerator::createTableXmlByFields($fileName, $name, $fields);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        return true;
    }

    /**
     * Crea Extension/XMLView/{name}.xml con los campos de --fields o preguntados. Es de listado si el nombre empieza
     * por List y de edición en otro caso.
     *
     * @param InputInterface $input Entrada de la consola (para leer los campos)
     * @param string $name Nombre del XMLView que se extiende
     * @return bool Si se ha creado
     */
    private function createExtensionXMLView(InputInterface $input, string $name): bool
    {
        $folder = 'Extension/XMLView/';
        Utils::createFolder($folder);

        $fileName = $folder . $name . '.xml';
        if (file_exists($fileName)) {
            Utils::echo("* El fichero " . $fileName . " YA EXISTE.\n");
            return false;
        }

        // comprobamos si el $name empieza por List o Edit
        if (strpos($name, 'List') === 0) {
            $type = 'list';
        } else {
            $type = 'edit';
        }

        // En extensiones de XMLView, la tabla ya existe y por tanto ya tiene una primary key
        $fields = $this->askFields($input, true);
        FileGenerator::createXMLViewByFields($fileName, $fields, $type, true);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        return true;
    }

    /**
     * Crea Extension/View/{name}.html.twig vacía.
     *
     * @param string $name Nombre de la vista (sin .html.twig)
     * @return bool Si se ha creado
     */
    private function createExtensionView(string $name): bool
    {
        $folder = 'Extension/View/';
        Utils::createFolder($folder);

        $fileName = $folder . $name . '.html.twig';
        if (file_exists($fileName)) {
            Utils::echo("* El fichero " . $fileName . " YA EXISTE.\n");
            return false;
        }

        file_put_contents($fileName, '');
        Utils::echo('* ' . $fileName . " -> OK.\n");

        return true;
    }
}
