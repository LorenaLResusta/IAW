---
title: "UD04 · Prácticas"
weight: 3
bookToc: true
---

# UD04 · Prácticas

{{< ra "RA2:a,b,c,d,e,f,g,h" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [4.1 WordPress a mano sobre LAMP](#práctica-41--wordpress-a-mano-sobre-lamp) | Guiada | ●○○ | 2 | RA2: c, e |
| [4.2 WordPress con Docker Compose y WP-CLI](#práctica-42--wordpress-con-docker-compose-y-wp-cli) | Guiada | ●●○ | 2 | RA2: c, e, h |
| [4.3 Joomla para comparar](#práctica-43--joomla-para-comparar) | Guiada | ●○○ | 1,5 | RA2: b, c, d |
| [4.4 Seguridad integrada y pruebas](#práctica-44--seguridad-integrada-y-pruebas) | Guiada | ●●○ | 1,5 | RA2: f, g |
| [4.5 Otro tipo de gestor](#práctica-45--otro-tipo-de-gestor) | Autónoma | ●●○ | 1,5 | RA2: a, b, c, d |
| [4.6 De pruebas a producción](#práctica-46--de-pruebas-a-producción) | Reto | ●●● | 1 | RA2: h |
| [4.7 La web de FogueraAlacant](#práctica-47--la-web-de-fogueraalacant) | Proyecto | ●●○ | 1,5 | RA2: a – h |
| **Total** | | | **11 h** | |

---

## Práctica 4.1 · WordPress a mano sobre LAMP

{{< practica num="4.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA2: c, e" entorno="iaw-lab · Apache · PHP-FPM · MariaDB · WordPress" entrega="no" >}}

#### Objetivo

Instalar WordPress sin ayudas sobre el servidor de la UD01 para ver cada paso: requisitos, base de datos, ficheros, configuración, instalador y permisos.

#### Desarrollo

{{% steps %}}

1. **Requisitos**: comprueba versiones y extensiones y compáralas con la página oficial de requisitos.

    ```bash
    php -v | head -1; mariadb --version
    php -m | grep -E -i 'mysqli|curl|gd|mbstring|xml|zip|intl'
    sudo a2enmod rewrite
    ```

2. **Base de datos y usuario**:

    ```bash
    CLAVE=$(openssl rand -base64 24); echo "$CLAVE"
    sudo mariadb -e "CREATE DATABASE wp_prova CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
      CREATE USER 'wp_prova'@'localhost' IDENTIFIED BY '$CLAVE';
      GRANT ALL PRIVILEGES ON wp_prova.* TO 'wp_prova'@'localhost';"
    ```

    WordPress necesita crear y modificar tablas (al instalar y al actualizar), por eso aquí el usuario tiene todos los privilegios **sobre su base de datos**.

3. **Ficheros**: descarga la versión en español y colócala como `DocumentRoot` de `foguera.test`:

    ```bash
    cd /tmp
    curl -LO https://es.wordpress.org/latest-es_ES.tar.gz
    tar xzf latest-es_ES.tar.gz
    sudo mv /var/www/foguera/public /var/www/foguera/public.ud01
    sudo mv wordpress /var/www/foguera/public
    ```

4. **Permisos**: el código, de tu usuario; solo `wp-content` escribible por `www-data`:

    ```bash
    sudo chown -R $USER:www-data /var/www/foguera/public
    sudo find /var/www/foguera/public -type d -exec chmod 750 {} \;
    sudo find /var/www/foguera/public -type f -exec chmod 640 {} \;
    sudo chmod -R g+w /var/www/foguera/public/wp-content
    ```

5. **Apache**: WordPress usa `.htaccess` para los enlaces permanentes. En el `<Directory>` de `foguera.conf` cambia `AllowOverride None` por `AllowOverride FileInfo` y recarga.

6. **Instalador**: abre `https://foguera.test/`, introduce la base de datos, el usuario y la contraseña, el prefijo `fg_` y crea el administrador con un **nombre que no sea `admin`** y una contraseña generada.

7. **Mira lo que ha hecho**:

    ```bash
    sudo mariadb wp_prova -e "SHOW TABLES; SELECT option_name, option_value FROM fg_options WHERE option_name IN ('siteurl','home','blogname');"
    sudo cat /var/www/foguera/public/wp-config.php | grep -E "DB_|table_prefix|AUTH_KEY"
    ```

{{% /steps %}}

#### Comprobación

- [ ] El sitio funciona en `https://foguera.test` y el panel en `/wp-admin/`.
- [ ] Con *Ajustes → Enlaces permanentes → Nombre de la entrada*, las URLs son legibles y no dan 404.
- [ ] `wp-config.php` tiene permisos `640` y no se puede descargar por URL.

#### Problemas habituales

- **WordPress no puede crear `wp-config.php`** y te muestra el contenido para copiarlo: el servidor web no puede escribir en la raíz (correcto). Créalo tú con ese contenido.

---

## Práctica 4.2 · WordPress con Docker Compose y WP-CLI

{{< practica num="4.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA2: c, e, h" entorno="iaw-lab · Docker Compose · WordPress · WP-CLI" entrega="no" >}}

#### Objetivo

Instalar WordPress de forma **reproducible** con contenedores, configurarlo entero desde la línea de órdenes con WP-CLI y publicarlo detrás de Apache con HTTPS.

#### Desarrollo

{{% steps %}}

1. **Prepara la carpeta** del proyecto con los ficheros de la [página del proyecto](/guia/proyecto-foguera/):

    ```bash
    mkdir -p ~/foguera-web/wp-content/{themes/foguera-child,plugins/foguera-actes} && cd ~/foguera-web
    cp ~/descargas/compose-wordpress.yaml compose.yaml
    cp ~/descargas/env.ejemplo .env && nano .env      # cambia las contraseñas
    chmod 600 .env
    docker compose config --quiet && echo "compose.yaml correcto"
    ```

2. **Arranca** y mira qué ha creado:

    ```bash
    docker compose up -d
    docker compose ps
    docker compose logs -f wordpress      # Ctrl+C para salir
    docker volume ls | grep foguera-web
    ```

3. **Publica detrás de Apache**. Desactiva el WordPress de la práctica 4.1 y convierte `foguera.conf` en un proxy inverso (sección 9 de la teoría):

    ```bash
    sudo a2enmod proxy proxy_http headers
    sudo nano /etc/apache2/sites-available/foguera.conf     # VirtualHost *:443 con ProxyPass
    sudo apachectl configtest && sudo systemctl reload apache2
    ```

4. **Instala con WP-CLI** (el servicio `wpcli` del perfil `cli`):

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

5. **Crea contenido** de prueba:

    ```bash
    wp term create category Notícies
    wp post create --post_type=page --post_title='La comissió' --post_status=publish
    wp post create --post_type=page --post_title='Fes-te soci' --post_status=publish
    wp post create --post_title='Presentació de la Bellea 2027' --post_category=Notícies --post_status=publish
    wp post list --post_type=page,post --fields=ID,post_title,post_type
    ```

6. **Compara** las tablas que ha creado con las de la práctica 4.1:

    ```bash
    docker compose exec db mariadb -u wp -p wordpress -e 'SHOW TABLES;'
    ```

{{% /steps %}}

#### Comprobación

- [ ] `https://foguera.test` muestra el sitio en español con las páginas y la noticia.
- [ ] `curl -sI http://127.0.0.1:8080` responde, pero desde el anfitrión `http://192.168.56.10:8080` **no** (el puerto solo escucha en `127.0.0.1`).
- [ ] `docker compose down && docker compose up -d` y el sitio sigue igual: los datos están en volúmenes.

#### Problemas habituales

- **Bucle de redirecciones**: falta `RequestHeader set X-Forwarded-Proto "https"` en Apache.
- **`Error establishing a database connection`** los primeros segundos: MariaDB todavía arranca; el `healthcheck` del `compose.yaml` evita que WordPress se adelante.

---

## Práctica 4.3 · Joomla para comparar

{{< practica num="4.3" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA2: b, c, d" entorno="iaw-lab · Docker Compose · Joomla 5" entrega="no" >}}

#### Objetivo

Instalar un segundo CMS generalista y compararlo con WordPress en instalación, administración, permisos y seguridad integrada.

#### Desarrollo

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

2. Arranca y entra con un túnel SSH desde el anfitrión: `ssh -L 8082:127.0.0.1:8082 iaw-lab` y abre `http://localhost:8082`. Completa el asistente.

3. **Explora**: crea un artículo, una categoría, un elemento de menú y un usuario del grupo *Author*. Activa la **autenticación en dos pasos** de tu usuario (*Editar cuenta → Autenticación multifactor*).

4. Rellena la tabla comparativa:

    | Aspecto | WordPress | Joomla |
    |---|---|---|
    | Pasos de instalación | | |
    | Tablas creadas (número y prefijo) | | |
    | Organización del contenido | | |
    | Roles o grupos predefinidos | | |
    | 2FA | | |
    | Multilingüe | | |
    | Licencia | | |

{{% /steps %}}

#### Limpieza

```bash
cd ~/joomla && docker compose down -v
```

---

## Práctica 4.4 · Seguridad integrada y pruebas

{{< practica num="4.4" tipo="Guiada" duracion="1,5 h" nivel="2" ra="RA2: f, g" entorno="iaw-lab · WordPress · WP-CLI · ab · Lighthouse" entrega="no" >}}

#### Objetivo

Activar los mecanismos de seguridad de WordPress, revisar la salud del sitio y medir su rendimiento antes y después de una caché.

#### Desarrollo

{{% steps %}}

1. **Revisa la configuración de seguridad** que trae el `compose.yaml` (`DISALLOW_FILE_EDIT`, prefijo `fg_`) y añade el doble factor al administrador:

    ```bash
    wp plugin install two-factor --activate
    wp user list --fields=ID,user_login,roles
    ```

    En *Usuarios → Perfil*, activa TOTP con una aplicación de autenticación del móvil y guarda los **códigos de recuperación**.

2. **Comentarios cerrados por defecto** y XML-RPC bloqueado en Apache (no lo vamos a usar):

    ```bash
    wp option update default_comment_status closed
    ```

    ```apache
    <Location /xmlrpc.php>
        Require all denied
    </Location>
    ```

3. **Actualizaciones**: comprueba qué hay pendiente y si están activadas las automáticas.

    ```bash
    wp core check-update
    wp plugin list --fields=name,status,version,update,auto_update
    ```

4. **Salud del sitio**: en *Herramientas → Salud del sitio*, anota los avisos y corrige los que dependan de ti.

5. **Pruebas funcionales**: recorre la lista de comprobación de la sección 8 de la teoría y anota el resultado de cada punto.

6. **Rendimiento**:

    ```bash
    ab -n 300 -c 10 https://foguera.test/ | grep -E 'Requests per second|Time per request|Failed'
    wp plugin install cache-enabler --activate      # una caché de página sencilla
    ab -n 300 -c 10 https://foguera.test/ | grep -E 'Requests per second|Time per request|Failed'
    ```

    Pasa también **Lighthouse** (herramientas del navegador → *Lighthouse*) a la portada.

{{% /steps %}}

#### Comprobación

- [ ] Iniciar sesión pide el segundo factor.
- [ ] `curl -sk -o /dev/null -w '%{http_code}\n' https://foguera.test/xmlrpc.php` devuelve `403`.
- [ ] Tienes las cifras de rendimiento sin y con caché, y las puntuaciones de Lighthouse.

---

## Práctica 4.5 · Otro tipo de gestor

{{< practica num="4.5" tipo="Autónoma" duracion="1,5 h" nivel="2" ra="RA2: a, b, c, d" entorno="iaw-lab · Docker Compose" entrega="ud04/p4_5.md + compose.yaml" >}}

#### Encargo

La comisión estudia otras necesidades. Elige **una** e instala el gestor adecuado en contenedores, en el puerto `127.0.0.1:8083`:

| Necesidad | Gestor propuesto |
|---|---|
| Tienda en línea de lotería, camisetas y llibrets | PrestaShop |
| Curso en línea para la escuela de pirotecnia infantil | Moodle |
| Manual interno de la comisión (cómo se monta el casal, contactos, protocolos) | DokuWiki o MediaWiki |

En el informe:

1. Por qué ese **tipo** de gestor y no WordPress para esa necesidad.
2. Licencia, requisitos, comunidad y frecuencia de actualizaciones (con enlaces a las fuentes).
3. El `compose.yaml` comentado y los pasos de instalación.
4. Tres capturas del gestor funcionando con contenido de la foguera.
5. Qué mecanismos de seguridad trae integrados.

Al terminar, `docker compose down -v`.

---

## Práctica 4.6 · De pruebas a producción

{{< practica num="4.6" tipo="Reto" duracion="1 h" nivel="3" ra="RA2: h" entorno="iaw-lab · WP-CLI · Docker Compose" entrega="ud04/p4_6.md" >}}

#### Encargo

Monta una copia de pruebas de la web en `https://proves.foguera.test` (otro proyecto de Compose en el puerto 8084, otro host virtual y otra entrada en el fichero de hosts) y pasa un cambio de pruebas a producción:

1. Exporta la base de datos de producción con `wp db export` e impórtala en pruebas.
2. Copia `wp-content/uploads` de un volumen a otro (pista: `docker compose cp`).
3. Cambia las URLs con `wp search-replace 'https://foguera.test' 'https://proves.foguera.test' --all-tables --dry-run` (primero en simulación).
4. Haz un cambio en pruebas (una página nueva) y documenta cómo lo llevarías a producción **sin pisar** las noticias que la junta haya publicado mientras tanto.

Explica por qué no sirve un `UPDATE fg_options SET ...` y qué son los datos serializados.

---

## Práctica 4.7 · La web de FogueraAlacant

{{< practica num="4.7" tipo="Proyecto" duracion="1,5 h" nivel="2" ra="RA2: a, b, c, d, e, f, g, h" entorno="iaw-lab · Docker Compose · WordPress · Apache" entrega="ud04/README.md + compose.yaml + img/" >}}

#### Objetivo

Dejar publicada la web de la comisión en `https://foguera.test`, con el contenido básico y la seguridad configurada, lista para que la junta empiece a usarla.

#### Requisitos

| Requisito | Detalle |
|---|---|
| Justificación | Por qué un CMS, por qué WordPress (tipo, licencia, comunidad) frente a Joomla y Drupal |
| Instalación | Docker Compose con los ficheros del proyecto; `.env` fuera de Git |
| Configuración | Español, zona horaria, enlaces permanentes, portada estática, menú principal |
| Contenido | Páginas «La comissió», «Fes-te soci», «Contacte», «Calendari»; tres noticias en la categoría *Notícies*; una galería |
| Seguridad | Administrador no predecible con 2FA, `DISALLOW_FILE_EDIT`, comentarios cerrados, `xmlrpc.php` bloqueado, cabeceras de seguridad en Apache |
| Pruebas | Lista de comprobación funcional, salud del sitio sin avisos críticos, `ab` y Lighthouse |
| Publicación | Proxy inverso con HTTPS, HTTP redirigido, puerto del contenedor solo en `127.0.0.1` |

#### Entrega

`ud04/README.md` con cada requisito y su comprobación, el `compose.yaml`, el host virtual de Apache y las capturas.
