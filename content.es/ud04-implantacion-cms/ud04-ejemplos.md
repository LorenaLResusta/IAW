---
title: "UD04 · Ejemplos"
weight: 2
bookToc: true
---

# UD04 · Ejemplos resueltos

Casos de implantación de gestores de contenidos con la web de FogueraAlacant. Las órdenes `wp` se ejecutan con el alias de la práctica 4.2 (`alias wp='docker compose run --rm wpcli wp'`) dentro de `~/foguera-web`.

{{< ra "RA2:a,b,c,d,e,f,g,h" >}}

---

## Ejemplo 4.1 · Elegir el gestor según la necesidad

| Encargo | Tipo de sitio | Elección | Por qué no otro |
|---|---|---|---|
| Web de la foguera con noticias y galería | Portal / blog | WordPress | Joomla o Drupal también valdrían, pero la junta cambia cada pocos años y WordPress lo conoce más gente |
| Tienda de lotería, camisetas y llibrets | Comercio electrónico | WooCommerce (sobre la misma web) o PrestaShop | Una tienda separada (PrestaShop) aísla los pagos; WooCommerce evita mantener dos sistemas |
| Cursos de pirotecnia infantil con tareas y calificaciones | LMS | Moodle | WordPress con un plugin de cursos se queda corto en evaluación y seguimiento |
| Manual de cómo montar el casal | Wiki | DokuWiki | No necesita base de datos (guarda ficheros de texto): fácil de copiar |
| Portal de la Federació con 90 comisiones, cada una editando solo lo suyo | Portal con permisos finos | Drupal o Joomla | Sus grupos y niveles de acceso encajan mejor que los roles de WordPress |

**Qué observar.** La pregunta no es «cuál es el mejor CMS», sino «cuál es la **funcionalidad principal**» (CE RA2.b) y qué coste de mantenimiento se puede asumir.

---

## Ejemplo 4.2 · Comprobar los requisitos antes de instalar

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

**Qué observar.** `imagick` es opcional (WordPress usa `gd` si no está). Este listado, copiado al informe, demuestra que se han comprobado los requisitos (CE RA1.a, RA2.c).

---

## Ejemplo 4.3 · Instalación desatendida con un script

**Situación.** Hay que montar la misma web en el equipo de cada miembro del grupo de comunicación para que hagan pruebas.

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

**Qué observar.** `is-installed` hace el script **idempotente**: si se ejecuta dos veces no rompe nada. Se borran los plugins y temas que no se usan: menos código que actualizar. La contraseña se genera aleatoria y se muestra una sola vez al final; se guarda en el gestor de contraseñas.

---

## Ejemplo 4.4 · Lo que hay en `wp-config.php` y para qué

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

Cambiar las claves (y cerrar todas las sesiones abiertas) si se sospecha que alguien las ha visto:

```bash
wp config shuffle-salts
```

**Qué observar.** `DISALLOW_FILE_MODS` a `true` obliga a instalar y actualizar **solo desde WP-CLI**: el panel ya no puede escribir código en el servidor, aunque alguien robe la cuenta de administrador.

---

## Ejemplo 4.5 · El `.htaccess` de WordPress, línea a línea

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

| Línea | Qué hace |
|---|---|
| `E=HTTP_AUTHORIZATION` | Pasa la cabecera de autenticación a PHP (contraseñas de aplicación de la API) |
| `RewriteRule ^index\.php$ - [L]` | Si ya piden `index.php`, no hace nada más |
| `!-f` y `!-d` | Si lo pedido **no** es un fichero ni una carpeta que existan… |
| `RewriteRule . /index.php` | …se lo pasa a `index.php`, que decide qué página es `/presentacio-2027/` |

**Qué observar.** Por eso los enlaces permanentes dan 404 sin `mod_rewrite` o con `AllowOverride None`: Apache busca una carpeta `presentacio-2027` que no existe.

---

## Ejemplo 4.6 · Impedir que se ejecute PHP en `uploads`

**Situación.** Si un plugin vulnerable permite subir un `.php` a `uploads`, el atacante lo ejecutaría pidiéndolo por URL.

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

**Qué observar.** Como WordPress está detrás del proxy, se usa `LocationMatch` (rutas de URL) y no `Directory` (rutas de disco que Apache no tiene). Es una **segunda barrera**: no corrige el plugin, pero impide que el fallo se convierta en control del servidor.

---

## Ejemplo 4.7 · ¿Llega bien la información del proxy?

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

**Qué observar.** `REMOTE_ADDR` es la IP del proxy (la pasarela de Docker), no la del visitante: la real viaja en `X-Forwarded-For`. `HTTPS = on` lo pone el `wp-config.php` de la imagen oficial al ver `X-Forwarded-Proto: https`. Sin `ProxyPreserveHost On`, `HTTP_HOST` sería `127.0.0.1:8080`.

---

## Ejemplo 4.8 · ¿Han tocado los ficheros de WordPress?

```bash
wp core verify-checksums
wp plugin verify-checksums --all
```

```text
Warning: File doesn't verify against checksum: wp-includes/version.php
Warning: File should not exist: wp-includes/class-wp-cache.php
Error: WordPress installation doesn't verify against checksums.
```

**Qué observar.** WP-CLI compara cada fichero del núcleo y de los plugins del directorio oficial con las sumas publicadas por WordPress.org. Un fichero modificado o que «no debería existir» en `wp-includes` es motivo para sospechar de una intrusión. En una instalación limpia la salida es `Success: WordPress installation verifies against checksums.`

---

## Ejemplo 4.9 · Cambiar de dominio sin romper nada

**Situación.** La web pasa de `http://localhost:8080` (pruebas) a `https://foguera.test`.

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

**Qué observar.** El tipo `PHP` indica datos **serializados**: una cadena como `s:21:"http://localhost:8080"` guarda su longitud. Un `UPDATE ... REPLACE()` en SQL cambiaría el texto pero no el `21`, y WordPress no podría leer ese dato. WP-CLI recalcula las longitudes. Se repite sin `--dry-run` tras hacer una copia.

---

## Ejemplo 4.10 · Medir el efecto de una caché

```bash
for i in 1 2; do ab -n 300 -c 10 https://foguera.test/ 2>/dev/null | grep -E 'Requests per|Time per request.*mean\)$'; done
```

| Configuración | Peticiones/s | Tiempo medio |
|---|--:|--:|
| Sin caché | 38 | 263 ms |
| OPcache activado (de serie) | 41 | 244 ms |
| + caché de página (Cache Enabler) | 610 | 16 ms |
| + caché del navegador para estáticos | 610 | 16 ms (y menos peticiones reales) |

*Cifras orientativas en `iaw-lab` con 2 CPU; las tuyas serán otras.*

**Qué observar.** La caché de página multiplica el rendimiento porque WordPress deja de ejecutar PHP y consultar MariaDB para cada visita. El precio: los usuarios con sesión iniciada y las páginas con formularios no se pueden cachear igual.

---

## Ejemplo 4.11 · Modo mantenimiento durante una intervención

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

**Qué observar.** Mientras dura, los visitantes ven «En mantenimiento» con un código **503**, que indica a los buscadores que es temporal (un 404 o un 500 los confundiría).

---

## Ejemplo 4.12 · Mismo contenido, dos gestores

| | WordPress | Joomla |
|---|---|---|
| Noticia | Entrada (`fg_posts`, `post_type = 'post'`) | Artículo (`jos_content`) |
| Agrupación | Categorías y etiquetas | Categorías anidadas |
| Página «La comissió» | Página | Artículo + elemento de menú |
| Bloque lateral con próximos actos | Bloque en el editor del sitio | Módulo en una posición de la plantilla |
| Usuario que solo escribe | Autor | Grupo *Author* |
| Ampliación | Plugin | Extensión (componente, módulo o plugin) |
| Tablas tras instalar | 12 | Más de 70 |

**Qué observar.** Los conceptos son los mismos (contenido, organización, presentación, permisos, extensiones); cambian los nombres y el grado de detalle. Saber traducir entre ellos es lo que permite administrar cualquier CMS.
