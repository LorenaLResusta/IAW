---
title: "UD01 · Prácticas"
weight: 3
bookToc: true
---

# UD01 · Prácticas

{{< ra "RA1:a,b,c,d,e,f,g,h,i" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [1.1 Apache y hosts virtuales](#práctica-11--apache-y-hosts-virtuales) | Guiada | ●○○ | 2 | RA1: a, c |
| [1.2 PHP-FPM con un pool por aplicación](#práctica-12--php-fpm-con-un-pool-por-aplicación) | Guiada | ●●○ | 2 | RA1: d, e |
| [1.3 MariaDB y acceso desde PHP](#práctica-13--mariadb-y-acceso-desde-php) | Guiada | ●●○ | 2 | RA1: c, f |
| [1.4 HTTPS y endurecimiento](#práctica-14--https-y-endurecimiento) | Guiada | ●●○ | 2 | RA1: g |
| [1.5 El mismo sitio con Nginx](#práctica-15--el-mismo-sitio-con-nginx) | Autónoma | ●●○ | 2 | RA1: b, c, e |
| [1.6 Pila LAMP en contenedores](#práctica-16--pila-lamp-en-contenedores) | Reto | ●●● | 1 | RA1: h |
| [1.7 El servidor de FogueraAlacant](#práctica-17--el-servidor-de-fogueraalacant) | Proyecto | ●●○ | 2 | RA1: a – i |
| **Total** | | | **13 h** | |

---

## Práctica 1.1 · Apache y hosts virtuales

{{< practica num="1.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA1: a, c" entorno="iaw-lab · Apache 2.4 · curl" entrega="no" >}}

#### Objetivo

Instalar Apache y servir dos sitios distintos en la misma IP: `foguera.test` y `socis.foguera.test`, cada uno con su carpeta y sus registros.

#### Desarrollo

{{< ilustra id="ud01-p-hosts" alt="Recorrido de una petición en la práctica: el fichero hosts traduce foguera.test a la IP de la máquina virtual, Apache recibe la petición y busca el sitio que tiene ese ServerName." pie="El recorrido que vas a montar, de izquierda a derecha." >}}

{{% steps %}}

1. **Instala Apache** y comprueba que responde:

    ```bash
    sudo apt update
    sudo apt install -y apache2 curl
    systemctl status apache2 --no-pager
    curl -I http://localhost
    ```

2. **Crea las carpetas** de los dos sitios, con tu usuario como propietario y el grupo `www-data`:

    ```bash
    sudo mkdir -p /var/www/foguera/public /var/www/socis/public
    sudo chown -R $USER:www-data /var/www/foguera /var/www/socis
    echo '<h1>Foguera · web pública</h1>' > /var/www/foguera/public/index.html
    echo '<h1>Foguera · aplicación de socis</h1>' > /var/www/socis/public/index.html
    ```

3. **Define los hosts virtuales**. Crea `/etc/apache2/sites-available/foguera.conf`:

    ```apache
    <VirtualHost *:80>
        ServerName foguera.test
        ServerAlias www.foguera.test
        DocumentRoot /var/www/foguera/public
        <Directory /var/www/foguera/public>
            Options -Indexes +FollowSymLinks
            AllowOverride None
            Require all granted
        </Directory>
        ErrorLog ${APACHE_LOG_DIR}/foguera-error.log
        CustomLog ${APACHE_LOG_DIR}/foguera-access.log combined
    </VirtualHost>
    ```

    Y `/etc/apache2/sites-available/socis.conf` igual, cambiando `ServerName socis.foguera.test`, sin `ServerAlias`, la carpeta `/var/www/socis/public` y el nombre de los registros.

4. **Activa los sitios** y desactiva el de serie:

    ```bash
    sudo a2ensite foguera socis
    sudo a2dissite 000-default
    sudo apachectl configtest && sudo systemctl reload apache2
    sudo apachectl -S
    ```

5. **Prueba sin tocar el DNS**, forzando la cabecera `Host`:

    ```bash
    curl -s -H 'Host: foguera.test' http://127.0.0.1/
    curl -s -H 'Host: socis.foguera.test' http://127.0.0.1/
    ```

6. Añade los nombres al fichero de hosts del **equipo anfitrión** (ver [Entorno](/guia/entorno/)) y ábrelos en el navegador.

{{% /steps %}}

#### Comprobación

- [ ] `apachectl -S` muestra los dos hosts virtuales en el puerto 80.
- [ ] Cada nombre muestra su página; `tail /var/log/apache2/socis-access.log` registra solo las visitas a `socis`.
- [ ] `curl -s http://127.0.0.1/` (sin `Host` conocido) devuelve el **primer** host virtual por orden alfabético: explícalo.

#### Problemas habituales

- **Siempre sale el mismo sitio**: el nombre que escribes no coincide con ningún `ServerName`/`ServerAlias`, o el anfitrión no tiene la entrada en su fichero de hosts.
- **`AH00558: Could not reliably determine the server's fully qualified domain name`**: es un aviso. Se quita con `ServerName iaw-lab` en `/etc/apache2/conf-available/servername.conf` y `a2enconf servername`.

#### Ampliación

Crea un tercer sitio por **puerto** (`Listen 8000` y `<VirtualHost *:8000>`) y explica en qué se diferencia de un host virtual por nombre.

---

## Práctica 1.2 · PHP-FPM con un pool por aplicación

{{< practica num="1.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA1: d, e" entorno="iaw-lab · Apache · PHP-FPM 8.4" entrega="no" >}}

#### Objetivo

Conectar Apache con PHP-FPM y ejecutar la aplicación `socis` en un **pool propio** con su propio usuario, aislado del resto de sitios.

#### Desarrollo

{{% steps %}}

1. **Instala PHP-FPM** y las extensiones que usarás en el curso:

    ```bash
    sudo apt install -y php-fpm php-mysql php-mbstring php-xml php-curl php-zip php-gd php-intl
    php -v
    systemctl status php8.4-fpm --no-pager
    ```

2. **Conecta Apache con PHP-FPM** (pool `www` de serie):

    ```bash
    sudo a2enmod proxy_fcgi setenvif
    sudo a2enconf php8.4-fpm
    sudo systemctl reload apache2
    ```

3. **Comprueba dónde se ejecuta PHP**. En `/var/www/foguera/public/info.php`:

    ```php
    <?php
    echo 'Usuario: ' . get_current_user() . ' / proceso: ' . posix_getpwuid(posix_geteuid())['name'] . "<br>";
    echo 'SAPI: ' . PHP_SAPI . '<br>';
    echo 'Servidor: ' . $_SERVER['SERVER_SOFTWARE'] . '<br>';
    echo 'Hora del servidor: ' . date('H:i:s');
    ```

    Ábrelo en `http://foguera.test/info.php`: la SAPI es `fpm-fcgi` y el proceso, `www-data`. Pulsa «ver código fuente» en el navegador: **no aparece el PHP**, solo el resultado. Eso es procesamiento en el servidor.

4. **Crea un usuario del sistema** para la aplicación de socios y su pool. `/etc/php/8.4/fpm/pool.d/socis.conf`:

    ```ini
    [socis]
    user = socis
    group = socis
    listen = /run/php/php8.4-fpm-socis.sock
    listen.owner = www-data
    listen.group = www-data
    listen.mode = 0660

    pm = ondemand
    pm.max_children = 5
    pm.process_idle_timeout = 30s

    php_admin_value[open_basedir] = /var/www/socis:/tmp
    php_admin_value[error_log] = /var/log/php-socis.log
    php_admin_flag[log_errors] = on
    ```

    ```bash
    sudo adduser --system --group --no-create-home socis
    sudo touch /var/log/php-socis.log && sudo chown socis:socis /var/log/php-socis.log
    sudo chown -R $USER:socis /var/www/socis
    sudo php-fpm8.4 -t && sudo systemctl reload php8.4-fpm
    ls -l /run/php/
    ```

5. **Haz que el sitio `socis` use su pool**. Dentro del `<VirtualHost>` de `socis.conf`:

    ```apache
    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/php8.4-fpm-socis.sock|fcgi://localhost"
    </FilesMatch>
    ```

    ```bash
    cp /var/www/foguera/public/info.php /var/www/socis/public/
    sudo apachectl configtest && sudo systemctl reload apache2
    ```

6. **Comprueba el aislamiento**: `http://socis.foguera.test/info.php` muestra el proceso `socis`. Añade a ese fichero `echo file_get_contents('/var/www/foguera/public/index.html');` y comprueba que **falla** por `open_basedir`.

{{% /steps %}}

#### Comprobación

- [ ] `foguera.test/info.php` se ejecuta como `www-data` y `socis.foguera.test/info.php` como `socis`.
- [ ] El código PHP no se ve desde el navegador.
- [ ] El intento de leer fuera de `/var/www/socis` aparece en `/var/log/php-socis.log`.

#### Limpieza

Borra los `info.php`: mostrar información del servidor es un regalo para un atacante.

```bash
rm /var/www/foguera/public/info.php /var/www/socis/public/info.php
```

#### Problemas habituales

- **`503 Service Unavailable`** tras crear el pool: el socket no existe porque el pool tiene un error. `sudo php-fpm8.4 -t` y `journalctl -u php8.4-fpm`.
- **`Permission denied` en el socket**: `listen.owner/group` tienen que permitir que `www-data` (Apache) escriba en él.

---

## Práctica 1.3 · MariaDB y acceso desde PHP

{{< practica num="1.3" tipo="Guiada" duracion="2 h" nivel="2" ra="RA1: c, f" entorno="iaw-lab · MariaDB 11.8 · PHP (PDO)" entrega="no" >}}

#### Objetivo

Instalar MariaDB, crear la base de datos de socios con un usuario de mínimo privilegio y comprobar que PHP se conecta.

#### Desarrollo

{{% steps %}}

1. **Instala MariaDB** y revisa cómo escucha:

    ```bash
    sudo apt install -y mariadb-server
    sudo ss -tlnp | grep 3306
    sudo mariadb -e "SELECT VERSION(); SELECT user, host, plugin FROM mysql.user;"
    ```

    Fíjate en que solo escucha en `127.0.0.1` y en que `root` usa `unix_socket`.

2. **Crea la base de datos** con el esquema del proyecto. Descárgalo desde la [página del proyecto](/guia/proyecto-foguera/) y cárgalo:

    ```bash
    sudo mariadb < esquema.sql
    sudo mariadb foguera -e "SHOW TABLES; SELECT COUNT(*) FROM socis;"
    ```

3. **Crea el usuario de la aplicación**, con una contraseña aleatoria:

    ```bash
    CLAVE=$(openssl rand -base64 24)
    echo "$CLAVE"     # apúntala en tu gestor de contraseñas
    sudo mariadb -e "CREATE USER 'foguera_app'@'localhost' IDENTIFIED BY '$CLAVE';
      GRANT SELECT, INSERT, UPDATE, DELETE ON foguera.* TO 'foguera_app'@'localhost';"
    mariadb -u foguera_app -p foguera -e "SELECT nom, cognoms FROM socis;"
    mariadb -u foguera_app -p foguera -e "DROP TABLE actes;"     # debe fallar
    ```

4. **Guarda la configuración fuera del `DocumentRoot`**. `/var/www/socis/config.php`:

    ```php
    <?php
    return [
        'dsn'  => 'mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=foguera;charset=utf8mb4',
        'user' => 'foguera_app',
        'pass' => 'LA_CLAVE_GENERADA',
    ];
    ```

    ```bash
    sudo chown $USER:socis /var/www/socis/config.php
    chmod 640 /var/www/socis/config.php
    ```

5. **Prueba la conexión** con `/var/www/socis/public/prova-bd.php`:

    ```php
    <?php
    $cfg = require __DIR__ . '/../config.php';
    try {
        $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $n = $pdo->query('SELECT COUNT(*) FROM socis')->fetchColumn();
        echo "Conexión correcta: $n socis.";
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        echo 'No se ha podido conectar con la base de datos.';
    }
    ```

{{% /steps %}}

#### Comprobación

- [ ] `http://socis.foguera.test/prova-bd.php` muestra el número de socios.
- [ ] `http://socis.foguera.test/../config.php` y `http://socis.foguera.test/config.php` **no** muestran la configuración.
- [ ] El usuario `foguera_app` no puede borrar tablas.
- [ ] Si pones mal la contraseña, el navegador muestra un mensaje genérico y el detalle va a `/var/log/php-socis.log`.

#### Problemas habituales

- **`could not find driver`**: falta `php-mysql`, o has reiniciado Apache pero no PHP-FPM.
- **`Access denied ... @'localhost'`** conectando por `127.0.0.1`: para MariaDB `localhost` (socket) y `127.0.0.1` (TCP) pueden ser cuentas distintas.

#### Ampliación

Instala **Adminer** (un único fichero) en un host virtual que solo escuche en `127.0.0.1:8090` y accede a él con un túnel SSH: `ssh -L 8090:127.0.0.1:8090 iaw-lab`.

---

## Práctica 1.4 · HTTPS y endurecimiento

{{< practica num="1.4" tipo="Guiada" duracion="2 h" nivel="2" ra="RA1: g" entorno="iaw-lab · Apache · mod_ssl · mkcert" entrega="no" >}}

#### Objetivo

Servir los dos sitios solo por HTTPS con un certificado de confianza en el laboratorio, ocultar información del servidor y añadir cabeceras de seguridad.

#### Desarrollo

{{% steps %}}

1. **Crea una CA local y los certificados** con mkcert:

    ```bash
    sudo apt install -y mkcert libnss3-tools
    mkcert -install
    sudo mkdir -p /etc/ssl/foguera
    sudo mkcert -cert-file /etc/ssl/foguera/foguera.pem -key-file /etc/ssl/foguera/foguera-key.pem \
      foguera.test "*.foguera.test"
    sudo chmod 600 /etc/ssl/foguera/foguera-key.pem
    mkcert -CAROOT     # carpeta con rootCA.pem
    ```

    Copia `rootCA.pem` al **equipo anfitrión** e impórtalo en el navegador como autoridad de confianza (en Firefox: *Ajustes → Privacidad y seguridad → Certificados → Ver certificados → Autoridades → Importar*).

2. **Activa los módulos** y transforma `foguera.conf`:

    ```bash
    sudo a2enmod ssl headers rewrite
    ```

    ```apache
    <VirtualHost *:80>
        ServerName foguera.test
        ServerAlias www.foguera.test
        Redirect permanent / https://foguera.test/
    </VirtualHost>

    <VirtualHost *:443>
        ServerName foguera.test
        ServerAlias www.foguera.test
        DocumentRoot /var/www/foguera/public

        SSLEngine on
        SSLCertificateFile    /etc/ssl/foguera/foguera.pem
        SSLCertificateKeyFile /etc/ssl/foguera/foguera-key.pem

        Header always set Strict-Transport-Security "max-age=31536000"
        Header always set X-Content-Type-Options "nosniff"
        Header always set Referrer-Policy "strict-origin-when-cross-origin"
        Header always set X-Frame-Options "SAMEORIGIN"

        <Directory /var/www/foguera/public>
            Options -Indexes +FollowSymLinks
            AllowOverride None
            Require all granted
        </Directory>
        ErrorLog ${APACHE_LOG_DIR}/foguera-error.log
        CustomLog ${APACHE_LOG_DIR}/foguera-access.log combined
    </VirtualHost>
    ```

    Haz lo mismo con `socis.conf` (conservando el `SetHandler` de su pool).

3. **Oculta información**. `/etc/apache2/conf-available/security.conf`: `ServerTokens Prod` y `ServerSignature Off`. En `/etc/php/8.4/fpm/php.ini`: `expose_php = Off`.

    ```bash
    sudo apachectl configtest && sudo systemctl reload apache2 && sudo systemctl restart php8.4-fpm
    ```

4. **Restringe la aplicación de socios a la red del laboratorio** (en el `<Directory>` de `socis`):

    ```apache
    Require ip 127.0.0.1 192.168.56.0/24
    ```

5. **Cortafuegos**: solo SSH, HTTP y HTTPS.

    ```bash
    sudo apt install -y ufw
    sudo ufw allow OpenSSH
    sudo ufw allow 'WWW Full'
    sudo ufw enable
    sudo ufw status verbose
    ```

{{% /steps %}}

#### Comprobación

```bash
curl -sI http://foguera.test | head -3
curl -sI https://foguera.test | grep -Ei 'server|strict|x-content'
```

- [ ] HTTP redirige con `301` a HTTPS.
- [ ] La cabecera `Server` dice solo `Apache`, sin versión ni sistema.
- [ ] El navegador del anfitrión muestra el candado sin avisos.
- [ ] Analiza las cabeceras con la extensión o la página de pruebas que te indique el docente y anota qué falta (pista: `Content-Security-Policy`).

#### Problemas habituales

- **`SSL_ERROR_RX_RECORD_TOO_LONG`**: el navegador habla TLS con un puerto que responde en HTTP: falta `SSLEngine on` o `a2enmod ssl`.
- **El candado sale tachado**: el navegador no tiene importada la CA de mkcert, o el nombre no está en el certificado.

---

## Práctica 1.5 · El mismo sitio con Nginx

{{< practica num="1.5" tipo="Autónoma" duracion="2 h" nivel="2" ra="RA1: b, c, e" entorno="iaw-lab · Nginx · PHP-FPM" entrega="ud01/p1_5.md + conf/nginx/" >}}

#### Objetivo

Comprobar que la arquitectura no depende del servidor web: sirve el sitio `socis` con **Nginx** y el **mismo pool** de PHP-FPM.

#### Encargo

1. Instala Nginx de forma que **no choque** con Apache: que escuche en el puerto `8443` con el mismo certificado.
2. Crea un bloque `server` para `socis.foguera.test` con `root /var/www/socis/public`, que pase los `.php` al socket `/run/php/php8.4-fpm-socis.sock` con `fastcgi_pass`.
3. Aplica lo equivalente a `Options -Indexes`, `server_tokens off` y las mismas cabeceras de seguridad.
4. Compara en el informe, en una tabla, la directiva de Apache y la de Nginx para: nombre del sitio, carpeta raíz, PHP, registros, TLS, cabeceras, restricción por IP.

#### Comprobación

- [ ] `https://socis.foguera.test:8443/prova-bd.php` funciona.
- [ ] `nginx -t` sin errores y la tabla comparativa completa.

---

## Práctica 1.6 · Pila LAMP en contenedores

{{< practica num="1.6" tipo="Reto" duracion="1 h" nivel="3" ra="RA1: h" entorno="iaw-lab · Docker Compose" entrega="ud01/lamp/compose.yaml + README.md" >}}

#### Objetivo

Montar una **plataforma integrada de pruebas** reproducible con Docker Compose: Apache + PHP 8.4 y MariaDB en contenedores, con el código en una carpeta del anfitrión.

#### Encargo

- Servicio `web` con la imagen `php:8.4-apache` y la extensión `pdo_mysql` (pista: un `Dockerfile` de dos líneas con `docker-php-ext-install`).
- Servicio `db` con `mariadb:11.8`, volumen con nombre, y el `esquema.sql` cargado automáticamente al crearse (pista: `/docker-entrypoint-initdb.d/`).
- Contraseñas en un fichero `.env` que **no** se sube.
- El puerto publicado solo en `127.0.0.1`.

En el `README.md`, compara esta plataforma con la instalación de las prácticas 1.1 a 1.4 y con XAMPP: tiempo de montaje, parecido con producción, seguridad y facilidad para borrar y volver a empezar.

---

## Práctica 1.7 · El servidor de FogueraAlacant

{{< practica num="1.7" tipo="Proyecto" duracion="2 h" nivel="2" ra="RA1: a, b, c, d, e, f, g, h, i" entorno="iaw-lab · Apache · PHP-FPM · MariaDB" entrega="ud01/README.md + conf/ + img/" >}}

#### Objetivo

Dejar `iaw-lab` preparado como servidor de la comisión y **documentarlo** de forma que otra persona pudiera reconstruirlo.

#### Requisitos

| Requisito | Detalle |
|---|---|
| Sitios | `foguera.test` (web pública) y `socis.foguera.test` (aplicación), solo HTTPS |
| PHP | Un pool por sitio, cada uno con su usuario del sistema y `open_basedir` |
| Base de datos | `foguera` cargada, usuario de la aplicación con mínimo privilegio, configuración fuera del `DocumentRoot` |
| Seguridad | Cabeceras, `ServerTokens Prod`, `expose_php Off`, cortafuegos, `socis` limitado a la red del laboratorio |
| Permisos | Código no escribible por el servidor web; carpeta `uploads/` de `socis` sí |
| Registros | Un `access.log` y un `error.log` por sitio y un log de PHP por pool |

#### Entrega

`ud01/README.md` con los seis apartados de la sección 10 de la teoría (inventario, procedimiento, ficheros modificados, dónde están las credenciales, comprobaciones e incidencias) y la carpeta `conf/` con los ficheros de Apache y de los pools. Incluye la salida de:

```bash
sudo apachectl -S
ls -l /run/php/
sudo ss -tlnp
curl -sI https://foguera.test
namei -l /var/www/socis/public/index.php
```

> [!TIP]
> Antes de entregar, haz la prueba de fuego: dale tu `README.md` a un compañero o compañera y que intente seguirlo en una máquina limpia. Lo que no consiga hacer es lo que falta en la documentación.
