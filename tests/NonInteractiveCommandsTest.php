<?php

namespace fsmaker\Tests;

use fsmaker\Console\Application;
use fsmaker\Utils;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;

/**
 * Tests de los comandos usados sin preguntas (sin terminal o con -n), con todos los datos en sus opciones, como los
 * usan los agentes de IA, los scripts y el CI.
 */
final class NonInteractiveCommandsTest extends CommandTestCase
{
    /**
     * El modelo se crea con su tabla, sus campos y los controladores y XMLViews pedidos.
     */
    public function testModelConControladores(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', [
            '--name' => 'Cliente',
            '--table' => 'clientes',
            '--fields' => 'id:serial,nombre:string(50)!,importe:float',
            '--list-controller' => true,
            '--edit-controller' => true,
            '--menu' => 'sales',
            '--title' => 'clientes',
        ]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileExists('Model/Cliente.php');
        $this->assertFileExists('XMLView/EditCliente.xml');
        $this->assertFileExists('XMLView/ListCliente.xml');

        $table = file_get_contents('Table/clientes.xml');
        $this->assertStringContainsString('<type>character varying(50)</type>', $table);
        $this->assertStringContainsString('PRIMARY KEY (id)', $table);

        $list = file_get_contents('Controller/ListCliente.php');
        $this->assertStringContainsString("\$data['menu'] = 'sales';", $list);
        $this->assertStringContainsString("\$data['title'] = 'clientes';", $list);
        $this->assertStringContainsString("\$data['menu'] = 'sales';", file_get_contents('Controller/EditCliente.php'));

        // el importe admite decimales y cualquier valor
        $this->assertStringContainsString('<widget type="number" fieldname="importe"/>', file_get_contents('XMLView/EditCliente.xml'));
    }

    /**
     * Sin las opciones de controladores, solo se crean el modelo y la tabla.
     */
    public function testModelSinControladoresPorDefecto(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', ['--name' => 'Nota', '--table' => 'notas', '--default-fields' => true]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString('<name>creation_date</name>', file_get_contents('Table/notas.xml'));
        $this->assertFileDoesNotExist('Controller/ListNota.php');
        $this->assertFileDoesNotExist('Controller/EditNota.php');
    }

    /**
     * Sin --fields falla y no crea ningún archivo.
     */
    public function testModelSinCamposFallaSinCrearNada(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', ['--name' => 'Otro', '--table' => 'otros', '--list-controller' => true]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileDoesNotExist('Model/Otro.php');
        $this->assertFileDoesNotExist('Table/otros.xml');
    }

    /**
     * Un campo no válido en --fields hace fallar el comando.
     */
    public function testModelConCampoNoValidoFalla(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', ['--name' => 'Otro', '--table' => 'otros', '--fields' => 'a:integer(5)']);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileDoesNotExist('Model/Otro.php');
    }

    /**
     * Sin --table el comando falla.
     */
    public function testModelSinTablaFalla(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', ['--name' => 'Otro', '--fields' => 'id:serial']);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileDoesNotExist('Model/Otro.php');
    }

    /**
     * Un nombre de modelo no válido hace fallar el comando.
     */
    public function testModelConNombreNoValidoFalla(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', ['--name' => 'otro', '--table' => 'otros', '--fields' => 'id:serial']);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileDoesNotExist('Model/otro.php');
    }

    /**
     * Un título con comillas hace fallar el comando para no romper el código generado.
     */
    public function testModelConTituloConComillasFalla(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('model', [
            '--name' => 'Otro',
            '--table' => 'otros',
            '--fields' => 'id:serial',
            '--list-controller' => true,
            '--title' => "it's",
        ]);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileDoesNotExist('Controller/ListOtro.php');
    }

    /**
     * El controlador básico se crea con su vista Twig.
     */
    public function testControllerBasicoConVista(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('controller', ['--type' => 'controller', '--name' => 'Panel', '--view' => true]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString("\$data['menu'] = 'admin';", file_get_contents('Controller/Panel.php'));
        $this->assertFileExists('View/Panel.html.twig');
    }

    /**
     * Se crean los ListController y EditController con sus XMLViews.
     */
    public function testControllerListYEdit(): void
    {
        $this->makePluginIni();

        $list = $this->runNonInteractive('controller', ['--type' => 'List', '--name' => 'Producto', '--fields' => 'referencia:string(30)']);
        $edit = $this->runNonInteractive('controller', ['--type' => 'edit', '--name' => 'Producto', '--fields' => 'referencia:string(30)']);

        $this->assertSame(Command::SUCCESS, $list->getStatusCode());
        $this->assertSame(Command::SUCCESS, $edit->getStatusCode());
        $this->assertFileExists('XMLView/ListProducto.xml');
        $this->assertFileExists('XMLView/EditProducto.xml');

        // si ya existe, falla
        $again = $this->runNonInteractive('controller', ['--type' => 'edit', '--name' => 'Producto', '--fields' => 'referencia:string(30)']);
        $this->assertSame(Command::FAILURE, $again->getStatusCode());
    }

    /**
     * Sin tipo o con un tipo no válido el comando falla.
     */
    public function testControllerSinTipoOConTipoNoValidoFalla(): void
    {
        $this->makePluginIni();

        $this->assertSame(Command::FAILURE, $this->runNonInteractive('controller', ['--name' => 'Panel'])->getStatusCode());
        $this->assertSame(Command::FAILURE, $this->runNonInteractive('controller', ['--type' => 'otro', '--name' => 'Panel'])->getStatusCode());
        $this->assertFileDoesNotExist('Controller/Panel.php');
    }

    /**
     * Se crean las extensiones de tabla y de XMLView.
     */
    public function testExtensionDeTablaYXMLView(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $table = $this->runNonInteractive('extension', ['--type' => 'table', '--name' => 'clientes', '--fields' => 'alias:string(20),vip:boolean']);
        $view = $this->runNonInteractive('extension', ['--type' => 'xmlview', '--name' => 'EditCliente', '--fields' => 'alias:string(20)']);

        $this->assertSame(Command::SUCCESS, $table->getStatusCode());
        $this->assertSame(Command::SUCCESS, $view->getStatusCode());

        $xml = file_get_contents('Extension/Table/clientes.xml');
        $this->assertStringContainsString('<name>alias</name>', $xml);
        $this->assertStringNotContainsString('PRIMARY KEY', $xml);
        $this->assertFileExists('Extension/XMLView/EditCliente.xml');
    }

    /**
     * Una extensión de tabla no admite definir clave primaria.
     */
    public function testExtensionDeTablaConClavePrimariaFalla(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('extension', ['--type' => 'table', '--name' => 'clientes', '--fields' => 'id:serial']);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertFileDoesNotExist('Extension/Table/clientes.xml');
    }

    /**
     * La extensión de modelo se registra en Init.php.
     */
    public function testExtensionDeModeloSeCargaEnInit(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $tester = $this->runNonInteractive('extension', ['--type' => 'model', '--name' => 'Cliente']);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileExists('Extension/Model/Cliente.php');
        $this->assertStringContainsString('new Extension\Model\Cliente()', file_get_contents('Init.php'));
    }

    /**
     * Se crea el mod salesLineHTML y se registra en Init.php.
     */
    public function testMod(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $tester = $this->runNonInteractive('mod', ['--type' => 'salesLineHTML']);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileExists('Mod/SalesLineHTMLMod.php');
        $this->assertStringContainsString('SalesLineHTML::addMod(new Mod\SalesLineHTMLMod());', file_get_contents('Init.php'));
    }

    /**
     * El worker se crea escuchando eventos de un modelo y se registra.
     */
    public function testWorkerConEventosDeModelo(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $tester = $this->runNonInteractive('worker', ['--name' => 'Aviso', '--events' => 'insert,all', '--model' => 'FacturaCliente']);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $init = file_get_contents('Init.php');
        $this->assertStringContainsString("WorkQueue::addWorker('Aviso', 'Model.FacturaCliente.Insert');", $init);
        $this->assertStringContainsString("WorkQueue::addWorker('Aviso', 'Model.FacturaCliente.*');", $init);
    }

    /**
     * El worker se crea escuchando un evento personalizado.
     */
    public function testWorkerConEventoPersonalizado(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $tester = $this->runNonInteractive('worker', ['--name' => 'Otro', '--event' => 'Mi.Evento']);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertStringContainsString("WorkQueue::addWorker('Otro', 'Mi.Evento');", file_get_contents('Init.php'));
    }

    /**
     * Sin eventos, sin modelo o con eventos no válidos, falla y no crea nada.
     */
    public function testWorkerSinEventosOSinModeloFallaSinCrearNada(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $this->assertSame(Command::FAILURE, $this->runNonInteractive('worker', ['--name' => 'Aviso'])->getStatusCode());
        $this->assertSame(Command::FAILURE, $this->runNonInteractive('worker', ['--name' => 'Aviso', '--events' => 'insert'])->getStatusCode());
        $this->assertSame(Command::FAILURE, $this->runNonInteractive('worker', ['--name' => 'Aviso', '--events' => 'otro', '--model' => 'Cliente'])->getStatusCode());
        $this->assertFileDoesNotExist('Worker/Aviso.php');
    }

    /**
     * Migration, cronjob, test, view y api se crean con solo su nombre (y el endpoint en api) y fallan si faltan o no son válidos.
     */
    public function testComandosQueSoloPidenNombre(): void
    {
        $this->makePluginIni();
        $this->makeInitFile();

        $this->assertSame(Command::SUCCESS, $this->runNonInteractive('migration', ['--name' => 'FixClientes'])->getStatusCode());
        $this->assertSame(Command::SUCCESS, $this->runNonInteractive('cronjob', ['--name' => 'Limpieza'])->getStatusCode());
        $this->assertSame(Command::SUCCESS, $this->runNonInteractive('test', ['--name' => 'ClienteTest'])->getStatusCode());
        $this->assertSame(Command::SUCCESS, $this->runNonInteractive('view', ['--name' => 'Panel'])->getStatusCode());
        $this->assertSame(Command::SUCCESS, $this->runNonInteractive('api', ['--name' => 'Sync', '--endpoint' => '/api/3/sync'])->getStatusCode());

        $this->assertFileExists('Migration/FixClientes.php');
        $this->assertFileExists('CronJob/Limpieza.php');
        $this->assertFileExists('Test/main/ClienteTest.php');
        $this->assertFileExists('View/Panel.html.twig');
        $this->assertStringContainsString("Kernel::addRoute('/api/3/sync', 'Sync', -1);", file_get_contents('Init.php'));

        // sin nombre o con un nombre no válido fallan
        $this->assertSame(Command::FAILURE, $this->runNonInteractive('migration')->getStatusCode());
        $this->assertSame(Command::FAILURE, $this->runNonInteractive('test', ['--name' => 'Cliente'])->getStatusCode());
        $this->assertSame(Command::FAILURE, $this->runNonInteractive('api', ['--name' => 'Otra', '--endpoint' => '/api/otra'])->getStatusCode());
        $this->assertFileDoesNotExist('Controller/Otra.php');
    }

    /**
     * El comando plugin crea la estructura del plugin sin preguntar.
     */
    public function testPlugin(): void
    {
        $tester = $this->runNonInteractive('plugin', ['--name' => 'MiPlugin']);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertFileExists($this->testDir . '/MiPlugin/facturascripts.ini');
        $this->assertFileExists($this->testDir . '/MiPlugin/Init.php');
    }

    /**
     * github-action crea todos los flujos si no se indica el tipo.
     */
    public function testGithubActionCreaTodasPorDefecto(): void
    {
        $this->makePluginIni();

        $tester = $this->runNonInteractive('github-action');

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
        $this->assertDirectoryExists('.github/workflows');
        $this->assertCount(2, glob('.github/workflows/*.yml'));
    }

    /**
     * La ayuda de un comando muestra sus opciones y help lista los comandos.
     */
    public function testAyudaDeUnComandoMuestraSusOpciones(): void
    {
        $application = new Application();
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);

        $tester->run(['command' => 'model', '--help' => true]);
        $this->assertStringContainsString('--fields', $tester->getDisplay());

        $tester->run(['command' => 'help']);
        $this->assertStringContainsString('Available commands', $tester->getDisplay());
    }

    /**
     * Con -n, aunque la entrada sea interactiva, el comando falla indicando la opción que falta.
     */
    public function testOpcionNoInteraction(): void
    {
        $this->makePluginIni();

        $application = new Application();
        $application->setAutoExit(false);
        $tester = new ApplicationTester($application);

        // los mensajes de fsmaker se silencian en los tests: aquí queremos leerlos
        Utils::setSilent(false);
        $tester->run(['command' => 'model', '-n' => true, '--name' => 'Otro'], ['interactive' => true]);
        Utils::setSilent(true);

        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
        $this->assertStringContainsString('Falta la opción --table', $tester->getDisplay());
    }
}
