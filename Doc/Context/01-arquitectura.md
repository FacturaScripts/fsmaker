# Arquitectura

fsmaker es una herramienta de línea de comandos (PHP 8.1+, Symfony Console y Laravel Prompts) que genera y actualiza
código de plugins de FacturaScripts. No es un plugin ni el core: se publica como librería de Composer
(`facturascripts/fsmaker`, tipo `library` con `bin/fsmaker`) y trabaja siempre sobre la carpeta desde la que se ejecuta.

## Cómo es hoy

### Punto de entrada

`bin/fsmaker` busca el autoload de Composer (instalación local `../vendor` o global `../../../autoload.php`) y ejecuta
`fsmaker\Console\Application`. Esta extiende la `Application` de Symfony Console, registra todos los comandos en
`getCommands()` y, en `doRun()`, configura los *prompts* (ver [02](02-modo-sin-preguntas.md)). La versión del programa
está escrita a mano en el constructor de `Application` (`'2.4.0'`) y en el tag de git: hay que subir ambos.

### Comandos (`src/Command/<Grupo>/`)

Cada comando es una clase con `#[AsCommand(name: ...)]` que extiende `Console/BaseCommand`. Un comando nuevo se crea
allí y se añade a `Application::getCommands()`.

| Grupo | Comandos |
|---|---|
| Creación | `plugin`, `model`, `controller`, `extension`, `mod`, `worker`, `migration`, `cronjob`, `cron`, `api`, `view`, `test` |
| Generadores | `docs`, `github-action`, `github-run`, `gitignore`, `translations`, `zip` |
| Mantenimiento | `upgrade`, `upgrade-bs5`, `init` (edita el `Init.php` del plugin) |
| Utilidad | `list`, `help`, `run-tests` |

`Console/BaseCommand` aporta lo común: comprobar que la carpeta es un plugin (`requirePlugin()`), el core
(`requireCore()`) o cualquiera de los dos (`requirePluginOrCore()`), los métodos `ask*()` que leen un dato de una opción o lo preguntan, y la conversión de
`Console/InputException` en mensaje más código de salida 1. `Command/Controller/CreatesControllers` es un *trait* con la
creación de controladores que comparten `controller` y `model`. `mod` crea cualquiera de los mods de `ModCommand::MODS`
(`Calculator` y los HTML de cabecera, líneas y pie de ventas y compras) y los registra en `Init.php`.

### Clases de apoyo (`src/`)

- `Utils`: carpeta de trabajo (`getFolder()`/`setFolder()`), detección de plugin o core (`isPluginFolder()` busca
  `facturascripts.ini`, `isCoreFolder()` busca `Core/Kernel.php`), prompts y salida (`echo()` respeta `setSilent()`).
- `FileGenerator`: crea ini, modelos, tablas XML, XMLView, GitHub Actions, `.gitignore` y la estructura `Doc/`.
- `Column`: representa una columna de la tabla; interpreta y valida el formato `nombre:tipo(longitud)!*` de `--fields`
  (`fromSpec()`), pregunta los campos (`askMulti()`) y genera el XML de tabla, el modelo y las vistas.
- `FileUpdater`: migra código antiguo (ver [03](03-actualizacion-de-codigo.md)). `InitEditor`: edita `Init.php`.
- `ApiGenerator`: crea el controlador de un endpoint de la API y registra su ruta y recurso en `Init.php`.
- `ZipGenerator`: empaqueta el plugin respetando `.zipignore` (glob convertido a regex, con `!` para negar).
- `UpdateTranslations`: descarga las traducciones de facturascripts.com (ver
  [decisión 0005](Decisiones/0005-idiomas-desde-facturascripts-com.md)).
- `RunTests`: copia el plugin al core indicado, ejecuta `Test/install-plugins.php` y `phpunit-plugins.xml` del core por
  cada subcarpeta de `Test/` del plugin, y limpia al terminar.
- `Patches/TerminalPatch.php`: ver [decisión 0002](Decisiones/0002-parche-de-terminal.md).

Casi todo es estático (`Utils`, `FileGenerator`, `FileUpdater`, `InitEditor`...): el estado (carpeta de trabajo,
salida, avisos acumulados) vive en propiedades estáticas, lo que obliga a reiniciarlo en los tests.

### Plantillas (`samples/`)

Todo archivo que fsmaker crea sale de un `*.sample` (controladores, workers, mods, migraciones, `AGENTS.md`,
workflows...). Se rellenan con `strtr()` y marcadores como `[[NAME]]` o `[[INTRO]]`. Los modelos, tablas XML y XMLView
**no** salen de plantilla: `FileGenerator` los compone por código a partir de las `Column`.

### Dónde se ejecuta

Siempre en la carpeta actual, que debe ser un plugin o, según el comando, el core. Con `run-tests` se pasa además la
ruta de un core con `Test/` y PHPUnit instalados.

## Por qué

- Un único archivo `fsmaker.php` de unas 900 líneas, con un `switch` y funciones sueltas, fue creciendo desde 2021 y se
  fue dividiendo: `Column`, `FileGenerator` y `FileUpdater` salieron en `8c75a95` (2024-07) y los comandos en `95de33c`
  (2026-02), ver [decisión 0001](Decisiones/0001-symfony-console.md).
- Las plantillas se separaron del código desde el principio (`03c64c8`, 2021-08) para no mezclar PHP generado con PHP
  de la herramienta; la carpeta se renombró de `SAMPLES` a `samples` (`0c8b877`).

## Al cambiarlo

- Un comando nuevo: clase en `src/Command/`, alta en `getCommands()`, opciones para uso sin preguntas, fila en la tabla
  del `README.md` y test.
- Una plantilla nueva en `samples/` se copia a plugins de usuarios: revisa que el PHP generado sea válido y use las APIs
  actuales del core.
