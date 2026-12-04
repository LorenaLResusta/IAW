---
title: "UD06 · Exemples"
weight: 2
bookToc: true
---

# UD06 · Exemples resolts

Adaptacions xicotetes i completes per al tema fill `foguera-child` i el plugin `foguera-actes`. Cada exemple diu **on** va el codi: segons la regla de la teoria, l'aparença en el tema i la funcionalitat en un plugin.

{{< ra "RA7:a,b,c,d,e,f,g" >}}

---

## Exemple 6.1 · Quina plantilla i quin fitxer generen esta pàgina?

**Situació.** Abans de canviar res cal saber què produïx el que es veu (CA RA7.a, RA7.d).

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

**Què cal observar.** Amb el tauler de Query Monitor (pestanya *Template*) es veu a més quina plantilla de la jerarquia s'ha triat per a la pàgina actual (`single-acte.html`, `page.html`…).

---

## Exemple 6.2 · Un avís al final de les cròniques

**On:** tema fill, `functions.php` (és presentació).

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

**Què cal observar.** El filtre **torna** el contingut, modificat o no. Les tres comprovacions inicials eviten que l'avís aparega en extractes, en la font RSS o dues vegades en la mateixa pàgina.

---

## Exemple 6.3 · Etiquetes Open Graph per a compartir en xarxes

**On:** plugin (si es canvia de tema, les vistes prèvies en xarxes han de continuar funcionant).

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

**Què cal observar.** És una **acció**: no torna res, imprimix en el moment en què WordPress genera el `<head>`. Tot el que s'imprimix passa per `esc_attr()`, perquè el títol l'escriu un usuari.

---

## Exemple 6.4 · Shortcode de botó amb atributs

**On:** plugin `foguera-actes` (o un plugin d'utilitats propi).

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

Ús en l'editor: `[foguera_boto url="/fes-te-soci/"]Fes-te soci[/foguera_boto]`

**Què cal observar.** Els atributs es **filtren** igual que un formulari: l'estil per llista blanca i l'URL amb `esc_url()`, que elimina un `javascript:` que algú intente colar.

---

## Exemple 6.5 · Una taxonomia per a classificar els actes

**On:** plugin `foguera-actes`, dins de `foguera_actes_registra()`.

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

**Què cal observar.** Cada tipus té la seua pròpia pàgina (`/tipus/infantil/`) i la seua pròpia font RSS (`/tipus/infantil/feed/`) sense escriure res més. Els termes es guarden en `fg_terms`, `fg_term_taxonomy` i `fg_term_relationships` (recursos afectats, CA RA7.d).

---

## Exemple 6.6 · Columnes amb la data i el lloc en el llistat del tauler

**On:** plugin `foguera-actes`.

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

**Què cal observar.** Un **filtre** canvia la llista de columnes i una **acció** imprimix el contingut de cada cel·la. Per a ordenar per una metadada cal traduir l'`orderby` en `pre_get_posts`. És una millora del tauler que agraïx qui gestiona el calendari.

---

## Exemple 6.7 · Un punt de l'API REST propi

**Situació.** L'aplicació de socis (UD03) o un flux d'n8n volen els pròxims actes en un format senzill.

**On:** plugin `foguera-actes`.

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

**Què cal observar.** `permission_callback` és **obligatori**: ací és públic perquè només torna el que ja es veu en la web. Un punt que modifique dades utilitzaria `fn() => current_user_can( 'edit_posts' )`.

---

## Exemple 6.8 · Un patró propi en el tema fill

**On:** tema fill, `patterns/fes-te-soci.php` (WordPress el registra a soles).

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

**Què cal observar.** El patró de la pràctica 5.3 vivia en la base de dades; este viu en un **fitxer** del tema: va en Git, es copia amb el tema i es pot revisar en un *diff*.

---

## Exemple 6.9 · Estils de bloc en theme.json

**On:** tema fill, `theme.json` (s'afig al de la pràctica 6.2).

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

**Què cal observar.** Tres línies de `theme.json` substituïxen desenes de regles CSS amb selectors que canvien d'una versió a una altra de WordPress. Les grandàries `petit` i `gran` apareixen en el selector de grandària de l'editor.

---

## Exemple 6.10 · Preparar el plugin per a traduir-lo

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

**Què cal observar.** Les cadenes ja es van escriure amb `__()` i `esc_html__()`: WP-CLI les extrau a una plantilla `.pot`, que es traduïx (per exemple amb Poedit) a `foguera-actes-es_ES.po` i `.mo`. El codi no canvia per a afegir un idioma.

---

## Exemple 6.11 · Desinstal·lar sense deixar fem

**On:** plugin, fitxer `uninstall.php` (WordPress l'executa en **esborrar** el plugin, no en desactivar-lo).

```php
<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'foguera_data_crema' );            // ajuste de la práctica 6.5
foreach ( get_posts( [ 'post_type' => 'acte', 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ] ) as $id ) {
    wp_delete_post( $id, true );                  // borra también sus metadatos
}
```

**Què cal observar.** Desactivar ha de ser **reversible** (els actes continuen ahí en reactivar); desinstal·lar, **net**. Si els actes són valuosos, és millor no esborrar-los i documentar-ho en el `README.md`: és una decisió que cal prendre i deixar escrita.

---

## Exemple 6.12 · Versionar i documentar un lliurament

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

**Què cal observar.** La versió de la capçalera, l'entrada del `CHANGELOG.md` i l'etiqueta de Git diuen el mateix. El ZIP generat des de l'etiqueta és exactament el que s'instal·la en producció amb *Extensions → Afig una extensió → Puja*.
