<?php
/**
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */

namespace fsmaker;

/**
 * Genera los archivos auxiliares de un plugin o del core a partir de las plantillas de samples/:
 * documentación, flujos de GitHub Actions, .gitignore y facturascripts.ini.
 */
final class FileGenerator
{
    /**
     * Sufijo del mensaje que se muestra cuando un archivo se ha creado correctamente.
     */
    const OK = " -> OK.\n";

    /**
     * Crea o completa la estructura de documentación del plugin o del core en la carpeta actual:
     * Doc/User, Doc/Dev, Doc/Context (con su índice README.md), Doc/Assets, Doc/forja.json,
     * AGENTS.md y CLAUDE.md. Nunca sobrescribe lo que ya existe, así que se puede repetir para
     * añadir solo lo que falte.
     *
     * @param string $name Nombre del plugin o del proyecto, para los textos de las plantillas
     * @param string $intro Primera frase de AGENTS.md: qué es el plugin o el core
     */
    public static function createDocs(string $name, string $intro): void
    {
        // carpetas que pueden quedarse vacías: llevan .gitkeep para que git las suba
        foreach (['Doc/User', 'Doc/Dev', 'Doc/Assets'] as $folder) {
            if (false === Utils::createFolder($folder)) {
                Utils::echo('* No se pudo crear la carpeta ' . $folder . "\n");
                continue;
            }

            $files = array_diff(scandir($folder), ['.', '..', '.DS_Store']);
            if (empty($files)) {
                touch($folder . '/.gitkeep');
                Utils::echo('* ' . $folder . '/.gitkeep' . self::OK);
            }
        }

        Utils::createFolder('Doc/Context');
        $files = [
            'Doc/Context/README.md' => ['DocContextREADME.md.sample', ['[[NAME]]' => $name]],
            'Doc/forja.json' => ['forja.json.sample', []],
            'AGENTS.md' => ['AGENTS.md.sample', ['[[INTRO]]' => $intro]],
            'CLAUDE.md' => ['CLAUDE.md.sample', []],
        ];
        foreach ($files as $fileName => [$sample, $replace]) {
            if (file_exists($fileName)) {
                Utils::echo('* ' . $fileName . " YA EXISTE\n");
                continue;
            }

            $template = file_get_contents(__DIR__ . '/../samples/' . $sample);
            file_put_contents($fileName, strtr($template, $replace));
            Utils::echo('* ' . $fileName . self::OK);
        }

        // un CLAUDE.md anterior con instrucciones propias debe pasar a AGENTS.md y quedarse solo con la importación
        $claude = file_get_contents('CLAUDE.md');
        if (false === str_contains($claude, '@AGENTS.md')) {
            Utils::echo("* CLAUDE.md no importa AGENTS.md: mueve sus instrucciones a AGENTS.md y deja solo la línea @AGENTS.md\n");
        }
    }

    /**
     * Crea .github/workflows/release.yml a partir de la plantilla; si ya existe lo reemplaza.
     * Solo funciona en la carpeta raíz de un plugin.
     */
    public static function createGithubActionRelease(): void
    {
        if (!Utils::isPluginFolder()) {
            Utils::echo('* No se encuentra en un plugin');
            return;
        }

        $filePath = ".github/workflows/release.yml";
        if (file_exists($filePath)) {
            Utils::echo('* ' . $filePath . " YA EXISTE LO REEMPLAZAMOS\n");
        }

        if (false === Utils::createFolder(dirname($filePath))) {
            Utils::echo('* No se pudo crear la carpeta ' . dirname($filePath));
            return;
        }

        $template = file_get_contents(__DIR__ . '/../samples/github-action-release.yml.sample');
        if (file_put_contents($filePath, $template)) {
            Utils::echo('* ' . $filePath . self::OK);
        }
    }

    /**
     * Crea .github/workflows/tests.yml con el nombre del plugin; si ya existe no lo toca.
     * Solo funciona en la carpeta raíz de un plugin.
     */
    public static function createGithubActionTest(): void
    {
        if (!Utils::isPluginFolder()) {
            Utils::echo('* No se encuentra en un plugin');
            return;
        }

        $pluginName = Utils::findPluginName();
        if (empty($pluginName)) {
            Utils::echo('* No se pudo obtener el nombre del plugin');
            return;
        }

        $filePath = ".github/workflows/tests.yml";
        if (file_exists($filePath)) {
            Utils::echo('* ' . $filePath . " YA EXISTE\n");
            return;
        }

        if (false === Utils::createFolder(dirname($filePath))) {
            Utils::echo('* No se pudo crear la carpeta ' . dirname($filePath));
            return;
        }

        $template = file_get_contents(__DIR__ . '/../samples/github-action-test.yml.sample');
        $content = str_replace('$$NOMBRE-DEL-PLUGIN$$', $pluginName, $template);
        if (file_put_contents($filePath, $content)) {
            Utils::echo('* ' . $filePath . self::OK);
        }
    }

    /**
     * Crea .gitignore a partir de la plantilla si no existe.
     */
    public static function createGitIgnore(): void
    {
        $fileName = '.gitignore';
        if (file_exists($fileName)) {
            Utils::echo('* ' . $fileName . " YA EXISTE\n");
            return;
        }

        $template = file_get_contents(__DIR__ . "/../samples/gitignore.sample");
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . self::OK);
    }

    /**
     * @param string $name Nombre del plugin
     */
    public static function createIni(string $name): void
    {
        $fileName = "facturascripts.ini";
        if (file_exists($fileName)) {
            Utils::echo('* ' . $fileName . " YA EXISTE\n");
            return;
        }

        $sample = file_get_contents(__DIR__ . "/../samples/facturascripts.ini.sample");
        $template = str_replace('[[NAME]]', $name, $sample);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . self::OK);
    }

    /**
     * @param string $fileName
     * @param string $tableName
     * @param Column[] $fields
     * @param string $name
     * @param string $namespace
     * @return void
     */
    public static function createModelByFields(string $fileName, string $tableName, array $fields, string $name, string $namespace): void
    {
        $properties = '';
        $primaryColumn = '';
        $clear = '';
        $test = '';
        $save_update = '';

        foreach ($fields as $field) {
            $properties .= $field->getModelProperty();
            $clear .= $field->getModelClear();
            $test .= $field->getModelTest();
            $save_update .= $field->getModelSaveUpdate();

            if ($field->primary) {
                $primaryColumn = $field->nombre;
            }
        }

        $sample = '<?php' . "\n\n"
            . 'namespace FacturaScripts\\' . $namespace . '\Model;' . "\n\n"
            . "use FacturaScripts\Core\Template\ModelClass;\n"
            . "use FacturaScripts\Core\Template\ModelTrait;\n"
            . "use FacturaScripts\Core\Tools;\n"
            . "use FacturaScripts\Core\Session;\n\n"
            . 'class ' . $name . " extends ModelClass\n"
            . "{\n"
            . '    use ModelTrait;' . "\n\n"
            . $properties
            . "    public function clear(): void \n"
            . "    {\n"
            . "        parent::clear();\n"
            . $clear
            . "    }\n\n"
            . "    public static function primaryColumn(): string\n"
            . "    {\n"
            . "        return '" . $primaryColumn . "';\n"
            . '    }' . "\n\n"
            . "    public static function tableName(): string\n"
            . "    {\n"
            . "        return '" . $tableName . "';\n"
            . '    }' . "\n\n"
            . "    public function test(): bool\n"
            . "    {\n"
            . $test . "\n"
            . "        return parent::test();\n"
            . "    }\n";

        if ($save_update) {
            $sample .= "\n"
                . '    protected function saveUpdate(): bool' . "\n"
                . "    {\n"
                . $save_update . "\n"
                . '        return parent::saveUpdate();' . "\n"
                . "    }\n";
        }

        $sample .= "}\n";

        file_put_contents($fileName, $sample);
    }

    /**
     * @param string $tableFilename
     * @param string $tableName
     * @param Column[] $fields
     * @return void
     */
    public static function createTableXmlByFields(string $tableFilename, string $tableName, array $fields): void
    {
        $columns = '';
        $constraints = '';
        foreach ($fields as $field) {
            $columns .= $field->getTableXmlColumn();
            $constraints .= $field->getTableXmlConstraint($tableName);
        }

        $sample = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . "<table>\n" . $columns . $constraints . "</table>";

        file_put_contents($tableFilename, $sample);
    }

    /**
     * @param string $xmlFilename
     * @param Column[] $fields
     * @param string $type
     * @param bool $extension
     * @return void
     */
    public static function createXMLViewByFields(string $xmlFilename, array $fields, string $type, bool $extension = false): void
    {
        if (empty($fields)) {
            $fields = Column::askMulti($extension);
        }

        // Creamos el xml con los campos introducidos
        $columns = '';
        $last_columns = '';
        $last_fields = ['creation_date', 'last_update', 'nick', 'last_nick'];
        $order = 100;
        $tabs = $type === 'list' ? 8 : 12;

        foreach ($fields as $field) {
            if (in_array($field->nombre, $last_fields)) {
                continue;
            }

            $columns .= $field->getXMLViewColumn($tabs, $order);
            $order += 10;
        }
        // las columnas de creation_date, last_update, nick y last_nick se añaden al final
        foreach ($fields as $field) {
            if (!in_array($field->nombre, $last_fields)) {
                continue;
            }

            $last_columns .= $field->getXMLViewColumn($tabs, $order);
            $order += 10;
        }

        $sample = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . "<view>\n"
            . "    <columns>\n";

        switch ($type) {
            case 'list': // Es un ListController
                $sample .= $columns . $last_columns;
                break;

            case 'edit': // Es un EditController
                $group_name = $extension ? 'data_extension' : 'data';
                $sample .= '        <group name="' . $group_name . '" numcolumns="12">' . "\n"
                    . $columns
                    . "        </group>\n";
                if ($last_columns) {
                    $sample .= '        <group name="logs" numcolumns="12">' . "\n"
                        . $last_columns
                        . "        </group>\n";
                }
                break;

            default: // No es ninguna de las opciones de antes
                return;
        }

        $sample .= "    </columns>\n"
            . "</view>";

        file_put_contents($xmlFilename, $sample);
    }

    /**
     * Devuelve la primera frase de AGENTS.md para el plugin de la carpeta actual o para el core.
     */
    public static function getDocsIntro(): string
    {
        if (Utils::isCoreFolder()) {
            return 'Core de **FacturaScripts**: ERP y programa de facturación de código abierto, ampliable mediante plugins.';
        }

        $ini = parse_ini_file('facturascripts.ini');
        $name = $ini['name'] ?? '';
        $description = trim($ini['description'] ?? '');
        if (empty($description) || $description === $name) {
            return 'Plugin **' . $name . '** para FacturaScripts.';
        }

        return 'Plugin **' . $name . '** para FacturaScripts: ' . rtrim($description, '.') . '.';
    }
}
