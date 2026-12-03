<?php
/**
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */

namespace fsmaker;

/**
 * Actualiza el código de un plugin a la última versión de FacturaScripts: migra PHP, Twig, XML, JS y el
 * facturascripts.ini a las APIs y clases actuales (Tools, Where, Font Awesome 6, Bootstrap 5...).
 * Los cambios que no se pueden hacer de forma segura se acumulan como avisos y se muestran con flushWarnings().
 */
final class FileUpdater
{
    /**
     * Sufijo del mensaje que se muestra cuando un archivo se ha actualizado correctamente.
     */
    const OK = " -> OK.\n";

    /**
     * Avisos que requieren revisión manual, pendientes de mostrarse con flushWarnings().
     * @var string[]
     */
    private static array $warnings = [];

    /**
     * Muestra los avisos acumulados durante la actualización y los vacía.
     */
    public static function flushWarnings(): void
    {
        if (empty(self::$warnings)) {
            return;
        }

        Utils::echo("\n⚠️  AVISOS IMPORTANTES — requieren revisión manual:\n");
        Utils::echo(str_repeat('-', 60) . "\n");
        foreach (self::$warnings as $warning) {
            Utils::echo($warning);
        }
        Utils::echo(str_repeat('-', 60) . "\n");

        self::$warnings = [];
    }

    /**
     * Equivalencia entre el operador de DataBaseWhere y el método factory de Where, según la operación
     * ('and' u 'or'): operador => ['and' => método, 'or' => método].
     */
    private const WHERE_FACTORY_MAP = [
        '='        => ['and' => 'eq',        'or' => 'orEq'],
        '!='       => ['and' => 'notEq',     'or' => 'orNotEq'],
        '>'        => ['and' => 'gt',        'or' => 'orGt'],
        '>='       => ['and' => 'gte',       'or' => 'orGte'],
        '<'        => ['and' => 'lt',        'or' => 'orLt'],
        '<='       => ['and' => 'lte',       'or' => 'orLte'],
        'LIKE'     => ['and' => 'like',      'or' => 'orLike'],
        'NOT LIKE' => ['and' => 'notLike',   'or' => 'orNotLike'],
        'XLIKE'    => ['and' => 'xlike',     'or' => 'orXlike'],
        'IN'       => ['and' => 'in',        'or' => 'orIn'],
        'NOT IN'   => ['and' => 'notIn',     'or' => 'orNotIn'],
        'REGEXP'   => ['and' => 'regexp',    'or' => 'orRegexp'],
        'IS'       => ['and' => 'isNull',    'or' => 'orIsNull'],
        'IS NOT'   => ['and' => 'isNotNull', 'or' => 'orIsNotNull'],
    ];

    /**
     * Migra las clases de Bootstrap 4 a Bootstrap 5 (ml- a ms-, no-gutters a g-0, btn-block a w-100...)
     * en los archivos PHP, Twig y JS del plugin, salvo en las carpetas Table y Extension/Table.
     * Solo funciona en la carpeta raíz de un plugin.
     */
    public static function upgradeBootstrap5(): void
    {
        if (false === Utils::isPluginFolder()) {
            Utils::echo("* Esta no es la carpeta raíz del plugin.\n");
            return;
        }

        // Expresiones regulares y sus reemplazos
        $patterns = [
            '/([mp])l(-[0-5])/' => '$1s$2',
            '/([mp])r(-[0-5])/' => '$1e$2',
            '/no-gutters/' => 'g-0',
            '/"close"/' => '"btn-close"',
            '/btn-block/' => 'w-100',
            '/left(-[0-9]*)/' => 'start$1',
            '/right(-[0-9]*)/' => 'end$1',
            '/(float|border|rounded|text)-left/' => '$1-start',
            '/(float|border|rounded|text)-right/' => '$1-end',
            '/font-weight(-[a-zA-Z]*)/' => 'fw$1',
            '/font-style(-[a-zA-Z]*)/' => 'fst$1',
            '/form-row/' => 'row',
            '/data-toggle/' => 'data-bs-toggle',
            '/data-target/' => 'data-bs-target',
            '/data-dismiss/' => 'data-bs-dismiss',
            '/data-parent/' => 'data-bs-parent',
            '/data-slide/' => 'data-bs-slide',
            '/data-slide-to/' => 'data-bs-slide-to',
            '/data-ride/' => 'data-bs-ride',
            '/badge(-[a-zA-Z]*)/' => 'bg$1',
            '/form-group/' => 'mb-3',
            '/<span class="input-group-append">\s*(.*?)\s*<\/span>/ms' => '$1',
            '/<div class="input-group-append">\s*(.*?)\s*<\/div>/ms' => '$1',
            '/<span class="input-group-prepend">\s*(.*?)\s*<\/span>/ms' => '$1',
            '/<div class="input-group-prepend">\s*(.*?)\s*<\/div>/ms' => '$1',
            '/\)\.modal\(\)/' => ').modal(\\\'show\\\')',
            '/(<select\b[^>]*\b)(form-control\s)([^>]*>)/' => '$1form-select $3',
            '/(<select\b[^>]*\b)(\bform-control\b)([^>]*>)/' => '$1form-select$3',
            '/\s*<span\s+aria-hidden="true">\&times;<\/span>\s*/' => '',
            '/class="alert/' => 'class="alert alert-dismissible',
            '/(text-.*-)(left)/' => '$1start',
            '/(text-.*-)(right)/' => '$1end',
        ];

        $phpFiles = self::getFilesByExtension('.', 'php');
        $twigFiles = self::getFilesByExtension('.', 'twig');
        $jsFiles = self::getFilesByExtension('.', 'js');

        // filtramos archivos que no queremos procesar
        $phpFiles = self::filterTableFiles($phpFiles);
        $twigFiles = self::filterTableFiles($twigFiles);
        $jsFiles = self::filterTableFiles($jsFiles);

        // actualizamos los archivos php
        foreach ($phpFiles as $phpFile) {
            // leemos el contenido del archivo
            $fileStr = file_get_contents($phpFile);

            // Reemplazar los patrones encontrados
            $updatedContent = preg_replace(array_keys($patterns), array_values($patterns), $fileStr);

            // guardamos el archivo
            if (file_put_contents($phpFile, $updatedContent)) {
                Utils::echo('* ' . $phpFile . self::OK);
                continue;
            }

            Utils::echo("* Error al guardar el archivo " . $phpFile . "\n");
        }

        // actualizamos los archivos twig
        foreach ($twigFiles as $twigFile) {
            // leemos el contenido del archivo
            $fileStr = file_get_contents($twigFile);

            // Reemplazar los patrones encontrados
            $updatedContent = preg_replace(array_keys($patterns), array_values($patterns), $fileStr);

            // guardamos el archivo
            if (file_put_contents($twigFile, $updatedContent)) {
                Utils::echo('* ' . $twigFile . self::OK);
                continue;
            }

            Utils::echo("* Error al guardar el archivo " . $twigFile . "\n");
        }

        // actualizamos los archivos js
        foreach ($jsFiles as $jsFile) {
            // leemos el contenido del archivo
            $fileStr = file_get_contents($jsFile);

            // Reemplazar los patrones encontrados
            $updatedContent = preg_replace(array_keys($patterns), array_values($patterns), $fileStr);

            // guardamos el archivo
            if (file_put_contents($jsFile, $updatedContent)) {
                Utils::echo('* ' . $jsFile . self::OK);
                continue;
            }

            Utils::echo("* Error al guardar el archivo " . $jsFile . "\n");
        }
    }
    
    /**
     * Migra los archivos PHP del plugin a las APIs actuales: ToolBox y AppSettings a Tools, DataBaseWhere a Where,
     * iconos Font Awesome, clases movidas de Core\Base, tipos de retorno de clear(), onChange(), init(), update()
     * y uninstall() en Init.php, etc. Los casos que no se pueden convertir solos se añaden a los avisos.
     */
    public static function upgradePhpFiles(): void
    {
        // obtenemos la lista de archivos
        $pathFiles = self::getFilesByExtension('.', 'php');

        // si está vacía, salimos
        if (empty($pathFiles)) {
            Utils::echo("* No se han encontrado archivos php.\n");
            return;
        }

        // recorremos la lista de archivos
        foreach ($pathFiles as $pathFile) {
            // leemos el contenido del archivo
            $fileStr = file_get_contents($pathFile);

            // buscamos si existe las siguientes coincidencias
            // si no existen, pasamos al siguiente archivo
            if (
                strpos($fileStr, 'ToolBox::') === false &&
                strpos($fileStr, 'toolBox()') === false &&
                strpos($fileStr, 'toolbox()') === false &&
                strpos($fileStr, 'AppSettings()') === false &&
                strpos($fileStr, 'fas ') === false &&
                strpos($fileStr, 'far ') === false &&
                strpos($fileStr, 'fal ') === false &&
                strpos($fileStr, 'fat ') === false &&
                strpos($fileStr, 'fad ') === false &&
                strpos($fileStr, 'HttpFoundation') === false &&
                strpos($fileStr, 'FacturaScripts\Core\Base') === false &&
                strpos($fileStr, 'FacturaScripts\Core\Model\Base') === false &&
                strpos($fileStr, 'function clear()') === false &&
                strpos($fileStr, 'DataBaseWhere') === false &&
                strpos($fileStr, '->addButton(') === false &&
                strpos($fileStr, 'Core\Model\Base\JoinModel') === false
            ) {
                continue;
            }

            // reemplazamos log
            $searchLog = [
                'ToolBox::log(', 'ToolBox::i18nLog(',
                '$this->toolBox()->log(', '$this->toolbox()->log(', '$this->toolBox()::log(', '$this->toolbox()::log(',
                'self::toolBox()->log(', 'self::toolbox()->log(', 'self::toolBox()::log(', 'self::toolbox()::log(',
                'static::toolBox()->log(', 'static::toolbox()->log(', 'static::toolBox()::log(', 'static::toolbox()::log(',
                '$this->toolBox()->i18nLog(', '$this->toolbox()->i18nLog(', '$this->toolBox()::i18nLog(', '$this->toolbox()::i18nLog(',
                'self::toolBox()->i18nLog(', 'self::toolbox()->i18nLog(', 'self::toolBox()::i18nLog(', 'self::toolbox()::i18nLog(',
                'static::toolBox()->i18nLog(', 'static::toolbox()->i18nLog(', 'static::toolBox()::i18nLog(', 'static::toolbox()::i18nLog(',
            ];
            $fileStr = str_replace($searchLog, 'Tools::log(', $fileStr);

            // reemplazamos lang
            $searchLang = [
                'ToolBox::i18n(',
                '$this->toolBox()->i18n(', '$this->toolbox()->i18n(',
                'self::toolBox()::i18n(', 'self::toolbox()::i18n(',
                'self::toolBox()->i18n(', 'self::toolbox()->i18n(',
                'static::toolBox()::i18n(', 'static::toolbox()::i18n(',
                'static::toolBox()->i18n(', 'static::toolbox()->i18n(',
            ];
            $fileStr = str_replace($searchLang, 'Tools::lang(', $fileStr);

            // reemplazamos noHtml
            $searchNoHtml = ['ToolBox::utils()->noHtml(', 'self::toolBox()->utils()->noHtml(', '$this->toolBox()->utils()->noHtml('];
            $fileStr = str_replace($searchNoHtml, 'Tools::noHtml(', $fileStr);

            // reemplazamos settings
            $searchSettings = [
                'ToolBox::appSettings()::get(', 'ToolBox::appSettings()->get(', '$this->toolBox()->appSettings()->get(',
                'self::toolBox()->appSettings()->get(', 'self::toolBox()::appSettings()->get(', 'self::toolBox()::appSettings()::get(',
                'AppSettings()::get(', 'AppSettings()->get('
            ];
            $fileStr = str_replace($searchSettings, 'Tools::settings(', $fileStr);

            // reemplazamos date
            $searchDate = ['date(ModelCore::DATE_STYLE)', 'date(self::DATE_STYLE)'];
            $fileStr = str_replace($searchDate, 'Tools::date()', $fileStr);

            // reemplazamos dateTime
            $searchDateTime = ['date(ModelCore::DATETIME_STYLE)', 'date(self::DATETIME_STYLE)'];
            $fileStr = str_replace($searchDateTime, 'Tools::dateTime()', $fileStr);

            // reemplazamos hour
            $searchHour = ['date(ModelCore::HOUR_STYLE)', 'date(self::HOUR_STYLE)'];
            $fileStr = str_replace($searchHour, 'Tools::hour()', $fileStr);

            // reemplazamos iconos
            $oldIcons = ['fas ', 'far ', 'fal ', 'fat ', 'fad '];
            $newIcons = ['fa-solid ', 'fa-regular ', 'fa-light ', 'fa-thin ', 'fa-duotone '];
            $fileStr = str_replace($oldIcons, $newIcons, $fileStr);

            // reemplazamos Core/Base
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\AccountingFooterHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\AccountingFooterHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\AccountingHeaderHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\AccountingHeaderHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\AccountingLineHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\AccountingLineHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\AccountingModalHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\AccountingModalHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\CommonLineHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\CommonLineHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\CommonSalesPurchases;', 'use FacturaScripts\Core\Lib\AjaxForms\CommonSalesPurchases;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\PurchasesFooterHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\PurchasesFooterHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\PurchasesHeaderHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\PurchasesHeaderHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\PurchasesLineHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\PurchasesLineHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\PurchasesModalHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\PurchasesModalHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\SalesFooterHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\SalesFooterHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\SalesHeaderHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\SalesHeaderHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\SalesLineHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\SalesLineHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\AjaxForms\SalesModalHTML;', 'use FacturaScripts\Core\Lib\AjaxForms\SalesModalHTML;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\Calculator;', 'use FacturaScripts\Core\Lib\Calculator;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\CronClass;', 'use FacturaScripts\Core\Template\CronClass;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\InitClass;', 'use FacturaScripts\Core\Template\InitClass;', $fileStr);

            // reemplazamos modelos
            $fileStr = str_replace('use FacturaScripts\Core\Model\Base\JoinModel;', 'use FacturaScripts\Core\Template\JoinModel;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Model\Base\ModelClass;', 'use FacturaScripts\Core\Template\ModelClass;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Model\Base\ModelTrait;', 'use FacturaScripts\Core\Template\ModelTrait;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Model\Base\ModelOnChange;', 'use FacturaScripts\Core\Template\ModelClass;', $fileStr);

            // manejamos el caso especial de "use FacturaScripts\Core\Model\Base;"
            if (strpos($fileStr, 'use FacturaScripts\Core\Model\Base;') !== false) {
                // reemplazamos el use general por los uses específicos
                $fileStr = str_replace('use FacturaScripts\Core\Model\Base;', "use FacturaScripts\Core\Template\ModelClass;\nuse FacturaScripts\Core\Template\ModelTrait;", $fileStr);

                // reemplazamos las referencias Base\ModelClass, Base\ModelTrait y Base\ModelOnChange
                $fileStr = str_replace('Base\ModelClass', 'ModelClass', $fileStr);
                $fileStr = str_replace('Base\ModelTrait', 'ModelTrait', $fileStr);
                $fileStr = str_replace('Base\ModelOnChange', 'ModelClass', $fileStr);
            }

            // reemplazamos contratos
            $fileStr = str_replace('use FacturaScripts\Core\Base\Contract\CalculatorModInterface;', 'use FacturaScripts\Core\Contract\CalculatorModInterface;', $fileStr);

            // migramos CalculatorModInterface (deprecado) a CalculatorModClass
            if (strpos($fileStr, 'use FacturaScripts\Core\Contract\CalculatorModInterface;') !== false) {
                $fileStr = str_replace(
                    'use FacturaScripts\Core\Contract\CalculatorModInterface;',
                    'use FacturaScripts\Core\Template\CalculatorModClass;',
                    $fileStr
                );
                $fileStr = str_replace('implements CalculatorModInterface', 'extends CalculatorModClass', $fileStr);

                // normalizamos firmas de los métodos del Calculator (quitar & en $doc/$line, bool -> string)
                $calcSignaturePatterns = [
                    '/(public\s+function\s+apply\s*\(\s*BusinessDocument\s*)&(\s*\$doc\b[^)]*\))\s*:\s*bool/' => '$1$2: string',
                    '/(public\s+function\s+calculate\s*\(\s*BusinessDocument\s*)&(\s*\$doc\b[^)]*\))\s*:\s*bool/' => '$1$2: string',
                    '/(public\s+function\s+calculateLine\s*\([^)]*BusinessDocumentLine\s*)&(\s*\$line\s*\))\s*:\s*bool/' => '$1$2: string',
                    '/(public\s+function\s+clear\s*\(\s*BusinessDocument\s*)&(\s*\$doc\b[^)]*\))\s*:\s*bool/' => '$1$2: string',
                    '/(public\s+function\s+getSubtotals\s*\([^)]*\))\s*:\s*bool/' => '$1: string',
                ];
                foreach ($calcSignaturePatterns as $pattern => $replacement) {
                    $fileStr = preg_replace($pattern, $replacement, $fileStr);
                }

                // añadimos TODO encima de return true/false para que el dev complete la migración
                if (strpos($fileStr, '// TODO: reemplazar por $this->done()') === false) {
                    $fileStr = preg_replace(
                        '/^(\s+)(return true;)/m',
                        '$1// TODO: reemplazar por $this->done()' . "\n" . '$1$2',
                        $fileStr
                    );
                }
                if (strpos($fileStr, '// TODO: reemplazar por $this->stopAll()') === false) {
                    $fileStr = preg_replace(
                        '/^(\s+)(return false;)/m',
                        '$1// TODO: reemplazar por $this->stopAll() o $this->stopMods()' . "\n" . '$1$2',
                        $fileStr
                    );
                }

                self::$warnings[] =
                    "  * AVISO en " . $pathFile . ": \n" .
                    "    se ha migrado CalculatorModInterface -> CalculatorModClass.\n" .
                    "    Se han corregido automáticamente:\n" .
                    "      - use e implements/extends\n" .
                    "      - firmas de métodos (& en \$doc/\$line eliminado, bool -> string)\n" .
                    "    Revisa manualmente:\n" .
                    "      - Los TODO encima de cada return true/false (cambiar a \$this->done(), etc.)\n" .
                    "      - getSubtotals (reemplazado en el core por accumulateSubtotals/updateSubtotals)\n" .
                    "    Más info: https://facturascripts.com/publicaciones/como-modificar-el-calculator-desde-un-plugin\n";
            }

            $fileStr = str_replace('use FacturaScripts\Core\Base\Contract\PurchasesLineModInterface;', 'use FacturaScripts\Core\Contract\PurchasesLineModInterface;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\Contract\PurchasesModInterface;', 'use FacturaScripts\Core\Contract\PurchasesModInterface;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\Contract\SalesLineModInterface;', 'use FacturaScripts\Core\Contract\SalesLineModInterface;', $fileStr);
            $fileStr = str_replace('use FacturaScripts\Core\Base\Contract\SalesModInterface;', 'use FacturaScripts\Core\Contract\SalesModInterface;', $fileStr);

            // normalizamos firmas de mods para ventas y compras
            $signaturePatterns = [
                '/(public\s+(?:static\s+)?function\s+apply\s*\(\s*SalesDocument\s*&?\s*\$model\s*,\s*array\s*&?\s*\$formData(?:\s*=\s*[^,\)]*)?)\s*,\s*User\s*\$user(?:\s*=\s*[^,\)]*)?\s*\)(\s*:\s*void)?/i' => '$1): void',
                '/(public\s+(?:static\s+)?function\s+applyBefore\s*\(\s*SalesDocument\s*&?\s*\$model\s*,\s*array\s*&?\s*\$formData(?:\s*=\s*[^,\)]*)?)\s*,\s*User\s*\$user(?:\s*=\s*[^,\)]*)?\s*\)(\s*:\s*void)?/i' => '$1): void',
                '/(public\s+(?:static\s+)?function\s+apply\s*\(\s*PurchaseDocument\s*&?\s*\$model\s*,\s*array\s*&?\s*\$formData(?:\s*=\s*[^,\)]*)?)\s*,\s*User\s*\$user(?:\s*=\s*[^,\)]*)?\s*\)(\s*:\s*void)?/i' => '$1): void',
                '/(public\s+(?:static\s+)?function\s+applyBefore\s*\(\s*PurchaseDocument\s*&?\s*\$model\s*,\s*array\s*&?\s*\$formData(?:\s*=\s*[^,\)]*)?)\s*,\s*User\s*\$user(?:\s*=\s*[^,\)]*)?\s*\)(\s*:\s*void)?/i' => '$1): void',
            ];

            foreach ($signaturePatterns as $pattern => $replacement) {
                $fileStr = preg_replace($pattern, $replacement, $fileStr);
            }

            // eliminamos referencias de phpdoc al parámetro User
            $fileStr = preg_replace('/^\s*\*\s*@param\s+User\s+\$user[^\n\r]*\R/m', '', $fileStr);

            // reemplazamos HttpFoundation
            $fileStr = str_replace('use Symfony\Component\HttpFoundation\Cookie;', '', $fileStr);
            $fileStr = str_replace('use Symfony\Component\HttpFoundation\File\UploadedFile;', 'use FacturaScripts\Core\UploadedFile;', $fileStr);
            $fileStr = str_replace('use Symfony\Component\HttpFoundation\Request;', 'use FacturaScripts\Core\Request;', $fileStr);
            $fileStr = str_replace('use Symfony\Component\HttpFoundation\Response;', 'use FacturaScripts\Core\Response;', $fileStr);

            if (strpos($fileStr, 'HttpFoundation\RedirectResponse') !== false && strpos($fileStr, 'use FacturaScripts\Core\Response;') !== false) {
                $fileStr = str_replace('use Symfony\Component\HttpFoundation\RedirectResponse;', '', $fileStr);
            } else {
                $fileStr = str_replace('use Symfony\Component\HttpFoundation\RedirectResponse;', 'use FacturaScripts\Core\Response;', $fileStr);
            }

            // reemplazamos Clear
            $namePlugin = Utils::findPluginName();
            if (strpos($pathFile, "$namePlugin/Model/") !== false) {
                // Solo añadir ": void" si no existe ya
                if (strpos($fileStr, 'function clear(): void') === false) {
                    $fileStr = str_replace('function clear()', 'function clear(): void', $fileStr);
                }

                // reemplazamos self::$dataBase y static::$dataBase con static::db()
                $fileStr = str_replace(['self::$dataBase', 'static::$dataBase'], 'static::db()', $fileStr);
            }

            // reemplazamos loadFromCode('', $where) por loadWhere($where)
            $fileStr = self::replaceMethodCall($fileStr, '->loadFromCode(', function (array $args) {
                if (count($args) >= 2 && in_array(trim($args[0]), ["''", '""'], true)) {
                    return '->loadWhere(' . implode(', ', array_slice($args, 1)) . ')';
                }
                return '->loadFromCode(' . implode(', ', $args) . ')';
            });

            // reemplazamos loadFromCode($code) por load($code)
            $fileStr = str_replace('->loadFromCode($', '->load($', $fileStr);

            // reemplazamos $this->request->request->get('code', []) por $this->request->request->getArray('codes')
            $fileStr = str_replace('$this->request->request->get(\'code\', [])', '$this->request->request->getArray(\'codes\')', $fileStr);
            $fileStr = str_replace('$this->request->request->get("code", [])', '$this->request->request->getArray("codes")', $fileStr);

            // reemplazamos ->primaryColumnValue() por ->id()
            $fileStr = str_replace('->primaryColumnValue()', '->id()', $fileStr);

            // reemplazamos DataBaseWhere por Where
            if (strpos($fileStr, 'DataBaseWhere') !== false) {
                $fileStr = str_replace('use FacturaScripts\Core\Base\DataBase\DataBaseWhere;', 'use FacturaScripts\Core\Where;', $fileStr);
                $fileStr = str_replace('DataBaseWhere::getSQLWhere(', 'Where::multiSqlLegacy(', $fileStr);
                $fileStr = self::convertDataBaseWhereCalls($fileStr);

                // inyectamos el use de Where si no está presente tras el reemplazo
                $whereUsed = strpos($fileStr, 'Where::') !== false;
                $whereImported = strpos($fileStr, 'use FacturaScripts\Core\Where;') !== false;
                if ($whereUsed && !$whereImported) {
                    $uses = [];
                    $matches = [];
                    preg_match_all('/use FacturaScripts\\\\Core\\\\[a-zA-Z0-9_\\\\]*;/', $fileStr, $matches);
                    foreach ($matches[0] as $match) {
                        $uses[] = $match;
                    }
                    $uses[] = 'use FacturaScripts\Core\Where;';
                    sort($uses);
                    $pos = array_search('use FacturaScripts\Core\Where;', $uses);
                    $namespace = '';
                    preg_match('/namespace FacturaScripts\\\\[a-zA-Z0-9_\\\\]*;/', $fileStr, $matches);
                    if (isset($matches[0])) {
                        $namespace = $matches[0];
                    }
                    if ($pos === 0) {
                        $fileStr = str_replace($namespace, $namespace . "\n\nuse FacturaScripts\Core\Where;", $fileStr);
                    } else {
                        $fileStr = str_replace($uses[$pos - 1], $uses[$pos - 1] . "\nuse FacturaScripts\Core\Where;", $fileStr);
                    }
                }
            }

            // reemplazamos $this->addButton($viewName, $array) por $this->tab($viewName)->addButton($array)
            $fileStr = preg_replace(
                '/\$this->addButton\(\s*((?:\'[^\']*\'|"[^"]*"|\$\w+))\s*,\s*/',
                '$this->tab($1)->addButton(',
                $fileStr
            );

            // reemplazamos $this->previousData['xxx'] por $this->getOriginal('xxx')
            $fileStr = preg_replace('/\$this->previousData\[([^\]]+)\]/', '$this->getOriginal($1)', $fileStr);

            // reemplazamos llamadas al método all() con 3 parámetros añadiendo el 4º parámetro (50)
            foreach (['->all(', '::all('] as $allNeedle) {
                $fileStr = self::replaceMethodCall($fileStr, $allNeedle, function (array $args) use ($allNeedle) {
                    $suffix = count($args) === 3 ? ', 50' : '';
                    return substr($allNeedle, 0, 2) . 'all(' . implode(', ', $args) . $suffix . ')';
                });
            }

            // reemplazamos protected function onChange($field) por protected function onChange(string $field): bool
            $fileStr = str_replace('protected function onChange($field)', 'protected function onChange(string $field): bool', $fileStr);

            // migramos addButton($viewName, [...]) a tab($viewName)->addButton([...])
            $fileStr = preg_replace(
                '/\$this->addButton\(\s*([^,]+)\s*,\s*(\[[\s\S]*?\])\s*\);/m',
                '$this->tab($1)->addButton($2);',
                $fileStr
            );

            // manejamos el archivo Init.php específicamente
            if (basename($pathFile) === 'Init.php') {
                // añadimos tipo de retorno void a init() y update() si no existe
                if (strpos($fileStr, 'public function init(): void') === false) {
                    $fileStr = str_replace('public function init()', 'public function init(): void', $fileStr);
                }
                if (strpos($fileStr, 'public function update(): void') === false) {
                    $fileStr = str_replace('public function update()', 'public function update(): void', $fileStr);
                }

                // verificamos si existe el método uninstall, si no lo añadimos
                if (strpos($fileStr, 'function uninstall()') === false && strpos($fileStr, 'function uninstall(): void') === false) {
                    // buscamos el final de la clase para añadir el método
                    $lastBrace = strrpos($fileStr, '}');
                    if ($lastBrace !== false) {
                        $uninstallMethod = "\n\n    public function uninstall(): void\n    {\n        // código de desinstalación aquí\n    }\n";
                        $fileStr = substr_replace($fileStr, $uninstallMethod, $lastBrace, 0);
                    }
                } else {
                    // si existe, asegurar que tenga el tipo de retorno void
                    $fileStr = str_replace('public function uninstall()', 'public function uninstall(): void', $fileStr);
                }
            }

            // buscamos si se está usando la clase Tools y si la usa, añadimos el use de Tools
            $classToolIsUsed = str_contains($fileStr, 'Tools::');
            $useToolIsPresent = str_contains($fileStr, 'use FacturaScripts\Core\Tools;');
            if ($classToolIsUsed && !$useToolIsPresent) {

                // pueden existir varios use, obtenemos todos los use del core
                $uses = [];
                $matches = [];
                preg_match_all('/use FacturaScripts\\\\Core\\\\[a-zA-Z0-9_\\\\]*;/', $fileStr, $matches);
                foreach ($matches[0] as $match) {
                    $uses[] = $match;
                }

                // añadimos el use de Tools
                $uses[] = 'use FacturaScripts\Core\Tools;';

                // ordenamos los use
                sort($uses);

                // obtenemos la posición del array donde está él use de Tools
                $pos = array_search('use FacturaScripts\Core\Tools;', $uses);

                // obtenemos el namespace del archivo
                $namespace = '';
                preg_match('/namespace FacturaScripts\\\\[a-zA-Z0-9_\\\\]*;/', $fileStr, $matches);
                if (isset($matches[0])) {
                    $namespace = $matches[0];
                }

                // si la posición del use de Tools es 0, añadimos él use después del namespace
                if ($pos === 0) {
                    $fileStr = str_replace($namespace, $namespace . "\n\n" . $uses[$pos], $fileStr);
                } else {
                    // si la posición es mayor que 0, añadimos él use antes de la posición obtenida
                    $fileStr = str_replace($uses[$pos - 1], $uses[$pos - 1] . "\n" . $uses[$pos], $fileStr);
                }
            }

            // guardamos el archivo
            if (file_put_contents($pathFile, $fileStr)) {
                Utils::echo('* ' . $pathFile . self::OK);
                continue;
            }

            Utils::echo("* Error al guardar el archivo " . $pathFile . "\n");
        }
    }

    /**
     * Migra las plantillas Twig del plugin: i18n.trans() a trans(), appSettings.get() a settings() y los
     * iconos de Font Awesome a su nombre nuevo.
     */
    public static function upgradeTwigFiles(): void
    {
        // obtenemos la lista de archivos
        $pathFiles = self::getFilesByExtension('.', 'twig');

        // si está vacía, salimos
        if (empty($pathFiles)) {
            Utils::echo("* No se han encontrado archivos html.twig.\n");
            return;
        }

        // recorremos la lista de archivos
        foreach ($pathFiles as $pathFile) {
            // leemos el contenido del archivo
            $fileStr = file_get_contents($pathFile);

            // reemplazamos lang
            $fileStr = str_replace('i18n.trans(', 'trans(', $fileStr);

            // reemplazamos settings
            $fileStr = str_replace('appSettings.get(', 'settings(', $fileStr);

            // reemplazamos iconos
            $oldIcons = ['fas ', 'far ', 'fal ', 'fat ', 'fad '];
            $newIcons = ['fa-solid ', 'fa-regular ', 'fa-light ', 'fa-thin ', 'fa-duotone '];
            $fileStr = str_replace($oldIcons, $newIcons, $fileStr);

            // guardamos el archivo
            if (file_put_contents($pathFile, $fileStr)) {
                Utils::echo('* ' . $pathFile . self::OK);
                continue;
            }

            Utils::echo("* Error al guardar el archivo " . $pathFile . "\n");
        }
    }

    /**
     * Migra los XML del plugin (menos los de tablas): actualiza los iconos de Font Awesome a su nombre nuevo.
     */
    public static function upgradeXmlFiles(): void
    {
        // obtenemos la lista de archivos
        $pathFiles = self::getFilesByExtension('.', 'xml');

        // si está vacía, salimos
        if (empty($pathFiles)) {
            Utils::echo("* No se han encontrado archivos xml.\n");
            return;
        }

        // recorremos la lista de archivos
        foreach ($pathFiles as $pathFile) {
            // si la url tiene el texto /table/ lo ignoramos
            if (strpos($pathFile, '/table/') !== false) {
                continue;
            }

            // leemos el contenido del archivo
            $fileStr = file_get_contents($pathFile);

            // reemplazamos iconos
            $oldIcons = ['fas ', 'far ', 'fal ', 'fat ', 'fad '];
            $newIcons = ['fa-solid ', 'fa-regular ', 'fa-light ', 'fa-thin ', 'fa-duotone '];
            $fileStr = str_replace($oldIcons, $newIcons, $fileStr);

            // guardamos el archivo
            if (file_put_contents($pathFile, $fileStr)) {
                Utils::echo('* ' . $pathFile . self::OK);
                continue;
            }

            Utils::echo("* Error al guardar el archivo " . $pathFile . "\n");
        }
    }

        /**
         * Sube min_version de facturascripts.ini a 2025 (la reemplaza, o la añade tras version) salvo que ya sea 2025 o superior.
         */
        public static function upgradeIniFile(): void
    {
        $iniFile = 'facturascripts.ini';

        // verificamos que el archivo existe
        if (false === file_exists($iniFile)) {
            Utils::echo("* No se encontró el archivo facturascripts.ini.\n");
            return;
        }

        // leemos el contenido del archivo
        $fileContent = file_get_contents($iniFile);

        // parseamos el archivo ini para obtener los valores actuales
        $iniArray = parse_ini_file($iniFile);

        // verificamos si ya tiene min_version definido
        if (isset($iniArray['min_version'])) {
            $currentMinVersion = (float)$iniArray['min_version'];

            // si ya es 2025 o superior, no hacemos nada
            if ($currentMinVersion >= 2025) {
                Utils::echo("* facturascripts.ini ya tiene min_version = " . $currentMinVersion . " (no requiere actualización).\n");
                return;
            }
        }

        // actualizamos min_version a 2025
        $pattern = '/^(\s*min_version\s*=\s*)[\d\.]+(.*)$/m';
        if (preg_match($pattern, $fileContent)) {
            // si existe min_version, lo reemplazamos
            $newContent = preg_replace($pattern, '${1}2025${2}', $fileContent);
        } else {
            // si no existe min_version, lo agregamos después de version
            $versionPattern = '/^(\s*version\s*=\s*[\d\.]+.*\n)/m';
            if (preg_match($versionPattern, $fileContent)) {
                $newContent = preg_replace($versionPattern, '${1}min_version = 2025' . "\n", $fileContent);
            } else {
                // si no hay version, agregamos al final
                $newContent = rtrim($fileContent) . "\nmin_version = 2025\n";
            }
        }

        // guardamos el archivo actualizado
        if (file_put_contents($iniFile, $newContent)) {
            Utils::echo('* ' . $iniFile . self::OK);
        } else {
            Utils::echo("* Error al actualizar el archivo " . $iniFile . "\n");
        }
    }


    /**
     * Convierte los argumentos de un DataBaseWhere en la llamada a la factory method
     * correspondiente de Where, respetando operador, operación (AND/OR) y useField.
     *
     * @param string[] $args Argumentos del constructor de DataBaseWhere ya separados
     * @param string $argsStr Argumentos originales sin separar, para conservar el constructor genérico si el operador no tiene equivalente
     * @return string Código PHP de la llamada a Where
     */
    private static function buildWhereFactoryCall(array $args, string $argsStr): string
    {
        $field     = $args[0] ?? '';
        $value     = $args[1] ?? 'null';
        $operator  = strtoupper(trim($args[2] ?? "'='", "'\" "));
        $operation = strtoupper(trim($args[3] ?? "'AND'", "'\" "));
        $useField  = isset($args[4]) && strtolower(trim($args[4])) === 'true';

        if (!isset(self::WHERE_FACTORY_MAP[$operator])) {
            // operador sin equivalente directo: conservar el constructor genérico
            return 'new Where(' . $argsStr . ')';
        }

        $variant = ($operation === 'OR') ? 'or' : 'and';
        $method  = self::WHERE_FACTORY_MAP[$operator][$variant];

        // IS NULL / IS NOT NULL encapsulan el valor null dentro del método; no lo reciben como argumento
        $call = ($operator === 'IS' || $operator === 'IS NOT')
            ? "Where::$method($field)"
            : "Where::$method($field, $value)";

        return $useField ? $call . '->useField()' : $call;
    }

    /**
     * Recorre el código fuente buscando todas las instanciaciones de DataBaseWhere
     * y las reemplaza por la factory method equivalente de Where.
     *
     * @param string $fileStr Código fuente PHP
     * @return string Código con las llamadas convertidas
     */
    private static function convertDataBaseWhereCalls(string $fileStr): string
    {
        $result = '';
        $pos = 0;
        $needle = 'new DataBaseWhere(';

        while (($start = strpos($fileStr, $needle, $pos)) !== false) {
            // acumular el texto que precede a esta instanciación
            $result .= substr($fileStr, $pos, $start - $pos);

            $openParen  = $start + strlen($needle) - 1;
            $closeParen = self::findClosingParen($fileStr, $openParen);

            $argsStr = substr($fileStr, $openParen + 1, $closeParen - $openParen - 1);
            $args    = self::parseCallArguments($argsStr);

            $result .= self::buildWhereFactoryCall($args, $argsStr);

            $pos = $closeParen + 1;
        }

        return $result . substr($fileStr, $pos);
    }

    /**
     * Reemplaza cada llamada que empieza por $needle por el resultado de $fn, al que se pasan los argumentos
     * de la llamada ya separados.
     *
     * @param string $fileStr Código fuente PHP
     * @param string $needle Texto que abre la llamada, terminado en el paréntesis de apertura (por ejemplo '->loadFromCode(')
     * @param callable $fn Recibe string[] con los argumentos y devuelve el código que sustituye a la llamada completa
     * @return string Código modificado
     */
    private static function replaceMethodCall(string $fileStr, string $needle, callable $fn): string
    {
        $result = '';
        $pos    = 0;

        while (($start = strpos($fileStr, $needle, $pos)) !== false) {
            $result    .= substr($fileStr, $pos, $start - $pos);
            $openParen  = $start + strlen($needle) - 1;
            $closeParen = self::findClosingParen($fileStr, $openParen);
            $argsStr    = substr($fileStr, $openParen + 1, $closeParen - $openParen - 1);
            $result    .= $fn(self::parseCallArguments($argsStr));
            $pos        = $closeParen + 1;
        }

        return $result . substr($fileStr, $pos);
    }

    /**
     * Localiza el paréntesis de cierre balanceado a partir de la posición del paréntesis de apertura.
     * Ignora correctamente los paréntesis que aparecen dentro de cadenas de texto.
     *
     * @param string $code Código fuente
     * @param int $openAt Posición del paréntesis (o corchete) de apertura
     * @return int Posición del cierre, o $openAt si no hay cierre balanceado
     */
    private static function findClosingParen(string $code, int $openAt): int
    {
        $depth    = 0;
        $inSingle = false;
        $inDouble = false;

        for ($i = $openAt, $len = strlen($code); $i < $len; $i++) {
            $ch = $code[$i];

            //contamos el numero de barras consecutivas
            $count = 0;
            for ($j = $i - 1; $j >= 0 && $code[$j] === '\\'; $j--) {
                $count++;
            }
            // si el número de barras es impar, el carácter actual está escapado
            $escaped = ($count % 2) === 1;

            if ($ch === "'" && !$inDouble && !$escaped) {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && !$escaped) {
                $inDouble = !$inDouble;
            } elseif (!$inSingle && !$inDouble) {
                if ($ch === '(' || $ch === '[') {
                    $depth++;
                } elseif ($ch === ')' || $ch === ']') {
                    $depth--;
                    if ($depth === 0) {
                        return $i;
                    }
                }
            }
        }

        return $openAt; // fallback: no se encontró cierre balanceado
    }

    /**
     * Busca recursivamente los archivos con una extensión, saltando .git, .idea, vendor y node_modules.
     *
     * @param string $folder Carpeta desde la que buscar
     * @param string $extension Extensión sin punto (no distingue mayúsculas)
     * @param array $files Lista acumulada de resultados (se usa en la recursión)
     * @return string[] Rutas absolutas de los archivos encontrados
     */
    private static function getFilesByExtension(string $folder, string $extension, &$files = array()): array
    {
        // obtenemos la lista de archivos y carpetas
        $content = scandir($folder);

        // añadimos las carpetas excluidas
        $excludeDir = array('.', '..', '.git', '.idea', 'vendor', 'node_modules');

        // recorre la lista de archivos
        foreach ($content as $item) {
            // ignorar los directorios excluidos
            if (in_array($item, $excludeDir)) {
                continue;
            }

            // construir la ruta del archivo
            $rute = $folder . '/' . $item;

            // verificar si es un directorio
            if (is_dir($rute)) {
                // llamada recursiva para explorar subcarpetas
                self::getFilesByExtension($rute, $extension, $files);
            } else {
                // verificar la extensión del archivo
                $info = pathinfo($rute);
                if (isset($info['extension']) && strtolower($info['extension']) == strtolower($extension)) {
                    // agregar el archivo al array de resultados
                    $files[] = realpath($rute);
                }
            }
        }

        return $files;
    }

    /**
     * Descarta los archivos que están en las carpetas Table o Extension/Table.
     *
     * @param string[] $files Rutas absolutas
     * @return string[] Rutas que no están en esas carpetas
     */
    private static function filterTableFiles(array $files): array
    {
        return array_filter($files, function ($file) {
            // convertir a ruta relativa para verificar más fácilmente
            $relativePath = str_replace(realpath('.') . DIRECTORY_SEPARATOR, '', $file);
            $relativePath = str_replace('\\', '/', $relativePath);

            // excluir archivos en carpetas Table y Extension/Table
            return !preg_match('#(^|/)Table/#', $relativePath) &&
                !preg_match('#(^|/)Extension/Table/#', $relativePath);
        });
    }

    /**
     * Divide una cadena de argumentos PHP en un array, respetando cadenas de texto
     * y estructuras anidadas (paréntesis, corchetes) para no confundir sus comas
     * internas con separadores de argumento.
     *
     * Ejemplo: "'campo', implode(',', ['a','b']), 'IN'"  →  ["'campo'", "implode(',', ['a','b'])", "'IN'"]
     *
     * @param string $str Argumentos de la llamada, sin los paréntesis exteriores
     * @return string[] Argumentos por separado, sin recortar espacios en su contenido
     */
    private static function parseCallArguments(string $str): array
    {
        $args     = [];
        $current  = '';
        $depth    = 0;       // profundidad de paréntesis/corchetes anidados
        $inSingle = false;   // cursor dentro de una cadena con comillas simples
        $inDouble = false;   // cursor dentro de una cadena con comillas dobles

        for ($i = 0, $len = strlen($str); $i < $len; $i++) {
            $ch = $str[$i];

            $bsCount = 0;
            for ($j = $i - 1; $j >= 0 && $str[$j] === '\\'; $j--) {
                $bsCount++;
            }
            $escaped = ($bsCount % 2) === 1;

            if ($ch === "'" && !$inDouble && !$escaped) {
                // apertura/cierre de cadena simple; el carácter pertenece al argumento
                $inSingle = !$inSingle;
                $current .= $ch;
            } elseif ($ch === '"' && !$inSingle && !$escaped) {
                // apertura/cierre de cadena doble; el carácter pertenece al argumento
                $inDouble = !$inDouble;
                $current .= $ch;
            } elseif (!$inSingle && !$inDouble) {
                // fuera de cadenas: interpretar la estructura del código
                if ($ch === '(' || $ch === '[') {
                    $depth++;
                    $current .= $ch;
                } elseif ($ch === ')' || $ch === ']') {
                    $depth--;
                    $current .= $ch;
                } elseif ($ch === ',' && $depth === 0) {
                    // coma en nivel raíz → separador de argumento
                    $args[]  = trim($current);
                    $current = '';
                } else {
                    $current .= $ch;
                }
            } else {
                // dentro de una cadena: copiar literalmente sin interpretar
                $current .= $ch;
            }
        }

        if (trim($current) !== '') {
            $args[] = trim($current);
        }

        return $args;
    }
}
