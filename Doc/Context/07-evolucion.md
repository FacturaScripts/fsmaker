# Evolución de fsmaker

Etapas según los 408 commits (2021-08 a 2026-11) y los tags (`v0.9` a `v2.4`). Solo se cuentan los cambios de enfoque.

## Etapas

| Etapa | Fechas | Qué pasó |
|---|---|---|
| Script único | 2021-08 a 2021-12 (`v0.9`, `v1.0`) | Nace `fsmaker.php` (`3944f08`): un script con menú que crea plugin, modelos, controladores, cron, init, gitignore y extensiones (`e2f6a33`), con plantillas `.sample` (`03c64c8`). Campos pedidos a mano con tipos y claves `serial`. Incluye `fsmaker.bat` para Windows. |
| Mantenimiento | 2022 | Adaptación a FacturaScripts 2022 (`ad2efa8`), test unitarios (`f5e627d`), `zip` (`958d55c`), extender vistas (`5749a38`) y la clase `Columna` con campos por defecto (`6652653`, `e7f840d`). Mínimo 2022.5. |
| Upgrade | 2023-11 a 2024-11 | Aparece `upgrade` (`77d03ff`), con iconos y Bootstrap 5 (`44fd2a0`); se elimina `Toolbox` (`0a707ee`). |
| Librería de Composer | 2024-02 a 2024-07 (`v1.3`) | Se publica como librería con `bin` (`683bba2`), mínimo 2024.5, carpetas `CronJob`, `Mod`, `Worker` y la gran refactorización en `src/Column`, `FileGenerator`, `FileUpdater` (`8c75a95`). |
| Workers, API y tests | 2025-03 a 2025-05 (`v1.4`, `v1.5`) | `worker`, `cronjob`, `InitEditor` (nacido como `InitDetector`, `282acc8`) con tests, `api` (`db8f231`), `translations`, `zip` y `run-tests` refactorizados, GitHub Actions de tests. |
| Upgrade del core 2025 | 2025-08 (`v1.7`, `v1.8`) | Muchas reglas en `FileUpdater` (`clear(): void`, `self::db()`, `Tools`, `all()`...), comando `github-action`. Los tests se borran y se rediseñan (`b91470a`, `d61c31f`). |
| Laravel Prompts y Symfony | 2026-01 a 2026-03 (`v1.9`, `v2.0`, `v2.1`, `v2.2`) | Entrada con Laravel Prompts, migración a Symfony Console ([0001](Decisiones/0001-symfony-console.md)), parche de terminal ([0002](Decisiones/0002-parche-de-terminal.md)), `view`, `mod` (calculadora y HTML), `migration`, PHP 8.5. |
| Workflows y zip | 2026-04 a 2026-07 (`v2.3`) | `github-run`, `release.yml`, `.zipignore`, avisos y reglas nuevas en `upgrade` (`where`, `addButton`, `joinModel`, `Calculator`), tests de comandos y de `FileUpdater`. |
| Agentes e IA | 2026-10 a 2026-11 (`v2.4`) | Lista de idiomas de la web ([0005](Decisiones/0005-idiomas-desde-facturascripts-com.md)), estructura `Doc/` ([0004](Decisiones/0004-estructura-doc-en-plugins.md)), `tests.yml` con `paths-ignore` ([0003](Decisiones/0003-tests-yml-sin-ignorar-view.md)) y modo sin preguntas ([02](02-modo-sin-preguntas.md)). |

## Partes abandonadas o retiradas

- `fsmaker.php`, `fsmaker.bat` y `fsmaker.sh` (`95de33c`).
- La carpeta `samples/ai-core/.claude/docs`, añadida y retirada con un mes de diferencia (`ca9e545`, `a9df7d6`).
- `CalculatorModCommand`, absorbido por `ModCommand` (`995e0a3`).
- Los workflows `quality.yml` y `release.yml` propios, el informe de cobertura y `.github/README.md` (`768a90e`, `b1fc3d8`).
- La constante `FSMAKER_TESTING` para detectar los tests (`424715d`), ya sin uso tras eliminar `fsmaker.php`.

## Por qué

Los motivos de cada cambio están en las decisiones y en los temas enlazados. El historial no explica por qué se subió
el mínimo de PHP de 8.0 a 8.1 ni por qué se borraron y rehicieron los tests en 2025-08.
