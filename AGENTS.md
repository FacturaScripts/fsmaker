fsmaker es una herramienta de línea de comandos (PHP 8.1+, Symfony Console y Laravel Prompts) que genera y actualiza la estructura de plugins de FacturaScripts: plugins, modelos, controladores, extensiones, workers, tests, migraciones, traducciones, zips y más. No es un plugin: se instala con `composer global require facturascripts/fsmaker` y se ejecuta con `fsmaker`.

Antes de tocar nada lee [`Doc/Context/README.md`](Doc/Context/README.md): es el índice del contexto (temas y
decisiones) y dice qué archivo abrir para cada tema; no hace falta leerlo todo.

## Cómo trabajar en este repositorio

- Código en `src/` (namespace `fsmaker\`): un comando por clase en `src/Command/<Grupo>/`, la generación de archivos en
  `FileGenerator`, la migración de código antiguo en `FileUpdater` y las plantillas en `samples/*.sample`.
- Tests con PHPUnit 9.6: `composer test` (o `./vendor/bin/phpunit`). Esta carpeta no es el core ni un plugin, así que
  no uses los scripts `test-core.sh` / `test-plugins.sh`.
- Todo comando debe poder usarse sin preguntas (opciones y `--no-interaction`); al añadir un dato interactivo, añade
  también su opción y actualiza la tabla del `README.md`.
- Las plantillas de `samples/` se copian a los plugins de los usuarios: un cambio en ellas se nota en todos.
- `Doc/` documenta fsmaker como herramienta; `README.md` es la guía de uso pública.

## Documentación

| Ruta | Para quién | Qué guarda |
|---|---|---|
| [`Doc/User/`](Doc/User/) | Quien usa el programa | Páginas `.md` que explican cómo se usa |
| [`Doc/Dev/`](Doc/Dev/) | Quien programa | Páginas `.md` que explican cómo personalizarlo desde otro plugin |
| [`Doc/Context/`](Doc/Context/) | El equipo y los agentes | Por qué el código es como es: las decisiones tomadas, con su índice en `README.md` |
| [`Doc/Assets/`](Doc/Assets/) | Toda la documentación | Imágenes, vídeos y otros archivos enlazados desde las páginas |
| [`Doc/forja.json`](Doc/forja.json) | La forja de facturascripts.com | Datos de cada página de `User` y `Dev` para publicarlas |

- La documentación se actualiza en el mismo trabajo que cambia el código; una decisión nueva se anota en
  `Doc/Context/` y en su índice.
- `Doc/forja.json` agrupa en `User` y `Dev` las páginas de esas carpetas por su nombre de archivo, con campos
  opcionales: `title`, `title_short`, `permalink` (enlace en la web, máx. 200 caracteres; no se puede cambiar una vez
  publicada la página), `parent`, `ordernum`, `youtubeid`, `imageurl`, `icon`, `color`, `keywords` y `controllers`
  (máx. 300 caracteres cada uno) y `visibility`.
- `CLAUDE.md` solo importa este archivo (`@AGENTS.md`). Las instrucciones locales que no se versionan van en
  `CLAUDE.local.md` (Claude Code) o `AGENTS.override.md` (Codex).
