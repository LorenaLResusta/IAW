---
title: "UD06 · Teoria"
weight: 1
bookToc: true
---

# UD06 · Adaptar gestors de continguts

## Resum del tema

Tard o d'hora, un CMS ha de fer alguna cosa que no porta de sèrie. La temptació és obrir el fitxer que ho fa i canviar-lo, però això **es perd en la pròxima actualització** i pot obrir un forat de seguretat. Els CMS estan pensats per a adaptar-se **des de fora**: temes fills per a l'aparença, plugins per a la funcionalitat, i *hooks* per a enganxar-se al que fa el nucli. Esta unitat ensenya a localitzar què cal canviar, a fer-ho en el lloc correcte, a comprovar que funciona i a deixar-ho documentat.

{{< ra "RA7:a,b,c,d,e,f,g" >}}

### Objectius d'aprenentatge

- Identificar l'estructura de directoris d'un CMS i la naturalesa de cada fitxer.
- Triar el nivell adequat per a cada adaptació i els recursos que afecta.
- Modificar l'aparença amb un tema fill i `theme.json`.
- Afegir funcionalitat amb un plugin propi utilitzant accions, filtres, tipus de contingut i shortcodes.
- Verificar els canvis i documentar-los amb control de versions.

---

## 1. On s'adapta un CMS (CA RA7.c)

Abans d'escriure codi, es puja per esta escala i es para en el **primer** graó que resol el problema:

| Graó | Què és | Sobreviu a les actualitzacions | Exemple |
|---|---|:-:|---|
| 1. Configuració | Opcions del tauler | ✔ | Canviar el títol o la portada |
| 2. Editor del lloc, blocs i patrons | Disseny sense codi, guardat en la base de dades (UD05) | ✔ | Capçalera i peu |
| 3. Plugin existent | Funcionalitat de tercers | ✔ | Formulari de contacte |
| 4. **Tema fill** | Fitxers que se superposen al tema original | ✔ | Colors, tipografies, una plantilla distinta |
| 5. **Plugin propi** | El teu codi, separat del tema | ✔ | Agenda d'actes, integració amb una altra aplicació |
| ✘ Modificar el nucli, un plugin o un tema alié | Editar els seus fitxers | **No** | — |

> [!IMPORTANT]
> Regla pràctica: **aparença en el tema, funcionalitat en un plugin**. Si demà la comissió canvia de tema, l'agenda d'actes no ha de desaparéixer.

Per a **seleccionar les adaptacions** es partix dels requisits i s'anota per a cadascun: què es demana, en quin graó es resol, quina alternativa es descarta i per què.

---

## 2. Estructura de directoris de WordPress (CA RA7.a)

```text
/var/www/html/                      (en el contenedor; /var/www/foguera/public en la instalación manual)
├── index.php                       punto de entrada de todas las peticiones públicas
├── wp-config.php                   configuración: base de datos, claves, constantes
├── .htaccess                       reglas de reescritura de URL (Apache)
├── wp-login.php                    inicio de sesión
├── xmlrpc.php                      API antigua (bloqueada en la UD04)
├── wp-admin/                       NÚCLEO: panel de administración
├── wp-includes/                    NÚCLEO: bibliotecas, clases, bloques, funciones
└── wp-content/                     LO TUYO: lo único que se modifica y se copia
    ├── themes/
    │   ├── twentytwentyfive/       tema original (se actualiza)
    │   └── foguera-child/          tema hijo (tuyo)
    ├── plugins/
    │   ├── contact-form-7/         plugins de terceros (se actualizan)
    │   └── foguera-actes/          plugin propio (tuyo)
    ├── mu-plugins/                 plugins «obligatorios»: se cargan siempre, no se desactivan
    ├── uploads/2027/03/            medios subidos, por año y mes
    ├── languages/                  traducciones (.po, .mo, .json)
    └── upgrade/, cache/            temporales
```

En la **base de dades** hi ha la resta: `fg_posts` (entrades, pàgines, plantilles, menús, actes…), `fg_postmeta` (les seues metadades), `fg_options` (configuració), `fg_users` i `fg_usermeta`, `fg_terms` i relacionades (categories i etiquetes), `fg_comments`.

Joomla té una organització semblant: `administrator/`, `components/`, `modules/`, `plugins/`, `templates/`, `media/`, `images/` i `configuration.php`.

---

## 3. Naturalesa dels fitxers (CA RA7.b)

| Naturalesa | Extensions | Exemples en WordPress | S'executa en |
|---|---|---|---|
| **Codi de servidor** | `.php` | `functions.php`, el fitxer principal d'un plugin | Servidor (PHP-FPM) |
| **Plantilles** | `.html` (temes de blocs), `.php` (temes clàssics) | `templates/single.html`, `parts/header.html` | Servidor (les interpreta WordPress) |
| **Configuració** | `.json`, `.php`, `.htaccess` | `theme.json`, `wp-config.php`, `block.json` | Servidor |
| **Estils** | `.css` | `style.css` (també porta la capçalera del tema) | Navegador |
| **Codi de client** | `.js` | Scripts de l'editor i dels blocs | Navegador |
| **Imatges i mèdia** | `.png`, `.jpg`, `.webp`, `.svg`, `.woff2` | `screenshot.png`, fonts, `uploads/` | Navegador |
| **Traduccions** | `.pot`, `.po`, `.mo`, `.json` | `languages/plugins/contact-form-7-es_ES.mo` | Servidor (i navegador els `.json`) |
| **Documentació i metadades** | `.txt`, `.md` | `readme.txt`, `LICENSE` | — |

> [!CAUTION]
> En `uploads/` només hi hauria d'haver mèdia. Un `.php` dins d'`uploads/` és quasi sempre senyal que **el lloc ha sigut compromés**. Bloquejar l'execució de PHP en eixa carpeta (en Apache o en l'intermediari) és una bona mesura.

```bash
find wp-content/uploads -name '*.php'          # debe salir vacío
```

---

## 4. Com genera WordPress una pàgina

```mermaid
flowchart TB
    R[Petició /actes/planta/] --> I[index.php]
    I --> L[wp-load.php<br/>wp-config.php · connexió BD]
    L --> P[Carrega mu-plugins, plugins<br/>i functions.php del tema]
    P --> Q[Interpreta l'URL<br/>i consulta la BD]
    Q --> T[Tria la plantilla<br/>jerarquia de plantilles]
    T --> H[Genera l'HTML<br/>i l'envia]
```

La **jerarquia de plantilles** decidix quina plantilla s'utilitza: per a un acte busca `single-acte.html`, si no existix `single.html`, si no `singular.html` i al final `index.html`. Per això, per a canviar com es veu **un tipus** de contingut, n'hi ha prou d'afegir la plantilla més específica en el tema fill.

---

## 5. Hooks: accions i filtres

WordPress està ple de punts d'enganxament (*hooks*) on el codi d'un tema o plugin pot intervindre **sense modificar el nucli**.

| Tipus | Per a què | Com s'enganxa | Exemple |
|---|---|---|---|
| **Acció** | **Fer alguna cosa** en un moment donat | `add_action( 'nom', funció )` | Registrar un tipus de contingut en `init`; afegir CSS en `wp_enqueue_scripts` |
| **Filtre** | **Modificar un valor** abans que s'utilitze | `add_filter( 'nom', funció )` → la funció **torna** el valor | Canviar el text «Llig més», la grandària de l'extracte, el títol |

```php
<?php
// Acción: añadir una línea al pie de todas las páginas
add_action( 'wp_footer', function () {
    echo '<p class="avis">Web de proves de FogueraAlacant</p>';
} );

// Filtro: extractos de 25 palabras en lugar de 55
add_filter( 'excerpt_length', fn( $longitud ) => 25 );

// Filtro con prioridad y dos argumentos: «(Acte)» delante del título de los actos
add_filter( 'the_title', function ( $titol, $id ) {
    return get_post_type( $id ) === 'acte' ? '(Acte) ' . $titol : $titol;
}, 10, 2 );
```

---

## 6. Tema fill (CA RA7.e)

Un **tema fill** hereta tot del tema pare i només conté el que canvia. Si un fitxer existix en el fill, s'utilitza eixe; si no, el del pare. En actualitzar el pare, el fill no es toca.

```text
wp-content/themes/foguera-child/
├── style.css          OBLIGATORIO: cabecera con «Template:» = carpeta del padre
├── theme.json         colores, tipografías y estilos (se fusiona con el del padre)
├── functions.php      código PHP del tema (se carga ANTES que el del padre)
├── templates/         plantillas que sustituyen a las del padre o nuevas
├── parts/             partes de plantilla (cabecera, pie)
└── screenshot.png     imagen en Apariencia → Temas
```

```css
/*
Theme Name:   Foguera Child
Template:     twentytwentyfive
Description:  Tema hijo de Twenty Twenty-Five con la imagen de FogueraAlacant.
Version:      1.0.0
License:      GPL-2.0-or-later
Text Domain:  foguera-child
*/
```

En els temes de blocs, quasi tota l'aparença es canvia en **`theme.json`**, que definix la paleta, les tipografies i els estils de cada bloc de manera ordenada (en lloc de centenars de línies de CSS).

---

## 7. Plugin propi (CA RA7.e)

Un plugin és una carpeta en `wp-content/plugins/` amb un fitxer PHP que comença per una **capçalera**. L'habitual en un plugin de funcionalitat:

| Peça | Per a què | Funció de WordPress |
|---|---|---|
| Capçalera | Nom, versió, llicència, requisits | Comentari `Plugin Name:` |
| Protecció | No executar-se si es demana per URL | `defined( 'ABSPATH' ) \|\| exit;` |
| **Tipus de contingut** (*custom post type*) | Contingut amb el seu propi menú i URL | `register_post_type()` en `init` |
| **Metadades** | Camps extra (data, lloc) | `register_post_meta()`, `add_meta_box()`, `update_post_meta()` |
| **Shortcode** o **bloc** | Mostrar el contingut en qualsevol pàgina | `add_shortcode()` / `register_block_type()` |
| Activació i desactivació | Preparar o netejar (regles d'URL, taules) | `register_activation_hook()` |

**Seguretat en el codi d'un plugin** (les mateixes idees de la UD02 i la UD03, amb funcions de WordPress):

| Risc | Mesura |
|---|---|
| Dades d'entrada | `sanitize_text_field()`, `absint()`, `wp_unslash()` |
| XSS en mostrar | `esc_html()`, `esc_attr()`, `esc_url()` |
| CSRF en formularis | **Nonces**: `wp_nonce_field()` i `wp_verify_nonce()` |
| Permisos | `current_user_can( 'edit_post', $id )` abans de guardar |
| Injecció SQL | `WP_Query` o `$wpdb->prepare()`, mai concatenar |

---

## 8. Recursos afectats per una modificació (CA RA7.d)

Abans de modificar, es fa inventari de **tot el que toca** el canvi, perquè això és el que cal provar, copiar i documentar:

| Recurs | En el plugin `foguera-actes` |
|---|---|
| Fitxers nous o modificats | `wp-content/plugins/foguera-actes/foguera-actes.php` |
| Taules i files de la base de dades | Files de `fg_posts` amb `post_type = 'acte'`, `fg_postmeta` amb `foguera_inici` i `foguera_lloc` |
| Opcions | `rewrite_rules` en `fg_options` (es regeneren en activar) |
| URL | `/actes/` i `/actes/<nom>/` |
| Permisos i rols | Qui pot crear actes (`edit_posts`) |
| Plantilles | `single-acte.html` en el tema fill, si es crea |
| Còpies de seguretat | Ja cobertes: base de dades + `wp-content` |
| Memòria cau | Cal buidar-la per a veure els canvis |
| Actualitzacions | El plugin propi no s'actualitza a soles: el mantens tu |

---

## 9. Verificar els canvis (CA RA7.f)

| Ferramenta | Per a què |
|---|---|
| `WP_DEBUG`, `WP_DEBUG_LOG` i `WP_DEBUG_DISPLAY` | Veure els avisos i errors de PHP en **desenvolupament** (`wp-content/debug.log`) |
| `php -l fitxer.php` | Comprovar la sintaxi abans de pujar |
| **Query Monitor** (plugin) | Consultes, hooks, plantilla utilitzada, errors i temps de cada pàgina |
| **Plugin Check** (plugin) | Revisa un plugin amb els criteris del directori oficial: seguretat, escapament, internacionalització |
| `wp eval`, `wp post list --post_type=acte` | Provar funcions i veure dades des del terminal |
| Llista de proves | Casos normals, límits i errors, amb diversos rols, en diversos navegadors |

> [!WARNING]
> `WP_DEBUG` s'activa en **proves**, mai en producció amb `WP_DEBUG_DISPLAY`: mostraria rutes i errors a qualsevol.

---

## 10. Documentar els canvis (CA RA7.g)

| Document | Contingut |
|---|---|
| **Repositori Git** del tema fill i del plugin | Cada canvi en un commit amb un missatge que explica **per què** |
| `README.md` | Què fa, requisits, instal·lació, ús (shortcodes, camps), desinstal·lació |
| `CHANGELOG.md` | Versions i canvis (`1.1.0 – Afegit l'atribut num al shortcode`) |
| Capçalera del plugin i del tema | Versió seguint el **versionament semàntic** (major.menor.correcció) |
| Comentaris en el codi | Només on el codi no s'explica a soles |
| Registre de canvis del lloc (UD05) | Data en què es va instal·lar cada versió en producció |

---

## 11. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| El tema fill apareix com a «trencat» | Falta `style.css` o `Template:` no coincidix amb la carpeta del pare | Revisar la capçalera |
| El CSS del fill no s'aplica | En temes de blocs `style.css` no es carrega a soles | Posar-lo en cua amb `wp_enqueue_style()` en `functions.php` |
| `/actes/` dona 404 | Regles d'URL sense regenerar | Desactivar i activar el plugin, o *Configuració → Enllaços permanents → Desa* |
| Els camps de l'acte no es guarden | Nonce incorrecte, falta el permís o el nom del camp no coincidix | Revisar `save_post_acte` amb `error_log()` |
| Pantalla blanca en activar el plugin | Error fatal de PHP | `wp plugin deactivate foguera-actes`; `debug.log` |
| Un canvi desapareix en actualitzar | Es va editar un fitxer del tema pare o d'un plugin alié | Tornar-lo a fer en el fill o en un plugin propi |

## 12. Resum

- S'adapta en el graó més baix possible; **mai** no es modifica el nucli ni el codi alié.
- `wp-content` és el que és teu; `wp-admin` i `wp-includes` són del nucli.
- Cada fitxer té una naturalesa (codi, plantilla, configuració, estils, mèdia, traduccions) i un lloc.
- **Accions** per a fer coses, **filtres** per a canviar valors.
- Aparença en un **tema fill** (amb `theme.json`); funcionalitat en un **plugin propi** amb tipus de contingut, metadades i shortcodes.
- Abans de canviar, inventari de recursos afectats; després, verificació amb `WP_DEBUG`, Query Monitor i proves; i tot documentat en Git.

## 13. Autoavaluació

{{< quiz >}}
- q: "La comissió vol canviar el color dels títols. On ho fas perquè sobrevisca a les actualitzacions del tema?"
  options: ["En l'`style.css` de Twenty Twenty-Five", "En el `theme.json` del tema fill o en els estils globals de l'editor", "En `wp-includes/css`", "En `wp-config.php`"]
  answer: 1
  explain: "Els fitxers del tema pare se sobreescriuen en actualitzar. El tema fill i els estils globals no."
- q: "Quina diferència hi ha entre una acció i un filtre?"
  options: ["Cap, són sinònims", "L'acció executa alguna cosa en un moment donat; el filtre rep un valor i torna el valor modificat", "Les accions només funcionen en el tauler i els filtres en la web pública", "Els filtres són de JavaScript"]
  answer: 1
  explain: "Una funció enganxada a un filtre ha de tornar el valor (modificat o no); si no el torna, el valor desapareix."
- q: "Trobes `wp-content/uploads/2027/03/thumb.php`. Què penses?"
  options: ["És una miniatura normal", "És part del nucli", "És molt probable que el lloc estiga compromés: en uploads no hi ha d'haver codi", "És la memòria cau d'un plugin"]
  answer: 2
  explain: "`uploads` només ha de contindre mèdia. Un `.php` ací sol ser una porta posterior pujada aprofitant una vulnerabilitat."
- q: "L'agenda d'actes, en el tema fill o en un plugin?"
  options: ["En el tema fill, perquè es veu en la web", "En un plugin, perquè és funcionalitat i no s'ha de perdre si es canvia de tema", "En el nucli", "En `wp-config.php`"]
  answer: 1
  explain: "Aparença en el tema, funcionalitat en un plugin. El tema fill pot afegir una plantilla per als actes, però el tipus de contingut és del plugin."
- q: "Per a què servix el nonce en el formulari de l'acte?"
  options: ["Per a xifrar les dades", "Per a comprovar que l'enviament ve del formulari legítim del tauler i evitar CSRF", "Per a validar el format de la data", "Per a regenerar les regles d'URL"]
  answer: 1
  explain: "És el testimoni anti-CSRF de WordPress, l'equivalent al que vas programar a mà en la UD02."
{{< /quiz >}}

## Referències

- [WordPress Theme Handbook: Child Themes](https://developer.wordpress.org/themes/advanced-topics/child-themes/) · [theme.json](https://developer.wordpress.org/themes/global-settings-and-styles/)
- [WordPress Plugin Handbook](https://developer.wordpress.org/plugins/) · [Hooks](https://developer.wordpress.org/plugins/hooks/) · [Custom Post Types](https://developer.wordpress.org/plugins/post-types/)
- [WordPress: Seguretat en plugins](https://developer.wordpress.org/apis/security/)
- [Jerarquia de plantilles](https://developer.wordpress.org/themes/templates/template-hierarchy/)
- [Query Monitor](https://wordpress.org/plugins/query-monitor/) · [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- [Versionament semàntic](https://semver.org/lang/ca/)
