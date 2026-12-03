# 0003. `tests.yml` sin `View/**` en `paths-ignore`

- **Contexto**: el 2026-11-19 se unificó el `tests.yml` de los plugins y de la plantilla
  `samples/github-action-test.yml.sample` con `paths-ignore` (traducciones, assets, documentación, configuración de IA,
  `facturascripts.ini`, npm, `.gitignore`, `.zipignore` y `release.yml`), `concurrency`, `workflow_dispatch` y
  `timeout-minutes: 30`. Sigue la idea del PR del core NeoRazorX/facturascripts#2091.
- **Decisión** (2026-11-20, Daniel): `View/**` **no** se excluye, aunque un commit que solo cambie un Twig lance los
  tests. Es el criterio del core, cuyos tests renderizan plantillas.
- **Consecuencias**: que se lancen los tests al cambiar solo un Twig es lo previsto. No añadas `View/**` sin preguntar.
  Antes de dar por malo el filtro, revisa todos los archivos del push (`git diff --name-only before..after`): GitHub los
  evalúa juntos y no solo el último commit.
