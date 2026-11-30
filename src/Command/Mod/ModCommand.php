<?php
/**
 * @author Abderrahim Darghal Belkacemi <abdedarghal111@gmail.com>
 */

namespace fsmaker\Command\Mod;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use fsmaker\Console\BaseCommand;
use fsmaker\Utils;
use fsmaker\InitEditor;

/**
 * Crea un mod de Calculator o de los formularios de documentos de compra y venta (cabecera, líneas y pie) y lo
 * registra en Init.php.
 *
 * El tipo se lee de --type o se pregunta. Sin terminal o con -n no se pregunta nada, por ejemplo:
 * fsmaker mod --type=SalesLineHTML
 */
#[AsCommand(
    name: 'mod',
    description: 'Crea un mod para Modelos (Calculator, HTML Header, Line, Footer)'
)]
class ModCommand extends BaseCommand
{
    /**
     * Mods disponibles: valor de --type => [nombre del mod, plantilla, clase que se modifica, código para Init.php].
     */
    const MODS = [
        'Calculator' => ['CalculatorMod', 'CalculatorMod.php.sample', 'FacturaScripts\Core\Lib\Calculator', 'Calculator::addMod(new Mod\CalculatorMod());'],
        'SalesHeaderHTML' => ['SalesHeaderHTMLMod', 'SalesHTMLMod.php.sample', 'FacturaScripts\Core\Lib\AjaxForms\SalesHeaderHTML', 'SalesHeaderHTML::addMod(new Mod\SalesHeaderHTMLMod());'],
        'PurchasesHeaderHTML' => ['PurchasesHeaderHTMLMod', 'PurchasesHTMLMod.php.sample', 'FacturaScripts\Core\Lib\AjaxForms\PurchasesHeaderHTML', 'PurchasesHeaderHTML::addMod(new Mod\PurchasesHeaderHTMLMod());'],
        'SalesLineHTML' => ['SalesLineHTMLMod', 'SalesLineHTMLMod.php.sample', 'FacturaScripts\Core\Lib\AjaxForms\SalesLineHTML', 'SalesLineHTML::addMod(new Mod\SalesLineHTMLMod());'],
        'PurchasesLineHTML' => ['PurchasesLineHTMLMod', 'PurchasesLineHTMLMod.php.sample', 'FacturaScripts\Core\Lib\AjaxForms\PurchasesLineHTML', 'PurchasesLineHTML::addMod(new Mod\PurchasesLineHTMLMod());'],
        'SalesFooterHTML' => ['SalesFooterHTMLMod', 'SalesHTMLMod.php.sample', 'FacturaScripts\Core\Lib\AjaxForms\SalesFooterHTML', 'SalesFooterHTML::addMod(new Mod\SalesFooterHTMLMod());'],
        'PurchasesFooterHTML' => ['PurchasesFooterHTMLMod', 'PurchasesHTMLMod.php.sample', 'FacturaScripts\Core\Lib\AjaxForms\PurchasesFooterHTML', 'PurchasesFooterHTML::addMod(new Mod\PurchasesFooterHTMLMod());'],
    ];

    /**
     * Define las opciones del comando.
     *
     * @return void
     */
    protected function configure(): void
    {
        $this->addOption('type', null, InputOption::VALUE_REQUIRED, 'Mod a crear: ' . implode(', ', array_keys(self::MODS)));
    }

    /**
     * Crea el mod elegido.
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

        $choices = array_combine(array_keys(self::MODS), array_keys(self::MODS));
        $type = $this->askChoice($input, 'type', 'Elija el mod que desea crear', $choices, 'Calculator');

        return $this->createMod(...self::MODS[$type]);
    }

    /**
     * Crea el archivo del mod en Mod/ y lo registra en Init.php.
     *
     * @param string $name Nombre de la clase del mod
     * @param string $sampleName Plantilla de samples/ que se usa
     * @param string $useClass Clase que se modifica, para el use de Init.php
     * @param string $initCode Código que registra el mod en Init::init()
     * @return int Código de salida
     */
    private function createMod(string $name, string $sampleName, string $useClass, string $initCode): int
    {
        $dir = "Mod";
        $fileName = $dir . "/" . $name . ".php";

        if (file_exists($fileName)) {
            Utils::echo('* ' . $fileName . " YA EXISTE\n");
            return Command::FAILURE;
        }

        Utils::createFolder($dir);

        $samplePath = dirname(__DIR__, 3) . "/samples/" . $sampleName;
        $sample = file_get_contents($samplePath);
        $template = str_replace(['[[NAME_SPACE]]', '[[NAME]]'], [Utils::getNamespace(), $name], $sample);
        file_put_contents($fileName, $template);
        Utils::echo('* ' . $fileName . " -> OK.\n");

        // Escribir en Init.php
        $use = 'use ' . $useClass . ';';
        $newInitContent = InitEditor::addUse($use);
        if ($newInitContent !== null){
            InitEditor::setInitContent($newInitContent);
        }
        else{
            return Command::FAILURE;
        }
        $newInitContent = InitEditor::addToInitFunction($initCode);
        if ($newInitContent !== null) {
            InitEditor::setInitContent($newInitContent);
        } else {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
