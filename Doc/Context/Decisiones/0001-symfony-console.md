# 0001. Symfony Console como base de los comandos

- Fecha: 2026-02-02
- Commits: `95de33c`, `ec59453`
- Estado: vigente

## Contexto

Hasta la 1.x fsmaker era un único archivo `fsmaker.php` (unas 900 líneas) con un `switch` sobre el primer argumento,
funciones sueltas y scripts de arranque `fsmaker.bat` y `fsmaker.sh`. En 2026-01 se
cambió la entrada por Laravel Prompts (`4d8f830`, `6f6cbe3`) y quedó claro que el menú propio se quedaba corto.

## Decisión

Cada comando es una clase de Symfony Console (`src/Command/<Grupo>/`, atributo `#[AsCommand]`), registrada en
`Application::getCommands()`; `bin/fsmaker` solo arranca esa aplicación. Se obtiene `--help`, autocompletado, salida
coloreada y verbosidad (`-v`). Los datos interactivos se piden con Laravel Prompts. El mismo commit eliminó
`fsmaker.php` y los scripts de shell, y subió el mínimo de PHP a 8.1.

## Consecuencias

Un comando = una clase registrada, probada con `CommandTester`. Como la salida pasa por `Utils::echo()` y el estado es
estático, los tests de comandos reinician `Utils` en cada caso. La 2.0 salió ese mismo día (`v2.0`) como cambio sin
ruptura para el usuario: los nombres de comando se conservaron.
