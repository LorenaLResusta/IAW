---
title: "UD01 · Pràctiques"
weight: 3
bookToc: true
---

# UD01 · Pràctiques

{{< ra "RA1:a,b,c,d,e,f,g,h,i" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [1.1 Apache i hosts virtuals](#pràctica-11--apache-i-hosts-virtuals) | Guiada | ●○○ | 2 | RA1: a, c |
| [1.2 PHP-FPM amb un pool per aplicació](#pràctica-12--php-fpm-amb-un-pool-per-aplicació) | Guiada | ●●○ | 2 | RA1: d, e |
| [1.3 MariaDB i accés des de PHP](#pràctica-13--mariadb-i-accés-des-de-php) | Guiada | ●●○ | 2 | RA1: c, f |
| [1.4 HTTPS i enduriment](#pràctica-14--https-i-enduriment) | Guiada | ●●○ | 2 | RA1: g |
| [1.5 El mateix lloc amb Nginx](#pràctica-15--el-mateix-lloc-amb-nginx) | Autònoma | ●●○ | 2 | RA1: b, c, e |
| [1.6 Pila LAMP en contenidors](#pràctica-16--pila-lamp-en-contenidors) | Repte | ●●● | 1 | RA1: h |
| [1.7 El servidor de FogueraAlacant](#pràctica-17--el-servidor-de-fogueraalacant) | Projecte | ●●○ | 2 | RA1: a – i |
| **Total** | | | **13 h** | |

---

## Pràctica 1.1 · Apache i hosts virtuals

{{< practica num="1.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA1: a, c" entorno="iaw-lab · Apache 2.4 · curl" entrega="no" >}}

#### Objectiu

Instal·lar Apache i servir dos llocs distints en la mateixa IP: `foguera.test` i `socis.foguera.test`, cadascun amb la seua carpeta i els seus registres.

#### Desenvolupament

{{% steps %}}

1. **Instal·la Apache** i comprova que respon:

    ```bash
    sudo apt update
    sudo apt install -y apache2 curl
    systemctl status apache2 --no-pager
    curl -I http://localhost
    ```

2. **Crea les carpetes** dels dos llocs, amb el teu usuari com a propietari i el grup `www-data`:

    ```bash
    sudo mkdir -p /var/www/foguera/public /var/www/socis/public
    sudo chown -R $USER:www-data /var/www/foguera /var/www/socis
    echo '<h1>Foguera · web pública</h1>' > /var/www/foguera/public/index.html
    echo '<h1>Foguera · aplicación de socis</h1>' > /var/www/socis/public/index.html
    ```

3. **Definix els hosts virtuals**. Crea `/etc/apache2/sites-available/foguera.conf`:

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

    I `/etc/apache2/sites-available/socis.conf` igual, canviant `ServerName socis.foguera.test`, sense `ServerAlias`, la carpeta `/var/www/socis/public` i el nom dels registres.

4. **Activa els llocs** i desactiva el de sèrie:

    ```bash
    sudo a2ensite foguera socis
    sudo a2dissite 000-default
    sudo apachectl configtest && sudo systemctl reload apache2
    sudo apachectl -S
    ```

5. **Prova sense tocar el DNS**, forçant la capçalera `Host`:

    ```bash
    curl -s -H 'Host: foguera.test' http://127.0.0.1/
    curl -s -H 'Host: socis.foguera.test' http://127.0.0.1/
    ```

6. Afig els noms al fitxer de hosts de l'**equip amfitrió** (vegeu [Entorn](/guia/entorno/)) i obri'ls en el navegador.

{{% /steps %}}

#### Comprovació

- [ ] `apachectl -S` mostra els dos hosts virtuals en el port 80.
- [ ] Cada nom mostra la seua pàgina; `tail /var/log/apache2/socis-access.log` registra només les visites a `socis`.
- [ ] `curl -s http://127.0.0.1/` (sense un `Host` conegut) torna el **primer** host virtual per ordre alfabètic: explica-ho.

#### Problemes habituals

- **Sempre ix el mateix lloc**: el nom que escrius no coincidix amb cap `ServerName`/`ServerAlias`, o l'amfitrió no té l'entrada en el seu fitxer de hosts.
- **`AH00558: Could not reliably determine the server's fully qualified domain name`**: és un avís. Es lleva amb `ServerName iaw-lab` en `/etc/apache2/conf-available/servername.conf` i `a2enconf servername`.

#### Ampliació

Crea un tercer lloc per **port** (`Listen 8000` i `<VirtualHost *:8000>`) i explica en què es diferencia d'un host virtual per nom.

---

## Pràctica 1.2 · PHP-FPM amb un pool per aplicació

{{< practica num="1.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA1: d, e" entorno="iaw-lab · Apache · PHP-FPM 8.4" entrega="no" >}}

#### Objectiu

Connectar Apache amb PHP-FPM i executar l'aplicació `socis` en un **pool propi** amb el seu propi usuari, aïllat de la resta de llocs.

#### Desenvolupament

{{% steps %}}

1. **Instal·la PHP-FPM** i les extensions que utilitzaràs en el curs:

    ```bash
    sudo apt install -y php-fpm php-mysql php-mbstring php-xml php-curl php-zip php-gd php-intl
    php -v
    systemctl status php8.4-fpm --no-pager
    ```

2. **Connecta Apache amb PHP-FPM** (pool `www` de sèrie):

    ```bash
    sudo a2enmod proxy_fcgi setenvif
    sudo a2enconf php8.4-fpm
    sudo systemctl reload apache2
    ```

3. **Comprova on s'executa PHP**. En `/var/www/foguera/public/info.php`:

    ```php
    <?php
    echo 'Usuario: ' . get_current_user() . ' / proceso: ' . posix_getpwuid(posix_geteuid())['name'] . "<br>";
    echo 'SAPI: ' . PHP_SAPI . '<br>';
    echo 'Servidor: ' . $_SERVER['SERVER_SOFTWARE'] . '<br>';
    echo 'Hora del servidor: ' . date('H:i:s');
    ```

    Obri'l en `http://foguera.test/info.php`: la SAPI és `fpm-fcgi` i el procés, `www-data`. Prem «mostra el codi font» en el navegador: **no apareix el PHP**, només el resultat. Això és processament en el servidor.

4. **Crea un usuari del sistema** per a l'aplicació de socis i el seu pool. `/etc/php/8.4/fpm/pool.d/socis.conf`:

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

5. **Fes que el lloc `socis` utilitze el seu pool**. Dins del `<VirtualHost>` de `socis.conf`:

    ```apache
    <FilesMatch "\.php$">
        SetHandler "proxy:unix:/run/php/php8.4-fpm-socis.sock|fcgi://localhost"
    </FilesMatch>
    ```

    ```bash
    cp /var/www/foguera/public/info.php /var/www/socis/public/
    sudo apachectl configtest && sudo systemctl reload apache2
    ```

6. **Comprova l'aïllament**: `http://socis.foguera.test/info.php` mostra el procés `socis`. Afig a eixe fitxer `echo file_get_contents('/var/www/foguera/public/index.html');` i comprova que **falla** per `open_basedir`.

{{% /steps %}}

#### Comprovació

- [ ] `foguera.test/info.php` s'executa com a `www-data` i `socis.foguera.test/info.php` com a `socis`.
- [ ] El codi PHP no es veu des del navegador.
- [ ] L'intent de llegir fora de `/var/www/socis` apareix en `/var/log/php-socis.log`.

#### Neteja

Esborra els `info.php`: mostrar informació del servidor és un regal per a un atacant.

```bash
rm /var/www/foguera/public/info.php /var/www/socis/public/info.php
```

#### Problemes habituals

- **`503 Service Unavailable`** després de crear el pool: el sòcol no existix perquè el pool té un error. `sudo php-fpm8.4 -t` i `journalctl -u php8.4-fpm`.
- **`Permission denied` en el sòcol**: `listen.owner/group` han de permetre que `www-data` (Apache) hi escriga.

---

## Pràctica 1.3 · MariaDB i accés des de PHP

{{< practica num="1.3" tipo="Guiada" duracion="2 h" nivel="2" ra="RA1: c, f" entorno="iaw-lab · MariaDB 11.8 · PHP (PDO)" entrega="no" >}}

#### Objectiu

Instal·lar MariaDB, crear la base de dades de socis amb un usuari de mínim privilegi i comprovar que PHP s'hi connecta.

#### Desenvolupament

{{% steps %}}

1. **Instal·la MariaDB** i revisa com escolta:

    ```bash
    sudo apt install -y mariadb-server
    sudo ss -tlnp | grep 3306
    sudo mariadb -e "SELECT VERSION(); SELECT user, host, plugin FROM mysql.user;"
    ```

    Fixa't que només escolta en `127.0.0.1` i que `root` utilitza `unix_socket`.

2. **Crea la base de dades** amb l'esquema del projecte. Descarrega'l des de la [pàgina del projecte](/guia/proyecto-foguera/) i carrega'l:

    ```bash
    sudo mariadb < esquema.sql
    sudo mariadb foguera -e "SHOW TABLES; SELECT COUNT(*) FROM socis;"
    ```

3. **Crea l'usuari de l'aplicació**, amb una contrasenya aleatòria:

    ```bash
    CLAVE=$(openssl rand -base64 24)
    echo "$CLAVE"     # apúntala en tu gestor de contraseñas
    sudo mariadb -e "CREATE USER 'foguera_app'@'localhost' IDENTIFIED BY '$CLAVE';
      GRANT SELECT, INSERT, UPDATE, DELETE ON foguera.* TO 'foguera_app'@'localhost';"
    mariadb -u foguera_app -p foguera -e "SELECT nom, cognoms FROM socis;"
    mariadb -u foguera_app -p foguera -e "DROP TABLE actes;"     # debe fallar
    ```

4. **Guarda la configuració fora del `DocumentRoot`**. `/var/www/socis/config.php`:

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

5. **Prova la connexió** amb `/var/www/socis/public/prova-bd.php`:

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

#### Comprovació

- [ ] `http://socis.foguera.test/prova-bd.php` mostra el nombre de socis.
- [ ] `http://socis.foguera.test/../config.php` i `http://socis.foguera.test/config.php` **no** mostren la configuració.
- [ ] L'usuari `foguera_app` no pot esborrar taules.
- [ ] Si poses malament la contrasenya, el navegador mostra un missatge genèric i el detall va a `/var/log/php-socis.log`.

#### Problemes habituals

- **`could not find driver`**: falta `php-mysql`, o has reiniciat Apache però no PHP-FPM.
- **`Access denied ... @'localhost'`** connectant per `127.0.0.1`: per a MariaDB `localhost` (sòcol) i `127.0.0.1` (TCP) poden ser comptes distints.

#### Ampliació

Instal·la **Adminer** (un únic fitxer) en un host virtual que només escolte en `127.0.0.1:8090` i accedix-hi amb un túnel SSH: `ssh -L 8090:127.0.0.1:8090 iaw-lab`.

---

## Pràctica 1.4 · HTTPS i enduriment

{{< practica num="1.4" tipo="Guiada" duracion="2 h" nivel="2" ra="RA1: g" entorno="iaw-lab · Apache · mod_ssl · mkcert" entrega="no" >}}

#### Objectiu

Servir els dos llocs només per HTTPS amb un certificat de confiança en el laboratori, amagar informació del servidor i afegir capçaleres de seguretat.

#### Desenvolupament

{{% steps %}}

1. **Crea una CA local i els certificats** amb mkcert:

    ```bash
    sudo apt install -y mkcert libnss3-tools
    mkcert -install
    sudo mkdir -p /etc/ssl/foguera
    sudo mkcert -cert-file /etc/ssl/foguera/foguera.pem -key-file /etc/ssl/foguera/foguera-key.pem \
      foguera.test "*.foguera.test"
    sudo chmod 600 /etc/ssl/foguera/foguera-key.pem
    mkcert -CAROOT     # carpeta con rootCA.pem
    ```

    Copia `rootCA.pem` a l'**equip amfitrió** i importa'l en el navegador com a autoritat de confiança (en Firefox: *Configuració → Privadesa i seguretat → Certificats → Mostra els certificats → Autoritats → Importa*).

2. **Activa els mòduls** i transforma `foguera.conf`:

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

    Fes el mateix amb `socis.conf` (conservant el `SetHandler` del seu pool).

3. **Amaga informació**. `/etc/apache2/conf-available/security.conf`: `ServerTokens Prod` i `ServerSignature Off`. En `/etc/php/8.4/fpm/php.ini`: `expose_php = Off`.

    ```bash
    sudo apachectl configtest && sudo systemctl reload apache2 && sudo systemctl restart php8.4-fpm
    ```

4. **Restringix l'aplicació de socis a la xarxa del laboratori** (en el `<Directory>` de `socis`):

    ```apache
    Require ip 127.0.0.1 192.168.56.0/24
    ```

5. **Tallafoc**: només SSH, HTTP i HTTPS.

    ```bash
    sudo apt install -y ufw
    sudo ufw allow OpenSSH
    sudo ufw allow 'WWW Full'
    sudo ufw enable
    sudo ufw status verbose
    ```

{{% /steps %}}

#### Comprovació

```bash
curl -sI http://foguera.test | head -3
curl -sI https://foguera.test | grep -Ei 'server|strict|x-content'
```

- [ ] HTTP redirigix amb `301` a HTTPS.
- [ ] La capçalera `Server` diu només `Apache`, sense versió ni sistema.
- [ ] El navegador de l'amfitrió mostra el cadenat sense avisos.
- [ ] Analitza les capçaleres amb l'extensió o la pàgina de proves que t'indique el docent i anota què falta (pista: `Content-Security-Policy`).

#### Problemes habituals

- **`SSL_ERROR_RX_RECORD_TOO_LONG`**: el navegador parla TLS amb un port que respon en HTTP: falta `SSLEngine on` o `a2enmod ssl`.
- **El cadenat ix ratllat**: el navegador no té importada la CA de mkcert, o el nom no és en el certificat.

---

## Pràctica 1.5 · El mateix lloc amb Nginx

{{< practica num="1.5" tipo="Autónoma" duracion="2 h" nivel="2" ra="RA1: b, c, e" entorno="iaw-lab · Nginx · PHP-FPM" entrega="ud01/p1_5.md + conf/nginx/" >}}

#### Objectiu

Comprovar que l'arquitectura no depén del servidor web: servix el lloc `socis` amb **Nginx** i el **mateix pool** de PHP-FPM.

#### Encàrrec

1. Instal·la Nginx de manera que **no xoque** amb Apache: que escolte en el port `8443` amb el mateix certificat.
2. Crea un bloc `server` per a `socis.foguera.test` amb `root /var/www/socis/public`, que passe els `.php` al sòcol `/run/php/php8.4-fpm-socis.sock` amb `fastcgi_pass`.
3. Aplica l'equivalent a `Options -Indexes`, `server_tokens off` i les mateixes capçaleres de seguretat.
4. Compara en l'informe, en una taula, la directiva d'Apache i la de Nginx per a: nom del lloc, carpeta arrel, PHP, registres, TLS, capçaleres, restricció per IP.

#### Comprovació

- [ ] `https://socis.foguera.test:8443/prova-bd.php` funciona.
- [ ] `nginx -t` sense errors i la taula comparativa completa.

---

## Pràctica 1.6 · Pila LAMP en contenidors

{{< practica num="1.6" tipo="Reto" duracion="1 h" nivel="3" ra="RA1: h" entorno="iaw-lab · Docker Compose" entrega="ud01/lamp/compose.yaml + README.md" >}}

#### Objectiu

Muntar una **plataforma integrada de proves** reproduïble amb Docker Compose: Apache + PHP 8.4 i MariaDB en contenidors, amb el codi en una carpeta de l'amfitrió.

#### Encàrrec

- Servei `web` amb la imatge `php:8.4-apache` i l'extensió `pdo_mysql` (pista: un `Dockerfile` de dues línies amb `docker-php-ext-install`).
- Servei `db` amb `mariadb:11.8`, volum amb nom, i l'`esquema.sql` carregat automàticament en crear-se (pista: `/docker-entrypoint-initdb.d/`).
- Contrasenyes en un fitxer `.env` que **no** es puja.
- El port publicat només en `127.0.0.1`.

En el `README.md`, compara esta plataforma amb la instal·lació de les pràctiques 1.1 a 1.4 i amb XAMPP: temps de muntatge, semblança amb producció, seguretat i facilitat per a esborrar i tornar a començar.

---

## Pràctica 1.7 · El servidor de FogueraAlacant

{{< practica num="1.7" tipo="Proyecto" duracion="2 h" nivel="2" ra="RA1: a, b, c, d, e, f, g, h, i" entorno="iaw-lab · Apache · PHP-FPM · MariaDB" entrega="ud01/README.md + conf/ + img/" >}}

#### Objectiu

Deixar `iaw-lab` preparat com a servidor de la comissió i **documentar-lo** de manera que una altra persona poguera reconstruir-lo.

#### Requisits

| Requisit | Detall |
|---|---|
| Llocs | `foguera.test` (web pública) i `socis.foguera.test` (aplicació), només HTTPS |
| PHP | Un pool per lloc, cadascun amb el seu usuari del sistema i `open_basedir` |
| Base de dades | `foguera` carregada, usuari de l'aplicació amb mínim privilegi, configuració fora del `DocumentRoot` |
| Seguretat | Capçaleres, `ServerTokens Prod`, `expose_php Off`, tallafoc, `socis` limitat a la xarxa del laboratori |
| Permisos | Codi no escrivible pel servidor web; carpeta `uploads/` de `socis` sí |
| Registres | Un `access.log` i un `error.log` per lloc i un log de PHP per pool |

#### Lliurament

`ud01/README.md` amb els sis apartats de la secció 10 de la teoria (inventari, procediment, fitxers modificats, on són les credencials, comprovacions i incidències) i la carpeta `conf/` amb els fitxers d'Apache i dels pools. Inclou l'eixida de:

```bash
sudo apachectl -S
ls -l /run/php/
sudo ss -tlnp
curl -sI https://foguera.test
namei -l /var/www/socis/public/index.php
```

> [!TIP]
> Abans de lliurar, fes la prova de foc: dona el teu `README.md` a un company o companya i que intente seguir-lo en una màquina neta. El que no aconseguisca fer és el que falta en la documentació.
