---
title: "UD06 · Teoría"
weight: 1
bookToc: true
---

# UD06 · Adaptar gestores de contenidos

## Resumen del tema

Tarde o temprano, un CMS tiene que hacer algo que no trae de serie. La tentación es abrir el fichero que lo hace y cambiarlo, pero eso **se pierde en la próxima actualización** y puede abrir un agujero de seguridad. Los CMS están pensados para adaptarse **desde fuera**: temas hijos para la apariencia, plugins para la funcionalidad, y *hooks* para engancharse a lo que hace el núcleo. Esta unidad enseña a localizar qué hay que cambiar, a hacerlo en el sitio correcto, a comprobar que funciona y a dejarlo documentado.

{{< ra "RA7:a,b,c,d,e,f,g" >}}

### Objetivos de aprendizaje

- Identificar la estructura de directorios de un CMS y la naturaleza de cada fichero.
- Elegir el nivel adecuado para cada adaptación y los recursos que afecta.
- Modificar la apariencia con un tema hijo y `theme.json`.
- Añadir funcionalidad con un plugin propio usando acciones, filtros, tipos de contenido y shortcodes.
- Verificar los cambios y documentarlos con control de versiones.

---

## 1. Dónde se adapta un CMS (CE RA7.c)

Antes de escribir código, se sube por esta escalera y se para en el **primer** escalón que resuelve el problema:

| Escalón | Qué es | Sobrevive a las actualizaciones | Ejemplo |
|---|---|:-:|---|
| 1. Ajustes | Opciones del panel | ✔ | Cambiar el título o la portada |
| 2. Editor del sitio, bloques y patrones | Diseño sin código, guardado en la base de datos (UD05) | ✔ | Cabecera y pie |
| 3. Plugin existente | Funcionalidad de terceros | ✔ | Formulario de contacto |
| 4. **Tema hijo** | Ficheros que se superponen al tema original | ✔ | Colores, tipografías, una plantilla distinta |
| 5. **Plugin propio** | Tu código, separado del tema | ✔ | Agenda de actos, integración con otra aplicación |
| ✘ Modificar el núcleo, un plugin o un tema ajeno | Editar sus ficheros | **No** | — |

> [!IMPORTANT]
> Regla práctica: **apariencia en el tema, funcionalidad en un plugin**. Si mañana la comisión cambia de tema, la agenda de actos no debe desaparecer.

Para **seleccionar las adaptaciones** se parte de los requisitos y se anota para cada uno: qué se pide, en qué escalón se resuelve, qué alternativa se descarta y por qué.

---

## 2. Estructura de directorios de WordPress (CE RA7.a)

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

En la **base de datos** está el resto: `fg_posts` (entradas, páginas, plantillas, menús, actos…), `fg_postmeta` (sus metadatos), `fg_options` (ajustes), `fg_users` y `fg_usermeta`, `fg_terms` y relacionadas (categorías y etiquetas), `fg_comments`.

Joomla tiene una organización parecida: `administrator/`, `components/`, `modules/`, `plugins/`, `templates/`, `media/`, `images/` y `configuration.php`.

---

## 3. Naturaleza de los ficheros (CE RA7.b)

| Naturaleza | Extensiones | Ejemplos en WordPress | Se ejecuta en |
|---|---|---|---|
| **Código de servidor** | `.php` | `functions.php`, el fichero principal de un plugin | Servidor (PHP-FPM) |
| **Plantillas** | `.html` (temas de bloques), `.php` (temas clásicos) | `templates/single.html`, `parts/header.html` | Servidor (las interpreta WordPress) |
| **Configuración** | `.json`, `.php`, `.htaccess` | `theme.json`, `wp-config.php`, `block.json` | Servidor |
| **Estilos** | `.css` | `style.css` (también lleva la cabecera del tema) | Navegador |
| **Código de cliente** | `.js` | Scripts del editor y de los bloques | Navegador |
| **Imágenes y medios** | `.png`, `.jpg`, `.webp`, `.svg`, `.woff2` | `screenshot.png`, fuentes, `uploads/` | Navegador |
| **Traducciones** | `.pot`, `.po`, `.mo`, `.json` | `languages/plugins/contact-form-7-es_ES.mo` | Servidor (y navegador los `.json`) |
| **Documentación y metadatos** | `.txt`, `.md` | `readme.txt`, `LICENSE` | — |

> [!CAUTION]
> En `uploads/` solo debería haber medios. Un `.php` dentro de `uploads/` es casi siempre señal de que **el sitio ha sido comprometido**. Bloquear la ejecución de PHP en esa carpeta (en Apache o en el proxy) es una buena medida.

```bash
find wp-content/uploads -name '*.php'          # debe salir vacío
```

---

## 4. Cómo genera WordPress una página

```mermaid
flowchart TB
    R[Petición /actes/plantà/] --> I[index.php]
    I --> L[wp-load.php<br/>wp-config.php · conexión BD]
    L --> P[Carga mu-plugins, plugins<br/>y functions.php del tema]
    P --> Q[Interpreta la URL<br/>y consulta la BD]
    Q --> T[Elige la plantilla<br/>jerarquía de plantillas]
    T --> H[Genera el HTML<br/>y lo envía]
```

La **jerarquía de plantillas** decide qué plantilla se usa: para un acto busca `single-acte.html`, si no existe `single.html`, si no `singular.html` y al final `index.html`. Por eso, para cambiar cómo se ve **un tipo** de contenido, basta con añadir la plantilla más específica en el tema hijo.

---

## 5. Hooks: acciones y filtros

WordPress está lleno de puntos de enganche (*hooks*) donde el código de un tema o plugin puede intervenir **sin modificar el núcleo**.

| Tipo | Para qué | Cómo se engancha | Ejemplo |
|---|---|---|---|
| **Acción** | **Hacer algo** en un momento dado | `add_action( 'nombre', función )` | Registrar un tipo de contenido en `init`; añadir CSS en `wp_enqueue_scripts` |
| **Filtro** | **Modificar un valor** antes de que se use | `add_filter( 'nombre', función )` → la función **devuelve** el valor | Cambiar el texto «Leer más», el tamaño del extracto, el título |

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

> [!WARNING]
> **Error típico:** olvidar el `return` en un filtro. El contenido desaparece sin ningún error. Si algo se queda en blanco tras añadir un filtro, empieza por ahí.

{{< ilustra id="ud06-hooks" alt="Una acción avisa de un momento y el plugin hace algo: al guardar una entrada, envía un correo. Un filtro entrega un valor y el plugin lo devuelve cambiado: el texto Leer más se convierte en Sigue leyendo." pie="La acción hace algo y no devuelve nada; el filtro recibe un valor y tiene que devolverlo." >}}

---

## 6. Tema hijo (CE RA7.e)

Un **tema hijo** hereda todo del tema padre y solo contiene lo que cambia. Si un fichero existe en el hijo, se usa ese; si no, el del padre. Al actualizar el padre, el hijo no se toca.

{{< ilustra id="ud06-tema-hijo" alt="WordPress busca cada plantilla primero en el tema hijo y, si no está, en el padre. header existe en el hijo y se usa esa. footer no está en el hijo y se usa la del padre." pie="Primero mira en el hijo; lo que falta lo pone el padre." >}}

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

En los temas de bloques, casi toda la apariencia se cambia en **`theme.json`**, que define la paleta, las tipografías y los estilos de cada bloque de forma ordenada (en lugar de cientos de líneas de CSS).

---

## 7. Plugin propio (CE RA7.e)

Un plugin es una carpeta en `wp-content/plugins/` con un fichero PHP que empieza por una **cabecera**. Lo habitual en un plugin de funcionalidad:

| Pieza | Para qué | Función de WordPress |
|---|---|---|
| Cabecera | Nombre, versión, licencia, requisitos | Comentario `Plugin Name:` |
| Protección | No ejecutarse si se pide por URL | `defined( 'ABSPATH' ) \|\| exit;` |
| **Tipo de contenido** (*custom post type*) | Contenido con su propio menú y URLs | `register_post_type()` en `init` |
| **Metadatos** | Campos extra (fecha, lugar) | `register_post_meta()`, `add_meta_box()`, `update_post_meta()` |
| **Shortcode** o **bloque** | Mostrar el contenido en cualquier página | `add_shortcode()` / `register_block_type()` |
| Activación y desactivación | Preparar o limpiar (reglas de URL, tablas) | `register_activation_hook()` |

**Seguridad en el código de un plugin** (las mismas ideas de la UD02 y la UD03, con funciones de WordPress):

| Riesgo | Medida |
|---|---|
| Datos de entrada | `sanitize_text_field()`, `absint()`, `wp_unslash()` |
| XSS al mostrar | `esc_html()`, `esc_attr()`, `esc_url()` |
| CSRF en formularios | **Nonces**: `wp_nonce_field()` y `wp_verify_nonce()` |
| Permisos | `current_user_can( 'edit_post', $id )` antes de guardar |
| Inyección SQL | `WP_Query` o `$wpdb->prepare()`, nunca concatenar |

---

## 8. Recursos afectados por una modificación (CE RA7.d)

Antes de modificar, se hace inventario de **todo lo que toca** el cambio, porque eso es lo que hay que probar, copiar y documentar:

| Recurso | En el plugin `foguera-actes` |
|---|---|
| Ficheros nuevos o modificados | `wp-content/plugins/foguera-actes/foguera-actes.php` |
| Tablas y filas de la base de datos | Filas de `fg_posts` con `post_type = 'acte'`, `fg_postmeta` con `foguera_inici` y `foguera_lloc` |
| Opciones | `rewrite_rules` en `fg_options` (se regeneran al activar) |
| URLs | `/actes/` y `/actes/<nombre>/` |
| Permisos y roles | Quién puede crear actos (`edit_posts`) |
| Plantillas | `single-acte.html` en el tema hijo, si se crea |
| Copias de seguridad | Ya cubiertas: base de datos + `wp-content` |
| Caché | Hay que vaciarla para ver los cambios |
| Actualizaciones | El plugin propio no se actualiza solo: lo mantienes tú |

---

## 9. Verificar los cambios (CE RA7.f)

| Herramienta | Para qué |
|---|---|
| `WP_DEBUG`, `WP_DEBUG_LOG` y `WP_DEBUG_DISPLAY` | Ver los avisos y errores de PHP en **desarrollo** (`wp-content/debug.log`) |
| `php -l fichero.php` | Comprobar la sintaxis antes de subir |
| **Query Monitor** (plugin) | Consultas, hooks, plantilla usada, errores y tiempos de cada página |
| **Plugin Check** (plugin) | Revisa un plugin con los criterios del directorio oficial: seguridad, escape, internacionalización |
| `wp eval`, `wp post list --post_type=acte` | Probar funciones y ver datos desde la terminal |
| Lista de pruebas | Casos normales, límites y errores, con varios roles, en varios navegadores |

> [!WARNING]
> `WP_DEBUG` se activa en **pruebas**, nunca en producción con `WP_DEBUG_DISPLAY`: mostraría rutas y errores a cualquiera.

---

## 10. Documentar los cambios (CE RA7.g)

| Documento | Contenido |
|---|---|
| **Repositorio Git** del tema hijo y del plugin | Cada cambio en un commit con un mensaje que explica **por qué** |
| `README.md` | Qué hace, requisitos, instalación, uso (shortcodes, campos), desinstalación |
| `CHANGELOG.md` | Versiones y cambios (`1.1.0 – Añadido el atributo num al shortcode`) |
| Cabecera del plugin y del tema | Versión siguiendo **versionado semántico** (mayor.menor.corrección) |
| Comentarios en el código | Solo donde el código no se explica solo |
| Registro de cambios del sitio (UD05) | Fecha en que se instaló cada versión en producción |

---

## 11. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| El tema hijo aparece como «roto» | Falta `style.css` o `Template:` no coincide con la carpeta del padre | Revisar la cabecera |
| El CSS del hijo no se aplica | En temas de bloques `style.css` no se carga solo | Encolarlo con `wp_enqueue_style()` en `functions.php` |
| `/actes/` da 404 | Reglas de URL sin regenerar | Desactivar y activar el plugin, o *Ajustes → Enlaces permanentes → Guardar* |
| Los campos del acto no se guardan | Nonce incorrecto, falta el permiso o el nombre del campo no coincide | Revisar `save_post_acte` con `error_log()` |
| Pantalla blanca al activar el plugin | Error fatal de PHP | `wp plugin deactivate foguera-actes`; `debug.log` |
| Un cambio desaparece al actualizar | Se editó un fichero del tema padre o de un plugin ajeno | Rehacerlo en el hijo o en un plugin propio |

## 12. Resumen

- Se adapta en el escalón más bajo posible; **nunca** se modifica el núcleo ni el código ajeno.
- `wp-content` es lo tuyo; `wp-admin` y `wp-includes` son del núcleo.
- Cada fichero tiene una naturaleza (código, plantilla, configuración, estilos, medios, traducciones) y un sitio.
- **Acciones** para hacer cosas, **filtros** para cambiar valores.
- Apariencia en un **tema hijo** (con `theme.json`); funcionalidad en un **plugin propio** con tipos de contenido, metadatos y shortcodes.
- Antes de cambiar, inventario de recursos afectados; después, verificación con `WP_DEBUG`, Query Monitor y pruebas; y todo documentado en Git.

## 13. Autoevaluación

{{< quiz >}}
- q: "La comisión quiere cambiar el color de los títulos. ¿Dónde lo haces para que sobreviva a las actualizaciones del tema?"
  options: ["En el `style.css` de Twenty Twenty-Five", "En el `theme.json` del tema hijo o en los estilos globales del editor", "En `wp-includes/css`", "En `wp-config.php`"]
  answer: 1
  explain: "Los ficheros del tema padre se sobrescriben al actualizar. El tema hijo y los estilos globales no."
- q: "¿Qué diferencia hay entre una acción y un filtro?"
  options: ["Ninguna, son sinónimos", "La acción ejecuta algo en un momento dado; el filtro recibe un valor y devuelve el valor modificado", "Las acciones solo funcionan en el panel y los filtros en la web pública", "Los filtros son de JavaScript"]
  answer: 1
  explain: "Una función enganchada a un filtro tiene que devolver el valor (modificado o no); si no lo devuelve, el valor desaparece."
- q: "Encuentras `wp-content/uploads/2027/03/thumb.php`. ¿Qué piensas?"
  options: ["Es una miniatura normal", "Es parte del núcleo", "Es muy probable que el sitio esté comprometido: en uploads no debe haber código", "Es la caché de un plugin"]
  answer: 2
  explain: "`uploads` solo debe contener medios. Un `.php` ahí suele ser una puerta trasera subida aprovechando una vulnerabilidad."
- q: "La agenda de actos, ¿en el tema hijo o en un plugin?"
  options: ["En el tema hijo, porque se ve en la web", "En un plugin, porque es funcionalidad y no debe perderse si se cambia de tema", "En el núcleo", "En `wp-config.php`"]
  answer: 1
  explain: "Apariencia en el tema, funcionalidad en un plugin. El tema hijo puede añadir una plantilla para los actos, pero el tipo de contenido es del plugin."
- q: "¿Para qué sirve el nonce en el formulario del acto?"
  options: ["Para cifrar los datos", "Para comprobar que el envío viene del formulario legítimo del panel y evitar CSRF", "Para validar el formato de la fecha", "Para regenerar las reglas de URL"]
  answer: 1
  explain: "Es el token anti-CSRF de WordPress, el equivalente al que programaste a mano en la UD02."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud06-adaptacion-cms/ud06-juego/): quiz, parejas y caza de errores.

## Referencias

- [WordPress Theme Handbook: Child Themes](https://developer.wordpress.org/themes/advanced-topics/child-themes/) · [theme.json](https://developer.wordpress.org/themes/global-settings-and-styles/)
- [WordPress Plugin Handbook](https://developer.wordpress.org/plugins/) · [Hooks](https://developer.wordpress.org/plugins/hooks/) · [Custom Post Types](https://developer.wordpress.org/plugins/post-types/)
- [WordPress: Seguridad en plugins](https://developer.wordpress.org/apis/security/)
- [Jerarquía de plantillas](https://developer.wordpress.org/themes/templates/template-hierarchy/)
- [Query Monitor](https://wordpress.org/plugins/query-monitor/) · [Plugin Check](https://wordpress.org/plugins/plugin-check/)
- [Versionado semántico](https://semver.org/lang/es/)
