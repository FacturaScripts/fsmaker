# Generación de código de plugins

Qué hace fsmaker al crear un plugin, un modelo o una extensión y de dónde sale cada archivo.

## Cómo es hoy

- `plugin`: crea la carpeta con `facturascripts.ini`, `Init.php`, `Cron.php`, `.gitignore`, las carpetas habituales
  (`Assets`, `Controller`, `Data`, `Extension/*`, `Model/Join`, `Table`, `Translation`, `View`, `XMLView`, `Test/main`,
  `CronJob`, `Mod`, `Worker`) cada una con un `.gitignore` vacío para que git las suba, los JSON de `Translation/` (`UpdateTranslations::create()`) y la estructura de documentación
  (`FileGenerator::createDocs()`, [decisión 0004](Decisiones/0004-estructura-doc-en-plugins.md)).
- `model` y `controller`: el modelo se compone en `FileGenerator::createModelByFields()`, la tabla en
  `createTableXmlByFields()` y las vistas en `createXMLViewByFields()`, todo a partir de una lista de `Column`.
  Los controladores salen de `samples/*Controller.php.sample`. Los campos se piden con `Column::askMulti()` o se pasan
  con `--fields`; `defaultFields()` añade los campos habituales (`id`, `creation_date`, `last_update`, `nick`, `last_nick`...) tras
  preguntarlo.
- `Column` impone restricciones: nombres no permitidos, una sola clave primaria `serial` y otros límites
  (`a376b4d`, `70d173e`); `nick` y `lastnick` se pintan como `select` (`c311c4a`).
- `extension`: crea extensiones de modelo, controlador, tabla o XMLView y las registra en `Init.php` con `InitEditor`.
- `worker`, `cronjob`, `cron`, `mod`, `migration`, `api`: crean la clase desde su plantilla y editan `Init.php` o `Cron.php`
  cuando hace falta (`CronJob`: `updateCron` añade la llamada a `Cron.php`, `52c10df`, `2a1d41d`).
- `view`: crea una plantilla Twig vacía de ejemplo en `View/` (o `Core/View/` en el core) y falla si ya existe.
- `test`: crea `Test/main/*Test.php`. `run-tests <ruta del core>` los ejecuta (ver [04](04-pruebas-y-ci.md)).
- `zip`: genera `<nombre>.zip`, excluye archivos basura de macOS y Windows (`.DS_Store`, `Thumbs.db`...; `8e80897`),
  normaliza los separadores para Windows (`e6aec0a`) y lee `.zipignore` con sintaxis tipo `.gitignore` (`2172715`).
- `translations`: descarga los JSON de facturascripts.com, medio segundo entre peticiones (`a000a3d`).
- `github-action` / `github-run`: workflows de tests y de *release* y su lanzamiento con `gh` (`348f085`, `5ade1de`).
- `docs`: completa `Doc/`, `AGENTS.md` y `CLAUDE.md` sin sobrescribir nada.

## Por qué

- No se generan comentarios para que el usuario decida qué borrar: se quitó el código comentado de las plantillas porque
  el usuario debe borrar lo que no use (`a848f10`).
- El código generado ya no lleva `declare(strict_types=1)` (`26def3c`) y se actualizó a cada versión del core
  (2022: `ad2efa8`; mínimo 2024.5: `585d69b`; `Tools`, `Where`, `DbQuery`...).
- Hubo que corregir varias veces los espacios de nombres al crear modelos, el `Init.php` y los cronjobs
  (`1c640c2`, `e0bc60c`, `c3ad0d3`), y la inserción en `Init.php` cuando está vacío (`fcad8bb`).

## Al cambiarlo

- Cambiar una plantilla o `FileGenerator` cambia lo que se entrega a todos los plugins nuevos: genera un plugin de
  prueba y comprueba que el PHP resultante es válido (`php -l`) y arranca en un core actual.
- `Column` genera a la vez tabla, modelo y vista: un tipo nuevo se añade en sus cuatro generadores y en `fromSpec()`.
