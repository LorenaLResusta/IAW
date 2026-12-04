---
title: "UD01 · Exemples"
weight: 2
bookToc: true
---

# UD01 · Exemples resolts

Casos concrets sobre `iaw-lab` per a veure la teoria funcionant: què s'escriu, què ix i en què cal fixar-se. Tots es poden reproduir en la teua màquina; els noms són els del projecte FogueraAlacant.

{{< ra "RA1:a,b,c,d,e,f,g,h,i" >}}

---

## Exemple 1.1 · Seguir una redirecció amb curl

**Situació.** El navegador va de `http://foguera.test` a `https://foguera.test/` sense que es note. Vols veure què passa per davall.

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

**Què cal observar.** `-I` demana només capçaleres; `-L` seguix les redireccions. Són **dues peticions**: la primera rep un `301` amb la capçalera `Location`, i el client fa la segona. Si veus més de dos o tres salts, tens un bucle de redireccions.

---

## Exemple 1.2 · Diagnosticar pel codi d'estat

**Situació.** Diverses URL de la comissió fallen. Abans d'obrir registres, mira només el codi:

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

| Codi | Lectura |
|---|---|
| `503` en un `.php` | Apache no arriba a PHP-FPM: pool aturat o sòcol distint |
| `404` en `config.php` | Correcte: està fora del `DocumentRoot` |
| `403` en `/uploads/` | Correcte: `Options -Indexes` impedix llistar la carpeta |

---

## Exemple 1.3 · Quin host virtual respon?

**Situació.** Escrius `http://192.168.56.10/` en el navegador i apareix la web pública. Per què eixa i no la de socis?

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

**Què cal observar.** Quan la capçalera `Host` no coincidix amb cap `ServerName` (una IP, un nom mal escrit), respon el **servidor per defecte**: el primer que Apache carrega en eixe port. Perquè ningú no arribe a una aplicació per accident, crea un `000-default.conf` que torne un error:

```apache
<VirtualHost *:80>
    ServerName default.invalid
    Redirect 404 /
</VirtualHost>
```

---

## Exemple 1.4 · Un únic nom canònic

**Situació.** La web respon en `foguera.test` i en `www.foguera.test`, per HTTP i per HTTPS: quatre adreces per al mateix contingut. Volem que tot acabe en `https://foguera.test/`.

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

**Què cal observar.** `Redirect` conserva la ruta (`/actes/`). Un sol nom canònic evita galetes duplicades, contingut repetit per als cercadors i certificats que no coincidixen.

---

## Exemple 1.5 · Zona privada amb usuari i contrasenya

**Situació.** Els informes de visites (UD05) es publicaran en `https://socis.foguera.test/informes/`, només per a la junta.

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

**Què cal observar.** `-B` guarda la contrasenya amb bcrypt. `RequireAll` exigix **les dues** condicions (xarxa i usuari); amb `RequireAny` n'hi hauria prou amb una. L'autenticació bàsica envia la contrasenya en cada petició: només és acceptable **sobre HTTPS**.

---

## Exemple 1.6 · Quants processos de PHP hi caben?

**Situació.** Amb moltes visites el lloc es torna lent i en el registre de PHP-FPM apareix `server reached pm.max_children setting (5)`. Quant es pot pujar?

```bash
ps --no-headers -o rss -C php-fpm8.4 | awk '{s+=$1; n++} END {printf "%d procesos, media %.0f MB\n", n, s/n/1024}'
free -m | awk '/Mem:/ {print "Disponible:", $7, "MB"}'
```

```text
6 procesos, media 42 MB
Disponible: 2600 MB
```

Si reservem 1 GB per a MariaDB i el sistema, queden uns 1600 MB per a PHP:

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

**Què cal observar.** Pujar `max_children` sense fer el compte porta a que el servidor es quede sense memòria i comence a utilitzar *swap*, que és pitjor que fer esperar algunes peticions.

---

## Exemple 1.7 · Quin php.ini s'està utilitzant?

**Situació.** Has posat `upload_max_filesize = 20M` i l'aplicació continua rebutjant fitxers de 5 MB.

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

**Què cal observar.** Vas canviar el de la **CLI**; el servidor web utilitza el de **FPM**. A més, si el pool té `php_admin_value[upload_max_filesize]`, eixe valor mana sobre els dos.

---

## Exemple 1.8 · Llegir una línia del registre d'errors

**Situació.** Una pàgina torna «File not found.» i en el registre apareix:

```text
[proxy_fcgi:error] [pid 1234:tid 5678] [client 192.168.56.1:51322] AH01071: Got error 'Primary script unknown'
```

**Què cal observar.** Apache ha passat la petició a PHP-FPM, però **PHP-FPM no troba el fitxer**. Causes habituals: el fitxer no existix en eixa ruta, el `DocumentRoot` d'Apache i la ruta que veu PHP no coincidixen (típic amb contenidors), o `open_basedir` el deixa fora. Es comprova amb:

```bash
ls -l /var/www/socis/public/pagina.php
sudo -u socis php -r 'var_dump(is_readable("/var/www/socis/public/pagina.php"));'
```

---

## Exemple 1.9 · localhost no és 127.0.0.1 en MariaDB

**Situació.** L'aplicació connecta amb `host=127.0.0.1` i rep `Access denied`, però `mariadb -u foguera_app -p` funciona.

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

**Què cal observar.** El client `mariadb` sense `-h` utilitza el **sòcol** i entra com a `@'localhost'`. Amb `127.0.0.1` la connexió és **TCP** i MariaDB busca `@'127.0.0.1'`, que no existix. Solucions: utilitzar el sòcol en el DSN (`unix_socket=/run/mysqld/mysqld.sock`, el recomanat) o crear el compte també per a `127.0.0.1`.

---

## Exemple 1.10 · Capçaleres de seguretat i com comprovar-les

**Situació.** Vols que el navegador ajude a protegir la web.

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

| Capçalera | Què evita |
|---|---|
| `Strict-Transport-Security` | Que el navegador torne a intentar HTTP durant un any |
| `X-Content-Type-Options` | Que un fitxer pujat com a imatge s'interprete com a script |
| `Content-Security-Policy` | Que s'executen scripts d'altres dominis (limita l'XSS) i que et fiquen en un `iframe` |
| `Permissions-Policy` | Que una pàgina utilitze càmera o micròfon |

**Què cal observar.** Una CSP massa estricta trenca coses (WordPress utilitza scripts en línia en el tauler). Es comença amb `Content-Security-Policy-Report-Only`, es miren els avisos de la consola del navegador i després s'aplica.

---

## Exemple 1.11 · Memòria cau de fitxers estàtics

**Situació.** Cada visita torna a descarregar el logotip i el full d'estils.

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

**Què cal observar.** Si canvies el logotip, el navegador continuarà mostrant el vell fins que caduque. Per això els CMS afigen la versió a l'URL (`style.css?ver=1.2.0`).

---

## Exemple 1.12 · Servidor de proves en un minut

**Situació.** Vols provar un script sense tocar Apache.

```bash
mkdir -p ~/prova/public && echo '<?php echo "Hola desde ", PHP_SAPI;' > ~/prova/public/index.php
php -S 127.0.0.1:8000 -t ~/prova/public
```

```text
[Sun Nov 22 10:00:00 2026] PHP 8.4.11 Development Server (http://127.0.0.1:8000) started
```

En un altre terminal: `curl http://127.0.0.1:8000` → `Hola desde cli-server`.

**Què cal observar.** La SAPI és `cli-server`, no `fpm-fcgi`: utilitza el `php.ini` de la CLI, atén les peticions d'una en una i no llig `.htaccess`. Útil per a provar; mai per a publicar.

---

## Exemple 1.13 · Fitxa de documentació d'un servei

**Situació.** Documentar el lloc `socis` en el `README.md` del projecte (CA RA1.i).

```markdown
## Lloc socis.foguera.test

| Element | Valor |
|---|---|
| Host virtual | /etc/apache2/sites-available/socis.conf (HTTP→HTTPS, :443) |
| Codi | /var/www/socis (propietari lorena:socis, 750/640) |
| PHP | pool `socis`, sòcol /run/php/php8.4-fpm-socis.sock, usuari socis |
| Base de dades | foguera, usuari foguera_app@localhost (SELECT, INSERT, UPDATE, DELETE) |
| Credencials | /var/www/socis/config.php (640) · còpia en el gestor de contrasenyes |
| Registres | /var/log/apache2/socis-*.log · /var/log/php-socis.log |
| Comprovació | `curl -skI https://socis.foguera.test` → 200 · `sudo apachectl -S` |
```

**Què cal observar.** En una taula així qualsevol sap **on** mirar. Les contrasenyes no hi apareixen: es diu on són.
