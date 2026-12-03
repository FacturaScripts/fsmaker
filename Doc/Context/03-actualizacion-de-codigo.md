# Actualización de código (`upgrade`)

`fsmaker upgrade` y `upgrade-bs5` migran un plugin antiguo a las APIs actuales de FacturaScripts usando `FileUpdater`.
Es la parte más frágil del programa: reescribe código de usuarios con cadenas y cuenta de paréntesis, no con un parser.

## Cómo es hoy

- `upgradePhpFiles()`: añade tipos de retorno (`clear(): void`, `init(): void`, `update(): void`, `uninstall(): void`,
  `onChange(string $field): bool`...), convierte `DataBaseWhere` (tabla `WHERE_FACTORY_MAP`) y `loadFromCode()` a
  `Where`/`DbQuery`, migra `addButton($vista, [...])` a `tab($vista)->addButton([...])`, sustituye clases eliminadas o
  movidas (`use` de modelos, `AjaxForms`, `HttpFoundation`, `self::$dataBase` por `self::db()`), actualiza los mods de
  `Calculator` y reescribe llamadas con `replaceMethodCall()`, que cuenta paréntesis y comillas escapadas.
- `upgradeTwigFiles()`, `upgradeXmlFiles()` y `upgradeIniFile()` (sube `min_version` de `facturascripts.ini`).
- `upgradeBootstrap5()`: vistas de Bootstrap 4 a 5, incluidos iconos, `btn-block` por `w-100` y atributos `data-*`.
  Ignora los XML de `Table/` (`filterTableFiles()`).
- `flushWarnings()`: imprime los avisos acumulados de lo que no se puede migrar solo y requiere revisión manual.
- `InitEditor` modifica el `Init.php` (registro de extensiones, mods y workers): localiza la función ignorando espacios,
  analiza llaves, y respeta la indentación incluso en funciones vacías.

## Por qué

Cada cambio de API del core (`2022`, `2024.93`, `2025`, el paso a `Where`/`DbQuery`) añadió reglas: `upgrade` nació en
`77d03ff` (2023-11), los iconos en `9dfa1fe`, Bootstrap 5 en `44fd2a0`, y el sistema de avisos en `bbbd7f4` (2026-06).
El mismo tipo de fallo se repite en el historial: una regla demasiado amplia toca código ajeno.

- `clear()` con `void`: cinco commits seguidos en 2025-08 (`91b77a0`, `e772787`, `6134afb`, `6eded70`, `9386c19`) para
  no añadirlo a métodos homónimos de otras clases ni duplicarlo; otro más en 2026-02 (`8335b82`).
- `upgrade-bs5` modificaba los XML de `Table/` (`429b995`).
- Comillas escapadas y paréntesis anidados rompían la migración (`36fe9b3`, que añadió el test de archivos de muestra).
- Un `endLastUse` problemático (`f36748f`) y la necesidad de validar el uso de `Tools` antes de añadir el `use`
  (`d2a632f`).

## Al cambiarlo

Los casos difíciles están como archivos de entrada en `tests/SampleFiles/` y cubiertos por
`tests/FileUpdaterUpgradeTest.php`: al corregir un fallo de migración, añade antes el caso ahí. Comprueba siempre que la
regla es **idempotente** (ejecutar `upgrade` dos veces no debe cambiar nada más) y que no toca archivos fuera de la
carpeta esperada (`Model/`, `Controller/`, `Table/`...).
