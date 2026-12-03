# 0004. Los plugins nuevos nacen con la estructura `Doc/`

- Fecha: 2026-11-19
- Commits: `2d9dd93`, `ca9e545`, `a9df7d6`, `956e8c9`
- Estado: vigente

## Contexto

En 2026-03 se añadió un comando que copiaba a los plugins documentación del core para agentes de IA (`.claude/docs/`,
`ca9e545`). Se retiró un mes después «porque se está desarrollando por otro lado» (`a9df7d6`) y se ignoraron los
archivos de IA en `.gitignore` (`956e8c9`).

## Decisión

Ese otro desarrollo es la estructura `Doc/` de la forja: `fsmaker docs` (y `fsmaker plugin`) crean `Doc/User`,
`Doc/Dev`, `Doc/Assets` (con `.gitkeep`), `Doc/Context/README.md`, `Doc/forja.json`, `AGENTS.md` y un `CLAUDE.md` que solo
importa `@AGENTS.md` (`FileGenerator::createDocs()`, plantillas `samples/AGENTS.md.sample`, `CLAUDE.md.sample`,
`DocContextREADME.md.sample`, `forja.json.sample`). Nunca sobrescribe lo que ya existe y avisa si un `CLAUDE.md` previo
no importa `AGENTS.md`. fsmaker no genera el contenido de `Doc/Context/`: de eso se encarga otra herramienta.

## Consecuencias

`AGENTS.md`, `CLAUDE.md` y `Doc/` se versionan. El `.gitignore` generado (`samples/gitignore.sample`) ignora lo local de
los asistentes: `/.claude/*` (salvo `/.claude/skills`), `/.agents/*` (salvo `/.agents/skills`), `CLAUDE.local.md` y
`AGENTS.override.md`; la regla se ajustó en el mismo commit `2d9dd93`. fsmaker aplica la misma estructura a sí mismo
(`Doc/` de este repositorio).
