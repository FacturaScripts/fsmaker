<?php
/**
 * @author Carlos García Gómez  <carlos@facturascripts.com>
 */

namespace fsmaker\Command\Api;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\ApiGenerator;
use fsmaker\Utils;

/**
 * Crea un controlador de API personalizado y registra su endpoint en Init.php.
 *
 * Cada dato se lee de su opción o se pregunta. Sin terminal o con -n no se pregunta nada, por ejemplo:
 * fsmaker api --name=CreateMultiInvoices --endpoint=/api/3/create-multi-invoices
 */
#[AsCommand(
    name: 'api',
    description: 'Genera automáticamente endpoints API REST para los modelos'
)]
class ApiCommand extends BaseCommand
{
    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Nombre del controlador de API (empieza por mayúscula)')
            ->addOption('endpoint', null, InputOption::VALUE_REQUIRED, 'Endpoint de la API, empieza por /api/3/ (Ej: /api/3/create-multi-invoices)');
    }

    /**
     * Crea el controlador de API.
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

        $name = $this->askText(
            input: $input,
            option: 'name',
            label: 'Nombre del controlador de API',
            placeholder: 'Ej: CreateMultiInvoices',
            hint: 'El nombre del controlador de API debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.',
            regex: '/^[A-Z][a-zA-Z0-9_]*$/',
            errorMessage: 'Inválido, debe empezar por mayúscula y solo puede contener letras, números y guiones bajos.'
        );

        if (file_exists('Controller/' . $name . '.php')) {
            Utils::echo("* El controlador " . $name . " YA EXISTE.\n");
            return Command::FAILURE;
        }

        $endpoint = $this->askText(
            input: $input,
            option: 'endpoint',
            label: 'Endpoint de la API',
            placeholder: 'Ej: /api/3/create-multi-invoices',
            hint: 'El nombre del endpoint de la API debe comenzar con /api/3/ y tener solo letras, números, guiones o barras.',
            regex: '/^\/api\/3\/[a-zA-Z0-9_\/-]+$/',
            errorMessage: 'Inválido, debe comenzar con /api/3/ y tener solo letras, números, guiones o barras.'
        );

        return ApiGenerator::generate($name, $endpoint) ? Command::SUCCESS : Command::FAILURE;
    }
}
