<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker;

/**
 * Genera un controlador de API personalizado (ApiController) y registra su ruta y su recurso en Init.php.
 */
class ApiGenerator
{
    /**
     * Crea Controller/{name}.php y registra el endpoint en Init.php.
     *
     * @param string $name Nombre del controlador de API
     * @param string $endpoint Ruta de la API, debe empezar por /api/3/
     * @return bool Si se ha creado el controlador
     */
    public static function generate(string $name, string $endpoint): bool
    {
        if (false === Utils::isPluginFolder()) {
            Utils::echo("* Esta no es la carpeta raíz del plugin.\n");
            return false;
        }

        $file_path = 'Controller/' . $name . '.php';
        if (file_exists($file_path)) {
            Utils::echo("* El controlador " . $name . " YA EXISTE.\n");
            return false;
        }

        $sample = file_get_contents(dirname(__DIR__, 1) . "/samples/ApiController.php.sample");
        $template = str_replace(['[[NAME_SPACE]]', '[[NAME]]'], [Utils::getNamespace(), $name], $sample);
        Utils::createFolder('Controller');
        file_put_contents($file_path, $template);
        Utils::echo('* ' . $file_path . " -> OK.\n");

        $use = "use FacturaScripts\Core\Controller\ApiRoot;\n"
            . "use FacturaScripts\Core\Kernel;";
        $new_content = InitEditor::addUse($use);
        if ($new_content) {
            InitEditor::setInitContent($new_content);
        }

        $code = "Kernel::addRoute('" . $endpoint . "', '" . $name . "', -1);\n"
            . "ApiRoot::addCustomResource('" . substr($endpoint, 7) . "');";

        $new_content = InitEditor::addToInitFunction($code, true);
        if ($new_content) {
            InitEditor::setInitContent($new_content);
        }

        return true;
    }
}
