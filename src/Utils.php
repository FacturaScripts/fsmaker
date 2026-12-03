<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker;

use function Laravel\Prompts\select;
use function Laravel\Prompts\text;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Utilidades compartidas de fsmaker: detección del tipo de carpeta (plugin o core), creación de carpetas,
 * prompts interactivos y salida de mensajes por consola.
 */
class Utils
{
    /** @var string */
    private static $folder;

    /** @var bool */
    private static $silent = false;

    /** @var OutputInterface|null */
    private static $output = null;

    /**
     * Crea una carpeta (y las intermedias) con permisos 0755 si no existe.
     * @param string $path Ruta de la carpeta
     * @return bool true si la ruta está vacía, ya existe o se ha creado; false si no se ha podido crear
     */
    public static function createFolder(string $path): bool
    {
        if (empty($path) || file_exists($path)) {
            return true;
        }

        if (mkdir($path, 0755, true)) {
            self::echo('* ' . $path . " -> OK.\n");
            return true;
        }

        return false;
    }

    /**
     * Devuelve el nombre del plugin leído de facturascripts.ini de la carpeta actual.
     * @return string Nombre del plugin, o cadena vacía si no es una carpeta de plugin o el ini no tiene nombre
     */
    public static function findPluginName(): string
    {
        if (self::isPluginFolder()) {
            $ini = parse_ini_file('facturascripts.ini');
            return $ini['name'] ?? '';
        }

        return '';
    }

    /**
     * Devuelve la carpeta de trabajo establecida con setFolder().
     * @return string
     */
    public static function getFolder(): string
    {
        return self::$folder;
    }

    /**
     * Devuelve el espacio de nombres base del proyecto actual: 'Core' en el core, 'Plugins\NombrePlugin' en un
     * plugin o cadena vacía en cualquier otra carpeta.
     * @return string
     */
    public static function getNamespace(): string
    {
        if (self::isCoreFolder()) {
            return 'Core';
        }

        if (self::isPluginFolder()) {
            $ini = parse_ini_file('facturascripts.ini');
            return 'Plugins\\' . ($ini['name'] ?? '');
        }

        return '';
    }

    /**
     * Indica si la carpeta actual es la raíz del core (tiene Core/Translation y no tiene facturascripts.ini).
     * @return bool
     */
    public static function isCoreFolder(): bool
    {
        return file_exists('Core/Translation') && false === file_exists('facturascripts.ini');
    }

    /**
     * Indica si la carpeta actual es la raíz de un plugin (contiene facturascripts.ini).
     * @return bool
     */
    public static function isPluginFolder(): bool
    {
        return file_exists('facturascripts.ini');
    }

    /**
     * Muestra un prompt al usuario y solo devuelve el string si cumple con el regex sugerido
     * 
     * Si se coloca allow null, entonces permitirá introducir strings vacíos
     * 
     * Importante: si se quiere que se pueda devolver '', debe poner $allowEmpty a true
     * 
     * @param string $label Enunciado del input
     * @param string $placeholder Placeholder que se muestra al inicio (no se establece en el valor)
     * @param string $default Valor a colocar en el prompt al inicio
     * @param string $hint Texto de ayuda que se muestra debajo del input
     * @param string $regex Expresión regular que debe cumplir el valor introducido para que sea válido. Por defecto, un regex que permite cualquier expresión
     * @param string $errorMessage Mensaje de error que se muestra si el valor no cumple con el regex
     * @param bool $allowEmpty Si se permite que el valor sea una cadena vacía
     * 
     * @return string devuelve el valor si y solo si cumple el regex y no es '' (si se activa $allowEmpty, se permite también)
     */
    public static function prompt(string $label, string $placeholder = '', string $default = '', string $hint = '', string $regex = '/^.*$/', string $errorMessage = '', bool $allowEmpty = false): string {
        return text(
            label: $label,
            placeholder: $placeholder,
            default: $default,
            required: !$allowEmpty, // si se permite null entonces no debe ser required
            validate: function ($value) use ($allowEmpty, $errorMessage, $regex) {
                if ($allowEmpty && $value === '') {
                    // si está permitido devolver nulo y se escribe nulo, entonces devuelve nulo
                    return null;
                }

                $matches = [];
                if (1 !== preg_match($regex, $value, $matches)) {
                    // si no es válido entonces devolver el porqué no es válido
                    return $errorMessage;
                }

                // si es válido devolver null
                return null;
            },
            hint: $hint
        );
    }
    
    /**
     * Muestra un prompt de elegir si o no, devuelve 'si' o 'no'
     *
     * @param string $label Enunciado del prompt
     * @param bool $noPorDefecto Si es true, la opción marcada por defecto es 'no'; si es false, 'si'
     * @return string 'si' o 'no'
     */
    public static function promptYesOrNo(string $label, bool $noPorDefecto = true): string {
        return select(
            label: $label,
            options: [
                // 'valor que devuelve' => 'key que se muestra al usuario a elegir'
                'si' => 'Si',
                'no' => 'No'
            ],
            default: $noPorDefecto ? 'no' : 'si',
            scroll: 2, // cantidad de opciones a mostrar a la vez en pantalla (el resto scroll)
            required: true
        );
    }

    /**
     * Convierte CamelCase/PascalCase en kebab-case.
     *
     * @param string $string Texto en CamelCase o PascalCase
     * @return string Texto en minúsculas separado por guiones
     */
    public static function kebab(string $string): string
    {
        return strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $string));
    }

    /**
     * Establece la carpeta de trabajo en la que se ejecuta fsmaker.
     * @param string $folder Ruta de la carpeta
     */
    public static function setFolder(string $folder): void
    {
        self::$folder = $folder;
    }

    /**
     * Establece la salida de Symfony Console que usa echo() para los mensajes con formato.
     *
     * @param OutputInterface|null $output Salida a usar; null para volver a echo
     */
    public static function setOutput(?OutputInterface $output): void
    {
        self::$output = $output;
    }

    /**
     * Activa o desactiva el modo silencioso (útil en los tests).
     *
     * @param bool $silent Si es true, echo() no muestra nada
     */
    public static function setSilent(bool $silent): void
    {
        self::$silent = $silent;
    }

    /**
     * Muestra un mensaje salvo que esté activo el modo silencioso.
     * Usa la salida de Symfony Console si está establecida; si no, usa echo.
     *
     * @param string $message Mensaje a mostrar
     */
    public static function echo(string $message): void
    {
        if (self::$silent) {
            return;
        }

        if (self::$output !== null) {
            self::$output->write($message);
        } else {
            echo $message;
        }
    }
}
