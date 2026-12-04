---
title: "Implantació d'aplicacions web"
weight: 1
bookToc: true
---

# Implantació d'aplicacions web

Apunts i pràctiques del mòdul **0376 Implantació d'aplicacions web**, del segon curs del **CFGS en Administració de Sistemes Informàtics en Xarxa** (Reial decret 1629/2009), curs **2026/27**. L'objectiu és que sàpies **preparar, posar en marxa, administrar, adaptar i protegir** les aplicacions web d'una organització: el servidor amb PHP i base de dades, les aplicacions pròpies, els gestors de continguts i l'ofimàtica web.

| Característica | Valor |
|---|---|
| **Durada** | **133 hores** · 4 h setmanals · 6 ECTS (≈ 44 h de teoria i 89 h de pràctiques) |
| **Resultats d'aprenentatge** | 7 (RA1 a RA7). Consulta la [guia](/guia/ra-ce/) |
| **Sistema de referència** | Debian 13 amb Apache 2.4, PHP 8.4 (PHP-FPM) i MariaDB 11.8 |
| **Ferramentes** | Docker Compose · WP-CLI · Composer · mkcert · Adminer · Nextcloud · Collabora Online · Git |
| **Projecte comú** | [FogueraAlacant: la web, l'aplicació de socis i la intranet d'una foguera](/guia/proyecto-foguera/) |

> [!NOTE]
> L'administrador d'aplicacions web no programa l'aplicació des de zero, però ha d'**entendre el seu codi** prou per a instal·lar-la, configurar-la, protegir-la, diagnosticar-ne els errors i adaptar-la. Per això el mòdul combina sistemes (servidors, permisos, TLS, còpies) amb programació de servidor (PHP i SQL).

## El fil del mòdul

```mermaid
flowchart LR
    A[Servidor d'aplicacions<br/>Apache · PHP · MariaDB<br/>UD01] --> B[Programar en PHP<br/>formularis · sessions<br/>UD02]
    B --> C[PHP amb base de dades<br/>PDO · CRUD · seguretat<br/>UD03]
    A --> D[Implantar un CMS<br/>WordPress · Joomla<br/>UD04]
    D --> E[Administrar el CMS<br/>usuaris · còpies · RSS<br/>UD05]
    C --> F[Adaptar el CMS<br/>tema fill · plugin<br/>UD06]
    E --> F
    A --> G[Ofimàtica web<br/>Nextcloud · Collabora<br/>UD07]
```

## Unitats didàctiques

Cada unitat té una pàgina de **teoria** (conceptes, comparatives i autoavaluació), una d'**exemples resolts** (casos concrets amb el seu codi i la seua eixida) i una de **pràctiques** classificades en **guiades**, **autònomes**, **reptes** i **tasca del projecte**, amb la seua fitxa de durada, dificultat, RA/CA, programari i lliurament.

<div class="sad-cards">
  <div class="sad-card"><span class="sad-card-ra">RA1 · 20 h</span><h3>UD01 · Servidors d'aplicacions web</h3><p>Arquitectura client-servidor, HTTP, Apache i Nginx, PHP-FPM, MariaDB, hosts virtuals, HTTPS, permisos i piles integrades.</p><div class="sad-card-links"><a href="ud01-servidores-web/ud01-teoria/">Teoria</a> · <a href="ud01-servidores-web/ud01-ejemplos/">Exemples</a> · <a href="ud01-servidores-web/ud01-practicas/">Pràctiques</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA5 · 30 h</span><h3>UD02 · Programació en PHP</h3><p>Llenguatges de servidor, sintaxi, estructures de control, funcions, formularis, galetes, sessions, autenticació i configuració de l'intèrpret.</p><div class="sad-card-links"><a href="ud02-php/ud02-teoria/">Teoria</a> · <a href="ud02-php/ud02-ejemplos/">Exemples</a> · <a href="ud02-php/ud02-practicas/">Pràctiques</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA6 · 24 h</span><h3>UD03 · PHP i bases de dades</h3><p>PDO, consultes preparades, CRUD, injecció SQL, contrasenyes, transaccions, gestió d'errors i proves de rendiment.</p><div class="sad-card-links"><a href="ud03-php-bases-datos/ud03-teoria/">Teoria</a> · <a href="ud03-php-bases-datos/ud03-ejemplos/">Exemples</a> · <a href="ud03-php-bases-datos/ud03-practicas/">Pràctiques</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA2 · 16 h</span><h3>UD04 · Implantar gestors de continguts</h3><p>Tipus de CMS i llicències, requisits, instal·lació de WordPress i Joomla, seguretat integrada, proves i publicació amb HTTPS.</p><div class="sad-card-links"><a href="ud04-implantacion-cms/ud04-teoria/">Teoria</a> · <a href="ud04-implantacion-cms/ud04-ejemplos/">Exemples</a> · <a href="ud04-implantacion-cms/ud04-practicas/">Pràctiques</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA3 · 16 h</span><h3>UD05 · Administrar gestors de continguts</h3><p>Usuaris i rols, plugins i temes, còpies de seguretat, importar i exportar, sindicació RSS, actualitzacions i informes d'accés.</p><div class="sad-card-links"><a href="ud05-administracion-cms/ud05-teoria/">Teoria</a> · <a href="ud05-administracion-cms/ud05-ejemplos/">Exemples</a> · <a href="ud05-administracion-cms/ud05-practicas/">Pràctiques</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA7 · 15 h</span><h3>UD06 · Adaptar gestors de continguts</h3><p>Estructura de directoris, tema fill, hooks, shortcodes, tipus de contingut i un plugin propi, verificats i documentats amb Git.</p><div class="sad-card-links"><a href="ud06-adaptacion-cms/ud06-teoria/">Teoria</a> · <a href="ud06-adaptacion-cms/ud06-ejemplos/">Exemples</a> · <a href="ud06-adaptacion-cms/ud06-practicas/">Pràctiques</a></div></div>
  <div class="sad-card"><span class="sad-card-ra">RA4 · 12 h</span><h3>UD07 · Ofimàtica web</h3><p>Nextcloud i Collabora Online, usuaris i grups, LDAP, 2FA, compartició, treball col·laboratiu, documentació i pràctica final.</p><div class="sad-card-links"><a href="ud07-ofimatica-web/ud07-teoria/">Teoria</a> · <a href="ud07-ofimatica-web/ud07-ejemplos/">Exemples</a> · <a href="ud07-ofimatica-web/ud07-practicas/">Pràctiques</a></div></div>
</div>

## Relació entre unitats i resultats d'aprenentatge

| Unitat | RA1 | RA2 | RA3 | RA4 | RA5 | RA6 | RA7 | Hores |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|--:|
| UD01 Servidors d'aplicacions web | ● | | | | ○ | | | 20 |
| UD02 Programació en PHP | ○ | | | | ● | | | 30 |
| UD03 PHP i bases de dades | ○ | | | | ○ | ● | | 24 |
| UD04 Implantar gestors de continguts | ○ | ● | | | | | | 16 |
| UD05 Administrar gestors de continguts | | ○ | ● | | | | | 16 |
| UD06 Adaptar gestors de continguts | | | ○ | | | | ● | 15 |
| UD07 Ofimàtica web | ○ | | | ● | | | | 12 |
| **Total** | | | | | | | | **133** |

● contribució principal · ○ contribució secundària. L'ordre de les unitats no seguix la numeració dels RA: primer es prepara el servidor i s'aprén PHP, perquè sense això no s'entén el que fa un gestor de continguts ni es pot adaptar. El detall per criteri és en [Resultats d'aprenentatge i criteris d'avaluació](/guia/ra-ce/).

## Com llegir estos apunts

> [!TIP]
> **Consell.** Una manera més còmoda, més segura o més professional de fer alguna cosa.

> [!WARNING]
> **Atenció.** Un error habitual o una configuració que sol donar problemes.

> [!IMPORTANT]
> **Clau.** Un concepte imprescindible per al resultat d'aprenentatge.

> [!CAUTION]
> **Perill.** Una operació que pot esborrar dades o deixar una aplicació exposada a Internet.

Les ordres s'escriuen **sense indicador de prompt** perquè les pugues copiar tal qual. Les que necessiten privilegis porten `sudo`. Les variables que has de canviar van en majúscules (`$ALUMNO`, `$DOMINIO`). Si es mostra l'eixida esperada, va en un bloc a banda marcat com a `text`. Les versions citades són les de Debian 13 en el curs 2026/27: comprova-les amb `apt policy` o `php -v`, perquè canvien.
