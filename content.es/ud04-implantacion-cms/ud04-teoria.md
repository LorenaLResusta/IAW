---
title: "UD04 · Teoría"
weight: 1
bookToc: true
---

# UD04 · Implantar gestores de contenidos

## Resumen del tema

Un gestor de contenidos es una aplicación web ya hecha —normalmente en PHP con MariaDB, como la que programaste en la UD03, pero mucho más grande— que permite a personas sin conocimientos técnicos crear y publicar contenido. El administrador no lo programa: lo **elige**, lo **instala**, lo **configura**, lo **asegura**, lo **prueba** y lo **publica**. Esta unidad recorre esos seis pasos.

{{< ra "RA2:a,b,c,d,e,f,g,h" >}}

### Objetivos de aprendizaje

- Valorar cuándo conviene un CMS y cuándo otra solución.
- Clasificar los gestores según el tipo de sitio y compararlos por licencia y características.
- Comprobar los requisitos e instalar un CMS de forma manual, con WP-CLI y con contenedores.
- Configurar y personalizar el sitio y activar sus mecanismos de seguridad.
- Probar el funcionamiento y el rendimiento, y publicarlo con un dominio y HTTPS.

---

## 1. Para qué sirve un gestor de contenidos (CE RA2.a)

Un CMS (*content management system*) **separa el contenido de la presentación**: los textos e imágenes se guardan en la base de datos, y un **tema** decide cómo se muestran. Quien escribe usa un editor visual; quien administra, un panel.

{{< ilustra id="ud04-cms" alt="Un gestor de contenidos guarda por separado los textos y fotos, en la base de datos, y el diseño, en el tema. Al pedir una página los junta. Cambiar el tema cambia el aspecto sin tocar los textos." pie="Contenido y diseño van por separado: se puede cambiar uno sin tocar el otro." >}}

| Opción | Ventajas | Inconvenientes | Para FogueraAlacant |
|---|---|---|---|
| **HTML estático** a mano | Rápido, seguro, sin base de datos | Cada cambio requiere a alguien técnico | No: la junta quiere publicar sola |
| **Generador de sitios estáticos** (Hugo, Jekyll) | Rápido y muy seguro; ideal para documentación (estos apuntes) | Se edita en Markdown y Git | No para la junta |
| **CMS** instalado (WordPress, Joomla, Drupal) | Publicación sencilla, miles de temas y extensiones, control total | Hay que mantenerlo y actualizarlo; es un objetivo de ataques | **Sí** |
| **CMS como servicio** (WordPress.com, Wix, Squarespace) | Sin mantenimiento | Cuota mensual, menos control, datos en otro proveedor | Posible, pero no es el objetivo del módulo |
| **Aplicación a medida** | Hace exactamente lo que se necesita | Cara de desarrollar y mantener | Solo para la gestión de socios (UD03) |

> [!IMPORTANT]
> Un CMS es software que se ejecuta en **tu** servidor. Cada plugin y cada tema es código de terceros con acceso a la base de datos. Elegir uno es también aceptar la responsabilidad de **mantenerlo actualizado** mientras esté publicado.

---

## 2. Tipos de gestores según el sitio (CE RA2.b)

| Funcionalidad principal | Ejemplos | Qué gestionan |
|---|---|---|
| **Portal, blog, web corporativa** | WordPress, Joomla, Drupal | Páginas, noticias, menús, formularios |
| **Comercio electrónico** | PrestaShop, WooCommerce (sobre WordPress), Magento Open Source | Catálogo, carrito, pedidos, pagos, envíos |
| **Formación en línea (LMS)** | **Moodle**, Chamilo | Cursos, tareas, calificaciones, foros |
| **Wiki** | MediaWiki, DokuWiki, Wiki.js | Documentación colaborativa con historial |
| **Foro y comunidad** | Discourse, phpBB, Flarum | Debates, moderación, reputación |
| **Gestión documental e intranet** | Nextcloud, Alfresco | Ficheros, documentos, colaboración (UD07) |
| ***Headless*** | Strapi, Directus | Solo el contenido, servido por una API a otra aplicación |

---

## 3. Licencias y características (CE RA2.d)

La mayoría de los CMS son **software libre**: se pueden usar, estudiar, modificar y redistribuir. La licencia importa sobre todo si **modificas** el código y lo distribuyes.

| Licencia | Qué exige | Ejemplos |
|---|---|---|
| **GPL v2/v3** | Si distribuyes una versión modificada, con el código fuente y la misma licencia | WordPress, Joomla, Drupal, Moodle |
| **AGPL v3** | Lo mismo, y también si la ofreces **como servicio por red** | Nextcloud, Discourse |
| **OSL / AFL** | Libres, con condiciones parecidas a la GPL | PrestaShop (núcleo OSL 3.0) |
| **Propietaria / SaaS** | Uso según contrato; sin acceso al código | Wix, Squarespace, Shopify |

> [!NOTE]
> Los temas y plugins de WordPress tienen que respetar la GPL en su código PHP, pero muchos se venden en versión «premium» con soporte y actualizaciones. Pagar por un plugin no lo hace más seguro: lo que cuenta es que esté **mantenido**.

Comparativa de los tres CMS generalistas más conocidos:

| | **WordPress** | **Joomla** | **Drupal** |
|---|---|---|---|
| Lenguaje / base de datos | PHP / MariaDB, MySQL | PHP / MariaDB, MySQL, PostgreSQL | PHP / MariaDB, MySQL, PostgreSQL, SQLite |
| Curva de aprendizaje | Baja | Media | Alta |
| Extensiones | Decenas de miles de plugins y temas | Miles de extensiones | Miles de módulos |
| Multilingüe | Con plugin | Integrado | Integrado |
| Control de acceso | Roles predefinidos | Grupos y niveles de acceso muy finos | Roles y permisos muy finos |
| Para qué destaca | Blogs y webs de todo tipo; el más usado con diferencia | Portales con muchos usuarios y permisos | Sitios grandes y complejos (administración pública, universidades) |

Para la web de la foguera se elige **WordPress**: lo sabe usar mucha gente, tiene temas para cualquier cosa y la junta cambia cada pocos años.

---

## 4. Requisitos de funcionamiento

Antes de instalar se consultan los **requisitos oficiales** de la versión concreta, porque cambian. Para WordPress, en su página de requisitos:

| Requisito | Qué se comprueba en `iaw-lab` |
|---|---|
| Versión de PHP recomendada | `php -v` |
| MariaDB o MySQL en versión soportada | `mariadb --version` |
| Extensiones de PHP (`mysqli`, `curl`, `gd` o `imagick`, `mbstring`, `xml`, `zip`, `intl`…) | `php -m` |
| HTTPS | Certificado de la UD01 |
| Módulo de reescritura de URL | `mod_rewrite` en Apache (para los enlaces permanentes) |
| Memoria de PHP | `memory_limit` ≥ 128 M |

---

## 5. Instalación (CE RA2.c)

| Método | Cómo | Cuándo |
|---|---|---|
| **Manual** | Descargar, descomprimir en el `DocumentRoot`, crear la base de datos, asistente web | Entender lo que pasa; servidores sin Docker |
| **WP-CLI** | `wp core download`, `wp config create`, `wp core install` | Automatizar, repetir, administrar por SSH |
| **Contenedores** | Imagen oficial `wordpress` + `mariadb` en un `compose.yaml` | Instalación reproducible y aislada; lo que usaremos en el proyecto |
| **Instalador del alojamiento** (Softaculous, Installatron) | Un clic en el panel del proveedor | Alojamiento compartido |

En todos los casos se repiten los mismos pasos lógicos:

```mermaid
flowchart LR
    A[Comprobar<br/>requisitos] --> B[Crear base de datos<br/>y usuario]
    B --> C[Copiar los ficheros<br/>del CMS]
    C --> D[Configuración<br/>wp-config.php]
    D --> E[Instalador:<br/>crea las tablas<br/>y el administrador]
    E --> F[Ajustar permisos<br/>y endurecer]
```

El fichero central de WordPress es **`wp-config.php`**: datos de conexión a la base de datos, **prefijo de las tablas**, **claves y sales** (cadenas aleatorias que firman las cookies de sesión) y constantes de comportamiento. Contiene contraseñas: permisos `640`, nunca en Git.

```php
define( 'DB_NAME', 'wordpress' );
define( 'DB_USER', 'wp' );
define( 'DB_PASSWORD', '...' );
define( 'DB_HOST', 'localhost' );
$table_prefix = 'fg_';
define( 'AUTH_KEY', '...' );          // y las otras siete claves y sales
define( 'DISALLOW_FILE_EDIT', true );  // sin editor de código en el panel
define( 'WP_DEBUG', false );
```

> [!TIP]
> El instalador de WordPress hace lo mismo que el `installa.php` de la práctica 3.2: crea las tablas con el usuario que le das. Míralas con `SHOW TABLES` después de instalar: `fg_posts`, `fg_users`, `fg_options`…

---

## 6. Configuración y personalización (CE RA2.e)

| Dónde (WordPress) | Qué se configura |
|---|---|
| *Ajustes → Generales* | Título, descripción, **URL del sitio**, idioma, zona horaria, formato de fecha |
| *Ajustes → Enlaces permanentes* | URLs legibles (`/2027/03/presentacio/` en lugar de `/?p=123`) |
| *Ajustes → Lectura* | Portada estática o últimas entradas; visibilidad para buscadores |
| *Ajustes → Comentarios* | Si se permiten, moderación (los comentarios abiertos atraen spam) |
| *Apariencia → Temas / Editor del sitio* | Tema, colores, tipografía, cabecera, menús, plantillas |
| *Usuarios* | Cuentas y roles (más en la UD05) |

Y el contenido:

| Tipo | Para qué | Ejemplo en la foguera |
|---|---|---|
| **Entrada** (*post*) | Contenido con fecha, en orden cronológico, con categorías y etiquetas | Noticias, crónicas de los actos |
| **Página** | Contenido estable, jerárquico | «La comisión», «Hazte socio», «Contacto» |
| **Medios** | Imágenes, PDF, vídeos | Fotos de la plantà, el llibret en PDF |
| **Bloques** | Piezas del editor (párrafo, imagen, galería, columnas) | Galería de la cremà |

---

## 7. Mecanismos de seguridad integrados (CE RA2.f)

| Mecanismo | WordPress | Joomla |
|---|---|---|
| Usuario administrador con nombre no predecible y contraseña fuerte | Se elige al instalar (evita `admin`) | Se elige al instalar |
| Roles y permisos | Administrador, Editor, Autor, Colaborador, Suscriptor | Grupos y niveles de acceso (ACL) |
| Doble factor (2FA) | Plugin oficial *Two-Factor* | **Integrado** (TOTP, WebAuthn) |
| Actualizaciones automáticas | De seguridad, activadas por defecto; también para plugins y temas si se activan | Avisos y actualización en un clic |
| Editor de código del panel | Se desactiva con `DISALLOW_FILE_EDIT` | No editar plantillas en producción |
| Diagnóstico | *Herramientas → Salud del sitio* | *Sistema → Información del sistema* |
| Contraseñas | Hash fuerte (bcrypt en las versiones actuales) | Hash fuerte |

Y lo que se añade desde el servidor, como en la UD01: HTTPS, cabeceras, permisos de ficheros (el código no escribible por el servidor salvo `wp-content/uploads`), bloquear `xmlrpc.php` si no se usa, limitar los intentos de acceso a `wp-login.php` y no publicar `readme.html` ni la versión.

> [!CAUTION]
> La mayoría de los WordPress comprometidos no caen por el núcleo, sino por **plugins y temas desactualizados o abandonados** y por contraseñas débiles. Instala pocos plugins, de fuentes oficiales, mantenidos y con muchas instalaciones activas.

---

## 8. Pruebas de funcionamiento y rendimiento (CE RA2.g)

| Prueba | Cómo |
|---|---|
| Lista de comprobación funcional | Portada, entrada, página, búsqueda, enlaces permanentes, subir imagen, formulario de contacto, cerrar sesión |
| Salud del sitio | *Herramientas → Salud del sitio*: estado e información |
| Errores | `WP_DEBUG_LOG` en desarrollo; registros de Apache y de PHP |
| HTTPS y cabeceras | `curl -I`, el candado del navegador |
| Rendimiento de una página | Lighthouse en las herramientas del navegador (rendimiento, accesibilidad, buenas prácticas) |
| Carga | `ab -n 500 -c 20 https://foguera.test/` antes y después de activar caché |

Las técnicas de **caché** son las que más mejoran el rendimiento de un CMS:

| Caché | Qué guarda | Cómo |
|---|---|---|
| **OPcache** | El PHP ya compilado | Activo por defecto en PHP-FPM |
| **Caché de página** | El HTML completo generado | Plugin de caché o proxy inverso |
| **Caché de objetos** | Resultados de consultas | Redis + plugin |
| **Caché del navegador** | Imágenes, CSS, JS | Cabeceras `Cache-Control` / `Expires` en Apache |

---

## 9. Publicación (CE RA2.h)

Publicar es hacer el sitio accesible en su **dominio definitivo** con HTTPS. En el proyecto, WordPress corre en un contenedor que escucha en `127.0.0.1:8080` y **Apache hace de proxy inverso**: recibe las peticiones HTTPS de `foguera.test` y se las pasa al contenedor.

```mermaid
flowchart LR
    N[Navegador] -- "https://foguera.test" --> A["Apache (iaw-lab)<br/>TLS · cabeceras · registros"]
    A -- "http://127.0.0.1:8080<br/>X-Forwarded-Proto: https" --> W[Contenedor<br/>wordpress]
    W --> D[(Contenedor<br/>mariadb)]
```

```apache
<VirtualHost *:443>
    ServerName foguera.test
    ServerAlias www.foguera.test
    SSLEngine on
    SSLCertificateFile    /etc/ssl/foguera/foguera.pem
    SSLCertificateKeyFile /etc/ssl/foguera/foguera-key.pem

    ProxyPreserveHost On
    RequestHeader set X-Forwarded-Proto "https"
    ProxyPass        / http://127.0.0.1:8080/
    ProxyPassReverse / http://127.0.0.1:8080/
</VirtualHost>
```

Detalles que hay que cuidar al publicar:

- La **URL del sitio** (`siteurl` y `home`) tiene que ser la definitiva con `https://`. WordPress guarda URLs absolutas en la base de datos: si se cambia de dominio hay que reescribirlas con `wp search-replace` (no con un `UPDATE` a mano, porque hay datos serializados).
- Activar la **visibilidad para los buscadores** solo cuando el sitio esté listo.
- Mantener un entorno de **pruebas** separado del de **producción** y pasar los cambios de uno a otro de forma controlada.

> [!WARNING]
> **Error típico:** publicar y seguir entrando por la dirección de pruebas. Abre la web desde el móvil, sin wifi: es la forma más rápida de ver lo que verán las demás personas.

---

## 10. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| «Error al establecer la conexión con la base de datos» | Datos de `wp-config.php` o MariaDB parado | Probar con el cliente; `docker compose logs db` |
| Bucle de redirecciones tras poner el proxy | WordPress no sabe que la petición original era HTTPS | `X-Forwarded-Proto` y comprobarlo en `wp-config.php` (la imagen oficial ya lo hace) |
| Los enlaces permanentes dan 404 | Falta `mod_rewrite` o `AllowOverride` en la instalación manual | `a2enmod rewrite`; `AllowOverride All` en el directorio de WordPress |
| No deja subir imágenes grandes | `upload_max_filesize` / `post_max_size` | Ajustar en el pool o en la imagen |
| WordPress pide datos de FTP para instalar plugins | El servidor web no puede escribir en `wp-content` | Decidir: actualizaciones desde WP-CLI, o permisos de escritura solo en `wp-content` |
| Imágenes y CSS rotos tras cambiar de dominio | URLs absolutas antiguas en la base de datos | `wp search-replace 'http://antiguo' 'https://nuevo'` |

## 11. Resumen

- Un CMS separa contenido y presentación y permite publicar sin programar; a cambio, hay que mantenerlo.
- Se elige según el **tipo de sitio** (portal, tienda, LMS, wiki…), la **licencia** y la **comunidad** que lo mantiene.
- Se instala comprobando requisitos, con su base de datos y usuario propios, a mano, con WP-CLI o en contenedores.
- Seguridad: administrador no predecible, 2FA, roles, pocos plugins y mantenidos, editor de código desactivado, permisos, HTTPS.
- Se prueba con una lista de comprobación, la salud del sitio y pruebas de carga, y se publica tras un proxy inverso con HTTPS.

## 12. Autoevaluación

{{< quiz >}}
- q: "Un club quiere vender camisetas y lotería por Internet con pago con tarjeta. ¿Qué tipo de gestor es el más adecuado?"
  options: ["Un wiki como MediaWiki", "Un LMS como Moodle", "Un gestor de comercio electrónico como PrestaShop o WooCommerce", "Un generador estático"]
  answer: 2
  explain: "La funcionalidad principal es vender: catálogo, carrito, pedidos y pasarela de pago."
- q: "Nextcloud tiene licencia AGPL. ¿Qué implica si modificas su código y lo ofreces como servicio a otras organizaciones?"
  options: ["Nada, solo afecta si vendes el programa", "Que debes poner a su disposición el código fuente modificado", "Que debes pagar una licencia", "Que no puedes modificarlo"]
  answer: 1
  explain: "La AGPL extiende la obligación de la GPL al uso a través de la red."
- q: "¿Para qué sirven las claves y sales de `wp-config.php`?"
  options: ["Para cifrar la base de datos", "Para firmar las cookies de sesión y que no se puedan falsificar", "Para conectar con MariaDB", "Para activar HTTPS"]
  answer: 1
  explain: "Son secretos aleatorios con los que WordPress firma las cookies de autenticación. Si se cambian, se cierran todas las sesiones."
- q: "Tras poner Apache como proxy inverso con HTTPS delante del contenedor de WordPress, el navegador entra en un bucle de redirecciones. ¿Qué falta?"
  options: ["Reiniciar MariaDB", "Que Apache envíe `X-Forwarded-Proto: https` y WordPress lo tenga en cuenta", "Cambiar el prefijo de las tablas", "Desactivar los enlaces permanentes"]
  answer: 1
  explain: "WordPress recibe la petición por HTTP desde el proxy y redirige a HTTPS una y otra vez si no sabe que el cliente ya usaba HTTPS."
- q: "¿Cuál es la causa más frecuente de que un WordPress sea comprometido?"
  options: ["Fallos del núcleo sin parchear desde hace años", "Plugins o temas desactualizados y contraseñas débiles", "Usar MariaDB en lugar de MySQL", "No usar un tema premium"]
  answer: 1
  explain: "El núcleo se actualiza solo en las correcciones de seguridad; los plugins y temas abandonados y las credenciales débiles son la puerta de entrada habitual."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud04-implantacion-cms/ud04-juego/): quiz, parejas y caza de errores.

## Referencias

- [WordPress: Requisitos](https://es.wordpress.org/about/requirements/) · [Hardening WordPress](https://developer.wordpress.org/advanced-administration/security/hardening/)
- [WP-CLI: Comandos](https://developer.wordpress.org/cli/commands/)
- [Imagen oficial de WordPress en Docker Hub](https://hub.docker.com/_/wordpress)
- [Joomla: Documentación](https://docs.joomla.org/) · [Drupal: Documentación](https://www.drupal.org/docs)
- [GNU: Licencias](https://www.gnu.org/licenses/licenses.es.html)
