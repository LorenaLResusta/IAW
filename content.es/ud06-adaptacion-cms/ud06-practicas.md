---
title: "UD06 · Prácticas"
weight: 2
bookToc: true
---

# UD06 · Prácticas

{{< ra "RA7:a,b,c,d,e,f,g" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [6.1 Recorrido por los ficheros de WordPress](#práctica-61--recorrido-por-los-ficheros-de-wordpress) | Guiada | ●○○ | 1,5 | RA7: a, b |
| [6.2 El tema hijo foguera-child](#práctica-62--el-tema-hijo-foguera-child) | Guiada | ●●○ | 2 | RA7: c, d, e |
| [6.3 Acciones y filtros](#práctica-63--acciones-y-filtros) | Guiada | ●●○ | 1,5 | RA7: e, f |
| [6.4 El plugin foguera-actes](#práctica-64--el-plugin-foguera-actes) | Guiada | ●●● | 2,5 | RA7: c, d, e, f |
| [6.5 Cuenta atrás para la cremà](#práctica-65--cuenta-atrás-para-la-cremà) | Autónoma | ●●● | 1,5 | RA7: c, e, f, g |
| [6.6 Entrega del tema y el plugin](#práctica-66--entrega-del-tema-y-el-plugin) | Proyecto | ●●○ | 1 | RA7: a – g |
| **Total** | | | **10 h** | |

Se trabaja en `~/foguera-web`, donde el `compose.yaml` del proyecto ya monta `wp-content/themes/foguera-child` y `wp-content/plugins/foguera-actes` desde `iaw-lab`: editas los ficheros con VS Code y WordPress los ve al momento.

> [!TIP]
> Para esta unidad, activa la depuración en el `compose.yaml` (en `WORDPRESS_CONFIG_EXTRA`) y vuelve a crear el contenedor:
> `define('WP_DEBUG', true); define('WP_DEBUG_LOG', true); define('WP_DEBUG_DISPLAY', false);`
> Los errores irán a `wp-content/debug.log`: `docker compose exec wordpress tail -f wp-content/debug.log`. **Desactívalo al terminar la unidad.**

---

## Práctica 6.1 · Recorrido por los ficheros de WordPress

{{< practica num="6.1" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA7: a, b" entorno="iaw-lab · Docker Compose · WordPress" entrega="no" >}}

#### Objetivo

Conocer dónde está cada cosa en una instalación real y qué naturaleza tiene cada fichero.

#### Desarrollo

{{% steps %}}

1. **Entra en el contenedor** y recorre la raíz:

    ```bash
    docker compose exec wordpress bash
    cd /var/www/html
    ls -la
    du -sh wp-admin wp-includes wp-content
    ```

2. **Clasifica los ficheros por tipo** en `wp-content`:

    ```bash
    find wp-content -type f | sed -E 's/.*\.([^.\/]+)$/\1/' | sort | uniq -c | sort -rn | head -15
    find wp-content/uploads -name '*.php'        # tiene que salir vacío
    ```

3. **Mira un tema de bloques por dentro**:

    ```bash
    ls wp-content/themes/twentytwentyfive/{,templates,parts,patterns,styles}
    head -20 wp-content/themes/twentytwentyfive/style.css
    head -40 wp-content/themes/twentytwentyfive/templates/single.html
    grep -c '"slug"' wp-content/themes/twentytwentyfive/theme.json
    ```

4. **Mira un plugin por dentro**: la cabecera de Contact Form 7 y cómo engancha su shortcode.

    ```bash
    head -20 wp-content/plugins/contact-form-7/wp-contact-form-7.php
    grep -rn "add_shortcode" wp-content/plugins/contact-form-7 | head
    ```

5. **Y en la base de datos**: qué tipos de contenido hay en `fg_posts`.

    ```bash
    exit
    wp db query "SELECT post_type, COUNT(*) FROM fg_posts GROUP BY post_type"
    ```

6. Rellena la tabla con **diez ficheros** que hayas visto: ruta, naturaleza (código, plantilla, configuración, estilo, script, medio, traducción, documentación), quién lo modifica (núcleo, tema, plugin, tú, la junta) y si se pierde al actualizar.

{{% /steps %}}

#### Comprobación

- [ ] Sabes decir qué carpetas se copian en una copia de seguridad y cuáles no (UD05).
- [ ] Sabes dónde están las plantillas que editaste en la práctica 5.3 (pista: `wp_template` en `fg_posts`, no en ficheros).

---

## Práctica 6.2 · El tema hijo foguera-child

{{< practica num="6.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA7: c, d, e" entorno="iaw-lab · WordPress · Twenty Twenty-Five · VS Code" entrega="no" >}}

#### Objetivo

Crear un tema hijo de Twenty Twenty-Five con la paleta y la tipografía de la foguera definidas en `theme.json`, un pie propio y un poco de CSS, sin tocar el tema padre.

#### Desarrollo

{{% steps %}}

1. **Inicia un repositorio Git** para el tema:

    ```bash
    cd ~/foguera-web/wp-content/themes/foguera-child
    git init
    ```

2. **`style.css`** con la cabecera del tema hijo (sección 6 de la teoría) y unas reglas propias:

    ```css
    /*
    Theme Name:   Foguera Child
    Template:     twentytwentyfive
    Description:  Tema hijo de Twenty Twenty-Five con la imagen de FogueraAlacant.
    Version:      1.0.0
    Requires at least: 6.5
    License:      GPL-2.0-or-later
    Text Domain:  foguera-child
    */

    .foguera-actes { list-style: none; padding-left: 0; }
    .foguera-actes li { border-left: 4px solid var(--wp--preset--color--foguera-groc); padding: .4rem .8rem; margin-bottom: .5rem; }
    .foguera-actes time { font-weight: 700; }
    ```

3. **`functions.php`**: en los temas de bloques el `style.css` del hijo no se carga solo.

    ```php
    <?php
    defined( 'ABSPATH' ) || exit;

    add_action( 'wp_enqueue_scripts', function () {
        wp_enqueue_style( 'foguera-child', get_stylesheet_uri(), [], wp_get_theme()->get( 'Version' ) );
    } );
    ```

4. **`theme.json`** con la paleta y los estilos:

    ```json
    {
      "$schema": "https://schemas.wp.org/trunk/theme.json",
      "version": 3,
      "settings": {
        "color": {
          "palette": [
            { "slug": "foguera-roig", "color": "#b3121f", "name": "Roig foguera" },
            { "slug": "foguera-groc", "color": "#f2b705", "name": "Groc foguera" },
            { "slug": "fosc",         "color": "#1d1d1f", "name": "Fosc" },
            { "slug": "clar",         "color": "#fffaf0", "name": "Clar" }
          ]
        }
      },
      "styles": {
        "color": {
          "background": "var(--wp--preset--color--clar)",
          "text": "var(--wp--preset--color--fosc)"
        },
        "elements": {
          "heading": { "color": { "text": "var(--wp--preset--color--foguera-roig)" } },
          "link":    { "color": { "text": "var(--wp--preset--color--foguera-roig)" } },
          "button":  { "color": { "background": "var(--wp--preset--color--foguera-roig)", "text": "#ffffff" } }
        }
      }
    }
    ```

5. **Pie propio**: crea `parts/footer.html` (sustituye al del padre):

    ```html
    <!-- wp:group {"tagName":"footer","backgroundColor":"foguera-roig","textColor":"clar","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem"}}}} -->
    <footer class="wp-block-group has-clar-color has-foguera-roig-background-color has-text-color has-background" style="padding-top:2rem;padding-bottom:2rem">
      <!-- wp:paragraph {"align":"center"} -->
      <p class="has-text-align-center">FogueraAlacant · Casal: carrer de l'Exemple, 1 · Alacant</p>
      <!-- /wp:paragraph -->
    </footer>
    <!-- /wp:group -->
    ```

6. **Activa el tema** y comprueba:

    ```bash
    cd ~/foguera-web
    wp theme list
    wp theme activate foguera-child
    ```

    > Si en la práctica 5.3 personalizaste la parte «footer» en el editor, esa versión (guardada en la base de datos) tiene prioridad sobre el fichero. Restablécela en *Editor → Patrones → Partes de plantilla → Pie → Restablecer*.

7. **Primer commit**: `git add . && git commit -m "Tema hijo con la paleta y el pie de la foguera"`.

{{% /steps %}}

#### Comprobación

- [ ] *Apariencia → Temas* muestra «Foguera Child» con su padre y sin avisos.
- [ ] La paleta aparece en el editor de bloques al elegir colores.
- [ ] `wp theme update twentytwentyfive` (o reinstalarlo con `--force`) no borra nada de tu tema.

---

## Práctica 6.3 · Acciones y filtros

{{< practica num="6.3" tipo="Guiada" duracion="1,5 h" nivel="2" ra="RA7: e, f" entorno="iaw-lab · WordPress · Query Monitor" entrega="no" >}}

#### Objetivo

Engancharse al núcleo con acciones y filtros, separando lo que es del tema de lo que es del sitio, y ver los hooks con Query Monitor.

#### Desarrollo

{{% steps %}}

1. **Query Monitor** para ver lo que pasa en cada página:

    ```bash
    wp plugin install query-monitor --activate
    ```

    Navega por la web con la sesión iniciada y abre el panel de la barra superior: consultas, plantilla usada (*Template*), hooks (*Hooks & Actions*) y errores.

2. **Hooks de presentación en el tema hijo** (`functions.php`):

    ```php
    // Extractos más cortos y con «Llegir més»
    add_filter( 'excerpt_length', fn() => 25 );
    add_filter( 'excerpt_more', fn() => '… <a href="' . esc_url( get_permalink() ) . '">Llegir més</a>' );

    // Aviso en el pie solo en el entorno de pruebas
    add_action( 'wp_footer', function () {
        if ( wp_get_environment_type() !== 'production' ) {
            echo '<p style="text-align:center;font-size:.8rem">Entorn de proves</p>';
        }
    } );
    ```

3. **Hooks del sitio en un *must-use plugin*** (no dependen del tema y no se pueden desactivar desde el panel). Crea `foguera-ajustos.php`:

    ```php
    <?php
    /**
     * Plugin Name: Foguera · Ajustos del lloc
     * Description: Endurecimiento y ajustes que no dependen del tema.
     */
    defined( 'ABSPATH' ) || exit;

    add_filter( 'xmlrpc_enabled', '__return_false' );      // refuerza el bloqueo de Apache (UD04)
    remove_action( 'wp_head', 'wp_generator' );             // no publicar la versión de WordPress
    add_filter( 'login_errors', fn() => 'Usuari o contrasenya incorrectes.' );   // no dar pistas
    ```

    ```bash
    docker compose exec wordpress mkdir -p wp-content/mu-plugins
    docker compose cp foguera-ajustos.php wordpress:/var/www/html/wp-content/mu-plugins/
    wp plugin list --status=must-use
    ```

4. **Verifica cada hook**:

    ```bash
    curl -sk https://foguera.test/ | grep -i 'name="generator"'          # no debe salir nada
    ```

    Y prueba a iniciar sesión con un usuario inexistente y con uno real y contraseña mala: el mensaje es el mismo.

{{% /steps %}}

#### Comprobación

- [ ] Query Monitor muestra tus funciones enganchadas a `excerpt_length`, `wp_footer` y `login_errors`.
- [ ] El aviso «Entorn de proves» sale porque el `compose.yaml` define `WP_ENVIRONMENT_TYPE` como `development`.
- [ ] Sabes explicar por qué el endurecimiento va en un *mu-plugin* y los extractos en el tema.

---

## Práctica 6.4 · El plugin foguera-actes

{{< practica num="6.4" tipo="Guiada" duracion="2,5 h" nivel="3" ra="RA7: c, d, e, f" entorno="iaw-lab · WordPress · PHP · VS Code" entrega="no" >}}

#### Objetivo

Construir la agenda de actos como un plugin propio: un tipo de contenido «Acte» con fecha y lugar, una plantilla para mostrarlo en el tema hijo y un shortcode con los próximos actos.

#### Desarrollo

{{% steps %}}

1. **Inventario previo**: antes de escribir nada, rellena la tabla de recursos afectados de la sección 8 de la teoría con lo que esperas que cambie.

2. **El plugin**. Este es el código completo; léelo entero antes de usarlo y localiza cada pieza de la sección 7 de la teoría:

    {{< descarga "recursos/foguera/foguera-actes/foguera-actes.php" >}}

    ```bash
    cd ~/foguera-web/wp-content/plugins/foguera-actes
    git init
    # copia aquí foguera-actes.php
    php -l foguera-actes.php
    cd ~/foguera-web && wp plugin activate foguera-actes
    ```

3. **Las piezas, una a una**:

    | Líneas | Qué hacen |
    |---|---|
    | `defined( 'ABSPATH' ) \|\| exit;` | Si alguien pide `/wp-content/plugins/foguera-actes/foguera-actes.php`, no se ejecuta nada |
    | `foguera_actes_registra()` en `init` | Crea el tipo `acte` con URLs `/actes/…` y dos metadatos visibles en la API REST |
    | `register_activation_hook` | Regenera las reglas de URL una vez, al activar |
    | `add_meta_box` + `foguera_actes_caixa` | Caja lateral con dos campos y un **nonce** |
    | `save_post_acte` | Comprueba nonce, autoguardado y permisos; valida el formato de la fecha; guarda |
    | `add_shortcode( 'foguera_actes' … )` | `WP_Query` sobre el metadato de fecha, a partir de ahora, ordenado; todo escapado |

4. **Crea actos** desde el panel (*Actes → Afegir acte*) con los del calendario: Presentació, Plantà, Ofrena y Cremà, con fecha y lugar. Comprueba los datos:

    ```bash
    wp post list --post_type=acte --fields=ID,post_title
    wp post meta list $(wp post list --post_type=acte --field=ID --posts_per_page=1)
    curl -sk 'https://foguera.test/wp-json/wp/v2/acte?_fields=title,meta' | head -c 400
    ```

5. **Muéstralos**: añade un bloque *Shortcode* con `[foguera_actes num="3"]` en la portada y en la página *Calendari*. Los estilos de `.foguera-actes` ya están en el tema hijo.

6. **Plantilla del acto en el tema hijo**, `templates/single-acte.html`, que muestra el lugar y la fecha con **enlaces de bloques** (*block bindings*) a los metadatos:

    ```html
    <!-- wp:template-part {"slug":"header","tagName":"header"} /-->
    <!-- wp:group {"tagName":"main","layout":{"type":"constrained"}} -->
    <main class="wp-block-group">
      <!-- wp:post-title {"level":1} /-->
      <!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"core/post-meta","args":{"key":"foguera_lloc"}}}}} -->
      <p></p>
      <!-- /wp:paragraph -->
      <!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"core/post-meta","args":{"key":"foguera_inici"}}}}} -->
      <p></p>
      <!-- /wp:paragraph -->
      <!-- wp:post-featured-image /-->
      <!-- wp:post-content {"layout":{"type":"constrained"}} /-->
    </main>
    <!-- /wp:group -->
    <!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->
    ```

    Con Query Monitor, comprueba que un acto usa `single-acte.html` (jerarquía de plantillas).

7. **Prueba los casos límite**: un acto sin fecha, una fecha pasada, un lugar con `<script>`, un usuario `cronista` (¿puede crear actos?), `num="1000"` y `num="abc"` en el shortcode.

8. Commits en los dos repositorios (plugin y tema).

{{% /steps %}}

#### Comprobación

- [ ] `https://foguera.test/actes/` lista los actos y cada uno tiene su página con lugar y fecha.
- [ ] La portada muestra los tres próximos actos; los pasados no salen.
- [ ] El `<script>` del lugar se ve como texto, en el shortcode y en la plantilla.
- [ ] Desactivar el plugin hace desaparecer el menú *Actes* sin errores; los datos siguen en la base de datos al reactivarlo.

#### Problemas habituales

- **`/actes/` da 404**: activa el plugin con WP-CLI o desde el panel (no copies el fichero con el plugin ya activo), o guarda los enlaces permanentes.
- **La fecha sale como `2027-06-20T08:00`** en la plantilla: el enlace de bloques muestra el valor tal cual. Mejorarlo es parte de la práctica 6.5.

---

## Práctica 6.5 · Cuenta atrás para la cremà

{{< practica num="6.5" tipo="Autónoma" duracion="1,5 h" nivel="3" ra="RA7: c, e, f, g" entorno="iaw-lab · WordPress · PHP" entrega="ud06/p6_5.md + código" >}}

#### Encargo

Amplía `foguera-actes` (versión **1.1.0**) con:

1. Una **página de ajustes** en *Ajustes → Foguera* (API de ajustes: `add_options_page`, `register_setting` con `sanitize_callback`, `settings_fields`) para guardar la **fecha y hora de la cremà**. Solo la ven quienes tienen `manage_options`.
2. Un shortcode **`[foguera_compte_enrere]`** que muestre «Falten N dies per a la cremà» (o «Bon Sant Joan!» si ya ha pasado), calculado en el servidor con la zona horaria del sitio.
3. Un shortcode **`[foguera_acte_data]`** que, dentro de un acto, muestre su fecha en formato `d/m/Y H:i`, para sustituir el enlace de bloques de la fecha en `single-acte.html`.
4. Las cadenas de texto preparadas para traducir (`__()`, `esc_html__()` con el dominio `foguera-actes`).

Verifícalo con Query Monitor sin avisos de PHP y con el plugin **Plugin Check**, y corrige lo que te indique. En el informe, la tabla de recursos afectados de esta versión y la tabla de pruebas.

---

## Práctica 6.6 · Entrega del tema y el plugin

{{< practica num="6.6" tipo="Proyecto" duracion="1 h" nivel="2" ra="RA7: a, b, c, d, e, f, g" entorno="iaw-lab · Git" entrega="ud06/foguera-child/ + ud06/foguera-actes/ + README.md" >}}

#### Objetivo

Entregar las adaptaciones como un producto que otra persona pueda instalar, entender y mantener.

#### Requisitos

| Parte | Qué incluye |
|---|---|
| Selección de adaptaciones | Tabla requisito → escalón elegido (ajuste, editor, plugin, tema hijo, plugin propio) → alternativa descartada |
| Estructura | Árbol de directorios del tema hijo y del plugin, con la naturaleza de cada fichero |
| Recursos afectados | Ficheros, tablas y metadatos, opciones, URLs, permisos y plantillas que tocan |
| Código | `foguera-child` y `foguera-actes` 1.1.0, con historial de Git (al menos 6 commits con mensajes claros) |
| Verificación | Tabla de pruebas (incluidos casos límite y roles), captura de Query Monitor sin errores y resultado de Plugin Check |
| Documentación | `README.md` y `CHANGELOG.md` de cada uno: qué hace, requisitos, instalación, uso, desinstalación |

> [!IMPORTANT]
> Antes de entregar, **desactiva `WP_DEBUG`** en el `compose.yaml` y desinstala Query Monitor y Plugin Check: son herramientas de desarrollo y no deben quedarse en producción.
