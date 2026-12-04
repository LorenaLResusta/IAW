---
title: "UD06 · Pràctiques"
weight: 3
bookToc: true
---

# UD06 · Pràctiques

{{< ra "RA7:a,b,c,d,e,f,g" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [6.1 Recorregut pels fitxers de WordPress](#pràctica-61--recorregut-pels-fitxers-de-wordpress) | Guiada | ●○○ | 1,5 | RA7: a, b |
| [6.2 El tema fill foguera-child](#pràctica-62--el-tema-fill-foguera-child) | Guiada | ●●○ | 2 | RA7: c, d, e |
| [6.3 Accions i filtres](#pràctica-63--accions-i-filtres) | Guiada | ●●○ | 1,5 | RA7: e, f |
| [6.4 El plugin foguera-actes](#pràctica-64--el-plugin-foguera-actes) | Guiada | ●●● | 2,5 | RA7: c, d, e, f |
| [6.5 Compte arrere per a la cremà](#pràctica-65--compte-arrere-per-a-la-cremà) | Autònoma | ●●● | 1,5 | RA7: c, e, f, g |
| [6.6 Lliurament del tema i el plugin](#pràctica-66--lliurament-del-tema-i-el-plugin) | Projecte | ●●○ | 1 | RA7: a – g |
| **Total** | | | **10 h** | |

Es treballa en `~/foguera-web`, on el `compose.yaml` del projecte ja munta `wp-content/themes/foguera-child` i `wp-content/plugins/foguera-actes` des d'`iaw-lab`: edites els fitxers amb VS Code i WordPress els veu al moment.

> [!TIP]
> Per a esta unitat, activa la depuració en el `compose.yaml` (en `WORDPRESS_CONFIG_EXTRA`) i torna a crear el contenidor:
> `define('WP_DEBUG', true); define('WP_DEBUG_LOG', true); define('WP_DEBUG_DISPLAY', false);`
> Els errors aniran a `wp-content/debug.log`: `docker compose exec wordpress tail -f wp-content/debug.log`. **Desactiva-ho en acabar la unitat.**

---

## Pràctica 6.1 · Recorregut pels fitxers de WordPress

{{< practica num="6.1" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA7: a, b" entorno="iaw-lab · Docker Compose · WordPress" entrega="no" >}}

#### Objectiu

Conéixer on és cada cosa en una instal·lació real i quina naturalesa té cada fitxer.

#### Desenvolupament

{{% steps %}}

1. **Entra en el contenidor** i recorre l'arrel:

    ```bash
    docker compose exec wordpress bash
    cd /var/www/html
    ls -la
    du -sh wp-admin wp-includes wp-content
    ```

2. **Classifica els fitxers per tipus** en `wp-content`:

    ```bash
    find wp-content -type f | sed -E 's/.*\.([^.\/]+)$/\1/' | sort | uniq -c | sort -rn | head -15
    find wp-content/uploads -name '*.php'        # tiene que salir vacío
    ```

3. **Mira un tema de blocs per dins**:

    ```bash
    ls wp-content/themes/twentytwentyfive/{,templates,parts,patterns,styles}
    head -20 wp-content/themes/twentytwentyfive/style.css
    head -40 wp-content/themes/twentytwentyfive/templates/single.html
    grep -c '"slug"' wp-content/themes/twentytwentyfive/theme.json
    ```

4. **Mira un plugin per dins**: la capçalera de Contact Form 7 i com enganxa el seu shortcode.

    ```bash
    head -20 wp-content/plugins/contact-form-7/wp-contact-form-7.php
    grep -rn "add_shortcode" wp-content/plugins/contact-form-7 | head
    ```

5. **I en la base de dades**: quins tipus de contingut hi ha en `fg_posts`.

    ```bash
    exit
    wp db query "SELECT post_type, COUNT(*) FROM fg_posts GROUP BY post_type"
    ```

6. Ompli la taula amb **deu fitxers** que hages vist: ruta, naturalesa (codi, plantilla, configuració, estil, script, mèdia, traducció, documentació), qui el modifica (nucli, tema, plugin, tu, la junta) i si es perd en actualitzar.

{{% /steps %}}

#### Comprovació

- [ ] Saps dir quines carpetes es copien en una còpia de seguretat i quines no (UD05).
- [ ] Saps on són les plantilles que vas editar en la pràctica 5.3 (pista: `wp_template` en `fg_posts`, no en fitxers).

---

## Pràctica 6.2 · El tema fill foguera-child

{{< practica num="6.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA7: c, d, e" entorno="iaw-lab · WordPress · Twenty Twenty-Five · VS Code" entrega="no" >}}

#### Objectiu

Crear un tema fill de Twenty Twenty-Five amb la paleta i la tipografia de la foguera definides en `theme.json`, un peu propi i un poc de CSS, sense tocar el tema pare.

#### Desenvolupament

{{% steps %}}

1. **Inicia un repositori Git** per al tema:

    ```bash
    cd ~/foguera-web/wp-content/themes/foguera-child
    git init
    ```

2. **`style.css`** amb la capçalera del tema fill (secció 6 de la teoria) i unes regles pròpies:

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

3. **`functions.php`**: en els temes de blocs l'`style.css` del fill no es carrega a soles.

    ```php
    <?php
    defined( 'ABSPATH' ) || exit;

    add_action( 'wp_enqueue_scripts', function () {
        wp_enqueue_style( 'foguera-child', get_stylesheet_uri(), [], wp_get_theme()->get( 'Version' ) );
    } );
    ```

4. **`theme.json`** amb la paleta i els estils:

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

5. **Peu propi**: crea `parts/footer.html` (substituïx el del pare):

    ```html
    <!-- wp:group {"tagName":"footer","backgroundColor":"foguera-roig","textColor":"clar","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem"}}}} -->
    <footer class="wp-block-group has-clar-color has-foguera-roig-background-color has-text-color has-background" style="padding-top:2rem;padding-bottom:2rem">
      <!-- wp:paragraph {"align":"center"} -->
      <p class="has-text-align-center">FogueraAlacant · Casal: carrer de l'Exemple, 1 · Alacant</p>
      <!-- /wp:paragraph -->
    </footer>
    <!-- /wp:group -->
    ```

6. **Activa el tema** i comprova:

    ```bash
    cd ~/foguera-web
    wp theme list
    wp theme activate foguera-child
    ```

    > Si en la pràctica 5.3 vas personalitzar la part «footer» en l'editor, eixa versió (guardada en la base de dades) té prioritat sobre el fitxer. Restablix-la en *Editor → Patrons → Parts de plantilla → Peu → Restableix*.

7. **Primer commit**: `git add . && git commit -m "Tema fill amb la paleta i el peu de la foguera"`.

{{% /steps %}}

#### Comprovació

- [ ] *Aparença → Temes* mostra «Foguera Child» amb el seu pare i sense avisos.
- [ ] La paleta apareix en l'editor de blocs en triar colors.
- [ ] `wp theme update twentytwentyfive` (o reinstal·lar-lo amb `--force`) no esborra res del teu tema.

---

## Pràctica 6.3 · Accions i filtres

{{< practica num="6.3" tipo="Guiada" duracion="1,5 h" nivel="2" ra="RA7: e, f" entorno="iaw-lab · WordPress · Query Monitor" entrega="no" >}}

#### Objectiu

Enganxar-se al nucli amb accions i filtres, separant el que és del tema del que és del lloc, i veure els hooks amb Query Monitor.

#### Desenvolupament

{{% steps %}}

1. **Query Monitor** per a veure el que passa en cada pàgina:

    ```bash
    wp plugin install query-monitor --activate
    ```

    Navega per la web amb la sessió iniciada i obri el tauler de la barra superior: consultes, plantilla utilitzada (*Template*), hooks (*Hooks & Actions*) i errors.

2. **Hooks de presentació en el tema fill** (`functions.php`):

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

3. **Hooks del lloc en un *must-use plugin*** (no depenen del tema i no es poden desactivar des del tauler). Crea `foguera-ajustos.php`:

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

    I prova a iniciar sessió amb un usuari inexistent i amb un de real i contrasenya incorrecta: el missatge és el mateix.

{{% /steps %}}

#### Comprovació

- [ ] Query Monitor mostra les teues funcions enganxades a `excerpt_length`, `wp_footer` i `login_errors`.
- [ ] L'avís «Entorn de proves» ix perquè el `compose.yaml` definix `WP_ENVIRONMENT_TYPE` com a `development`.
- [ ] Saps explicar per què l'enduriment va en un *mu-plugin* i els extractes en el tema.

---

## Pràctica 6.4 · El plugin foguera-actes

{{< practica num="6.4" tipo="Guiada" duracion="2,5 h" nivel="3" ra="RA7: c, d, e, f" entorno="iaw-lab · WordPress · PHP · VS Code" entrega="no" >}}

#### Objectiu

Construir l'agenda d'actes com un plugin propi: un tipus de contingut «Acte» amb data i lloc, una plantilla per a mostrar-lo en el tema fill i un shortcode amb els pròxims actes.

#### Desenvolupament

{{% steps %}}

1. **Inventari previ**: abans d'escriure res, ompli la taula de recursos afectats de la secció 8 de la teoria amb el que esperes que canvie.

2. **El plugin**. Este és el codi complet; llig-lo sencer abans d'utilitzar-lo i localitza cada peça de la secció 7 de la teoria:

    {{< descarga "recursos/foguera/foguera-actes/foguera-actes.php" >}}

    ```bash
    cd ~/foguera-web/wp-content/plugins/foguera-actes
    git init
    # copia aquí foguera-actes.php
    php -l foguera-actes.php
    cd ~/foguera-web && wp plugin activate foguera-actes
    ```

3. **Les peces, una a una**:

    | Línies | Què fan |
    |---|---|
    | `defined( 'ABSPATH' ) \|\| exit;` | Si algú demana `/wp-content/plugins/foguera-actes/foguera-actes.php`, no s'executa res |
    | `foguera_actes_registra()` en `init` | Crea el tipus `acte` amb URL `/actes/…` i dues metadades visibles en l'API REST |
    | `register_activation_hook` | Regenera les regles d'URL una vegada, en activar |
    | `add_meta_box` + `foguera_actes_caixa` | Caixa lateral amb dos camps i un **nonce** |
    | `save_post_acte` | Comprova nonce, desament automàtic i permisos; valida el format de la data; guarda |
    | `add_shortcode( 'foguera_actes' … )` | `WP_Query` sobre la metadada de data, a partir d'ara, ordenada; tot escapat |

4. **Crea actes** des del tauler (*Actes → Afegir acte*) amb els del calendari: Presentació, Plantà, Ofrena i Cremà, amb data i lloc. Comprova les dades:

    ```bash
    wp post list --post_type=acte --fields=ID,post_title
    wp post meta list $(wp post list --post_type=acte --field=ID --posts_per_page=1)
    curl -sk 'https://foguera.test/wp-json/wp/v2/acte?_fields=title,meta' | head -c 400
    ```

5. **Mostra'ls**: afig un bloc *Shortcode* amb `[foguera_actes num="3"]` en la portada i en la pàgina *Calendari*. Els estils de `.foguera-actes` ja són en el tema fill.

6. **Plantilla de l'acte en el tema fill**, `templates/single-acte.html`, que mostra el lloc i la data amb **enllaços de blocs** (*block bindings*) a les metadades:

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

    Amb Query Monitor, comprova que un acte utilitza `single-acte.html` (jerarquia de plantilles).

7. **Prova els casos límit**: un acte sense data, una data passada, un lloc amb `<script>`, un usuari `cronista` (pot crear actes?), `num="1000"` i `num="abc"` en el shortcode.

8. Commits en els dos repositoris (plugin i tema).

{{% /steps %}}

#### Comprovació

- [ ] `https://foguera.test/actes/` llista els actes i cadascun té la seua pàgina amb lloc i data.
- [ ] La portada mostra els tres pròxims actes; els passats no ixen.
- [ ] L'`<script>` del lloc es veu com a text, en el shortcode i en la plantilla.
- [ ] Desactivar el plugin fa desaparéixer el menú *Actes* sense errors; les dades continuen en la base de dades en reactivar-lo.

#### Problemes habituals

- **`/actes/` dona 404**: activa el plugin amb WP-CLI o des del tauler (no copies el fitxer amb el plugin ja actiu), o guarda els enllaços permanents.
- **La data ix com a `2027-06-20T08:00`** en la plantilla: l'enllaç de blocs mostra el valor tal qual. Millorar-ho és part de la pràctica 6.5.

---

## Pràctica 6.5 · Compte arrere per a la cremà

{{< practica num="6.5" tipo="Autónoma" duracion="1,5 h" nivel="3" ra="RA7: c, e, f, g" entorno="iaw-lab · WordPress · PHP" entrega="ud06/p6_5.md + codi" >}}

#### Encàrrec

Amplia `foguera-actes` (versió **1.1.0**) amb:

1. Una **pàgina de configuració** en *Configuració → Foguera* (API de configuració: `add_options_page`, `register_setting` amb `sanitize_callback`, `settings_fields`) per a guardar la **data i hora de la cremà**. Només la veuen els qui tenen `manage_options`.
2. Un shortcode **`[foguera_compte_enrere]`** que mostre «Falten N dies per a la cremà» (o «Bon Sant Joan!» si ja ha passat), calculat en el servidor amb la zona horària del lloc.
3. Un shortcode **`[foguera_acte_data]`** que, dins d'un acte, mostre la seua data en format `d/m/Y H:i`, per a substituir l'enllaç de blocs de la data en `single-acte.html`.
4. Les cadenes de text preparades per a traduir (`__()`, `esc_html__()` amb el domini `foguera-actes`).

Verifica-ho amb Query Monitor sense avisos de PHP i amb el plugin **Plugin Check**, i corregix el que t'indique. En l'informe, la taula de recursos afectats d'esta versió i la taula de proves.

---

## Pràctica 6.6 · Lliurament del tema i el plugin

{{< practica num="6.6" tipo="Proyecto" duracion="1 h" nivel="2" ra="RA7: a, b, c, d, e, f, g" entorno="iaw-lab · Git" entrega="ud06/foguera-child/ + ud06/foguera-actes/ + README.md" >}}

#### Objectiu

Lliurar les adaptacions com un producte que una altra persona puga instal·lar, entendre i mantindre.

#### Requisits

| Part | Què inclou |
|---|---|
| Selecció d'adaptacions | Taula requisit → graó triat (configuració, editor, plugin, tema fill, plugin propi) → alternativa descartada |
| Estructura | Arbre de directoris del tema fill i del plugin, amb la naturalesa de cada fitxer |
| Recursos afectats | Fitxers, taules i metadades, opcions, URL, permisos i plantilles que toquen |
| Codi | `foguera-child` i `foguera-actes` 1.1.0, amb historial de Git (almenys 6 commits amb missatges clars) |
| Verificació | Taula de proves (inclosos casos límit i rols), captura de Query Monitor sense errors i resultat de Plugin Check |
| Documentació | `README.md` i `CHANGELOG.md` de cadascun: què fa, requisits, instal·lació, ús, desinstal·lació |

> [!IMPORTANT]
> Abans de lliurar, **desactiva `WP_DEBUG`** en el `compose.yaml` i desinstal·la Query Monitor i Plugin Check: són ferramentes de desenvolupament i no s'han de quedar en producció.
