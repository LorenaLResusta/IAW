---
title: "UD04 · Exemples"
weight: 2
bookToc: true
---

# UD04 · Exemples resolts

Casos d'implantació de gestors de continguts amb la web de FogueraAlacant. Les ordres `wp` s'executen amb l'àlies de la pràctica 4.2 (`alias wp='docker compose run --rm wpcli wp'`) dins de `~/foguera-web`.

{{< ra "RA2:a,b,c,d,e,f,g,h" >}}

---

## Exemple 4.1 · Triar el gestor segons la necessitat

| Encàrrec | Tipus de lloc | Elecció | Per què no un altre |
|---|---|---|---|
| Web de la foguera amb notícies i galeria | Portal / blog | WordPress | Joomla o Drupal també valdrien, però la junta canvia cada pocs anys i WordPress el coneix més gent |
| Botiga de loteria, samarretes i llibrets | Comerç electrònic | WooCommerce (sobre la mateixa web) o PrestaShop | Una botiga separada (PrestaShop) aïlla els pagaments; WooCommerce evita mantindre dos sistemes |
| Cursos de pirotècnia infantil amb tasques i qualificacions | LMS | Moodle | WordPress amb un plugin de cursos es queda curt en avaluació i seguiment |
| Manual de com muntar el casal | Wiki | DokuWiki | No necessita base de dades (guarda fitxers de text): fàcil de copiar |
| Portal de la Federació amb 90 comissions, cadascuna editant només el que és seu | Portal amb permisos fins | Drupal o Joomla | Els seus grups i nivells d'accés encaixen millor que els rols de WordPress |

**Què cal observar.** La pregunta no és «quin és el millor CMS», sinó «quina és la **funcionalitat principal**» (CA RA2.b) i quin cost de manteniment es pot assumir.

---

## Exemple 4.2 · Comprovar els requisits abans d'instal·lar

```bash
php -r 'printf("PHP %s\n", PHP_VERSION);'
for ext in mysqli curl gd mbstring xml zip intl imagick; do
  php -m | grep -qix "$ext" && echo "✔ $ext" || echo "✘ $ext"
done
php -r 'echo "memory_limit = ", ini_get("memory_limit"), PHP_EOL;'
apachectl -M 2>/dev/null | grep -E 'rewrite|ssl|headers'
mariadb --version
```

```text
PHP 8.4.11
✔ mysqli
✔ curl
✔ gd
✔ mbstring
✔ xml
✔ zip
✔ intl
✘ imagick
memory_limit = 128M
 rewrite_module (shared)
 ssl_module (shared)
 headers_module (shared)
mariadb from 11.8.3-MariaDB
```

**Què cal observar.** `imagick` és opcional (WordPress utilitza `gd` si no hi és). Este llistat, copiat a l'informe, demostra que s'han comprovat els requisits (CA RA1.a, RA2.c).

---

## Exemple 4.3 · Instal·lació desatesa amb un script

**Situació.** Cal muntar la mateixa web en l'equip de cada membre del grup de comunicació perquè facen proves.

```bash
#!/usr/bin/env bash
# instala-foguera.sh · WordPress de pruebas en un minuto
set -euo pipefail
URL=${1:-http://localhost:8080}
CLAU=$(openssl rand -base64 18)
wp() { docker compose run --rm -T wpcli wp "$@"; }

docker compose up -d && sleep 15
wp core is-installed 2>/dev/null && { echo "Ya instalado"; exit 0; }

wp core install --url="$URL" --title="FogueraAlacant (proves)" \
   --admin_user=admin_proves --admin_email=proves@foguera.test \
   --admin_password="$CLAU" --skip-email
wp language core install es_ES --activate
wp option update timezone_string Europe/Madrid
wp rewrite structure '/%postname%/' --hard
wp option update blog_public 0
wp plugin delete akismet hello
wp theme delete twentytwentythree twentytwentyfour 2>/dev/null || true
for p in "La comissió" "Fes-te soci" "Contacte" "Calendari"; do
  wp post create --post_type=page --post_status=publish --post_title="$p" --porcelain
done
echo "Listo en $URL · usuario admin_proves · contraseña: $CLAU"
```

**Què cal observar.** `is-installed` fa l'script **idempotent**: si s'executa dues vegades no trenca res. S'esborren els plugins i els temes que no s'utilitzen: menys codi que actualitzar. La contrasenya es genera aleatòria i es mostra una sola vegada al final; es guarda en el gestor de contrasenyes.

---

## Exemple 4.4 · El que hi ha en `wp-config.php` i per a què

```php
define( 'DB_NAME', 'wordpress' );
define( 'DB_HOST', 'db' );                       // nombre del servicio en compose.yaml
$table_prefix = 'fg_';

define( 'AUTH_KEY', '...' );                     // 8 claves y sales: firman las cookies
define( 'DISALLOW_FILE_EDIT', true );            // sin editor de código en el panel
define( 'DISALLOW_FILE_MODS', false );           // true = ni instalar ni actualizar desde el panel
define( 'WP_AUTO_UPDATE_CORE', 'minor' );        // solo versiones menores automáticas
define( 'WP_ENVIRONMENT_TYPE', 'production' );   // development, staging o production
define( 'WP_POST_REVISIONS', 10 );               // no guardar revisiones infinitas
define( 'WP_MEMORY_LIMIT', '256M' );
define( 'FORCE_SSL_ADMIN', true );
```

Canviar les claus (i tancar totes les sessions obertes) si se sospita que algú les ha vistes:

```bash
wp config shuffle-salts
```

**Què cal observar.** `DISALLOW_FILE_MODS` a `true` obliga a instal·lar i actualitzar **només des de WP-CLI**: el tauler ja no pot escriure codi en el servidor, encara que algú robe el compte d'administrador.

---

## Exemple 4.5 · L'`.htaccess` de WordPress, línia a línia

```apache
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /index.php [L]
</IfModule>
# END WordPress
```

| Línia | Què fa |
|---|---|
| `E=HTTP_AUTHORIZATION` | Passa la capçalera d'autenticació a PHP (contrasenyes d'aplicació de l'API) |
| `RewriteRule ^index\.php$ - [L]` | Si ja demanen `index.php`, no fa res més |
| `!-f` i `!-d` | Si el que es demana **no** és un fitxer ni una carpeta que existisquen… |
| `RewriteRule . /index.php` | …l'hi passa a `index.php`, que decidix quina pàgina és `/presentacio-2027/` |

**Què cal observar.** Per això els enllaços permanents donen 404 sense `mod_rewrite` o amb `AllowOverride None`: Apache busca una carpeta `presentacio-2027` que no existix.

---

## Exemple 4.6 · Impedir que s'execute PHP en `uploads`

**Situació.** Si un plugin vulnerable permet pujar un `.php` a `uploads`, l'atacant l'executaria demanant-lo per URL.

```apache
# En el host virtual de foguera.test (delante del proxy)
<LocationMatch "^/wp-content/uploads/.*\.(php|phtml|phar)$">
    Require all denied
</LocationMatch>
<LocationMatch "^/(readme\.html|license\.txt|wp-config\.php|xmlrpc\.php)$">
    Require all denied
</LocationMatch>
```

```bash
docker compose exec wordpress sh -c 'echo "<?php echo 1;" > wp-content/uploads/prova.php'
curl -sk -o /dev/null -w '%{http_code}\n' https://foguera.test/wp-content/uploads/prova.php
docker compose exec wordpress rm wp-content/uploads/prova.php
```

```text
403
```

**Què cal observar.** Com que WordPress està darrere de l'intermediari, s'utilitza `LocationMatch` (rutes d'URL) i no `Directory` (rutes de disc que Apache no té). És una **segona barrera**: no corregix el plugin, però impedix que l'error es convertisca en control del servidor.

---

## Exemple 4.7 · Arriba bé la informació de l'intermediari?

```bash
docker compose exec wordpress sh -c 'cat > /var/www/html/cabeceres.php <<EOF
<?php
foreach (["HTTP_HOST","HTTP_X_FORWARDED_PROTO","HTTP_X_FORWARDED_FOR","REMOTE_ADDR","HTTPS"] as \$k)
  echo \$k, " = ", \$_SERVER[\$k] ?? "(no)", PHP_EOL;
EOF'
curl -sk https://foguera.test/cabeceres.php
docker compose exec wordpress rm /var/www/html/cabeceres.php
```

```text
HTTP_HOST = foguera.test
HTTP_X_FORWARDED_PROTO = https
HTTP_X_FORWARDED_FOR = 192.168.56.1
REMOTE_ADDR = 172.19.0.1
HTTPS = on
```

**Què cal observar.** `REMOTE_ADDR` és la IP de l'intermediari (la passarel·la de Docker), no la del visitant: la real viatja en `X-Forwarded-For`. `HTTPS = on` el posa el `wp-config.php` de la imatge oficial en veure `X-Forwarded-Proto: https`. Sense `ProxyPreserveHost On`, `HTTP_HOST` seria `127.0.0.1:8080`.

---

## Exemple 4.8 · Han tocat els fitxers de WordPress?

```bash
wp core verify-checksums
wp plugin verify-checksums --all
```

```text
Warning: File doesn't verify against checksum: wp-includes/version.php
Warning: File should not exist: wp-includes/class-wp-cache.php
Error: WordPress installation doesn't verify against checksums.
```

**Què cal observar.** WP-CLI compara cada fitxer del nucli i dels plugins del directori oficial amb les sumes publicades per WordPress.org. Un fitxer modificat o que «no hauria d'existir» en `wp-includes` és motiu per a sospitar d'una intrusió. En una instal·lació neta l'eixida és `Success: WordPress installation verifies against checksums.`

---

## Exemple 4.9 · Canviar de domini sense trencar res

**Situació.** La web passa de `http://localhost:8080` (proves) a `https://foguera.test`.

```bash
wp search-replace 'http://localhost:8080' 'https://foguera.test' --all-tables --dry-run
```

```text
+------------------+--------------+--------------+------+
| Table            | Column       | Replacements | Type |
+------------------+--------------+--------------+------+
| fg_options       | option_value | 3            | PHP  |
| fg_posts         | post_content | 41           | SQL  |
| fg_posts         | guid         | 57           | SQL  |
| fg_postmeta      | meta_value   | 6            | PHP  |
+------------------+--------------+--------------+------+
Success: 107 replacements to be made.
```

**Què cal observar.** El tipus `PHP` indica dades **serialitzades**: una cadena com `s:21:"http://localhost:8080"` guarda la seua longitud. Un `UPDATE ... REPLACE()` en SQL canviaria el text però no el `21`, i WordPress no podria llegir eixa dada. WP-CLI recalcula les longituds. Es repetix sense `--dry-run` després de fer una còpia.

---

## Exemple 4.10 · Mesurar l'efecte d'una memòria cau

```bash
for i in 1 2; do ab -n 300 -c 10 https://foguera.test/ 2>/dev/null | grep -E 'Requests per|Time per request.*mean\)$'; done
```

| Configuració | Peticions/s | Temps mitjà |
|---|--:|--:|
| Sense memòria cau | 38 | 263 ms |
| OPcache activat (de sèrie) | 41 | 244 ms |
| + memòria cau de pàgina (Cache Enabler) | 610 | 16 ms |
| + memòria cau del navegador per a estàtics | 610 | 16 ms (i menys peticions reals) |

*Xifres orientatives en `iaw-lab` amb 2 CPU; les teues seran unes altres.*

**Què cal observar.** La memòria cau de pàgina multiplica el rendiment perquè WordPress deixa d'executar PHP i consultar MariaDB per a cada visita. El preu: els usuaris amb sessió iniciada i les pàgines amb formularis no es poden guardar igual.

---

## Exemple 4.11 · Mode manteniment durant una intervenció

```bash
wp maintenance-mode activate
curl -sk -o /dev/null -w '%{http_code}\n' https://foguera.test/
wp core update && wp core update-db
wp maintenance-mode deactivate
```

```text
Enabling Maintenance mode...
Success: Activated Maintenance mode.
503
```

**Què cal observar.** Mentre dura, els visitants veuen «En manteniment» amb un codi **503**, que indica als cercadors que és temporal (un 404 o un 500 els confondria).

---

## Exemple 4.12 · El mateix contingut, dos gestors

| | WordPress | Joomla |
|---|---|---|
| Notícia | Entrada (`fg_posts`, `post_type = 'post'`) | Article (`jos_content`) |
| Agrupació | Categories i etiquetes | Categories niades |
| Pàgina «La comissió» | Pàgina | Article + element de menú |
| Bloc lateral amb pròxims actes | Bloc en l'editor del lloc | Mòdul en una posició de la plantilla |
| Usuari que només escriu | Autor | Grup *Author* |
| Ampliació | Plugin | Extensió (component, mòdul o plugin) |
| Taules després d'instal·lar | 12 | Més de 70 |

**Què cal observar.** Els conceptes són els mateixos (contingut, organització, presentació, permisos, extensions); canvien els noms i el grau de detall. Saber traduir entre ells és el que permet administrar qualsevol CMS.
