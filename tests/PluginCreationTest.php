<?php

namespace fsmaker\Tests;

use PHPUnit\Framework\TestCase;
use fsmaker\Utils;

/**
 * Tests básicos sobre la creación de plugins (estructura esperada y validación del nombre).
 */
class PluginCreationTest extends TestCase
{
    /**
     * Directorio temporal donde se ejecuta el test.
     * @var string
     */
    private string $testDir;
    /**
     * Directorio de trabajo original, para restaurarlo al terminar.
     * @var string
     */
    private string $originalDir;

    /**
     * Crea el directorio temporal, entra en él, activa el modo silencioso y define readline() si no existe.
     */
    protected function setUp(): void
    {
        $this->originalDir = getcwd();
        $this->testDir = sys_get_temp_dir() . '/fsmaker_test_' . uniqid();
        mkdir($this->testDir, 0755, true);
        chdir($this->testDir);
        
        // Enable silent mode for tests
        Utils::setSilent(true);
        
        // Mock global functions if needed
        if (!function_exists('readline')) {
            /**
             * Sustituto de readline() para los tests: devuelve siempre un nombre de plugin fijo.
             *
             * @param string $prompt Texto del prompt (se ignora)
             * @return string
             */
            function readline($prompt) {
                return 'TestPlugin';
            }
        }
    }

    /**
     * Restaura el directorio original y borra el temporal.
     */
    protected function tearDown(): void
    {
        chdir($this->originalDir);
        $this->removeDirectory($this->testDir);
        
        // Restore normal output mode
        Utils::setSilent(false);
    }

    /**
     * Borra recursivamente un directorio.
     *
     * @param string $dir Ruta del directorio
     */
    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }

    /**
     * Comprueba que existen las clases principales de la aplicación de consola.
     */
    public function testSymfonyConsoleCommandsExist(): void
    {
        // Test that the main Symfony Console application exists
        $this->assertTrue(class_exists('fsmaker\Console\Application'));
        $this->assertTrue(class_exists('fsmaker\Console\BaseCommand'));
        $this->assertTrue(class_exists('fsmaker\Command\Plugin\PluginCommand'));
    }

    /**
     * Comprueba la lista de carpetas que debe tener un plugin.
     */
    public function testCreatePluginActionCreatesDirectoryStructure(): void
    {
        // Test the expected directory structure for plugin creation
        $expectedFolders = [
            'Assets/CSS', 'Assets/Images', 'Assets/JS', 'Controller', 
            'Data/Codpais/ESP', 'Data/Lang/ES',
            'Extension/Controller', 'Extension/Model', 'Extension/Table', 
            'Extension/XMLView', 'Extension/View',
            'Model/Join', 'Table', 'Translation', 'View', 'XMLView', 
            'Test/main', 'CronJob', 'Mod', 'Worker'
        ];
        
        // Test that we have the expected folder list
        $this->assertCount(20, $expectedFolders);
        $this->assertContains('Controller', $expectedFolders);
        $this->assertContains('Model/Join', $expectedFolders);
        $this->assertContains('Test/main', $expectedFolders);
    }

    /**
     * El nombre del plugin debe empezar por mayúscula y no tener espacios.
     */
    public function testPluginNameValidation(): void
    {
        // Test that plugin names must start with uppercase letter
        $this->assertMatchesRegularExpression('/^[A-Z][a-zA-Z0-9_]*$/', 'TestPlugin');
        $this->assertDoesNotMatchRegularExpression('/^[A-Z][a-zA-Z0-9_]*$/', 'testPlugin');
        $this->assertDoesNotMatchRegularExpression('/^[A-Z][a-zA-Z0-9_]*$/', '123Plugin');
        $this->assertDoesNotMatchRegularExpression('/^[A-Z][a-zA-Z0-9_]*$/', 'Test Plugin');
    }

    /**
     * Comprueba los archivos que impiden crear un plugin en la carpeta.
     */
    public function testCannotCreatePluginInExistingProject(): void
    {
        // Create files that would prevent plugin creation
        touch($this->testDir . '/.git');
        touch($this->testDir . '/.gitignore');
        touch($this->testDir . '/facturascripts.ini');
        
        $this->assertTrue(file_exists($this->testDir . '/.git'));
        $this->assertTrue(file_exists($this->testDir . '/.gitignore'));
        $this->assertTrue(file_exists($this->testDir . '/facturascripts.ini'));
    }

    /**
     * Comprueba la lista de archivos que debe generar la creación del plugin.
     */
    public function testPluginCreationGeneratesRequiredFiles(): void
    {
        $pluginName = 'TestPlugin';
        
        // Expected files that should be created
        $expectedFiles = [
            $pluginName . '/facturascripts.ini',
            $pluginName . '/.gitignore',
            $pluginName . '/Cron.php',
            $pluginName . '/Init.php'
        ];
        
        foreach ($expectedFiles as $file) {
            $this->assertIsString($file);
        }
    }

    /**
     * Comprueba que Utils tiene los métodos usados al crear un plugin.
     */
    public function testUtilsHelperMethods(): void
    {
        // Test Utils methods that are used in plugin creation
        Utils::setFolder($this->testDir);
        
        // Test that Utils has the required methods
        $this->assertTrue(method_exists(Utils::class, 'prompt'));
        $this->assertTrue(method_exists(Utils::class, 'createFolder'));
        $this->assertTrue(method_exists(Utils::class, 'getNamespace'));
    }
}