# 0002. Parche de `Laravel\Prompts\Terminal`

- Fecha: 2026-02-04
- Commits: `5f7eb3a`
- Estado: vigente

## Contexto

En IDEs, contenedores o ejecuciones con tuberías, `stty -g` falla («Inappropriate ioctl for device») o devuelve
ajustes que no se pueden restaurar, y `fsmaker controller` terminaba con un error de `stty`. En Windows `stty` solo
existe bajo Git Bash, WSL o Cygwin. Ocurrió dos días después de migrar a Symfony Console y Laravel Prompts.

## Decisión

`src/Patches/TerminalPatch.php` (cargado por `autoload.files` de `composer.json`) sustituye la clase `Terminal`:
comprueba si `stty` existe, lo omite si no, captura sus `RuntimeException` y cachea la comprobación. Además
`Application::doRun()` activa el *fallback* de Symfony en Windows (`Prompt::fallbackWhen`).

## Consecuencias

Los prompts siguen funcionando aunque la terminal no permita manipularla. Al actualizar `laravel/prompts`, hay que
revisar que el parche siga siendo compatible. Detalle del problema original en `TERMINAL_FIX.md`. No sustituye a la
detección de falta de terminal del [modo sin preguntas](../02-modo-sin-preguntas.md), que es posterior.
