# fsmaker: contexto del equipo

Esta carpeta guarda **por qué el código es como es**: las decisiones que no se ven leyendo una sola clase, para que
todo el equipo y los agentes trabajen con el mismo contexto. Lee este índice y abre solo el tema o la decisión que
necesites.

Se puede dividir en tantos archivos y subcarpetas como haga falta; este índice dice qué hay en cada uno y se actualiza
en el mismo trabajo que cambia el código.

## Temas

- [01-arquitectura.md](01-arquitectura.md): piezas del programa, comandos, clases de apoyo y plantillas.
- [02-modo-sin-preguntas.md](02-modo-sin-preguntas.md): cómo se usa fsmaker sin terminal (agentes, scripts y CI).
- [03-actualizacion-de-codigo.md](03-actualizacion-de-codigo.md): `upgrade`, `FileUpdater` e `InitEditor`, la migración de plugins antiguos.
- [04-pruebas-y-ci.md](04-pruebas-y-ci.md): tests PHPUnit y el workflow de GitHub Actions.
- [05-generacion-de-codigo.md](05-generacion-de-codigo.md): qué crea cada comando de creación y de dónde sale cada archivo.
- [06-puntos-delicados.md](06-puntos-delicados.md): lo que se rompe con facilidad (versiones, parche, reescritura de código, Windows).
- [07-evolucion.md](07-evolucion.md): etapas del proyecto de 2021 a la 2.4 y partes abandonadas.

## Decisiones

- [0001-symfony-console.md](Decisiones/0001-symfony-console.md): fsmaker 2.0 pasa a Symfony Console.
- [0002-parche-de-terminal.md](Decisiones/0002-parche-de-terminal.md): parche de `Laravel\Prompts\Terminal` por fallos de `stty`.
- [0003-tests-yml-sin-ignorar-view.md](Decisiones/0003-tests-yml-sin-ignorar-view.md): `View/**` no se excluye de los tests.
- [0004-estructura-doc-en-plugins.md](Decisiones/0004-estructura-doc-en-plugins.md): los plugins nuevos nacen con `Doc/`, `AGENTS.md` y `CLAUDE.md`.
- [0005-idiomas-desde-facturascripts-com.md](Decisiones/0005-idiomas-desde-facturascripts-com.md): la lista de idiomas de `translations` sale de la web.
