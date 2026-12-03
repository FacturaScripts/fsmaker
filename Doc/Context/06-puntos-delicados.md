# Puntos delicados

Lo que se rompe con facilidad según el código y el historial.

- **Versión duplicada**: `Application::__construct()` (`'2.4.0'`) debe coincidir con el tag y con lo que se anuncie. No
  hay `version` en `composer.json` (se quitó en `5feef16`).
- **Mínimo de PHP**: 8.1 en `composer.json`, `README.md` y la matriz de `tests.yml` (`ec59453`). Se pasó de 8.0 a 8.1
  sin que el commit explique el motivo; el código usa `array_is_list()` (PHP 8.1).
- **Parche de `Terminal`**: sustituye una clase de `laravel/prompts` (`^0.3.10`) en `autoload.files`; una actualización
  de la librería puede dejarlo incompatible ([decisión 0002](Decisiones/0002-parche-de-terminal.md)).
- **Reescritura de código de usuarios** (`FileUpdater`, `InitEditor`): se basa en cadenas y en contar llaves y
  paréntesis. Los fallos del historial son siempre de reglas demasiado amplias o de casos de borde (ver
  [03](03-actualizacion-de-codigo.md)). `Init.php` mal formado detiene la edición con un error, no lo repara.
- **Estado estático**: carpeta de trabajo, salida silenciosa y avisos de `FileUpdater` son estáticos; los tests deben
  reiniciarlos.
- **Red**: `translations` depende de facturascripts.com (lista de idiomas con 10 s de espera y respaldo
  `UpdateTranslations::TRANSLATIONS`); descargar cada idioma no tiene control de error de red.
- **Windows**: no se detecta la falta de terminal (hay que usar `-n`), `stty` no existe fuera de Git Bash/WSL/Cygwin y
  las rutas del zip se normalizan.
- **Plantillas `samples/`**: afectan a todos los plugins nuevos; `github-action-test.yml.sample` mantiene un criterio de
  `paths-ignore` que no hay que cambiar sin preguntar ([decisión 0003](Decisiones/0003-tests-yml-sin-ignorar-view.md)).
- **`tests/README.md`** describe las primeras pruebas de 2025 (clase `fsmaker`, `createPluginAction`) que ya no existen.
