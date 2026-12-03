<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Console;

use Laravel\Prompts\MultiSelectPrompt;
use Laravel\Prompts\Prompt;
use Laravel\Prompts\SelectPrompt;
use Laravel\Prompts\TextPrompt;
use Symfony\Component\Console\Application as BaseApplication;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Aplicación de consola de fsmaker. Registra todos los comandos, define las opciones globales y adapta los
 * prompts de Laravel (texto, selección y selección múltiple) para que funcionen con Symfony Console cuando
 * no hay terminal interactiva o en Windows.
 */
class Application extends BaseApplication
{
    /**
     * Crea la aplicación con su nombre y versión y registra los comandos.
     */
    public function __construct()
    {
        parent::__construct('fsmaker', '2.4.0');
        $this->addCommands($this->getCommands());
    }

    /**
     * Configura el modo no interactivo (sin terminal), los prompts alternativos y ejecuta el comando.
     * En Windows no se detecta la falta de terminal: se usa --no-interaction (-n).
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida del comando
     */
    public function doRun(InputInterface $input, OutputInterface $output): int
    {
        // sin terminal (agentes de IA, scripts, CI) no se puede preguntar nada: modo no interactivo.
        // En Windows no se comprueba porque algunas consolas (Git Bash/mintty) no se detectan como terminal;
        // allí se usa --no-interaction (-n).
        if (PHP_OS_FAMILY !== 'Windows' && function_exists('stream_isatty') && false === @stream_isatty(STDIN)) {
            $input->setInteractive(false);
        }

        // Fix para windows (la librería prompt no lo soporta)
        Prompt::fallbackWhen(PHP_OS_FAMILY === 'Windows');
        // Prompt::fallbackWhen(true); // para tests

        $io = new SymfonyStyle($input, $output);

        TextPrompt::fallbackUsing(function (TextPrompt $prompt) use ($io) {
            while (true) {
                $value = $io->ask($prompt->label, $prompt->default);

                if ($prompt->validate) {
                    $error = ($prompt->validate)($value ?? '');
                    if (is_string($error) && strlen($error) > 0) {
                        $io->writeln("<fg=red>Error: $error</>");
                        continue;
                    }
                }
                return (string)$value;
            }
        });

        SelectPrompt::fallbackUsing(function (SelectPrompt $prompt) use ($io) {
            $question = new ChoiceQuestion($prompt->label, $prompt->options, $prompt->default);
            // Capturar el validador por defecto
            $validator = $question->getValidator();
            
            $question->setValidator(function ($answer) {
               return $answer;
            });

            while (true) {
                // Aquí el askQuestion llamará a nuestro validador nulo.
                $answer = $io->askQuestion($question);
                
                try {
                    // Validar manualmente con el validador original.
                    // El validador original espera el valor tal cual sale del normalizador interno.
                    $choice = $validator($answer);

                    // Ensure we return the key if options are associative
                    if (array_is_list($prompt->options)) {
                        return $choice;
                    }
                    return array_search($choice, $prompt->options) ?: $choice;
                } catch (\Exception $e) {
                    $msg = $e->getMessage();
                    if (preg_match('/^Value "(.*)" is invalid$/', $msg, $matches)) {
                        $msg = "El valor \"{$matches[1]}\" es inválido";
                    }
                    $io->writeln("<fg=red>Error: $msg</>");
                }
            }
        });

        MultiSelectPrompt::fallbackUsing(function (MultiSelectPrompt $prompt) use ($io) {
            $default = $prompt->default;
            if (is_array($default) && !empty($default)) {
                $default = implode(',', $default);
            } elseif (empty($default)) {
                $default = null;
            }

            $question = new ChoiceQuestion($prompt->label, $prompt->options, $default);
            $question->setMultiselect(true);

            // Normalizador para permitir separar por espacios además de comas
            $question->setNormalizer(function ($value) {
                if ($value === null) {
                    return $value;
                }
                // Reemplaza uno o más espacios/comas con una sola coma
                return preg_replace('/[\s,]+/', ',', trim($value));
            });

            // Capturar el validador por defecto
            $validator = $question->getValidator();
            // Anular el validador en la pregunta
            $question->setValidator(function ($answer) {
                return $answer;
            });

            while (true) {
                $result = $io->askQuestion($question);
                try {
                    // Validar manualmente
                    $result = $validator($result);

                    if (array_is_list($prompt->options)) {
                        return $result;
                    }

                    // Map values back to keys
                    $mapped = [];
                    foreach ($result as $val) {
                        $key = array_search($val, $prompt->options);
                        $mapped[] = $key !== false ? $key : $val;
                    }
                    return $mapped;
                } catch (\Exception $e) {
                    $msg = $e->getMessage();
                    if (preg_match('/^Value "(.*)" is invalid$/', $msg, $matches)) {
                        $msg = "El valor \"{$matches[1]}\" es inválido";
                    }
                    $io->writeln("<fg=red>Error: $msg</>");
                }
            }
        });

        return parent::doRun($input, $output);
    }

    /**
     * Define las opciones globales de fsmaker: --help y --no-interaction (-n).
     *
     * Con --no-interaction, o sin terminal, los comandos no preguntan nada: toman los datos de sus opciones y fallan
     * indicando la opción que falta si no tienen alguno obligatorio.
     */
    protected function getDefaultInputDefinition(): InputDefinition
    {
        return new InputDefinition([
            new InputArgument('command', InputArgument::REQUIRED, 'The command to execute'),
            new InputOption('--help', '-h', InputOption::VALUE_NONE, 'Display help for the given command. When no command is given display help for the <info>list</info> command'),
            new InputOption('--no-interaction', '-n', InputOption::VALUE_NONE, 'No hace ninguna pregunta: los datos se toman de las opciones del comando'),
        ]);
    }

    /**
     * Devuelve todos los comandos disponibles en fsmaker.
     *
     * @return \Symfony\Component\Console\Command\Command[]
     */
    private function getCommands(): array
    {
        return [
            new \fsmaker\Command\Api\ApiCommand(),
            new \fsmaker\Command\Controller\ControllerCommand(),
            new \fsmaker\Command\Cron\CronCommand(),
            new \fsmaker\Command\Cron\CronJobCommand(),
            new \fsmaker\Command\Extension\ExtensionCommand(),
            new \fsmaker\Command\Generator\DocsCommand(),
            new \fsmaker\Command\Generator\GithubActionCommand(),
            new \fsmaker\Command\Generator\GithubRunCommand(),
            new \fsmaker\Command\Generator\GitignoreCommand(),
            new \fsmaker\Command\Help\HelpCommand(),
            new \fsmaker\Command\Generator\TranslationsCommand(),
            new \fsmaker\Command\Generator\UpgradeCommand(),
            new \fsmaker\Command\Generator\UpgradeBs5Command(),
            new \fsmaker\Command\Generator\ZipCommand(),
            new \fsmaker\Command\Init\InitCommand(),
            new \fsmaker\Command\List\ListCommand(),
            new \fsmaker\Command\Migration\MigrationCommand(),
            new \fsmaker\Command\Model\ModelCommand(),
            new \fsmaker\Command\Mod\ModCommand(),
            new \fsmaker\Command\Plugin\PluginCommand(),
            new \fsmaker\Command\Test\TestCommand(),
            new \fsmaker\Command\Test\RunTestsCommand(),
            new \fsmaker\Command\View\ViewCommand(),
            new \fsmaker\Command\Worker\WorkerCommand(),
        ];
    }
}
