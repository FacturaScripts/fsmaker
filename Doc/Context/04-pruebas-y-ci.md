# Pruebas y CI

## Cómo es hoy

- PHPUnit 9.6: `composer test` (o `composer test-coverage`). `phpunit.xml` convierte avisos y deprecaciones en fallos
  (`failOnWarning`, `convertDeprecationsToExceptions`). Esta carpeta no es el core ni un plugin: no uses los scripts
  `test-core.sh` / `test-plugins.sh`.
- `tests/CommandTestCase` crea una carpeta temporal aislada por test (`sys_get_temp_dir()`), silencia la salida y
  simula los prompts de texto con una cola de respuestas (`self::$inputs`).
- Hay un archivo de test por comando (`ApiCommandTest`, `CronCommandTest`, `DocsCommandTest`...), `ColumnSpecTest`,
  `NonInteractiveCommandsTest` (modo sin preguntas), `FileUpdaterUpgradeTest` (con `tests/SampleFiles/`),
  `ZipGeneratorTest`, `UpdateTranslationsTest` y pruebas de extremo a extremo de la creación de plugins.
- `.github/workflows/tests.yml` ejecuta los tests en PHP 8.1 a 8.5, tras `composer validate --strict`. Se lanza en
  `push` y `pull_request` a `main` y `develop`, y a mano (`workflow_dispatch`).
- `paths-ignore` evita lanzarlo si solo cambian documentación (`**.md`, `LICENSE`) o configuración de IA (`.claude`,
  `.agents`, `.codex`). `concurrency` cancela la ejecución anterior de la misma rama y el job tiene 30 minutos máximo.
- La plantilla que fsmaker da a los plugins es `samples/github-action-test.yml.sample` y sigue el mismo criterio
  ([decisión 0003](Decisiones/0003-tests-yml-sin-ignorar-view.md)). `github-action` genera además el workflow de
  *release* (`samples/github-action-release.yml.sample`) y `github-run` lanza un workflow elegido con `gh`.

## Por qué

- Los tests se eliminaron en 2025-08 (`b91470a`) y se rediseñaron el mismo día (`d61c31f`) con pruebas de integración
  de la creación de plugins; los de comandos llegaron con la migración a Symfony y en 2026-06 (`ef83d07`).
- La matriz de PHP creció a medida que se subió el mínimo (8.0 en `0f66d1f`, 8.1 en `ec59453`) y con cada versión nueva
  (8.4 en `ed01199`, 8.5 en `e0b103f`/`363d40d`). Costó una docena de commits de «fix» en 2025-05 compatibilizar
  PHPUnit y la reflexión entre versiones.
- Se retiró el informe de cobertura del CI (`768a90e`) y los workflows `quality` y `release` propios.

## Al cambiarlo

- Un fallo de migración se reproduce primero en `tests/SampleFiles/`.
- Los tests no deben tocar el directorio real ni la red: `UpdateTranslations` recibe la URL por parámetro para
  probarse con respuestas simuladas.
