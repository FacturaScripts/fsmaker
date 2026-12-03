# 0005. La lista de idiomas de `translations` sale de facturascripts.com

- Fecha: 2026-10-23
- Commits: `823a73f`
- Estado: vigente

## Contexto

`fsmaker translations` descargaba los JSON de una lista fija de idiomas (`UpdateTranslations::TRANSLATIONS`). Cada
idioma nuevo de la web (por ejemplo `nl_NL`) exigía publicar otra versión de fsmaker.

## Decisión

`UpdateTranslations::getLanguages()` pide los códigos a `/traducciones?action=json-languages` (espera máxima de 10 s) y
`parseLanguages()` los valida (`^[a-zA-Z0-9_-]{1,8}$`). Si la petición falla o la respuesta no es un objeto JSON, usa
la lista fija como respaldo. La lista fija sigue sirviendo para crear los JSON iniciales de un plugin nuevo
(`create()`).

## Consecuencias

Los idiomas nuevos llegan sin actualizar fsmaker. Si cambia el formato de la respuesta de la web, el comando cae al
respaldo sin avisar del motivo más que con un mensaje genérico. `getLanguages()` y `parseLanguages()` son públicos para
poder probarlos sin red.
