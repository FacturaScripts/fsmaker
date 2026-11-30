<?php
/**
 * @author Carlos García Gómez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <hola@danielfg.es>
 */

namespace fsmaker\Command\Controller;

use fsmaker\Column;
use fsmaker\FileGenerator;
use fsmaker\Utils;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Creación de controladores (Controller, EditController y ListController) con sus vistas, compartida por los comandos
 * controller y model.
 *
 * El menú y el título se leen de las opciones --menu y --title o se preguntan; sin terminal valen "admin" y el nombre
 * del modelo. Debe usarse en clases que extiendan de BaseCommand.
 */
trait CreatesControllers
{
    /**
     * Añade las opciones --menu y --title.
     *
     * @return void
     */
    protected function addControllerOptions(): void
    {
        $this->addOption('menu', null, InputOption::VALUE_REQUIRED, 'Menú del controlador ($data[\'menu\']). Por defecto: admin')
            ->addOption('title', null, InputOption::VALUE_REQUIRED, 'Título del ListController ($data[\'title\']). Por defecto: el nombre del modelo');
    }

    /**
     * Devuelve el menú del controlador: el de --menu, el que elija el usuario o "admin".
     *
     * @param InputInterface $input Entrada de la consola
     * @return string Nombre del menú
     */
    protected function askMenu(InputInterface $input): string
    {
        return $this->askText(
            input: $input,
            option: 'menu',
            label: 'Nombre del menú',
            placeholder: 'Ej: sales',
            hint: 'El nombre que se colocará en "$data[\'menu\'] = \'NOMBRE_ELEGIDO\';", por defecto es "admin".',
            regex: '/^[a-zA-Z0-9_-]+$/',
            errorMessage: 'Inválido, solo puede contener letras, números, guiones y guiones bajos.',
            default: 'admin'
        );
    }

    /**
     * Devuelve el título del ListController: el de --title, el que elija el usuario o el nombre del modelo.
     *
     * @param InputInterface $input Entrada de la consola
     * @param string $modelName Nombre del modelo, usado como título por defecto
     * @return string Título o clave de traducción
     */
    protected function askTitle(InputInterface $input, string $modelName): string
    {
        return $this->askText(
            input: $input,
            option: 'title',
            label: 'Nombre del submenú',
            placeholder: 'Ej: Productos',
            hint: 'El nombre que se colocará en "$data[\'title\'] = \'NOMBRE_ELEGIDO\';", (Si tienes traducciones coloca la key de la traducción).',
            regex: '/^[^\'"\\\\]+$/',
            errorMessage: 'Inválido, no puede estar vacío ni contener comillas ni barras invertidas.',
            default: $modelName
        );
    }

    /**
     * Crea un controlador básico y, si se indica, su vista Twig.
     *
     * @param InputInterface $input Entrada de la consola (para leer el menú)
     * @param string $name Nombre del controlador
     * @param bool $createView Si se crea también la vista View/{name}.html.twig
     * @return bool Si se ha creado el controlador
     */
    protected function createController(InputInterface $input, string $name, bool $createView): bool
    {
        $filePath = Utils::isCoreFolder() ? 'Core/Controller/' : 'Controller/';
        $fileName = $filePath . $name . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* El controlador " . $name . " YA EXISTE.\n");
            return false;
        }

        $menu = $this->askMenu($input);

        $sample = file_get_contents($this->samplesFolder() . 'Controller.php.sample');
        if (!$createView) {
            $search = "\n\n        \$this->view('[[NAME]].html.twig');";
            $sample = str_replace($search, '', $sample);
        }

        $template = str_replace(['[[NAME_SPACE]]', '[[NAME]]', '[[MENU]]'], [Utils::getNamespace(), $name, $menu], $sample);
        Utils::createFolder($filePath);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        if ($createView) {
            $viewPath = Utils::isCoreFolder() ? 'Core/View/' : 'View/';
            $viewFilename = $viewPath . $name . '.html.twig';
            Utils::createFolder($viewPath);
            if (file_exists($viewFilename)) {
                Utils::echo('* ' . $viewFilename . " YA EXISTE.\n");
                return true;
            }

            file_put_contents($viewFilename, file_get_contents($this->samplesFolder() . 'View.html.twig.sample'));
            Utils::echo('* ' . $viewFilename . " -> OK.\n");
        }

        return true;
    }

    /**
     * Crea el EditController de un modelo y su XMLView.
     *
     * @param InputInterface $input Entrada de la consola (para leer el menú)
     * @param string $modelName Nombre del modelo
     * @param Column[] $fields Campos del modelo para el XMLView
     * @return bool Si se ha creado el controlador
     */
    protected function createEditController(InputInterface $input, string $modelName, array $fields): bool
    {
        $filePath = Utils::isCoreFolder() ? 'Core/Controller/' : 'Controller/';
        $fileName = $filePath . 'Edit' . $modelName . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* El controlador " . $fileName . " YA EXISTE.\n");
            return false;
        }

        $menu = $this->askMenu($input);

        $template = str_replace(
            ['[[NAME_SPACE]]', '[[MODEL_NAME]]', '[[MENU]]'],
            [Utils::getNamespace(), $modelName, $menu],
            file_get_contents($this->samplesFolder() . 'EditController.php.sample')
        );
        Utils::createFolder($filePath);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        $this->createXMLView('Edit' . $modelName, $fields, 'edit');
        return true;
    }

    /**
     * Crea el ListController de un modelo y su XMLView.
     *
     * @param InputInterface $input Entrada de la consola (para leer el menú y el título)
     * @param string $modelName Nombre del modelo
     * @param Column[] $fields Campos del modelo para el XMLView
     * @return bool Si se ha creado el controlador
     */
    protected function createListController(InputInterface $input, string $modelName, array $fields): bool
    {
        $filePath = Utils::isCoreFolder() ? 'Core/Controller/' : 'Controller/';
        $fileName = $filePath . 'List' . $modelName . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* El controlador " . $fileName . " YA EXISTE.\n");
            return false;
        }

        $menu = $this->askMenu($input);
        $title = $this->askTitle($input, $modelName);

        $template = str_replace(
            ['[[NAME_SPACE]]', '[[MODEL_NAME]]', '[[MENU]]', '[[TITLE]]'],
            [Utils::getNamespace(), $modelName, $menu, $title],
            file_get_contents($this->samplesFolder() . 'ListController.php.sample')
        );
        Utils::createFolder($filePath);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        $this->createXMLView('List' . $modelName, $fields, 'list');
        return true;
    }

    /**
     * Crea el XMLView de un controlador si no existe.
     *
     * @param string $name Nombre del XMLView (sin extensión)
     * @param Column[] $fields Campos a mostrar
     * @param string $type Tipo de vista: "edit" o "list"
     * @return void
     */
    private function createXMLView(string $name, array $fields, string $type): void
    {
        $xmlPath = Utils::isCoreFolder() ? 'Core/XMLView/' : 'XMLView/';
        $xmlFilename = $xmlPath . $name . '.xml';
        Utils::createFolder($xmlPath);
        if (file_exists($xmlFilename)) {
            Utils::echo('* ' . $xmlFilename . " YA EXISTE\n");
            return;
        }

        FileGenerator::createXMLViewByFields($xmlFilename, $fields, $type);
        Utils::echo('* ' . $xmlFilename . " -> OK.\n");
    }

    /**
     * Devuelve la carpeta de las plantillas (samples) de fsmaker, terminada en barra.
     *
     * @return string Ruta de la carpeta samples
     */
    private function samplesFolder(): string
    {
        return dirname(__DIR__, 3) . '/samples/';
    }
}
