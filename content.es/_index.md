---
title: "Implantación de aplicaciones web"
weight: 1
bookToc: true
---

# Implantación de aplicaciones web

Apuntes y prácticas del módulo **0376 Implantación de aplicaciones web**, del segundo curso del **CFGS en Administración de Sistemas Informáticos en Red** (Real Decreto 1629/2009), curso **2026/27**. El objetivo es que sepas **preparar, poner en marcha, administrar, adaptar y proteger** las aplicaciones web de una organización: el servidor con PHP y base de datos, las aplicaciones propias, los gestores de contenidos y la ofimática web.

| Característica | Valor |
|---|---|
| **Duración** | **133 horas** · 4 h semanales · 6 ECTS (≈ 44 h de teoría y 89 h de prácticas) |
| **Resultados de aprendizaje** | 7 (RA1 a RA7). Consulta la [guía](/guia/ra-ce/) |
| **Sistema de referencia** | Debian 13 con Apache 2.4, PHP 8.4 (PHP-FPM) y MariaDB 11.8 |
| **Herramientas** | Docker Compose · WP-CLI · Composer · mkcert · Adminer · Nextcloud · Collabora Online · Git |
| **Proyecto común** | [FogueraAlacant: la web, la aplicación de socios y la intranet de una foguera](/guia/proyecto-foguera/) |

> [!NOTE]
> El administrador de aplicaciones web no programa la aplicación desde cero, pero tiene que **entender su código** lo bastante para instalarla, configurarla, protegerla, diagnosticar sus fallos y adaptarla. Por eso el módulo combina sistemas (servidores, permisos, TLS, copias) con programación de servidor (PHP y SQL).

## El hilo del módulo

```mermaid
flowchart LR
    A[Servidor de aplicaciones<br/>Apache · PHP · MariaDB<br/>UD01] --> B[Programar en PHP<br/>formularios · sesiones<br/>UD02]
    B --> C[PHP con base de datos<br/>PDO · CRUD · seguridad<br/>UD03]
    A --> D[Implantar un CMS<br/>WordPress · Joomla<br/>UD04]
    D --> E[Administrar el CMS<br/>usuarios · copias · RSS<br/>UD05]
    C --> F[Adaptar el CMS<br/>tema hijo · plugin<br/>UD06]
    E --> F
    A --> G[Ofimática web<br/>Nextcloud · Collabora<br/>UD07]
```

## Unidades didácticas

Cada unidad tiene una página de **teoría** (conceptos, comparativas y autoevaluación), una de **ejemplos resueltos** (casos concretos con su código y su salida) y una de **prácticas** clasificadas en **guiadas**, **autónomas**, **retos** y **tarea del proyecto**, con su ficha de duración, dificultad, RA/CE, software y entrega.

<div class="sad-cards">
  <div class="sad-card"><span class="sad-card-ra">RA1 · 20 h</span><h3>UD01 · Servidores de aplicaciones web</h3><p>Arquitectura cliente-servidor, HTTP, Apache y Nginx, PHP-FPM, MariaDB, hosts virtuales, HTTPS, permisos y pilas integradas.</p><div class="sad-card-links"><a href="ud01-servidores-web/ud01-teoria/">Teoría</a> · <a href="ud01-servidores-web/ud01-ejemplos/">Ejemplos</a> · <a href="ud01-servidores-web/ud01-practicas/">Prácticas</a> · <a href="ud01-servidores-web/ud01-juego/">Juego</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA5 · 30 h</span><h3>UD02 · Programación en PHP</h3><p>Lenguajes de servidor, sintaxis, estructuras de control, funciones, formularios, cookies, sesiones, autenticación y configuración del intérprete.</p><div class="sad-card-links"><a href="ud02-php/ud02-teoria/">Teoría</a> · <a href="ud02-php/ud02-ejemplos/">Ejemplos</a> · <a href="ud02-php/ud02-practicas/">Prácticas</a> · <a href="ud02-php/ud02-juego/">Juego</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA6 · 24 h</span><h3>UD03 · PHP y bases de datos</h3><p>PDO, consultas preparadas, CRUD, inyección SQL, contraseñas, transacciones, gestión de errores y pruebas de rendimiento.</p><div class="sad-card-links"><a href="ud03-php-bases-datos/ud03-teoria/">Teoría</a> · <a href="ud03-php-bases-datos/ud03-ejemplos/">Ejemplos</a> · <a href="ud03-php-bases-datos/ud03-practicas/">Prácticas</a> · <a href="ud03-php-bases-datos/ud03-juego/">Juego</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA2 · 16 h</span><h3>UD04 · Implantar gestores de contenidos</h3><p>Tipos de CMS y licencias, requisitos, instalación de WordPress y Joomla, seguridad integrada, pruebas y publicación con HTTPS.</p><div class="sad-card-links"><a href="ud04-implantacion-cms/ud04-teoria/">Teoría</a> · <a href="ud04-implantacion-cms/ud04-ejemplos/">Ejemplos</a> · <a href="ud04-implantacion-cms/ud04-practicas/">Prácticas</a> · <a href="ud04-implantacion-cms/ud04-juego/">Juego</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA3 · 16 h</span><h3>UD05 · Administrar gestores de contenidos</h3><p>Usuarios y roles, plugins y temas, copias de seguridad, importar y exportar, sindicación RSS, actualizaciones e informes de acceso.</p><div class="sad-card-links"><a href="ud05-administracion-cms/ud05-teoria/">Teoría</a> · <a href="ud05-administracion-cms/ud05-ejemplos/">Ejemplos</a> · <a href="ud05-administracion-cms/ud05-practicas/">Prácticas</a> · <a href="ud05-administracion-cms/ud05-juego/">Juego</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA7 · 15 h</span><h3>UD06 · Adaptar gestores de contenidos</h3><p>Estructura de directorios, tema hijo, hooks, shortcodes, tipos de contenido y un plugin propio, verificados y documentados con Git.</p><div class="sad-card-links"><a href="ud06-adaptacion-cms/ud06-teoria/">Teoría</a> · <a href="ud06-adaptacion-cms/ud06-ejemplos/">Ejemplos</a> · <a href="ud06-adaptacion-cms/ud06-practicas/">Prácticas</a> · <a href="ud06-adaptacion-cms/ud06-juego/">Juego</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA4 · 12 h</span><h3>UD07 · Ofimática web</h3><p>Nextcloud y Collabora Online, usuarios y grupos, LDAP, 2FA, compartición, trabajo colaborativo, documentación y práctica final.</p><div class="sad-card-links"><a href="ud07-ofimatica-web/ud07-teoria/">Teoría</a> · <a href="ud07-ofimatica-web/ud07-ejemplos/">Ejemplos</a> · <a href="ud07-ofimatica-web/ud07-practicas/">Prácticas</a> · <a href="ud07-ofimatica-web/ud07-juego/">Juego</a></div></div>
</div>

## Tu progreso

Cada unidad tiene un **juego** con tres retos: quiz, parejas y caza de errores. Complétalos para ganar su medalla y subir de nivel. Las marcas se guardan solo en este navegador.

{{< progreso >}}

## Relación entre unidades y resultados de aprendizaje

| Unidad | RA1 | RA2 | RA3 | RA4 | RA5 | RA6 | RA7 | Horas |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|--:|
| UD01 Servidores de aplicaciones web | ● | | | | ○ | | | 20 |
| UD02 Programación en PHP | ○ | | | | ● | | | 30 |
| UD03 PHP y bases de datos | ○ | | | | ○ | ● | | 24 |
| UD04 Implantar gestores de contenidos | ○ | ● | | | | | | 16 |
| UD05 Administrar gestores de contenidos | | ○ | ● | | | | | 16 |
| UD06 Adaptar gestores de contenidos | | | ○ | | | | ● | 15 |
| UD07 Ofimática web | ○ | | | ● | | | | 12 |
| **Total** | | | | | | | | **133** |

● contribución principal · ○ contribución secundaria. El orden de las unidades no sigue la numeración de los RA: primero se prepara el servidor y se aprende PHP, porque sin eso no se entiende lo que hace un gestor de contenidos ni se puede adaptar. El detalle por criterio está en [Resultados de aprendizaje y criterios de evaluación](/guia/ra-ce/).

## Cómo leer estos apuntes

> [!TIP]
> **Consejo.** Una forma más cómoda, más segura o más profesional de hacer algo.

> [!WARNING]
> **Atención.** Un error habitual o una configuración que suele dar problemas.

> [!IMPORTANT]
> **Clave.** Un concepto imprescindible para el resultado de aprendizaje.

> [!CAUTION]
> **Peligro.** Una operación que puede borrar datos o dejar una aplicación expuesta en Internet.

Las órdenes se escriben **sin indicador de prompt** para que puedas copiarlas tal cual. Las que necesitan privilegios llevan `sudo`. Las variables que tienes que cambiar van en mayúsculas (`$ALUMNO`, `$DOMINIO`). Si se muestra la salida esperada, va en un bloque aparte marcado como `text`. Las versiones citadas son las de Debian 13 en el curso 2026/27: compruébalas con `apt policy` o `php -v`, porque cambian.
