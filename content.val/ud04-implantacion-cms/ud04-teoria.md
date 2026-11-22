---
title: "UD04 · Teoria"
weight: 1
bookToc: true
---

# UD04 · Implantar gestors de continguts

## Resum del tema

Un gestor de continguts és una aplicació web ja feta —normalment en PHP amb MariaDB, com la que vas programar en la UD03, però molt més gran— que permet a persones sense coneixements tècnics crear i publicar contingut. L'administrador no el programa: el **tria**, l'**instal·la**, el **configura**, l'**assegura**, el **prova** i el **publica**. Esta unitat recorre eixos sis passos.

{{< ra "RA2:a,b,c,d,e,f,g,h" >}}

### Objectius d'aprenentatge

- Valorar quan convé un CMS i quan una altra solució.
- Classificar els gestors segons el tipus de lloc i comparar-los per llicència i característiques.
- Comprovar els requisits i instal·lar un CMS de manera manual, amb WP-CLI i amb contenidors.
- Configurar i personalitzar el lloc i activar-ne els mecanismes de seguretat.
- Provar el funcionament i el rendiment, i publicar-lo amb un domini i HTTPS.

---

## 1. Per a què servix un gestor de continguts (CA RA2.a)

Un CMS (*content management system*) **separa el contingut de la presentació**: els textos i les imatges es guarden en la base de dades, i un **tema** decidix com es mostren. Qui escriu utilitza un editor visual; qui administra, un tauler.

| Opció | Avantatges | Inconvenients | Per a FogueraAlacant |
|---|---|---|---|
| **HTML estàtic** a mà | Ràpid, segur, sense base de dades | Cada canvi requerix algú tècnic | No: la junta vol publicar a soles |
| **Generador de llocs estàtics** (Hugo, Jekyll) | Ràpid i molt segur; ideal per a documentació (estos apunts) | S'edita en Markdown i Git | No per a la junta |
| **CMS** instal·lat (WordPress, Joomla, Drupal) | Publicació senzilla, milers de temes i extensions, control total | Cal mantindre'l i actualitzar-lo; és un objectiu d'atacs | **Sí** |
| **CMS com a servei** (WordPress.com, Wix, Squarespace) | Sense manteniment | Quota mensual, menys control, dades en un altre proveïdor | Possible, però no és l'objectiu del mòdul |
| **Aplicació a mida** | Fa exactament el que es necessita | Cara de desenvolupar i mantindre | Només per a la gestió de socis (UD03) |

> [!IMPORTANT]
> Un CMS és programari que s'executa en **el teu** servidor. Cada plugin i cada tema és codi de tercers amb accés a la base de dades. Triar-ne un és també acceptar la responsabilitat de **mantindre'l actualitzat** mentre estiga publicat.

---

## 2. Tipus de gestors segons el lloc (CA RA2.b)

| Funcionalitat principal | Exemples | Què gestionen |
|---|---|---|
| **Portal, blog, web corporativa** | WordPress, Joomla, Drupal | Pàgines, notícies, menús, formularis |
| **Comerç electrònic** | PrestaShop, WooCommerce (sobre WordPress), Magento Open Source | Catàleg, carret, comandes, pagaments, enviaments |
| **Formació en línia (LMS)** | **Moodle**, Chamilo | Cursos, tasques, qualificacions, fòrums |
| **Wiki** | MediaWiki, DokuWiki, Wiki.js | Documentació col·laborativa amb historial |
| **Fòrum i comunitat** | Discourse, phpBB, Flarum | Debats, moderació, reputació |
| **Gestió documental i intranet** | Nextcloud, Alfresco | Fitxers, documents, col·laboració (UD07) |
| ***Headless*** | Strapi, Directus | Només el contingut, servit per una API a una altra aplicació |

---

## 3. Llicències i característiques (CA RA2.d)

La majoria dels CMS són **programari lliure**: es poden utilitzar, estudiar, modificar i redistribuir. La llicència importa sobretot si **modifiques** el codi i el distribuïxes.

| Llicència | Què exigix | Exemples |
|---|---|---|
| **GPL v2/v3** | Si distribuïxes una versió modificada, amb el codi font i la mateixa llicència | WordPress, Joomla, Drupal, Moodle |
| **AGPL v3** | El mateix, i també si l'oferixes **com a servei per xarxa** | Nextcloud, Discourse |
| **OSL / AFL** | Lliures, amb condicions semblants a la GPL | PrestaShop (nucli OSL 3.0) |
| **Propietària / SaaS** | Ús segons contracte; sense accés al codi | Wix, Squarespace, Shopify |

> [!NOTE]
> Els temes i plugins de WordPress han de respectar la GPL en el seu codi PHP, però molts es venen en versió «prèmium» amb suport i actualitzacions. Pagar per un plugin no el fa més segur: el que compta és que estiga **mantingut**.

Comparativa dels tres CMS generalistes més coneguts:

| | **WordPress** | **Joomla** | **Drupal** |
|---|---|---|---|
| Llenguatge / base de dades | PHP / MariaDB, MySQL | PHP / MariaDB, MySQL, PostgreSQL | PHP / MariaDB, MySQL, PostgreSQL, SQLite |
| Corba d'aprenentatge | Baixa | Mitjana | Alta |
| Extensions | Desenes de milers de plugins i temes | Milers d'extensions | Milers de mòduls |
| Multilingüe | Amb plugin | Integrat | Integrat |
| Control d'accés | Rols predefinits | Grups i nivells d'accés molt fins | Rols i permisos molt fins |
| Per a què destaca | Blogs i webs de tota mena; el més utilitzat amb diferència | Portals amb molts usuaris i permisos | Llocs grans i complexos (administració pública, universitats) |

Per a la web de la foguera es tria **WordPress**: el sap utilitzar molta gent, té temes per a qualsevol cosa i la junta canvia cada pocs anys.

---

## 4. Requisits de funcionament

Abans d'instal·lar es consulten els **requisits oficials** de la versió concreta, perquè canvien. Per a WordPress, en la seua pàgina de requisits:

| Requisit | Què es comprova en `iaw-lab` |
|---|---|
| Versió de PHP recomanada | `php -v` |
| MariaDB o MySQL en versió suportada | `mariadb --version` |
| Extensions de PHP (`mysqli`, `curl`, `gd` o `imagick`, `mbstring`, `xml`, `zip`, `intl`…) | `php -m` |
| HTTPS | Certificat de la UD01 |
| Mòdul de reescriptura d'URL | `mod_rewrite` en Apache (per als enllaços permanents) |
| Memòria de PHP | `memory_limit` ≥ 128 M |

---

## 5. Instal·lació (CA RA2.c)

| Mètode | Com | Quan |
|---|---|---|
| **Manual** | Descarregar, descomprimir en el `DocumentRoot`, crear la base de dades, assistent web | Entendre el que passa; servidors sense Docker |
| **WP-CLI** | `wp core download`, `wp config create`, `wp core install` | Automatitzar, repetir, administrar per SSH |
| **Contenidors** | Imatge oficial `wordpress` + `mariadb` en un `compose.yaml` | Instal·lació reproduïble i aïllada; el que utilitzarem en el projecte |
| **Instal·lador de l'allotjament** (Softaculous, Installatron) | Un clic en el tauler del proveïdor | Allotjament compartit |

En tots els casos es repetixen els mateixos passos lògics:

```mermaid
flowchart LR
    A[Comprovar<br/>requisits] --> B[Crear base de dades<br/>i usuari]
    B --> C[Copiar els fitxers<br/>del CMS]
    C --> D[Configuració<br/>wp-config.php]
    D --> E[Instal·lador:<br/>crea les taules<br/>i l'administrador]
    E --> F[Ajustar permisos<br/>i endurir]
```

El fitxer central de WordPress és **`wp-config.php`**: dades de connexió a la base de dades, **prefix de les taules**, **claus i sals** (cadenes aleatòries que signen les galetes de sessió) i constants de comportament. Conté contrasenyes: permisos `640`, mai en Git.

```php
define( 'DB_NAME', 'wordpress' );
define( 'DB_USER', 'wp' );
define( 'DB_PASSWORD', '...' );
define( 'DB_HOST', 'localhost' );
$table_prefix = 'fg_';
define( 'AUTH_KEY', '...' );          // y las otras siete claves y sales
define( 'DISALLOW_FILE_EDIT', true );  // sin editor de código en el panel
define( 'WP_DEBUG', false );
```

> [!TIP]
> L'instal·lador de WordPress fa el mateix que l'`installa.php` de la pràctica 3.2: crea les taules amb l'usuari que li dones. Mira-les amb `SHOW TABLES` després d'instal·lar: `fg_posts`, `fg_users`, `fg_options`…

---

## 6. Configuració i personalització (CA RA2.e)

| On (WordPress) | Què es configura |
|---|---|
| *Configuració → General* | Títol, descripció, **URL del lloc**, idioma, zona horària, format de data |
| *Configuració → Enllaços permanents* | URL llegibles (`/2027/03/presentacio/` en lloc de `/?p=123`) |
| *Configuració → Lectura* | Portada estàtica o últimes entrades; visibilitat per als cercadors |
| *Configuració → Comentaris* | Si es permeten, moderació (els comentaris oberts atrauen correu brossa) |
| *Aparença → Temes / Editor del lloc* | Tema, colors, tipografia, capçalera, menús, plantilles |
| *Usuaris* | Comptes i rols (més en la UD05) |

I el contingut:

| Tipus | Per a què | Exemple en la foguera |
|---|---|---|
| **Entrada** (*post*) | Contingut amb data, en ordre cronològic, amb categories i etiquetes | Notícies, cròniques dels actes |
| **Pàgina** | Contingut estable, jeràrquic | «La comissió», «Fes-te soci», «Contacte» |
| **Mèdia** | Imatges, PDF, vídeos | Fotos de la plantà, el llibret en PDF |
| **Blocs** | Peces de l'editor (paràgraf, imatge, galeria, columnes) | Galeria de la cremà |

---

## 7. Mecanismes de seguretat integrats (CA RA2.f)

| Mecanisme | WordPress | Joomla |
|---|---|---|
| Usuari administrador amb nom no previsible i contrasenya forta | Es tria en instal·lar (evita `admin`) | Es tria en instal·lar |
| Rols i permisos | Administrador, Editor, Autor, Col·laborador, Subscriptor | Grups i nivells d'accés (ACL) |
| Doble factor (2FA) | Plugin oficial *Two-Factor* | **Integrat** (TOTP, WebAuthn) |
| Actualitzacions automàtiques | De seguretat, activades per defecte; també per a plugins i temes si s'activen | Avisos i actualització en un clic |
| Editor de codi del tauler | Es desactiva amb `DISALLOW_FILE_EDIT` | No editar plantilles en producció |
| Diagnòstic | *Eines → Salut del lloc* | *Sistema → Informació del sistema* |
| Contrasenyes | Resum fort (bcrypt en les versions actuals) | Resum fort |

I el que s'afig des del servidor, com en la UD01: HTTPS, capçaleres, permisos de fitxers (el codi no escrivible pel servidor excepte `wp-content/uploads`), bloquejar `xmlrpc.php` si no s'utilitza, limitar els intents d'accés a `wp-login.php` i no publicar `readme.html` ni la versió.

> [!CAUTION]
> La majoria dels WordPress compromesos no cauen pel nucli, sinó per **plugins i temes desactualitzats o abandonats** i per contrasenyes febles. Instal·la pocs plugins, de fonts oficials, mantinguts i amb moltes instal·lacions actives.

---

## 8. Proves de funcionament i rendiment (CA RA2.g)

| Prova | Com |
|---|---|
| Llista de comprovació funcional | Portada, entrada, pàgina, cerca, enllaços permanents, pujar imatge, formulari de contacte, tancar sessió |
| Salut del lloc | *Eines → Salut del lloc*: estat i informació |
| Errors | `WP_DEBUG_LOG` en desenvolupament; registres d'Apache i de PHP |
| HTTPS i capçaleres | `curl -I`, el cadenat del navegador |
| Rendiment d'una pàgina | Lighthouse en les ferramentes del navegador (rendiment, accessibilitat, bones pràctiques) |
| Càrrega | `ab -n 500 -c 20 https://foguera.test/` abans i després d'activar memòria cau |

Les tècniques de **memòria cau** són les que més milloren el rendiment d'un CMS:

| Memòria cau | Què guarda | Com |
|---|---|---|
| **OPcache** | El PHP ja compilat | Actiu per defecte en PHP-FPM |
| **De pàgina** | L'HTML complet generat | Plugin de memòria cau o servidor intermediari invers |
| **D'objectes** | Resultats de consultes | Redis + plugin |
| **Del navegador** | Imatges, CSS, JS | Capçaleres `Cache-Control` / `Expires` en Apache |

---

## 9. Publicació (CA RA2.h)

Publicar és fer el lloc accessible en el seu **domini definitiu** amb HTTPS. En el projecte, WordPress s'executa en un contenidor que escolta en `127.0.0.1:8080` i **Apache fa de servidor intermediari invers** (*reverse proxy*): rep les peticions HTTPS de `foguera.test` i les passa al contenidor.

```mermaid
flowchart LR
    N[Navegador] -- "https://foguera.test" --> A["Apache (iaw-lab)<br/>TLS · capçaleres · registres"]
    A -- "http://127.0.0.1:8080<br/>X-Forwarded-Proto: https" --> W[Contenidor<br/>wordpress]
    W --> D[(Contenidor<br/>mariadb)]
```

```apache
<VirtualHost *:443>
    ServerName foguera.test
    ServerAlias www.foguera.test
    SSLEngine on
    SSLCertificateFile    /etc/ssl/foguera/foguera.pem
    SSLCertificateKeyFile /etc/ssl/foguera/foguera-key.pem

    ProxyPreserveHost On
    RequestHeader set X-Forwarded-Proto "https"
    ProxyPass        / http://127.0.0.1:8080/
    ProxyPassReverse / http://127.0.0.1:8080/
</VirtualHost>
```

Detalls que cal cuidar en publicar:

- L'**URL del lloc** (`siteurl` i `home`) ha de ser la definitiva amb `https://`. WordPress guarda URL absolutes en la base de dades: si es canvia de domini cal reescriure-les amb `wp search-replace` (no amb un `UPDATE` a mà, perquè hi ha dades serialitzades).
- Activar la **visibilitat per als cercadors** només quan el lloc estiga preparat.
- Mantindre un entorn de **proves** separat del de **producció** i passar els canvis de l'un a l'altre de manera controlada.

---

## 10. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| «Error en establir la connexió amb la base de dades» | Dades de `wp-config.php` o MariaDB aturat | Provar amb el client; `docker compose logs db` |
| Bucle de redireccions després de posar l'intermediari | WordPress no sap que la petició original era HTTPS | `X-Forwarded-Proto` i comprovar-ho en `wp-config.php` (la imatge oficial ja ho fa) |
| Els enllaços permanents donen 404 | Falta `mod_rewrite` o `AllowOverride` en la instal·lació manual | `a2enmod rewrite`; `AllowOverride All` en el directori de WordPress |
| No deixa pujar imatges grans | `upload_max_filesize` / `post_max_size` | Ajustar en el pool o en la imatge |
| WordPress demana dades d'FTP per a instal·lar plugins | El servidor web no pot escriure en `wp-content` | Decidir: actualitzacions des de WP-CLI, o permisos d'escriptura només en `wp-content` |
| Imatges i CSS trencats després de canviar de domini | URL absolutes antigues en la base de dades | `wp search-replace 'http://antic' 'https://nou'` |

## 11. Resum

- Un CMS separa contingut i presentació i permet publicar sense programar; a canvi, cal mantindre'l.
- Es tria segons el **tipus de lloc** (portal, botiga, LMS, wiki…), la **llicència** i la **comunitat** que el manté.
- S'instal·la comprovant requisits, amb la seua base de dades i usuari propis, a mà, amb WP-CLI o en contenidors.
- Seguretat: administrador no previsible, 2FA, rols, pocs plugins i mantinguts, editor de codi desactivat, permisos, HTTPS.
- Es prova amb una llista de comprovació, la salut del lloc i proves de càrrega, i es publica darrere d'un intermediari invers amb HTTPS.

## 12. Autoavaluació

{{< quiz >}}
- q: "Un club vol vendre samarretes i loteria per Internet amb pagament amb targeta. Quin tipus de gestor és el més adequat?"
  options: ["Un wiki com MediaWiki", "Un LMS com Moodle", "Un gestor de comerç electrònic com PrestaShop o WooCommerce", "Un generador estàtic"]
  answer: 2
  explain: "La funcionalitat principal és vendre: catàleg, carret, comandes i passarel·la de pagament."
- q: "Nextcloud té llicència AGPL. Què implica si modifiques el seu codi i l'oferixes com a servei a altres organitzacions?"
  options: ["Res, només afecta si venes el programa", "Que has de posar a la seua disposició el codi font modificat", "Que has de pagar una llicència", "Que no el pots modificar"]
  answer: 1
  explain: "L'AGPL estén l'obligació de la GPL a l'ús a través de la xarxa."
- q: "Per a què servixen les claus i les sals de `wp-config.php`?"
  options: ["Per a xifrar la base de dades", "Per a signar les galetes de sessió i que no es puguen falsificar", "Per a connectar amb MariaDB", "Per a activar HTTPS"]
  answer: 1
  explain: "Són secrets aleatoris amb què WordPress signa les galetes d'autenticació. Si es canvien, es tanquen totes les sessions."
- q: "Després de posar Apache com a intermediari invers amb HTTPS davant del contenidor de WordPress, el navegador entra en un bucle de redireccions. Què falta?"
  options: ["Reiniciar MariaDB", "Que Apache envie `X-Forwarded-Proto: https` i WordPress el tinga en compte", "Canviar el prefix de les taules", "Desactivar els enllaços permanents"]
  answer: 1
  explain: "WordPress rep la petició per HTTP des de l'intermediari i redirigix a HTTPS una vegada i una altra si no sap que el client ja utilitzava HTTPS."
- q: "Quina és la causa més freqüent que un WordPress siga compromés?"
  options: ["Errors del nucli sense pegats des de fa anys", "Plugins o temes desactualitzats i contrasenyes febles", "Utilitzar MariaDB en lloc de MySQL", "No utilitzar un tema prèmium"]
  answer: 1
  explain: "El nucli s'actualitza a soles en les correccions de seguretat; els plugins i temes abandonats i les credencials febles són la porta d'entrada habitual."
{{< /quiz >}}

## Referències

- [WordPress: Requisits](https://es.wordpress.org/about/requirements/) · [Hardening WordPress](https://developer.wordpress.org/advanced-administration/security/hardening/)
- [WP-CLI: Ordres](https://developer.wordpress.org/cli/commands/)
- [Imatge oficial de WordPress en Docker Hub](https://hub.docker.com/_/wordpress)
- [Joomla: Documentació](https://docs.joomla.org/) · [Drupal: Documentació](https://www.drupal.org/docs)
- [GNU: Llicències](https://www.gnu.org/licenses/licenses.ca.html)
