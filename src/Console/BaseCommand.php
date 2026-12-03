<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Console;

use fsmaker\Column;
use fsmaker\Utils;
use InvalidArgumentException;
use Laravel\Prompts\Prompt;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function Laravel\Prompts\select;

/**
 * Clase base de los comandos de fsmaker.
 *
 * Además de comprobar la carpeta de trabajo, ofrece los métodos ask*() para leer cada dato de una opción de la línea de
 * comandos o, si no se ha pasado, preguntarlo al usuario. Así todos los comandos se pueden usar sin preguntas (agentes
 * de IA, scripts o CI): si el comando no es interactivo (sin terminal o con --no-interaction) y falta un dato
 * obligatorio, se lanza una InputException que run() convierte en un mensaje de error y en Command::FAILURE.
 */
abstract class BaseCommand extends Command
{
    /**
     * Ejecuta el comando y convierte los errores de entrada (InputException) en un mensaje y Command::FAILURE.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida del comando
     */
    public function run(InputInterface $input, OutputInterface $output): int
    {
        try {
            return parent::run($input, $output);
        } catch (InputException $e) {
            Utils::setOutput($output);
            Utils::echo('* ' . $e->getMessage() . "\n");
            return Command::FAILURE;
        }
    }

    /**
     * Añade las opciones --fields y, si se indica, --default-fields para definir los campos sin preguntas.
     *
     * @param bool $withDefaultFields Si se añade también la opción --default-fields (no tiene sentido en extensiones)
     * @return void
     */
    protected function addFieldsOptions(bool $withDefaultFields = true): void
    {
        $this->addOption(
            'fields',
            null,
            InputOption::VALUE_REQUIRED,
            'Campos separados por comas con el formato nombre:tipo[(longitud)][!][*]. Tipos: ' . Column::specTypesHelp()
            . '. "!" = obligatorio, "*" = clave primaria. Ej: "id:serial,nombre:string(100)!,importe:float"'
        );

        if ($withDefaultFields) {
            $this->addOption(
                'default-fields',
                null,
                InputOption::VALUE_NONE,
                'Añade los campos habituales: id, creation_date, last_update, nick, last_nick y name'
            );
        }
    }

    /**
     * Devuelve una de las opciones permitidas: la de la opción $option o, si no se ha pasado, la que elija el usuario.
     *
     * El valor de la opción se compara sin distinguir mayúsculas de minúsculas con las claves de $choices.
     *
     * @param InputInterface $input Entrada de la consola
     * @param string $option Nombre de la opción (sin los guiones)
     * @param string $label Pregunta que se muestra en modo interactivo
     * @param array<string, string> $choices Opciones permitidas: clave que se devuelve => texto que se muestra
     * @param string|null $default Opción marcada por defecto al preguntar
     * @param bool $useDefaultWhenNotInteractive Si sin terminal se usa $default en vez de fallar cuando falta la opción
     * @return string Clave de la opción elegida
     * @throws InputException Si el valor no es válido o falta sin poder preguntar
     */
    protected function askChoice(
        InputInterface $input,
        string $option,
        string $label,
        array $choices,
        ?string $default = null,
        bool $useDefaultWhenNotInteractive = false
    ): string {
        $value = $input->getOption($option);
        if (null !== $value) {
            foreach (array_keys($choices) as $key) {
                if (strtolower((string)$key) === strtolower(trim($value))) {
                    return (string)$key;
                }
            }

            throw new InputException(
                "Valor no válido para --$option: '$value'. Valores permitidos: " . implode(', ', array_keys($choices)) . '.'
            );
        }

        if (false === $input->isInteractive()) {
            if ($useDefaultWhenNotInteractive && null !== $default) {
                return $default;
            }

            throw new InputException(
                "Falta la opción --$option ($label). Valores permitidos: " . implode(', ', array_keys($choices)) . '.'
            );
        }

        return (string)select(
            label: $label,
            options: $choices,
            default: $default,
            scroll: min(count($choices), 10),
            required: true
        );
    }

    /**
     * Devuelve los campos a crear: los de --fields / --default-fields o, si no se han pasado, los que pregunte
     * Column::askMulti().
     *
     * @param InputInterface $input Entrada de la consola
     * @param bool $existsPrimaryKey Si la tabla ya tiene clave primaria (extensiones): no se crea ni se fuerza ninguna
     * @return Column[] Campos a crear
     * @throws InputException Si los campos no son válidos o faltan sin poder preguntar
     */
    protected function askFields(InputInterface $input, bool $existsPrimaryKey = false): array
    {
        $spec = $input->getOption('fields');
        $defaultFields = $input->hasOption('default-fields') && $input->getOption('default-fields');

        if (null !== $spec || $defaultFields) {
            try {
                return Column::fromSpec($spec ?? '', $existsPrimaryKey, $defaultFields);
            } catch (InvalidArgumentException $e) {
                throw new InputException($e->getMessage());
            }
        }

        if (false === $input->isInteractive()) {
            $hint = $input->hasOption('default-fields') ? ' o --default-fields' : '';
            throw new InputException("Falta la opción --fields$hint con los campos a crear.");
        }

        return Column::askMulti($existsPrimaryKey);
    }

    /**
     * Devuelve si se ha activado la opción $option (sin valor) o, si no se ha pasado, lo que responda el usuario.
     * Sin terminal, si no se ha pasado la opción se entiende que no.
     *
     * @param InputInterface $input Entrada de la consola
     * @param string $option Nombre de la opción (sin los guiones)
     * @param string $label Pregunta de sí o no que se muestra en modo interactivo
     * @return bool Si se ha activado
     */
    protected function askFlag(InputInterface $input, string $option, string $label): bool
    {
        if ($input->getOption($option)) {
            return true;
        }

        if (false === $input->isInteractive()) {
            return false;
        }

        return Utils::promptYesOrNo($label) === 'si';
    }

    /**
     * Devuelve el texto de la opción $option o, si no se ha pasado, el que escriba el usuario. En ambos casos el valor
     * debe cumplir $regex.
     *
     * @param InputInterface $input Entrada de la consola
     * @param string $option Nombre de la opción (sin los guiones)
     * @param string $label Pregunta que se muestra en modo interactivo
     * @param string $placeholder Ejemplo que se muestra en el campo vacío
     * @param string $hint Ayuda que se muestra bajo el campo
     * @param string $regex Expresión regular que debe cumplir el valor
     * @param string $errorMessage Mensaje que se muestra si no la cumple
     * @param string|null $default Valor por defecto; sin terminal se usa si falta la opción en vez de fallar
     * @return string Valor introducido
     * @throws InputException Si el valor no es válido o falta sin poder preguntar
     */
    protected function askText(
        InputInterface $input,
        string $option,
        string $label,
        string $placeholder = '',
        string $hint = '',
        string $regex = '/^.+$/',
        string $errorMessage = 'Valor no válido.',
        ?string $default = null
    ): string {
        $value = $input->getOption($option);
        if (null === $value) {
            if ($input->isInteractive()) {
                return Utils::prompt(
                    label: $label,
                    placeholder: $placeholder,
                    default: $default ?? '',
                    hint: $hint,
                    regex: $regex,
                    errorMessage: $errorMessage
                );
            }

            if (null === $default) {
                throw new InputException("Falta la opción --$option ($label).");
            }

            $value = $default;
        }

        $value = trim($value);
        if (1 !== preg_match($regex, $value)) {
            throw new InputException("Valor no válido para --$option: '$value'. $errorMessage");
        }

        return $value;
    }

    /**
     * Prepara Utils y el modo interactivo de Laravel Prompts antes de ejecutar el comando.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return void
     */
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        parent::initialize($input, $output);

        // Inicializar Utils con el directorio de trabajo actual y el output de Symfony
        Utils::setFolder(getcwd());
        Utils::setOutput($output);

        // sin terminal o con --no-interaction, los prompts nunca deben esperar respuesta
        if (false === $input->isInteractive()) {
            Prompt::interactive(false);
        }
    }

    /**
     * Verifica que estamos en la raiz del plugin o de FacturaScripts.
     * Muestra un mensaje de error si no lo está.
     *
     * @return bool true si la carpeta es la esperada
     */
    protected function requirePluginOrCore(): bool
    {
        if (!Utils::isPluginFolder() && !Utils::isCoreFolder()) {
            Utils::echo("* Esta no es la carpeta raíz del plugin o de facturascripts.\n");
            return false;
        }
        return true;
    }

    /**
     * Verifica que estamos en el core de FacturaScripts.
     * Muestra un mensaje de error si no lo está.
     *
     * @return bool true si la carpeta es la esperada
     */
    protected function requireCore(): bool
    {
        if (!Utils::isCoreFolder()) {
            Utils::echo("* Esta no es la carpeta raíz del core.\n");
            return false;
        }
        return true;
    }

    /**
     * Verifica que estamos en la raiz de un plugin.
     * Muestra un mensaje de error si no lo está.
     *
     * @return bool true si la carpeta es la esperada
     */
    protected function requirePlugin(): bool
    {
        if (!Utils::isPluginFolder()) {
            Utils::echo("* Esta no es la carpeta raíz del plugin.\n");
            return false;
        }
        return true;
    }
}
