# Modo sin preguntas

Desde la 2.4.0 **todos** los comandos que preguntan algo aceptan esos datos como opciones (`--name`, `--fields`,
`--type`...). Lo que se pasa por opción no se pregunta; lo que falta se pregunta como siempre.

## Cómo es hoy

- `Application::doRun()` desactiva la interactividad cuando STDIN no es una terminal (agentes de IA, scripts, CI) y se
  respeta `--no-interaction` (`-n`, definida en `getDefaultInputDefinition()`). En Windows no se detecta la falta de
  terminal (Git Bash/mintty no se identifican como tal): allí hay que pasar siempre `-n`.
- `BaseCommand` ofrece `askText()`, `askChoice()`, `askFlag()` y `askFields()`: leen la opción y, si no está, preguntan.
  Sin interactividad, un dato obligatorio ausente o inválido lanza `InputException`; `BaseCommand::run()` la convierte en
  un mensaje, código de salida 1 y **ningún archivo creado**.
- Sin terminal, `--menu` vale `admin`, `--title` el nombre del modelo y las opciones sin valor que no se pasan se
  entienden como «no».
- `--fields` usa `Column::fromSpec()` con el formato `nombre:tipo[(longitud)][!][*]` (`!` obligatorio, `*` clave
  primaria) y `--default-fields` añade los campos por defecto. `fromSpec()` rechaza campos repetidos, longitudes
  inválidas y trata los campos numéricos sin límites.
- Los prompts usan Laravel Prompts con un *fallback* de Symfony (`SymfonyStyle`) definido en `Application::doRun()`
  para Windows y para los tests; traduce al español el mensaje de valor inválido.
- La tabla de opciones de cada comando está en el `README.md`.

## Por qué

Los agentes de IA, los scripts y el CI no tienen terminal y no podían responder a las preguntas (`141f7e9`,
2026-11-30). El formato de `--fields` parte del PR #100 del repositorio, corregido en ese commit (numéricos sin
límites, `float` con decimales, repetidos, longitudes). El mismo commit corrigió `fsmaker <comando> --help`, el worker
(eventos de modelo y personalizado a la vez) y `migration` cuando la migración ya existe.

## Al cambiarlo

- Al añadir un dato interactivo, añade su opción (`addOption`), léelo con `ask*()`, actualiza la tabla del `README.md` y
  pruébalo en `tests/NonInteractiveCommandsTest.php`.
- No leas del terminal directamente (`readline`, `fgets(STDIN)`): rompería el modo sin preguntas.
- Si cambias algo de los *fallbacks*, prueba en una terminal real, en un contenedor sin TTY y en Windows.
