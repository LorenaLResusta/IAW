---
title: "UD01 · Ejemplos"
weight: 2
bookToc: true
---

# UD01 · Ejemplos resueltos

Casos concretos sobre `iaw-lab` para ver la teoría funcionando: qué se escribe, qué sale y en qué hay que fijarse. Todos se pueden reproducir en tu máquina; los nombres son los del proyecto FogueraAlacant.

{{< ra "RA1:a,b,c,d,e,f,g,h,i" >}}

---

## Ejemplo 1.1 · Seguir una redirección con curl

**Situación.** El navegador va de `http://foguera.test` a `https://foguera.test/` sin que se note. Quieres ver qué pasa por debajo.

```bash
curl -sI http://foguera.test/
curl -sIL http://foguera.test/ | grep -E '^(HTTP|Location)'
```

```text
HTTP/1.1 301 Moved Permanently
Location: https://foguera.test/

HTTP/1.1 301 Moved Permanently
Location: https://foguera.test/
HTTP/1.1 200 OK
```

**Qué observar.** `-I` pide solo cabeceras; `-L` sigue las redirecciones. Son **dos peticiones**: la primera recibe un `301` con la cabecera `Location`, y el cliente hace la segunda. Si ves más de dos o tres saltos, tienes un bucle de redirecciones.

---

## Ejemplo 1.2 · Diagnosticar por el código de estado

**Situación.** Varias URL de la comisión fallan. Antes de abrir registros, mira solo el código:

```bash
for u in / /info.php /noexiste /config.php /uploads/; do
  printf '%-14s %s\n' "$u" "$(curl -sk -o /dev/null -w '%{http_code}' https://socis.foguera.test$u)"
done
```

```text
/              200
/info.php      503
/noexiste      404
/config.php    404
/uploads/      403
```

| Código | Lectura |
|---|---|
| `503` en un `.php` | Apache no llega a PHP-FPM: pool parado o socket distinto |
| `404` en `config.php` | Correcto: está fuera del `DocumentRoot` |
| `403` en `/uploads/` | Correcto: `Options -Indexes` impide listar la carpeta |

---

## Ejemplo 1.3 · ¿Qué host virtual responde?

**Situación.** Escribes `http://192.168.56.10/` en el navegador y aparece la web pública. ¿Por qué esa y no la de socios?

```bash
sudo apachectl -S
```

```text
VirtualHost configuration:
*:80     is a NameVirtualHost
         default server foguera.test (/etc/apache2/sites-enabled/foguera.conf:1)
         port 80 namevhost foguera.test (/etc/apache2/sites-enabled/foguera.conf:1)
                 alias www.foguera.test
         port 80 namevhost socis.foguera.test (/etc/apache2/sites-enabled/socis.conf:1)
*:443    is a NameVirtualHost
         default server foguera.test (/etc/apache2/sites-enabled/foguera.conf:8)
```

**Qué observar.** Cuando la cabecera `Host` no coincide con ningún `ServerName` (una IP, un nombre mal escrito), responde el **servidor por defecto**: el primero que Apache carga en ese puerto. Para que nadie llegue a una aplicación por accidente, crea un `000-default.conf` que devuelva un error:

```apache
<VirtualHost *:80>
    ServerName default.invalid
    Redirect 404 /
</VirtualHost>
```

---

## Ejemplo 1.4 · Un único nombre canónico

**Situación.** La web responde en `foguera.test` y en `www.foguera.test`, por HTTP y por HTTPS: cuatro direcciones para el mismo contenido. Queremos que todo acabe en `https://foguera.test/`.

```apache
<VirtualHost *:80>
    ServerName foguera.test
    ServerAlias www.foguera.test
    Redirect permanent / https://foguera.test/
</VirtualHost>

<VirtualHost *:443>
    ServerName www.foguera.test
    SSLEngine on
    SSLCertificateFile    /etc/ssl/foguera/foguera.pem
    SSLCertificateKeyFile /etc/ssl/foguera/foguera-key.pem
    Redirect permanent / https://foguera.test/
</VirtualHost>

<VirtualHost *:443>
    ServerName foguera.test
    # ... configuración real del sitio
</VirtualHost>
```

```bash
for u in http://foguera.test http://www.foguera.test https://www.foguera.test; do
  curl -skI "$u/actes/" | grep -i '^location'
done
```

```text
Location: https://foguera.test/actes/
Location: https://foguera.test/actes/
Location: https://foguera.test/actes/
```

**Qué observar.** `Redirect` conserva la ruta (`/actes/`). Un solo nombre canónico evita cookies duplicadas, contenido repetido para los buscadores y certificados que no coinciden.

---

## Ejemplo 1.5 · Zona privada con usuario y contraseña

**Situación.** Los informes de visitas (UD05) se publicarán en `https://socis.foguera.test/informes/`, solo para la junta.

```bash
sudo htpasswd -c -B /etc/apache2/.htpasswd-informes presidencia
sudo htpasswd -B /etc/apache2/.htpasswd-informes tresoreria
sudo chown root:www-data /etc/apache2/.htpasswd-informes
sudo chmod 640 /etc/apache2/.htpasswd-informes
```

```apache
<Location /informes>
    AuthType Basic
    AuthName "Informes de la junta"
    AuthUserFile /etc/apache2/.htpasswd-informes
    <RequireAll>
        Require ip 127.0.0.1 192.168.56.0/24
        Require valid-user
    </RequireAll>
</Location>
```

```bash
curl -sk -o /dev/null -w '%{http_code}\n' https://socis.foguera.test/informes/
curl -sk -o /dev/null -w '%{http_code}\n' -u presidencia https://socis.foguera.test/informes/
```

```text
401
200
```

**Qué observar.** `-B` guarda la contraseña con bcrypt. `RequireAll` exige **las dos** condiciones (red y usuario); con `RequireAny` bastaría una. La autenticación básica envía la contraseña en cada petición: solo es aceptable **sobre HTTPS**.

---

## Ejemplo 1.6 · ¿Cuántos procesos de PHP caben?

**Situación.** Con muchas visitas el sitio se vuelve lento y en el registro de PHP-FPM aparece `server reached pm.max_children setting (5)`. ¿Cuánto se puede subir?

```bash
ps --no-headers -o rss -C php-fpm8.4 | awk '{s+=$1; n++} END {printf "%d procesos, media %.0f MB\n", n, s/n/1024}'
free -m | awk '/Mem:/ {print "Disponible:", $7, "MB"}'
```

```text
6 procesos, media 42 MB
Disponible: 2600 MB
```

Si reservamos 1 GB para MariaDB y el sistema, quedan unos 1600 MB para PHP:

```text
pm.max_children = 1600 / 42 ≈ 38  →  se deja en 30 por margen
```

```ini
pm = dynamic
pm.max_children = 30
pm.start_servers = 4
pm.min_spare_servers = 2
pm.max_spare_servers = 8
```

**Qué observar.** Subir `max_children` sin hacer la cuenta lleva a que el servidor se quede sin memoria y empiece a usar *swap*, que es peor que hacer esperar a algunas peticiones.

---

## Ejemplo 1.7 · ¿Qué php.ini se está usando?

**Situación.** Has puesto `upload_max_filesize = 20M` y la aplicación sigue rechazando ficheros de 5 MB.

```bash
php --ini | head -2
php -r 'echo ini_get("upload_max_filesize"), PHP_EOL;'
echo '<?php echo php_ini_loaded_file(), " → ", ini_get("upload_max_filesize");' | sudo tee /var/www/socis/public/ini.php
curl -sk https://socis.foguera.test/ini.php; sudo rm /var/www/socis/public/ini.php
```

```text
Configuration File (php.ini) Path: /etc/php/8.4/cli
Loaded Configuration File:         /etc/php/8.4/cli/php.ini
20M
/etc/php/8.4/fpm/php.ini → 2M
```

**Qué observar.** Cambiaste el de la **CLI**; el servidor web usa el de **FPM**. Además, si el pool tiene `php_admin_value[upload_max_filesize]`, ese valor manda sobre los dos.

---

## Ejemplo 1.8 · Leer una línea del registro de errores

**Situación.** Una página devuelve «File not found.» y en el registro aparece:

```text
[proxy_fcgi:error] [pid 1234:tid 5678] [client 192.168.56.1:51322] AH01071: Got error 'Primary script unknown'
```

**Qué observar.** Apache ha pasado la petición a PHP-FPM, pero **PHP-FPM no encuentra el fichero**. Causas habituales: el fichero no existe en esa ruta, el `DocumentRoot` de Apache y la ruta que ve PHP no coinciden (típico con contenedores), o `open_basedir` lo deja fuera. Se comprueba con:

```bash
ls -l /var/www/socis/public/pagina.php
sudo -u socis php -r 'var_dump(is_readable("/var/www/socis/public/pagina.php"));'
```

---

## Ejemplo 1.9 · localhost no es 127.0.0.1 en MariaDB

**Situación.** La aplicación conecta con `host=127.0.0.1` y recibe `Access denied`, pero `mariadb -u foguera_app -p` funciona.

```sql
SELECT user, host FROM mysql.user WHERE user = 'foguera_app';
SHOW GRANTS FOR 'foguera_app'@'localhost';
```

```text
+-------------+-----------+
| user        | host      |
+-------------+-----------+
| foguera_app | localhost |
+-------------+-----------+
GRANT SELECT, INSERT, UPDATE, DELETE ON `foguera`.* TO `foguera_app`@`localhost`
```

**Qué observar.** El cliente `mariadb` sin `-h` usa el **socket** y entra como `@'localhost'`. Con `127.0.0.1` la conexión es **TCP** y MariaDB busca `@'127.0.0.1'`, que no existe. Soluciones: usar el socket en el DSN (`unix_socket=/run/mysqld/mysqld.sock`, lo recomendado) o crear la cuenta también para `127.0.0.1`.

---

## Ejemplo 1.10 · Cabeceras de seguridad y cómo comprobarlas

**Situación.** Quieres que el navegador ayude a proteger la web.

```apache
Header always set Strict-Transport-Security "max-age=31536000"
Header always set X-Content-Type-Options "nosniff"
Header always set Referrer-Policy "strict-origin-when-cross-origin"
Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"
Header always set Content-Security-Policy "default-src 'self'; img-src 'self' data:; frame-ancestors 'self'"
```

```bash
curl -skI https://foguera.test/ | grep -iE 'strict|nosniff|referrer|permissions|content-security'
```

| Cabecera | Qué evita |
|---|---|
| `Strict-Transport-Security` | Que el navegador vuelva a intentar HTTP durante un año |
| `X-Content-Type-Options` | Que un fichero subido como imagen se interprete como script |
| `Content-Security-Policy` | Que se ejecuten scripts de otros dominios (limita el XSS) y que te metan en un `iframe` |
| `Permissions-Policy` | Que una página use cámara o micrófono |

**Qué observar.** Una CSP demasiado estricta rompe cosas (WordPress usa scripts en línea en el panel). Se empieza con `Content-Security-Policy-Report-Only`, se miran los avisos de la consola del navegador y después se aplica.

---

## Ejemplo 1.11 · Caché de ficheros estáticos

**Situación.** Cada visita vuelve a descargar el logotipo y la hoja de estilos.

```bash
sudo a2enmod expires
```

```apache
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/webp "access plus 1 month"
    ExpiresByType image/png  "access plus 1 month"
    ExpiresByType text/css   "access plus 1 week"
    ExpiresByType application/javascript "access plus 1 week"
</IfModule>
```

```bash
curl -skI https://foguera.test/logo.png | grep -iE 'cache-control|expires'
```

```text
Cache-Control: max-age=2592000
Expires: Sat, 03 Jan 2027 10:00:00 GMT
```

**Qué observar.** Si cambias el logotipo, el navegador seguirá mostrando el viejo hasta que caduque. Por eso los CMS añaden la versión a la URL (`style.css?ver=1.2.0`).

---

## Ejemplo 1.12 · Servidor de pruebas en un minuto

**Situación.** Quieres probar un script sin tocar Apache.

```bash
mkdir -p ~/prova/public && echo '<?php echo "Hola desde ", PHP_SAPI;' > ~/prova/public/index.php
php -S 127.0.0.1:8000 -t ~/prova/public
```

```text
[Sun Nov 22 10:00:00 2026] PHP 8.4.11 Development Server (http://127.0.0.1:8000) started
```

En otra terminal: `curl http://127.0.0.1:8000` → `Hola desde cli-server`.

**Qué observar.** La SAPI es `cli-server`, no `fpm-fcgi`: usa el `php.ini` de la CLI, atiende las peticiones de una en una y no lee `.htaccess`. Útil para probar; nunca para publicar.

---

## Ejemplo 1.13 · Ficha de documentación de un servicio

**Situación.** Documentar el sitio `socis` en el `README.md` del proyecto (CE RA1.i).

```markdown
## Sitio socis.foguera.test

| Elemento | Valor |
|---|---|
| Host virtual | /etc/apache2/sites-available/socis.conf (HTTP→HTTPS, :443) |
| Código | /var/www/socis (propietario lorena:socis, 750/640) |
| PHP | pool `socis`, socket /run/php/php8.4-fpm-socis.sock, usuario socis |
| Base de datos | foguera, usuario foguera_app@localhost (SELECT, INSERT, UPDATE, DELETE) |
| Credenciales | /var/www/socis/config.php (640) · copia en el gestor de contraseñas |
| Registros | /var/log/apache2/socis-*.log · /var/log/php-socis.log |
| Comprobación | `curl -skI https://socis.foguera.test` → 200 · `sudo apachectl -S` |
```

**Qué observar.** En una tabla así cualquiera sabe **dónde** mirar. Las contraseñas no aparecen: se dice dónde están.
