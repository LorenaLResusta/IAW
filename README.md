# Implantación de aplicaciones web · Apuntes

Apuntes y prácticas del módulo **0376 Implantación de aplicaciones web** (133 h en la Comunitat Valenciana · 4 h semanales) del **CFGS en Administración de Sistemas Informáticos en Red**, segundo curso ([RD 1629/2009](https://www.boe.es/buscar/act.php?id=BOE-A-2009-18355)), curso 2026/27. Sitio estático con [Hugo](https://gohugo.io/) y el tema [hugo-book](https://github.com/alex-shpak/hugo-book), **en castellano y en valenciano**, con la misma estructura que los repositorios de BBDD-Nube y Contenedores.

## Estructura

```text
content.es/                               castellano
content.val/                              valenciano (mismos ficheros y nombres)
├── _index.md                             portada: unidades, RA y horas
├── guia/                                 RA/CE, temporalización, entorno, proyecto, prácticas y evaluación
├── ud01-servidores-web/                  _index · ud01-teoria · ud01-ejemplos · ud01-practicas   (RA1, 20 h)
├── ud02-php/                             PHP: sintaxis, formularios, sesiones   (RA5, 30 h)
├── ud03-php-bases-datos/                 PDO, CRUD, seguridad y rendimiento     (RA6, 24 h)
├── ud04-implantacion-cms/                tipos, licencias, WordPress, Joomla    (RA2, 16 h)
├── ud05-administracion-cms/              usuarios, plugins, copias, RSS, logs   (RA3, 16 h)
├── ud06-adaptacion-cms/                  tema hijo, hooks, plugin propio        (RA7, 15 h)
└── ud07-ofimatica-web/                   Nextcloud, Collabora, LDAP, 2FA        (RA4, 12 h, práctica final)
data/curriculo.yaml · curriculo_val.yaml  RA y CE del RD 1629/2009 (texto del BOE)
i18n/es.toml · val.toml                   textos de los shortcodes y del tema
layouts/_shortcodes/                      practica, ra, quiz, descarga, figura, sw (bilingües)
static/recursos/foguera/                  esquema.sql y ficheros compose del proyecto FogueraAlacant
```

## Entorno de las prácticas

- Máquina virtual **`iaw-lab`** (Debian 13, 2 CPU, 4 GB, 30 GB) con Apache 2.4, PHP 8.4 (PHP-FPM), MariaDB 11.8, mkcert, Composer y **Docker** con Compose.
- Nombres locales en `/etc/hosts`: `foguera.test`, `socis.foguera.test`, `nuvol.foguera.test`, `office.foguera.test`.
- Proyecto transversal **FogueraAlacant**: la comisión ficticia de una foguera de Alicante, que necesita web, aplicación de socios e intranet, y que se monta unidad a unidad.

## Prácticas

Cada práctica empieza con la ficha `{{< practica ... >}}` (número, tipo, duración, dificultad, RA/CE, software y entrega) y sigue el esquema Objetivo · Desarrollo (`{{% steps %}}`) · Comprobación · Limpieza · Problemas habituales · Ampliación. El atributo `tipo` se escribe siempre en castellano (`Guiada`, `Autónoma`, `Reto`, `Proyecto`); la etiqueta se traduce sola.

## Mantener las dos lenguas

Las páginas de `content.val/` tienen el mismo nombre y ruta que las de `content.es/`. Los bloques de código son idénticos en las dos versiones; si cambias un bloque en castellano, cópialo también en la versión valenciana.

## Uso local

```bash
git submodule update --init --recursive   # descarga el tema hugo-book
hugo server -D                            # http://localhost:1313/IAW/
```

Hace falta **Hugo extended ≥ 0.158** (la Action usa la 0.166). La GitHub Action de `.github/workflows/hugo.yaml` publica el sitio en GitHub Pages al hacer `push` a `main`: en el repositorio, *Settings → Pages → Source: GitHub Actions*.
