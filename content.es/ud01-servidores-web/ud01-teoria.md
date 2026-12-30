---
title: "UD01 · Teoría"
weight: 1
bookToc: true
---

# UD01 · Servidores de aplicaciones web

## Resumen del tema

Una página estática es un fichero que el servidor entrega tal cual. Una **aplicación web** es un programa: recibe la petición, ejecuta código, consulta una base de datos y genera la respuesta en ese momento. Para que eso funcione hacen falta varias piezas que se hablan entre sí —servidor web, intérprete, base de datos— y el trabajo del administrador es instalarlas, conectarlas y protegerlas. Esta unidad trata exactamente de eso.

{{< ra "RA1:a,b,c,d,e,f,g,h,i" >}}

### Objetivos de aprendizaje

- Describir la arquitectura de una aplicación web y el papel de cada componente.
- Leer una petición y una respuesta HTTP y diagnosticar con `curl`.
- Distinguir qué se procesa en el cliente y qué en el servidor.
- Instalar y configurar Apache con hosts virtuales, PHP-FPM y MariaDB.
- Aplicar medidas básicas de seguridad: HTTPS, permisos, cabeceras, usuarios con mínimo privilegio.
- Valorar las plataformas integradas para desarrollo y documentar la instalación.

---

## 1. Qué es una aplicación web (CE RA1.a, RA1.b)

Una aplicación web se usa desde un navegador, pero su lógica y sus datos están en un servidor. Casi todas siguen una **arquitectura en tres capas**:

```mermaid
flowchart LR
    C["Capa de presentación<br/>navegador: HTML, CSS, JavaScript"] -- HTTP(S) --> S["Capa de aplicación<br/>servidor web + intérprete<br/>Apache · PHP-FPM"]
    S -- SQL --> D[("Capa de datos<br/>MariaDB")]
    S -- ficheros --> F[/"Ficheros subidos<br/>/var/www/.../uploads"/]
```

| Componente | Qué hace | Ejemplos |
|---|---|---|
| **Servidor web** | Atiende HTTP, sirve ficheros estáticos, aplica TLS, reenvía lo dinámico | Apache, Nginx, Caddy, LiteSpeed |
| **Intérprete o servidor de aplicaciones** | Ejecuta el código y genera la respuesta | PHP-FPM, Gunicorn (Python), Node.js, Tomcat (Java) |
| **Sistema gestor de bases de datos** | Guarda y consulta los datos | MariaDB, MySQL, PostgreSQL, SQLite |
| **Almacenamiento de ficheros** | Imágenes, documentos subidos, cachés | Disco local, NFS, almacenamiento de objetos |
| **Servicios auxiliares** | Caché, colas, correo | Redis, Valkey, un servidor SMTP |

El **software necesario** para una aplicación concreta lo indica su documentación como **requisitos**: versión del lenguaje y extensiones, motor de base de datos, módulos del servidor web, memoria. Leerlos es lo primero que hace un administrador antes de instalar nada.

> [!IMPORTANT]
> La pregunta que tienes que saber responder ante cualquier aplicación web es: **¿dónde se ejecuta cada parte y cómo se comunican?** Casi todos los fallos (un 502, una página en blanco, un «Error establishing a database connection») se explican por una pieza que no habla con la siguiente.

---

## 2. HTTP en diez minutos

HTTP es un protocolo de **petición y respuesta** sin estado: cada petición es independiente y el servidor no recuerda la anterior (por eso harán falta las cookies y las sesiones de la UD02).

{{< ilustra id="ud01-http" alt="Una petición y su respuesta. La petición lleva el método y la ruta, GET /index.php, y la cabecera Host. La respuesta lleva el código 200 OK, la cabecera Content-Type y el cuerpo con el HTML." pie="La petición dice qué se quiere y a quién; la respuesta dice cómo ha ido y trae el contenido." >}}

```bash
curl -v http://foguera.test/
```

```text
> GET / HTTP/1.1
> Host: foguera.test
> User-Agent: curl/8.14.1
> Accept: */*
>
< HTTP/1.1 200 OK
< Date: Sun, 22 Nov 2026 10:00:00 GMT
< Server: Apache
< Content-Type: text/html; charset=UTF-8
<
<!DOCTYPE html> ...
```

| Elemento | Para qué sirve |
|---|---|
| **Método** | `GET` (pedir), `POST` (enviar datos), `PUT`/`PATCH` (modificar), `DELETE` (borrar), `HEAD` (solo cabeceras) |
| **Cabecera `Host`** | Indica qué sitio se pide; con ella un mismo servidor aloja muchos dominios (hosts virtuales) |
| **Código de estado** | `2xx` éxito · `3xx` redirección · `4xx` error del cliente · `5xx` error del servidor |
| **Cabeceras de respuesta** | Tipo de contenido, caché, cookies (`Set-Cookie`), seguridad (`Strict-Transport-Security`…) |

Los códigos que más verás como administrador:

| Código | Significado | Causa típica |
|---|---|---|
| `301` / `302` | Redirección permanente / temporal | Paso de HTTP a HTTPS, URL cambiada |
| `403 Forbidden` | Prohibido | Permisos del sistema de ficheros o `Require` de Apache |
| `404 Not Found` | No existe | Ruta mal escrita, `DocumentRoot` equivocado, reescritura sin activar |
| `500 Internal Server Error` | Error en la aplicación | Error de PHP, `.htaccess` incorrecto |
| `502 Bad Gateway` | El intermediario no obtiene respuesta | PHP-FPM parado o socket incorrecto |
| `503 Service Unavailable` | Servicio no disponible | Mantenimiento, sobrecarga |

---

## 3. Procesamiento en el cliente y en el servidor (CE RA1.d)

| | En el **cliente** (navegador) | En el **servidor** |
|---|---|---|
| Lenguaje | JavaScript (y WebAssembly) | PHP, Python, JavaScript (Node.js), Java, Go, C#… |
| Quién ve el código | El usuario: puede leerlo y modificarlo | Nadie: solo llega el resultado |
| Acceso a datos | Solo a lo que el servidor le envíe | A la base de datos, ficheros, otros servicios |
| Uso típico | Interactividad, validación rápida, interfaces dinámicas | Lógica de negocio, seguridad, persistencia |
| Fiabilidad | **No es de fiar**: se puede saltar | Es donde se toman las decisiones |

{{< ilustra id="ud01-cliente-servidor" alt="JavaScript se ejecuta en el navegador: valida mientras se escribe y anima la página. PHP se ejecuta en el servidor: consulta la base de datos y comprueba permisos. El usuario puede ver y cambiar el código del navegador, pero no el del servidor." pie="El usuario puede ver y cambiar lo que hay a la izquierda. Lo importante se comprueba a la derecha." >}}

> [!CAUTION]
> Una validación hecha solo con JavaScript **no protege nada**: cualquiera puede enviar la petición con `curl` sin pasar por el formulario. Toda comprobación de seguridad (permisos, datos válidos, precios) se repite en el servidor.

Hoy conviven dos modelos: **renderizado en el servidor** (PHP genera el HTML completo; es lo que hacen WordPress y la aplicación de socios) y **aplicaciones de una sola página** (SPA), donde el servidor solo ofrece una API en JSON y el navegador construye la interfaz con JavaScript. Para el administrador cambia poco: en los dos casos hay un servidor que ejecutar, proteger y vigilar.

---

## 4. Pilas de software (CE RA1.b)

Una **pila** es la combinación de sistema operativo, servidor web, base de datos y lenguaje.

| Pila | Componentes | Dónde la encontrarás |
|---|---|---|
| **LAMP** | Linux + Apache + MariaDB/MySQL + PHP | La más extendida en alojamiento compartido; WordPress, Moodle, Nextcloud |
| **LEMP** | Linux + Nginx (*engine-x*) + MariaDB/MySQL + PHP | Sitios con mucho tráfico; Nginx consume menos memoria con muchas conexiones |
| **Python** | Nginx + Gunicorn/uWSGI + Django/Flask + PostgreSQL | Aplicaciones a medida, APIs |
| **Node.js** | Nginx (proxy) + Node.js + MongoDB/PostgreSQL | APIs, aplicaciones en tiempo real |
| **Java** | Apache/Nginx + Tomcat o WildFly + Oracle/PostgreSQL | Administración pública, banca, grandes empresas |

Este módulo usa **LAMP con PHP-FPM**, porque es la base de los gestores de contenidos y de la ofimática web que verás después. Lo que aprendas (hosts virtuales, proxy inverso, usuarios de la base de datos, permisos) se traslada a cualquier otra pila.

---

## 5. Apache en Debian (CE RA1.c)

### 5.1 Dónde está cada cosa

```text
/etc/apache2/
├── apache2.conf          configuración global (no se toca casi nunca)
├── ports.conf            puertos de escucha (80, 443)
├── mods-available/       módulos instalados      → a2enmod / a2dismod
├── mods-enabled/         módulos activos (enlaces)
├── conf-available/       fragmentos de configuración → a2enconf / a2disconf
├── conf-enabled/
├── sites-available/      un fichero por sitio      → a2ensite / a2dissite
└── sites-enabled/
/var/www/                 contenido de los sitios
/var/log/apache2/         access.log · error.log (y los de cada sitio)
```

| Orden | Para qué |
|---|---|
| `sudo apachectl configtest` | Comprueba la sintaxis antes de aplicar cambios |
| `sudo systemctl reload apache2` | Aplica cambios sin cortar las conexiones activas |
| `sudo apachectl -S` | Lista los hosts virtuales y qué fichero define cada uno |
| `sudo apachectl -M` | Lista los módulos cargados |

### 5.2 Hosts virtuales

Un **host virtual** permite servir varios sitios en la misma IP y puerto: Apache elige cuál según la cabecera `Host`.

{{< ilustra id="ud01-hosts-virtuales" alt="Dos nombres, foguera.test y tienda.test, llegan a la misma IP y al mismo puerto. Apache mira la cabecera Host y sirve la carpeta de cada uno." pie="Una sola máquina y una sola IP: el nombre decide la carpeta." >}}

```apache
# /etc/apache2/sites-available/foguera.conf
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

| Directiva | Qué hace |
|---|---|
| `ServerName` / `ServerAlias` | Nombres a los que responde este sitio |
| `DocumentRoot` | Carpeta pública. Lo que no esté dentro no se puede pedir por URL |
| `Options -Indexes` | No mostrar el listado de una carpeta sin `index` |
| `AllowOverride` | Si se permiten ficheros `.htaccess` (`None` es más rápido y seguro; algunos CMS necesitan `All`) |
| `Require` | Quién puede acceder (`all granted`, `ip 192.168.56.0/24`, `valid-user`) |

> [!TIP]
> Pon el `DocumentRoot` en una subcarpeta `public/` y deja fuera de ella la configuración, las bibliotecas y los ficheros con contraseñas. Así, aunque PHP fallara y el servidor mostrara el código fuente, no se vería nada sensible.

---

## 6. Integrar PHP: módulo o PHP-FPM (CE RA1.e)

Apache puede ejecutar PHP de dos maneras:

| | `mod_php` (libapache2-mod-php) | **PHP-FPM** + `mod_proxy_fcgi` |
|---|---|---|
| Cómo funciona | El intérprete va dentro de cada proceso de Apache | PHP es un servicio aparte; Apache le pasa las peticiones por un socket |
| MPM de Apache | Obliga a `prefork` (un proceso por conexión) | Permite `event`, mucho más eficiente |
| Usuarios distintos por sitio | No | Sí: un **pool** por aplicación, cada uno con su usuario |
| Reiniciar PHP sin tocar Apache | No | Sí |
| Uso hoy | Heredado | **Recomendado** |

```mermaid
flowchart LR
    N[Navegador] --> A[Apache<br/>MPM event]
    A -- "*.css, *.jpg" --> F[/Ficheros estáticos/]
    A -- "*.php · FastCGI<br/>/run/php/php8.4-fpm.sock" --> P[PHP-FPM<br/>pool www]
    P --> DB[(MariaDB)]
```

Un **pool** de PHP-FPM se define en `/etc/php/8.4/fpm/pool.d/`. El de serie se llama `www` y se ejecuta como `www-data`. Para aislar aplicaciones se crea un pool por aplicación con su propio usuario y su propio socket (lo harás en la práctica 1.2).

La configuración del intérprete está en `php.ini`. En Debian hay uno por **SAPI** (forma de ejecutar PHP), y es un error habitual cambiar el que no es:

| Fichero | Se aplica a |
|---|---|
| `/etc/php/8.4/fpm/php.ini` | PHP ejecutado por el servidor web (PHP-FPM) |
| `/etc/php/8.4/cli/php.ini` | PHP en la terminal (`php script.php`, WP-CLI, Composer) |

Las **extensiones** amplían PHP (acceso a MariaDB, imágenes, internacionalización…). En Debian se instalan como paquetes `php-<extensión>` y se activan solas; `php -m` las lista.

---

## 7. MariaDB (CE RA1.c, RA1.f)

MariaDB es la bifurcación libre de MySQL y el motor que instala Debian. Tras instalarlo:

- El usuario `root` de MariaDB se autentica por **socket Unix**: `sudo mariadb` entra sin contraseña, pero solo desde el `root` del sistema. No le pongas contraseña ni lo uses desde las aplicaciones.
- Por defecto escucha solo en `127.0.0.1` (`bind-address` en `/etc/mysql/mariadb.conf.d/50-server.cnf`). Mantenlo así mientras la aplicación esté en la misma máquina.
- Cada aplicación tiene **su base de datos y su usuario**, con privilegios solo sobre ella:

```sql
CREATE DATABASE foguera CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
CREATE USER 'foguera_app'@'localhost' IDENTIFIED BY 'UnaClaveLargaYAleatoria';
GRANT SELECT, INSERT, UPDATE, DELETE ON foguera.* TO 'foguera_app'@'localhost';
```

> [!IMPORTANT]
> **Mínimo privilegio**: la aplicación lee y escribe datos, pero no crea ni borra tablas. Si alguien consigue inyectar SQL a través de la aplicación, solo podrá hacer lo que ese usuario tiene permitido. Las tablas se crean con otro usuario (o con `sudo mariadb`) al instalar.

Para administrar la base de datos desde el navegador existen **phpMyAdmin** y **Adminer**. Son cómodos, pero son también uno de los objetivos favoritos de los ataques automatizados: si los instalas, que solo escuchen en `127.0.0.1` o en una red de administración, con HTTPS y autenticación.

---

## 8. Seguridad en los accesos al servidor (CE RA1.g)

| Capa | Medida | Cómo |
|---|---|---|
| Red | Solo los puertos necesarios | Cortafuegos (`nftables`/`ufw`): 22 desde la red de administración, 80 y 443 |
| Transporte | **HTTPS** siempre, con redirección desde HTTP | Certificado (Let's Encrypt en Internet, **mkcert** o una CA propia en el laboratorio), `mod_ssl` |
| Servidor | No dar pistas | `ServerTokens Prod`, `ServerSignature Off`, `expose_php = Off` |
| Navegador | Cabeceras de seguridad | `Strict-Transport-Security`, `X-Content-Type-Options`, `Content-Security-Policy`, `Referrer-Policy` |
| Ficheros | Permisos mínimos | Código propiedad de tu usuario, legible por `www-data`; solo `uploads/` escribible por el servidor |
| Zonas privadas | Autenticación o filtro por IP | `Require ip`, autenticación básica con `htpasswd` **sobre HTTPS** |
| Fuerza bruta | Bloqueo de intentos | `fail2ban` leyendo los registros de Apache |

### 8.1 Permisos de ficheros

El servidor web (y PHP-FPM) se ejecuta como `www-data`. Si `www-data` puede escribir en el código, un fallo en la aplicación permite que un atacante **modifique la aplicación**. La regla general:

```bash
sudo chown -R $USER:www-data /var/www/foguera
sudo find /var/www/foguera -type d -exec chmod 750 {} \;
sudo find /var/www/foguera -type f -exec chmod 640 {} \;
sudo chmod -R g+w /var/www/foguera/public/uploads    # solo lo que tiene que escribir
```

{{< ilustra id="ud01-permisos" alt="El permiso 640 cifra a cifra. 6 es lectura y escritura para el propietario, 4 es solo lectura para el grupo www-data y 0 es nada para el resto." pie="Cada cifra es una suma: leer 4, escribir 2, ejecutar 1." >}}

> [!CAUTION]
> `chmod -R 777` «para que funcione» es la peor solución posible: cualquier proceso de la máquina puede modificar la aplicación. Si algo no tiene permisos, averigua **qué usuario** necesita **qué permiso** sobre **qué carpeta**.

### 8.2 HTTPS

TLS cifra la comunicación y demuestra que el servidor es quien dice ser. Para eso necesita un **certificado** firmado por una autoridad en la que confíe el navegador.

{{< ilustra id="ud01-https" alt="Con HTTP, quien escucha la red lee usuario y clave. Con HTTPS, la misma información viaja cifrada y el que escucha solo ve datos sin sentido." pie="Quien escucha está en los dos casos; lo que cambia es lo que consigue leer." >}}

| Entorno | Certificado |
|---|---|
| Producción en Internet | **Let's Encrypt** con `certbot` o el ACME integrado de Caddy: gratis, automático, 90 días |
| Laboratorio y desarrollo | **mkcert**: crea una CA local, la instala en el sistema y emite certificados para `*.test` |
| Intranet de una empresa | CA interna de la organización |

Un certificado **autofirmado** también cifra, pero el navegador avisa de que no puede comprobar la identidad, y acostumbra a los usuarios a aceptar avisos de seguridad. Por eso en el laboratorio usamos mkcert.

---

## 9. Plataformas integradas de desarrollo y prueba (CE RA1.h)

Instalar y configurar pieza a pieza es lo que se hace en un servidor. Para **desarrollar y probar** se usan plataformas que lo traen todo integrado:

| Plataforma | Qué es | Ventajas | Inconvenientes |
|---|---|---|---|
| **XAMPP**, MAMP, Laragon | Paquete con Apache, MariaDB, PHP y phpMyAdmin para Windows/macOS/Linux | Se instala en minutos | Configuración insegura por defecto; versiones distintas a las del servidor real |
| **Servidor integrado de PHP** (`php -S localhost:8000`) | Servidor web mínimo incluido en PHP | Sin instalar nada más | Solo para desarrollo: un proceso, sin `.htaccess` |
| **Docker Compose** | Cada pieza en un contenedor, definido en un `compose.yaml` | Reproducible, igual en todos los equipos, fácil de borrar | Hay que entender contenedores, redes y volúmenes |
| **DDEV**, Lando, wp-env | Capas sobre Docker preparadas para PHP y CMS | Muy rápidos para WordPress, Drupal… | Otra herramienta más que aprender |

> [!WARNING]
> Nunca publiques en Internet una plataforma de desarrollo como XAMPP: viene con `root` sin contraseña, phpMyAdmin abierto y mensajes de error detallados. Son herramientas para tu equipo, no servidores.

---

## 10. Documentar lo que haces (CE RA1.i)

Un servidor que solo sabe configurar quien lo montó es un riesgo. Cada instalación se documenta en un `README.md` con:

1. **Inventario**: máquina, sistema, versiones de cada componente, nombres y puertos.
2. **Procedimiento**: las órdenes en el orden en que se ejecutan, para poder repetirlo.
3. **Ficheros modificados**: ruta y solo las líneas cambiadas (o un `diff` con el `.orig`).
4. **Credenciales**: **dónde** están (gestor de contraseñas, fichero con permisos 600), nunca las contraseñas en sí.
5. **Comprobaciones**: cómo se verifica que funciona (`curl`, `apachectl -S`, una consulta).
6. **Incidencias**: qué falló y cómo se resolvió.

> [!TIP]
> Guarda en Git una copia de los ficheros de configuración que cambies (`conf/apache/foguera.conf`, `conf/php/pool-foguera.conf`). Es documentación y, además, copia de seguridad.

---

## 11. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| Se ve el código PHP en el navegador o se descarga el fichero | PHP no está conectado con Apache | `a2enconf php8.4-fpm`, `a2enmod proxy_fcgi`, recargar |
| `502 Bad Gateway` / `503` en ficheros `.php` | PHP-FPM parado o el socket no coincide | `systemctl status php8.4-fpm`; revisar `SetHandler` y `listen` del pool |
| Sale la página por defecto de Apache en lugar del sitio | El nombre no coincide con ningún `ServerName` o `000-default` gana | `apachectl -S`; revisar `/etc/hosts` del cliente |
| `403 Forbidden` | Permisos de carpeta o falta `Require all granted` | `namei -l /var/www/foguera/public/index.php` |
| `Access denied for user` | Usuario, contraseña o host (`localhost` frente a `127.0.0.1`) de MariaDB | Comprobar con el cliente `mariadb -u usuario -p` |
| Cambio en `php.ini` que no surte efecto | Has editado el `php.ini` de la CLI o no has reiniciado PHP-FPM | `php --ini` frente a `phpinfo()`; `systemctl restart php8.4-fpm` |

> [!TIP]
> **Sigue la petición de fuera hacia dentro.** ¿Llega al servidor? Míralo en el registro de acceso. ¿Llega a PHP? Míralo en el de PHP-FPM. ¿Llega a la base de datos? Prueba la consulta a mano. El fallo está en el primer paso que no responde.

## 12. Resumen

- Una aplicación web tiene tres capas: presentación (navegador), aplicación (servidor web + intérprete) y datos (SGBD).
- HTTP es petición/respuesta sin estado; los códigos de estado son tu primera herramienta de diagnóstico.
- Lo que se ejecuta en el cliente no es de fiar; las decisiones se toman en el servidor.
- En Debian: Apache con hosts virtuales en `sites-available`, PHP con **PHP-FPM** y un pool por aplicación, MariaDB con un usuario por aplicación y mínimo privilegio.
- Seguridad: HTTPS, permisos mínimos, cabeceras, servicios de administración no expuestos.
- Las plataformas integradas son para desarrollar; el servidor se monta y se documenta pieza a pieza.

## 13. Autoevaluación

{{< quiz >}}
- q: "Un usuario recibe un **502 Bad Gateway** al abrir cualquier `.php`, pero las imágenes del sitio se ven. ¿Qué es lo primero que revisas?"
  options: ["Los permisos de las imágenes", "Que PHP-FPM esté en marcha y que el socket coincida con el de Apache", "El certificado TLS", "La contraseña de MariaDB"]
  answer: 1
  explain: "Apache funciona (sirve los estáticos), pero el intermediario al que pasa los `.php` no responde: casi siempre PHP-FPM parado o un socket distinto."
- q: "¿Qué ventaja principal tiene PHP-FPM frente a `mod_php`?"
  options: ["Ejecuta PHP más rápido en todos los casos", "Permite el MPM event y un pool con usuario propio por aplicación", "No necesita `php.ini`", "Cifra el código PHP"]
  answer: 1
  explain: "PHP-FPM es un servicio aparte: Apache puede usar `event` y cada aplicación puede ejecutarse con su usuario, aislada de las demás."
- q: "El formulario de inscripción valida con JavaScript que la edad sea mayor que 0. ¿Es suficiente?"
  options: ["Sí, el navegador no deja enviar datos incorrectos", "No, hay que repetir la validación en el servidor", "Sí, si además se usa HTTPS", "No, hay que validarlo en la base de datos y no en PHP"]
  answer: 1
  explain: "Cualquiera puede enviar la petición sin pasar por el formulario (con `curl`, por ejemplo). La validación del cliente es comodidad; la del servidor es seguridad."
- q: "¿Qué privilegios debería tener el usuario de MariaDB con el que se conecta la aplicación de socios?"
  options: ["`ALL PRIVILEGES ON *.*`", "`ALL PRIVILEGES ON foguera.*`", "`SELECT, INSERT, UPDATE, DELETE ON foguera.*`", "Ninguno: se conecta como `root`"]
  answer: 2
  explain: "Mínimo privilegio: la aplicación manipula datos de su base de datos, pero no crea, modifica ni borra tablas, ni toca otras bases."
- q: "¿Para qué sirve la cabecera `Host` de HTTP?"
  options: ["Para indicar la IP del cliente", "Para que el servidor elija el host virtual que debe responder", "Para cifrar la petición", "Para indicar el navegador usado"]
  answer: 1
  explain: "Varios sitios comparten IP y puerto; Apache compara `Host` con los `ServerName` y `ServerAlias`."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud01-servidores-web/ud01-juego/): quiz, parejas y caza de errores.

## Referencias

- [Documentación de Apache HTTP Server 2.4](https://httpd.apache.org/docs/2.4/es/) · [Hosts virtuales](https://httpd.apache.org/docs/2.4/vhosts/)
- [PHP: FastCGI Process Manager (FPM)](https://www.php.net/manual/es/install.fpm.php)
- [MariaDB: Account Management SQL Statements](https://mariadb.com/kb/en/account-management-sql-commands/)
- [MDN: Visión general de HTTP](https://developer.mozilla.org/es/docs/Web/HTTP/Overview) · [Códigos de estado](https://developer.mozilla.org/es/docs/Web/HTTP/Status)
- [mkcert](https://github.com/FiloSottile/mkcert) · [Mozilla SSL Configuration Generator](https://ssl-config.mozilla.org/)
- [OWASP: HTTP Security Response Headers Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/HTTP_Headers_Cheat_Sheet.html)
