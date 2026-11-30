<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Worker;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\Console\InputException;
use fsmaker\InitEditor;
use fsmaker\Utils;

use function Laravel\Prompts\multiselect;

/**
 * Crea un Worker y lo registra en Init.php para los eventos elegidos: los de un modelo (Insert, Update, Save, Delete o
 * todos) y/o un evento personalizado.
 *
 * Cada dato se lee de su opción o se pregunta. Sin terminal o con -n no se pregunta nada, por ejemplo:
 * fsmaker worker --name=AvisoFactura --events=insert,update --model=FacturaCliente
 * fsmaker worker --name=MiWorker --event=MiEvento
 */
#[AsCommand(
    name: 'worker',
    description: 'Crea un nuevo Worker y lo registra en Init.php'
)]
class WorkerCommand extends BaseCommand
{
    /**
     * Eventos de modelo: valor de --events => sufijo del evento en WorkQueue (Model.{modelo}.{sufijo}).
     */
    const MODEL_EVENTS = [
        'insert' => 'Insert',
        'update' => 'Update',
        'save' => 'Save',
        'delete' => 'Delete',
        'all' => '*',
    ];

    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nombre del worker (empieza por mayúscula)')
            ->addOption('events', null, InputOption::VALUE_REQUIRED, 'Eventos del modelo separados por comas: ' . implode(', ', array_keys(self::MODEL_EVENTS)) . '. Requiere --model')
            ->addOption('model', null, InputOption::VALUE_REQUIRED, 'Modelo cuyos eventos escucha el worker (Ej: FacturaCliente)')
            ->addOption('event', null, InputOption::VALUE_REQUIRED, 'Evento personalizado a escuchar (Ej: MiEvento)');
    }

    /**
     * Crea el worker y registra sus eventos en Init.php.
     *
     * @param InputInterface $input Entrada de la consola
     * @param OutputInterface $output Salida de la consola
     * @return int Código de salida
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (false === Utils::isPluginFolder()) {
            Utils::echo("* Esta no es la carpeta raíz del plugin.\n");
            return Command::FAILURE;
        }

        $name = $this->askText(
            input: $input,
            option: 'name',
            label: 'Nombre del worker',
            placeholder: 'Ej: MiWorker',
            hint: 'El nombre debe empezar por mayúscula y contener solo texto, números o guiones bajos.',
            regex: '/^[A-Z][a-zA-Z0-9_]*$/',
            errorMessage: 'Inválido, debe empezar por mayúscula y contener solo texto, números o guiones bajos.'
        );

        $filePath = 'Worker/';
        $fileName = $filePath . $name . '.php';
        if (file_exists($fileName)) {
            Utils::echo("* El worker " . $name . " YA EXISTE.\n");
            return Command::FAILURE;
        }

        // reunimos todos los datos antes de crear nada
        [$modelEvents, $custom] = $this->askEvents($input);

        $model = '';
        if (!empty($modelEvents)) {
            $model = $this->askText(
                input: $input,
                option: 'model',
                label: 'Introduce el nombre del modelo que contiene el evento a escuchar',
                placeholder: 'Ej: FacturaCliente',
                hint: 'El nombre debe empezar por mayúscula y contener solo texto, números o guiones bajos.',
                regex: '/^[A-Z][a-zA-Z0-9_]*$/',
                errorMessage: 'Inválido, debe empezar por mayúscula y contener solo texto, números o guiones bajos.'
            );
        }

        $event = '';
        if ($custom) {
            $event = $this->askText(
                input: $input,
                option: 'event',
                label: 'Introduce el nombre del evento',
                hint: 'El nombre debe contener solo texto, números, puntos, asteriscos, guiones o guiones bajos.',
                regex: '/^[a-zA-Z0-9_.*-]+$/',
                errorMessage: 'Inválido, debe contener solo texto, números, puntos, asteriscos, guiones o guiones bajos.'
            );
        }

        Utils::createFolder($filePath);
        $samplePath = dirname(__DIR__, 3) . "/samples/Worker.php.sample";
        $sample = file_get_contents($samplePath);
        $template = str_replace(['[[NAME_SPACE]]', '[[NAME]]'], [Utils::getNamespace(), $name], $sample);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        // agregar la dependencia
        $modifiedInit = InitEditor::addUse('use FacturaScripts\Core\WorkQueue;');
        if ($modifiedInit !== null) {
            InitEditor::setInitContent($modifiedInit);
        }

        // aplicar los eventos
        $workQueueEvents = [];
        foreach ($modelEvents as $modelEvent) {
            $workQueueEvents[] = 'Model.' . $model . '.' . self::MODEL_EVENTS[$modelEvent];
        }
        if ($custom) {
            $workQueueEvents[] = $event;
        }

        foreach ($workQueueEvents as $workQueueEvent) {
            $newContent = InitEditor::addToInitFunction('WorkQueue::addWorker(\'' . $name . '\', \'' . $workQueueEvent . '\');', true);
            if ($newContent) {
                InitEditor::setInitContent($newContent);
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Devuelve los eventos de modelo elegidos (claves de MODEL_EVENTS) y si se escucha un evento personalizado, a partir
     * de --events y --event o preguntando.
     *
     * @param InputInterface $input Entrada de la consola
     * @return array{0: string[], 1: bool} Eventos de modelo y si hay evento personalizado
     * @throws InputException Si los eventos no son válidos o faltan sin poder preguntar
     */
    private function askEvents(InputInterface $input): array
    {
        $events = $input->getOption('events');
        $custom = null !== $input->getOption('event');

        if (null !== $events) {
            $modelEvents = array_values(array_unique(array_filter(array_map(
                fn($event) => strtolower(trim($event)),
                explode(',', $events)
            ))));
            foreach ($modelEvents as $modelEvent) {
                if (false === isset(self::MODEL_EVENTS[$modelEvent])) {
                    throw new InputException(
                        "Evento no válido en --events: '$modelEvent'. Valores permitidos: " . implode(', ', array_keys(self::MODEL_EVENTS)) . '.'
                    );
                }
            }
            if (empty($modelEvents) && false === $custom) {
                throw new InputException('La opción --events está vacía. Valores permitidos: ' . implode(', ', array_keys(self::MODEL_EVENTS)) . '.');
            }
            return [$modelEvents, $custom];
        }

        if ($custom) {
            return [[], true];
        }

        if (false === $input->isInteractive()) {
            throw new InputException('Falta la opción --events (con --model) o --event con los eventos que escucha el worker.');
        }

        $options = multiselect(
            label: '¿Qué eventos debe escuchar el worker?',
            options: [
                'insert' => 'Insert',
                'update' => 'Update',
                'save' => 'Save',
                'delete' => 'Delete',
                'all' => 'Todos',
                'custom' => 'Personalizado'
            ],
            scroll: 6,
            required: true
        );

        $modelEvents = array_values(array_filter($options, fn($option) => isset(self::MODEL_EVENTS[$option])));
        return [$modelEvents, in_array('custom', $options)];
    }
}
