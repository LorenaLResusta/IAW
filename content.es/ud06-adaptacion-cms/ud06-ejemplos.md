---
title: "UD06 · Ejemplos"
weight: 2
bookToc: true
---

# UD06 · Ejemplos resueltos

Adaptaciones pequeñas y completas para el tema hijo `foguera-child` y el plugin `foguera-actes`. Cada ejemplo dice **dónde** va el código: según la regla de la teoría, la apariencia en el tema y la funcionalidad en un plugin.

{{< ra "RA7:a,b,c,d,e,f,g" >}}

---

## Ejemplo 6.1 · ¿Qué plantilla y qué fichero generan esta página?

**Situación.** Antes de cambiar nada hay que saber qué produce lo que se ve (CE RA7.a, RA7.d).

```bash
wp eval 'echo get_stylesheet(), " ← hijo de ", get_template(), PHP_EOL;'
wp eval 'echo get_stylesheet_directory(), PHP_EOL;'
docker compose exec wordpress grep -rn "foguera_actes" wp-content/plugins wp-content/themes --include=*.php | head
```

```text
foguera-child ← hijo de twentytwentyfive
/var/www/html/wp-content/themes/foguera-child
wp-content/plugins/foguera-actes/foguera-actes.php:92:add_shortcode( 'foguera_actes', function ( $atts ): string {
```

**Qué observar.** Con el panel de Query Monitor (pestaña *Template*) se ve además qué plantilla de la jerarquía se ha elegido para la página actual (`single-acte.html`, `page.html`…).

---

## Ejemplo 6.2 · Un aviso al final de las crónicas

**Dónde:** tema hijo, `functions.php` (es presentación).

```php
<?php
add_filter( 'the_content', function ( string $contingut ): string {
    if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
        return $contingut;
    }
    if ( has_category( 'croniques' ) ) {
        $contingut .= '<p class="foguera-avis">¿Tienes fotos de este acto? Envíalas a '
            . '<a href="mailto:comunicacio@foguera.test">comunicacio@foguera.test</a>.</p>';
    }
    return $contingut;
} );
```

**Qué observar.** El filtro **devuelve** el contenido, modificado o no. Las tres comprobaciones iniciales evitan que el aviso aparezca en extractos, en la fuente RSS o dos veces en la misma página.

---

## Ejemplo 6.3 · Etiquetas Open Graph para compartir en redes

**Dónde:** plugin (si se cambia de tema, las vistas previas en redes deben seguir funcionando).

```php
<?php
add_action( 'wp_head', function (): void {
    if ( ! is_singular() ) {
        return;
    }
    $p = get_queried_object();
    $meta = [
        'og:title'       => get_the_title( $p ),
        'og:description' => wp_trim_words( wp_strip_all_tags( $p->post_content ), 30 ),
        'og:url'         => get_permalink( $p ),
        'og:image'       => get_the_post_thumbnail_url( $p, 'large' ) ?: '',
        'og:type'        => 'article',
    ];
    foreach ( array_filter( $meta ) as $prop => $valor ) {
        printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $prop ), esc_attr( $valor ) );
    }
} );
```

```bash
curl -sk https://foguera.test/presentacio-de-la-bellea-2027/ | grep 'og:'
```

**Qué observar.** Es una **acción**: no devuelve nada, imprime en el momento en que WordPress genera el `<head>`. Todo lo impreso pasa por `esc_attr()`, porque el título lo escribe un usuario.

---

## Ejemplo 6.4 · Shortcode de botón con atributos

**Dónde:** plugin `foguera-actes` (o un plugin de utilidades propio).

```php
<?php
add_shortcode( 'foguera_boto', function ( $atts, ?string $contingut = null ): string {
    $a = shortcode_atts( [ 'url' => '', 'estil' => 'principal' ], $atts, 'foguera_boto' );
    $estils = [ 'principal', 'secundari' ];
    $estil = in_array( $a['estil'], $estils, true ) ? $a['estil'] : 'principal';
    if ( ! $a['url'] || ! $contingut ) {
        return '';
    }
    return sprintf(
        '<a class="wp-element-button foguera-boto-%s" href="%s">%s</a>',
        $estil, esc_url( $a['url'] ), esc_html( $contingut )
    );
} );
```

Uso en el editor: `[foguera_boto url="/fes-te-soci/"]Fes-te soci[/foguera_boto]`

**Qué observar.** Los atributos se **filtran** igual que un formulario: el estilo por lista blanca y la URL con `esc_url()`, que elimina un `javascript:` que alguien intente colar.

---

## Ejemplo 6.5 · Una taxonomía para clasificar los actos

**Dónde:** plugin `foguera-actes`, dentro de `foguera_actes_registra()`.

```php
<?php
register_taxonomy( 'tipus_acte', 'acte', [
    'labels'            => [ 'name' => __( "Tipus d'acte", 'foguera-actes' ), 'singular_name' => __( 'Tipus', 'foguera-actes' ) ],
    'hierarchical'      => true,              // como las categorías (false = como las etiquetas)
    'show_in_rest'      => true,              // visible en el editor de bloques
    'show_admin_column' => true,              // columna en el listado de actos
    'rewrite'           => [ 'slug' => 'tipus' ],
] );
```

```bash
wp plugin deactivate foguera-actes && wp plugin activate foguera-actes   # regenera las URL
for t in Oficial Festiu Infantil Cultural; do wp term create tipus_acte "$t"; done
wp post term add 42 tipus_acte oficial
curl -sk -o /dev/null -w '%{http_code}\n' https://foguera.test/tipus/oficial/
```

**Qué observar.** Cada tipo tiene su propia página (`/tipus/infantil/`) y su propia fuente RSS (`/tipus/infantil/feed/`) sin escribir nada más. Los términos se guardan en `fg_terms`, `fg_term_taxonomy` y `fg_term_relationships` (recursos afectados, CE RA7.d).

---

## Ejemplo 6.6 · Columnas con la fecha y el lugar en el listado del panel

**Dónde:** plugin `foguera-actes`.

```php
<?php
add_filter( 'manage_acte_posts_columns', function ( array $cols ): array {
    $nou = [];
    foreach ( $cols as $clau => $titol ) {
        $nou[ $clau ] = $titol;
        if ( 'title' === $clau ) {
            $nou['foguera_inici'] = __( 'Inici', 'foguera-actes' );
            $nou['foguera_lloc']  = __( 'Lloc', 'foguera-actes' );
        }
    }
    unset( $nou['date'] );                       // la fecha de publicación aquí no interesa
    return $nou;
} );

add_action( 'manage_acte_posts_custom_column', function ( string $col, int $id ): void {
    if ( in_array( $col, [ 'foguera_inici', 'foguera_lloc' ], true ) ) {
        echo esc_html( get_post_meta( $id, $col, true ) ?: '—' );
    }
}, 10, 2 );

add_filter( 'manage_edit-acte_sortable_columns', fn( $cols ) => $cols + [ 'foguera_inici' => 'foguera_inici' ] );
add_action( 'pre_get_posts', function ( WP_Query $q ): void {
    if ( is_admin() && $q->is_main_query() && 'foguera_inici' === $q->get( 'orderby' ) ) {
        $q->set( 'meta_key', 'foguera_inici' );
        $q->set( 'orderby', 'meta_value' );
    }
} );
```

**Qué observar.** Un **filtro** cambia la lista de columnas y una **acción** imprime el contenido de cada celda. Para ordenar por un metadato hay que traducir el `orderby` en `pre_get_posts`. Es una mejora del panel que agradece quien gestiona el calendario.

---

## Ejemplo 6.7 · Un punto de la API REST propio

**Situación.** La aplicación de socios (UD03) o un flujo de n8n quieren los próximos actos en un formato sencillo.

**Dónde:** plugin `foguera-actes`.

```php
<?php
add_action( 'rest_api_init', function (): void {
    register_rest_route( 'foguera/v1', '/actes', [
        'methods'             => 'GET',
        'permission_callback' => '__return_true',           // público: solo datos ya publicados
        'args'                => [ 'num' => [ 'default' => 5, 'sanitize_callback' => 'absint' ] ],
        'callback'            => function ( WP_REST_Request $r ) {
            $q = new WP_Query( [
                'post_type'      => 'acte',
                'posts_per_page' => min( 50, max( 1, $r['num'] ) ),
                'meta_key'       => 'foguera_inici',
                'orderby'        => 'meta_value',
                'order'          => 'ASC',
            ] );
            return array_map( fn( WP_Post $p ) => [
                'titol' => get_the_title( $p ),
                'inici' => get_post_meta( $p->ID, 'foguera_inici', true ),
                'lloc'  => get_post_meta( $p->ID, 'foguera_lloc', true ),
                'url'   => get_permalink( $p ),
            ], $q->posts );
        },
    ] );
} );
```

```bash
curl -sk 'https://foguera.test/wp-json/foguera/v1/actes?num=2' | jq
```

```json
[
  { "titol": "Presentació de la Bellea", "inici": "2027-03-13T20:30", "lloc": "Casal", "url": "https://foguera.test/actes/presentacio-de-la-bellea/" },
  { "titol": "Plantà", "inici": "2027-06-20T08:00", "lloc": "Plaça de la foguera", "url": "https://foguera.test/actes/planta/" }
]
```

**Qué observar.** `permission_callback` es **obligatorio**: aquí es público porque solo devuelve lo que ya se ve en la web. Un punto que modifique datos usaría `fn() => current_user_can( 'edit_posts' )`.

---

## Ejemplo 6.8 · Un patrón propio en el tema hijo

**Dónde:** tema hijo, `patterns/fes-te-soci.php` (WordPress lo registra solo).

```php
<?php
/**
 * Title: Crida «Fes-te soci»
 * Slug: foguera-child/fes-te-soci
 * Categories: call-to-action
 * Keywords: soci, quota, inscripció
 */
?>
<!-- wp:group {"backgroundColor":"foguera-groc","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem"}}}} -->
<div class="wp-block-group has-foguera-groc-background-color has-background" style="padding-top:2rem;padding-bottom:2rem">
  <!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">Fes-te soci de la foguera</h2><!-- /wp:heading -->
  <!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">Des de 10 € al mes. Infantils, adults i jubilats.</p><!-- /wp:paragraph -->
  <!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
  <div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/fes-te-soci/">Inscriu-te</a></div><!-- /wp:button --></div>
  <!-- /wp:buttons -->
</div>
<!-- /wp:group -->
```

**Qué observar.** El patrón de la práctica 5.3 vivía en la base de datos; este vive en un **fichero** del tema: va en Git, se copia con el tema y se puede revisar en un *diff*.

---

## Ejemplo 6.9 · Estilos de bloque en theme.json

**Dónde:** tema hijo, `theme.json` (se añade a lo de la práctica 6.2).

```json
{
  "$schema": "https://schemas.wp.org/trunk/theme.json",
  "version": 3,
  "settings": {
    "typography": {
      "fontSizes": [
        { "slug": "petit", "size": "0.875rem", "name": "Petit" },
        { "slug": "gran",  "size": "clamp(1.5rem, 4vw, 2.5rem)", "name": "Gran" }
      ]
    }
  },
  "styles": {
    "blocks": {
      "core/button": {
        "border": { "radius": "999px" },
        "typography": { "fontWeight": "700", "textTransform": "uppercase" }
      },
      "core/quote": {
        "border": { "left": { "color": "var(--wp--preset--color--foguera-roig)", "width": "4px" } }
      }
    }
  }
}
```

**Qué observar.** Tres líneas de `theme.json` sustituyen decenas de reglas CSS con selectores que cambian de una versión a otra de WordPress. Los tamaños `petit` y `gran` aparecen en el selector de tamaño del editor.

---

## Ejemplo 6.10 · Preparar el plugin para traducirlo

```php
<?php
// Al principio de foguera-actes.php
add_action( 'init', function (): void {
    load_plugin_textdomain( 'foguera-actes', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );
```

```bash
cd ~/foguera-web
wp i18n make-pot wp-content/plugins/foguera-actes wp-content/plugins/foguera-actes/languages/foguera-actes.pot
grep -c msgid wp-content/plugins/foguera-actes/languages/foguera-actes.pot
```

```text
Plugin file detected.
Success: POT file successfully generated.
14
```

**Qué observar.** Las cadenas ya se escribieron con `__()` y `esc_html__()`: WP-CLI las extrae a una plantilla `.pot`, que se traduce (por ejemplo con Poedit) a `foguera-actes-es_ES.po` y `.mo`. El código no cambia para añadir un idioma.

---

## Ejemplo 6.11 · Desinstalar sin dejar basura

**Dónde:** plugin, fichero `uninstall.php` (WordPress lo ejecuta al **borrar** el plugin, no al desactivarlo).

```php
<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'foguera_data_crema' );            // ajuste de la práctica 6.5
foreach ( get_posts( [ 'post_type' => 'acte', 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ] ) as $id ) {
    wp_delete_post( $id, true );                  // borra también sus metadatos
}
```

**Qué observar.** Desactivar debe ser **reversible** (los actos siguen ahí al reactivar); desinstalar, **limpio**. Si los actos son valiosos, es mejor no borrarlos y documentarlo en el `README.md`: es una decisión que hay que tomar y dejar escrita.

---

## Ejemplo 6.12 · Versionar y documentar una entrega

```bash
cd ~/foguera-web/wp-content/plugins/foguera-actes
cat > .gitignore <<'EOF'
*.zip
.DS_Store
EOF
git add -A
git commit -m "Añade taxonomía tipus_acte y columnas en el listado del panel"
sed -i 's/^ \* Version: .*/ * Version:           1.2.0/' foguera-actes.php
cat >> CHANGELOG.md <<'EOF'

## 1.2.0 · 2027-01-15
- Taxonomía «Tipus d'acte» con página y fuente RSS propias.
- Columnas de inicio y lugar, ordenables, en el listado de actos.
EOF
git commit -am "Versión 1.2.0"
git tag -a v1.2.0 -m "Versión 1.2.0"
git log -n 3 --oneline
git archive --format=zip --prefix=foguera-actes/ -o ../foguera-actes-1.2.0.zip v1.2.0
```

**Qué observar.** La versión de la cabecera, la entrada del `CHANGELOG.md` y la etiqueta de Git dicen lo mismo. El ZIP generado desde la etiqueta es exactamente lo que se instala en producción con *Plugins → Añadir nuevo → Subir*.
