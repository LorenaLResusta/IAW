---
title: "UD04 · Pràctiques"
weight: 2
bookToc: true
---

# UD04 · Pràctiques

{{< ra "RA2:a,b,c,d,e,f,g,h" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [4.1 WordPress a mà sobre LAMP](#pràctica-41--wordpress-a-mà-sobre-lamp) | Guiada | ●○○ | 2 | RA2: c, e |
| [4.2 WordPress amb Docker Compose i WP-CLI](#pràctica-42--wordpress-amb-docker-compose-i-wp-cli) | Guiada | ●●○ | 2 | RA2: c, e, h |
| [4.3 Joomla per a comparar](#pràctica-43--joomla-per-a-comparar) | Guiada | ●○○ | 1,5 | RA2: b, c, d |
| [4.4 Seguretat integrada i proves](#pràctica-44--seguretat-integrada-i-proves) | Guiada | ●●○ | 1,5 | RA2: f, g |
| [4.5 Un altre tipus de gestor](#pràctica-45--un-altre-tipus-de-gestor) | Autònoma | ●●○ | 1,5 | RA2: a, b, c, d |
| [4.6 De proves a producció](#pràctica-46--de-proves-a-producció) | Repte | ●●● | 1 | RA2: h |
| [4.7 La web de FogueraAlacant](#pràctica-47--la-web-de-fogueraalacant) | Projecte | ●●○ | 1,5 | RA2: a – h |
| **Total** | | | **11 h** | |

---

## Pràctica 4.1 · WordPress a mà sobre LAMP

{{< practica num="4.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA2: c, e" entorno="iaw-lab · Apache · PHP-FPM · MariaDB · WordPress" entrega="no" >}}

#### Objectiu

Instal·lar WordPress sense ajudes sobre el servidor de la UD01 per a veure cada pas: requisits, base de dades, fitxers, configuració, instal·lador i permisos.

#### Desenvolupament

{{% steps %}}

1. **Requisits**: comprova versions i extensions i compara-les amb la pàgina oficial de requisits.

    ```bash
    php -v | head -1; mariadb --version
    php -m | grep -E -i 'mysqli|curl|gd|mbstring|xml|zip|intl'
    sudo a2enmod rewrite
    ```

2. **Base de dades i usuari**:

    ```bash
    CLAVE=$(openssl rand -base64 24); echo "$CLAVE"
    sudo mariadb -e "CREATE DATABASE wp_prova CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
      CREATE USER 'wp_prova'@'localhost' IDENTIFIED BY '$CLAVE';
      GRANT ALL PRIVILEGES ON wp_prova.* TO 'wp_prova'@'localhost';"
    ```

    WordPress necessita crear i modificar taules (en instal·lar i en actualitzar), per això ací l'usuari té tots els privilegis **sobre la seua base de dades**.

3. **Fitxers**: descarrega la versió en espanyol i col·loca-la com a `DocumentRoot` de `foguera.test`:

    ```bash
    cd /tmp
    curl -LO https://es.wordpress.org/latest-es_ES.tar.gz
    tar xzf latest-es_ES.tar.gz
    sudo mv /var/www/foguera/public /var/www/foguera/public.ud01
    sudo mv wordpress /var/www/foguera/public
    ```

4. **Permisos**: el codi, del teu usuari; només `wp-content` escrivible per `www-data`:

    ```bash
    sudo chown -R $USER:www-data /var/www/foguera/public
    sudo find /var/www/foguera/public -type d -exec chmod 750 {} \;
    sudo find /var/www/foguera/public -type f -exec chmod 640 {} \;
    sudo chmod -R g+w /var/www/foguera/public/wp-content
    ```

5. **Apache**: WordPress utilitza `.htaccess` per als enllaços permanents. En el `<Directory>` de `foguera.conf` canvia `AllowOverride None` per `AllowOverride FileInfo` i recarrega.

6. **Instal·lador**: obri `https://foguera.test/`, introduïx la base de dades, l'usuari i la contrasenya, el prefix `fg_` i crea l'administrador amb un **nom que no siga `admin`** i una contrasenya generada.

7. **Mira el que ha fet**:

    ```bash
    sudo mariadb wp_prova -e "SHOW TABLES; SELECT option_name, option_value FROM fg_options WHERE option_name IN ('siteurl','home','blogname');"
    sudo cat /var/www/foguera/public/wp-config.php | grep -E "DB_|table_prefix|AUTH_KEY"
    ```

{{% /steps %}}

#### Comprovació

- [ ] El lloc funciona en `https://foguera.test` i el tauler en `/wp-admin/`.
- [ ] Amb *Configuració → Enllaços permanents → Nom de l'entrada*, les URL són llegibles i no donen 404.
- [ ] `wp-config.php` té permisos `640` i no es pot descarregar per URL.

#### Problemes habituals

- **WordPress no pot crear `wp-config.php`** i et mostra el contingut perquè el copies: el servidor web no pot escriure en l'arrel (correcte). Crea'l tu amb eixe contingut.

---

## Pràctica 4.2 · WordPress amb Docker Compose i WP-CLI

{{< practica num="4.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA2: c, e, h" entorno="iaw-lab · Docker Compose · WordPress · WP-CLI" entrega="no" >}}

#### Objectiu

Instal·lar WordPress de manera **reproduïble** amb contenidors, configurar-lo sencer des de la línia d'ordres amb WP-CLI i publicar-lo darrere d'Apache amb HTTPS.

#### Desenvolupament

{{% steps %}}

1. **Prepara la carpeta** del projecte amb els fitxers de la [pàgina del projecte](/guia/proyecto-foguera/):

    ```bash
    mkdir -p ~/foguera-web/wp-content/{themes/foguera-child,plugins/foguera-actes} && cd ~/foguera-web
    cp ~/descargas/compose-wordpress.yaml compose.yaml
    cp ~/descargas/env.ejemplo .env && nano .env      # cambia las contraseñas
    chmod 600 .env
    docker compose config --quiet && echo "compose.yaml correcto"
    ```

2. **Arranca** i mira què ha creat:

    ```bash
    docker compose up -d
    docker compose ps
    docker compose logs -f wordpress      # Ctrl+C para salir
    docker volume ls | grep foguera-web
    ```

3. **Publica darrere d'Apache**. Desactiva el WordPress de la pràctica 4.1 i convertix `foguera.conf` en un intermediari invers (secció 9 de la teoria):

    ```bash
    sudo a2enmod proxy proxy_http headers
    sudo nano /etc/apache2/sites-available/foguera.conf     # VirtualHost *:443 con ProxyPass
    sudo apachectl configtest && sudo systemctl reload apache2
    ```

4. **Instal·la amb WP-CLI** (el servei `wpcli` del perfil `cli`):

    ```bash
    alias wp='docker compose run --rm wpcli wp'
    wp core install --url=https://foguera.test --title="FogueraAlacant" \
       --admin_user=secretaria --admin_email=secretaria@foguera.test --prompt=admin_password
    wp language core install es_ES --activate
    wp option update timezone_string Europe/Madrid
    wp option update date_format 'd/m/Y'
    wp rewrite structure '/%postname%/'
    wp option update blog_public 0          # que no lo indexen los buscadores todavía
    ```

5. **Crea contingut** de prova:

    ```bash
    wp term create category Notícies
    wp post create --post_type=page --post_title='La comissió' --post_status=publish
    wp post create --post_type=page --post_title='Fes-te soci' --post_status=publish
    wp post create --post_title='Presentació de la Bellea 2027' --post_category=Notícies --post_status=publish
    wp post list --post_type=page,post --fields=ID,post_title,post_type
    ```

6. **Compara** les taules que ha creat amb les de la pràctica 4.1:

    ```bash
    docker compose exec db mariadb -u wp -p wordpress -e 'SHOW TABLES;'
    ```

{{% /steps %}}

#### Comprovació

- [ ] `https://foguera.test` mostra el lloc en espanyol amb les pàgines i la notícia.
- [ ] `curl -sI http://127.0.0.1:8080` respon, però des de l'amfitrió `http://192.168.56.10:8080` **no** (el port només escolta en `127.0.0.1`).
- [ ] `docker compose down && docker compose up -d` i el lloc continua igual: les dades són en volums.

#### Problemes habituals

- **Bucle de redireccions**: falta `RequestHeader set X-Forwarded-Proto "https"` en Apache.
- **`Error establishing a database connection`** els primers segons: MariaDB encara arranca; el `healthcheck` del `compose.yaml` evita que WordPress s'avance.

---

## Pràctica 4.3 · Joomla per a comparar

{{< practica num="4.3" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA2: b, c, d" entorno="iaw-lab · Docker Compose · Joomla 5" entrega="no" >}}

#### Objectiu

Instal·lar un segon CMS generalista i comparar-lo amb WordPress en instal·lació, administració, permisos i seguretat integrada.

#### Desenvolupament

{{% steps %}}

1. En `~/joomla/compose.yaml`:

    ```yaml
    name: joomla-prova
    services:
      db:
        image: mariadb:11.8
        environment:
          MARIADB_DATABASE: joomla
          MARIADB_USER: joomla
          MARIADB_PASSWORD: ${DB_PASSWORD:?}
          MARIADB_RANDOM_ROOT_PASSWORD: "1"
        volumes: [db:/var/lib/mysql]
      joomla:
        image: joomla:5-apache
        depends_on: [db]
        environment:
          JOOMLA_DB_HOST: db
          JOOMLA_DB_NAME: joomla
          JOOMLA_DB_USER: joomla
          JOOMLA_DB_PASSWORD: ${DB_PASSWORD}
        ports: ["127.0.0.1:8082:80"]
        volumes: [web:/var/www/html]
    volumes:
      db:
      web:
    ```

2. Arranca i entra amb un túnel SSH des de l'amfitrió: `ssh -L 8082:127.0.0.1:8082 iaw-lab` i obri `http://localhost:8082`. Completa l'assistent.

3. **Explora**: crea un article, una categoria, un element de menú i un usuari del grup *Author*. Activa l'**autenticació en dos passos** del teu usuari (*Edita el compte → Autenticació multifactor*).

4. Ompli la taula comparativa:

    | Aspecte | WordPress | Joomla |
    |---|---|---|
    | Passos d'instal·lació | | |
    | Taules creades (nombre i prefix) | | |
    | Organització del contingut | | |
    | Rols o grups predefinits | | |
    | 2FA | | |
    | Multilingüe | | |
    | Llicència | | |

{{% /steps %}}

#### Neteja

```bash
cd ~/joomla && docker compose down -v
```

---

## Pràctica 4.4 · Seguretat integrada i proves

{{< practica num="4.4" tipo="Guiada" duracion="1,5 h" nivel="2" ra="RA2: f, g" entorno="iaw-lab · WordPress · WP-CLI · ab · Lighthouse" entrega="no" >}}

#### Objectiu

Activar els mecanismes de seguretat de WordPress, revisar la salut del lloc i mesurar-ne el rendiment abans i després d'una memòria cau.

#### Desenvolupament

{{% steps %}}

1. **Revisa la configuració de seguretat** que porta el `compose.yaml` (`DISALLOW_FILE_EDIT`, prefix `fg_`) i afig el doble factor a l'administrador:

    ```bash
    wp plugin install two-factor --activate
    wp user list --fields=ID,user_login,roles
    ```

    En *Usuaris → Perfil*, activa TOTP amb una aplicació d'autenticació del mòbil i guarda els **codis de recuperació**.

2. **Comentaris tancats per defecte** i XML-RPC bloquejat en Apache (no l'utilitzarem):

    ```bash
    wp option update default_comment_status closed
    ```

    ```apache
    <Location /xmlrpc.php>
        Require all denied
    </Location>
    ```

3. **Actualitzacions**: comprova què hi ha pendent i si estan activades les automàtiques.

    ```bash
    wp core check-update
    wp plugin list --fields=name,status,version,update,auto_update
    ```

4. **Salut del lloc**: en *Eines → Salut del lloc*, anota els avisos i corregix els que depenguen de tu.

5. **Proves funcionals**: recorre la llista de comprovació de la secció 8 de la teoria i anota el resultat de cada punt.

6. **Rendiment**:

    ```bash
    ab -n 300 -c 10 https://foguera.test/ | grep -E 'Requests per second|Time per request|Failed'
    wp plugin install cache-enabler --activate      # una caché de página sencilla
    ab -n 300 -c 10 https://foguera.test/ | grep -E 'Requests per second|Time per request|Failed'
    ```

    Passa també **Lighthouse** (ferramentes del navegador → *Lighthouse*) a la portada.

{{% /steps %}}

#### Comprovació

- [ ] Iniciar sessió demana el segon factor.
- [ ] `curl -sk -o /dev/null -w '%{http_code}\n' https://foguera.test/xmlrpc.php` torna `403`.
- [ ] Tens les xifres de rendiment sense memòria cau i amb ella, i les puntuacions de Lighthouse.

---

## Pràctica 4.5 · Un altre tipus de gestor

{{< practica num="4.5" tipo="Autónoma" duracion="1,5 h" nivel="2" ra="RA2: a, b, c, d" entorno="iaw-lab · Docker Compose" entrega="ud04/p4_5.md + compose.yaml" >}}

#### Encàrrec

La comissió estudia altres necessitats. Tria'n **una** i instal·la el gestor adequat en contenidors, en el port `127.0.0.1:8083`:

| Necessitat | Gestor proposat |
|---|---|
| Botiga en línia de loteria, samarretes i llibrets | PrestaShop |
| Curs en línia per a l'escola de pirotècnia infantil | Moodle |
| Manual intern de la comissió (com es munta el casal, contactes, protocols) | DokuWiki o MediaWiki |

En l'informe:

1. Per què eixe **tipus** de gestor i no WordPress per a eixa necessitat.
2. Llicència, requisits, comunitat i freqüència d'actualitzacions (amb enllaços a les fonts).
3. El `compose.yaml` comentat i els passos d'instal·lació.
4. Tres captures del gestor funcionant amb contingut de la foguera.
5. Quins mecanismes de seguretat porta integrats.

En acabar, `docker compose down -v`.

---

## Pràctica 4.6 · De proves a producció

{{< practica num="4.6" tipo="Reto" duracion="1 h" nivel="3" ra="RA2: h" entorno="iaw-lab · WP-CLI · Docker Compose" entrega="ud04/p4_6.md" >}}

#### Encàrrec

Munta una còpia de proves de la web en `https://proves.foguera.test` (un altre projecte de Compose en el port 8084, un altre host virtual i una altra entrada en el fitxer de hosts) i passa un canvi de proves a producció:

1. Exporta la base de dades de producció amb `wp db export` i importa-la en proves.
2. Copia `wp-content/uploads` d'un volum a un altre (pista: `docker compose cp`).
3. Canvia les URL amb `wp search-replace 'https://foguera.test' 'https://proves.foguera.test' --all-tables --dry-run` (primer en simulació).
4. Fes un canvi en proves (una pàgina nova) i documenta com el portaries a producció **sense trepitjar** les notícies que la junta haja publicat mentrestant.

Explica per què no servix un `UPDATE fg_options SET ...` i què són les dades serialitzades.

---

## Pràctica 4.7 · La web de FogueraAlacant

{{< practica num="4.7" tipo="Proyecto" duracion="1,5 h" nivel="2" ra="RA2: a, b, c, d, e, f, g, h" entorno="iaw-lab · Docker Compose · WordPress · Apache" entrega="ud04/README.md + compose.yaml + img/" >}}

#### Objectiu

Deixar publicada la web de la comissió en `https://foguera.test`, amb el contingut bàsic i la seguretat configurada, preparada perquè la junta comence a utilitzar-la.

#### Requisits

| Requisit | Detall |
|---|---|
| Justificació | Per què un CMS, per què WordPress (tipus, llicència, comunitat) enfront de Joomla i Drupal |
| Instal·lació | Docker Compose amb els fitxers del projecte; `.env` fora de Git |
| Configuració | Espanyol, zona horària, enllaços permanents, portada estàtica, menú principal |
| Contingut | Pàgines «La comissió», «Fes-te soci», «Contacte», «Calendari»; tres notícies en la categoria *Notícies*; una galeria |
| Seguretat | Administrador no previsible amb 2FA, `DISALLOW_FILE_EDIT`, comentaris tancats, `xmlrpc.php` bloquejat, capçaleres de seguretat en Apache |
| Proves | Llista de comprovació funcional, salut del lloc sense avisos crítics, `ab` i Lighthouse |
| Publicació | Intermediari invers amb HTTPS, HTTP redirigit, port del contenidor només en `127.0.0.1` |

#### Lliurament

`ud04/README.md` amb cada requisit i la seua comprovació, el `compose.yaml`, el host virtual d'Apache i les captures.
