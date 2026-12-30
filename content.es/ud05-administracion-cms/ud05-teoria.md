---
title: "UD05 · Teoría"
weight: 1
bookToc: true
---

# UD05 · Administrar gestores de contenidos

## Resumen del tema

Instalar un CMS lleva una tarde; administrarlo dura años. La administración consiste en mantener cuatro cosas bajo control: **quién** puede hacer **qué** (usuarios y roles), **qué código** se ejecuta (plugins, temas y actualizaciones), **que los datos no se pierdan** (copias, importación y exportación) y **qué está pasando** (registros, estadísticas, auditoría). Los ejemplos son de WordPress, pero los conceptos se aplican igual a Joomla, Drupal o Moodle.

{{< ra "RA3:a,b,c,d,e,f,g,h,i" >}}

### Objetivos de aprendizaje

- Crear usuarios con el rol adecuado y definir perfiles a medida con el mínimo privilegio.
- Seleccionar, integrar y configurar plugins según requisitos, con criterios de seguridad.
- Gestionar temas, plantillas y partes de plantilla.
- Planificar, automatizar y **probar** copias de seguridad.
- Importar y exportar contenidos en distintos formatos e integrar sindicación.
- Actualizar de forma segura y obtener informes de acceso y de actividad.

---

## 1. Usuarios, roles y capacidades (CE RA3.b)

WordPress asigna a cada usuario un **rol**, y cada rol es un conjunto de **capacidades** (*capabilities*): `edit_posts`, `publish_posts`, `manage_options`, `install_plugins`…

{{< ilustra id="ud05-roles" alt="Escalera de roles de WordPress. El suscriptor gestiona su perfil, el colaborador escribe sin publicar, el autor publica lo suyo, el editor publica y corrige lo de todos y el administrador, además, gestiona plugins, temas y usuarios." pie="Cada peldaño puede hacer lo suyo y lo de los peldaños de abajo." >}}

| Rol | Qué puede hacer | En la foguera |
|---|---|---|
| **Administrador** | Todo: ajustes, plugins, temas, usuarios | Tú y, como mucho, una persona de la junta |
| **Editor** | Publicar y editar cualquier entrada y página, moderar comentarios | Secretaría y responsable de comunicación |
| **Autor** | Publicar y editar **sus** entradas, subir medios | Vocales que escriben crónicas |
| **Colaborador** | Escribir sus entradas, pero **no publicarlas** (las revisa un editor) | Socios que envían una crónica puntual |
| **Suscriptor** | Solo leer y editar su perfil | Socios con área privada (si la hubiera) |

> [!IMPORTANT]
> **Mínimo privilegio** también aquí: la mayoría de la junta no necesita ser administradora. Un administrador puede instalar un plugin, y un plugin puede hacer *cualquier cosa* en el servidor. Cada cuenta de administrador es una puerta de entrada más.

Cuando ningún rol encaja se crea un **perfil a medida** copiando uno existente y quitando o añadiendo capacidades:

```bash
wp role create cronista "Cronista" --clone=author
wp cap remove cronista delete_published_posts
wp cap list cronista
```

En Joomla el modelo es más fino: **grupos** de usuarios con permisos heredados y **niveles de acceso** que deciden quién ve cada contenido.

### 1.1 Control de accesos

| Medida | Cómo |
|---|---|
| Una cuenta por persona, nunca compartida | Si alguien deja la junta, se desactiva **su** cuenta |
| Contraseñas fuertes y **2FA** para editores y administradores | Plugin *Two-Factor* (UD04) |
| Contraseñas de aplicación para integraciones | *Perfil → Contraseñas de aplicación*: se revocan sin tocar la contraseña principal |
| Bajas | Al eliminar un usuario, **atribuir su contenido** a otro para no perderlo |
| Revisión periódica | `wp user list --role=administrator` cada trimestre |

---

## 2. Módulos y plugins (CE RA3.a, RA3.c)

Un **plugin** (módulo o extensión en otros CMS) añade funcionalidad sin tocar el núcleo. La clave es partir de un **requisito** y elegir con criterio:

| Requisito de la comisión | Tipo de plugin | Ejemplos |
|---|---|---|
| Formulario de contacto con protección contra spam | Formularios | Contact Form 7, WPForms Lite |
| Web en castellano y valenciano | Multilingüe | Polylang |
| Avisar de las cookies y la privacidad (RGPD) | Consentimiento | Complianz, CookieYes |
| Saber qué se visita sin enviar datos a terceros | Estadísticas | Koko Analytics, Independent Analytics |
| Copias automáticas | Copias | UpdraftPlus (o un script en el servidor, sección 4) |
| Saber quién ha cambiado qué | Registro de actividad | Simple History, WP Activity Log |

**Criterios para elegir un plugin:**

1. **Necesidad real**: ¿lo hace ya el núcleo o un bloque? Cada plugin es código que mantener.
2. **Mantenimiento**: última actualización reciente, compatible con tu versión de WordPress y PHP.
3. **Comunidad**: instalaciones activas, valoraciones, foro de soporte con respuestas.
4. **Seguridad**: historial de vulnerabilidades (consultable en bases de datos públicas como WPScan o Patchstack) y rapidez en corregirlas.
5. **Origen**: el directorio oficial o el autor. **Nunca** versiones «nulled» (premium pirateadas): suelen llevar puertas traseras.
6. **Rendimiento y datos**: qué carga añade y adónde envía información.

```bash
wp plugin search contact --fields=name,slug,active_installs,last_updated --per-page=5
wp plugin install contact-form-7 --activate
wp plugin list
```

> [!WARNING]
> Un plugin **desactivado** sigue en el servidor y sus ficheros se pueden pedir por URL. Si no se usa, se **borra**.

> [!TIP]
> **¿Falla algo y no sabes qué plugin es?** Desactiva la mitad. Si se arregla, está en esa mitad. Repite y en pocos pasos lo tienes. Hazlo en la instancia de pruebas.

---

## 3. Temas y plantillas (CE RA3.f)

El **tema** decide la presentación. Los temas actuales de WordPress son **temas de bloques**: todo el diseño se edita en *Apariencia → Editor* con los mismos bloques que el contenido.

| Concepto | Qué es | Ejemplo |
|---|---|---|
| **Plantilla** (*template*) | Diseño de un tipo de página | `single` (entrada), `page`, `archive`, `404`, `front-page` |
| **Parte de plantilla** | Trozo reutilizable | Cabecera, pie |
| **Patrón** | Grupo de bloques prediseñado que se inserta y se modifica | «Llamada a la acción: hazte socio» |
| **Estilos globales** | Colores, tipografías, espaciados del sitio | Paleta con los colores de la foguera |
| **`theme.json`** | Fichero del tema donde se definen esos estilos | Lo modificarás en la UD06 |

Los cambios hechos en el editor se guardan **en la base de datos**, no en los ficheros del tema. Se pueden exportar (*Editor → Herramientas → Exportar*) para llevarlos a otro sitio, y se pierden si se cambia de tema. Las modificaciones de código del tema se hacen en un **tema hijo** (UD06), nunca editando el tema original, porque se pierden al actualizar.

---

## 4. Copias de seguridad (CE RA3.d)

Una copia de un CMS tiene **dos partes** que deben ser coherentes entre sí:

| Parte | Contiene | Cómo se copia |
|---|---|---|
| **Base de datos** | Entradas, páginas, usuarios, ajustes, configuración de plugins | `wp db export` / `mariadb-dump` |
| **Ficheros** | `wp-content/` (uploads, plugins, temas) y `wp-config.php` | `tar` del volumen o de la carpeta |

El núcleo de WordPress no hace falta copiarlo: se descarga de nuevo.

| Método | Ventajas | Inconvenientes |
|---|---|---|
| Plugin (UpdraftPlus) | Lo maneja la junta desde el panel; sube a la nube | Si el sitio está roto, el plugin también; la copia la hace el propio sitio comprometido |
| **Script en el servidor** (WP-CLI + `tar` + `cron`) | Independiente del CMS, automatizable, auditable | Requiere acceso al servidor |
| Instantánea de la máquina o del volumen | Copia todo de golpe | Grande; restaurar una sola entrada es difícil |

La regla **3-2-1** (vista en Seguridad y Alta Disponibilidad): **3** copias, en **2** soportes distintos, **1** fuera del servidor. Y, sobre todo:

> [!CAUTION]
> Una copia que nunca se ha **restaurado** no es una copia, es una esperanza. Programa una prueba de restauración periódica en una instancia aparte.

---

## 5. Importar y exportar contenidos (CE RA3.e)

| Formato | Qué lleva | Herramienta |
|---|---|---|
| **WXR** (XML de WordPress) | Entradas, páginas, comentarios, categorías, autores, referencias a medios | *Herramientas → Exportar / Importar*; `wp export`, `wp import` |
| **SQL** | La base de datos completa | `wp db export` / `wp db import` |
| **CSV** | Datos tabulares (productos, usuarios, eventos) | Plugins de importación CSV; `wp user import-csv` |
| **JSON** | Contenido por la API REST; patrones y plantillas del editor | `/wp-json/wp/v2/...`; exportación del editor del sitio |
| **RSS/Atom** | Las últimas entradas | Importador RSS |

Casos típicos: migrar de otro CMS (Joomla, Blogger) a WordPress, cargar de golpe una lista de usuarios, pasar contenido de pruebas a producción, o **llevarse los datos** si se cambia de plataforma.

---

## 6. Sindicación de contenidos (CE RA3.g)

**Sindicar** es publicar el contenido en un formato que otros programas pueden leer y mostrar automáticamente. WordPress genera **fuentes RSS** sin configurar nada:

| URL | Contenido |
|---|---|
| `/feed/` | Últimas entradas |
| `/category/noticies/feed/` | Entradas de una categoría |
| `/comments/feed/` | Últimos comentarios |
| `/wp-json/wp/v2/posts` | Las entradas en JSON (API REST) |

{{< ilustra id="ud05-rss" alt="La web publica una noticia nueva en su fuente RSS. Un lector de noticias, otra web y una aplicación la recogen solos, sin que nadie la copie." pie="Se publica una vez y aparece en todos los sitios suscritos." >}}

Y en el otro sentido, puede **mostrar fuentes ajenas** con el bloque *RSS*: por ejemplo, las noticias de la Federació de Fogueres o del Ayuntamiento en una columna lateral.

```xml
<item>
  <title>Presentació de la Bellea 2027</title>
  <link>https://foguera.test/presentacio-de-la-bellea-2027/</link>
  <pubDate>Sat, 13 Mar 2027 20:30:00 +0000</pubDate>
  <category>Notícies</category>
  <description>La comissió presenta la seua Bellea...</description>
</item>
```

Los lectores de RSS, los agregadores de noticias, las herramientas de automatización (como **n8n**) y muchos servicios de boletines por correo se alimentan de estas fuentes.

---

## 7. Actualizaciones (CE RA3.h)

| Qué | Frecuencia | Riesgo |
|---|---|---|
| Versiones menores del núcleo (6.x.**y**) | Automáticas por defecto | Bajo: son correcciones |
| Versiones mayores del núcleo (6.**x**) | Varias al año | Medio: pueden romper plugins o temas |
| Plugins y temas | Constantes | Variable; es donde están la mayoría de vulnerabilidades |
| Traducciones | Constantes | Muy bajo |
| PHP y MariaDB | Con el sistema o la imagen | Medio: comprueba la compatibilidad |

**Procedimiento seguro:**

```mermaid
flowchart LR
    A[Copia de<br/>seguridad] --> B[Actualizar<br/>en pruebas]
    B --> C{¿Funciona?}
    C -- sí --> D[Actualizar<br/>en producción]
    C -- no --> E[Investigar,<br/>esperar o sustituir]
    D --> F[Comprobar y<br/>registrar]
```

```bash
wp core check-update
wp plugin list --update=available
wp core update && wp core update-db
wp plugin update --all
wp theme update --all
wp language core update
```

> [!NOTE]
> Con la imagen oficial de Docker, WordPress se copia al volumen **la primera vez**; después, el núcleo se actualiza desde el propio WordPress (o WP-CLI) dentro del volumen. Cambiar la etiqueta de la imagen actualiza PHP y Apache del contenedor, no el WordPress ya instalado.

---

## 8. Informes de acceso (CE RA3.i)

| Pregunta | Fuente | Herramienta |
|---|---|---|
| ¿Cuántas visitas, de dónde, a qué páginas, con qué errores? | **Registros de Apache** (`foguera-access.log`) | **GoAccess**, AWStats |
| ¿Qué contenidos interesan más? | Estadísticas dentro de WordPress | Koko Analytics (sin cookies, datos en tu servidor) |
| ¿Quién ha iniciado sesión, quién ha cambiado o borrado algo? | **Registro de actividad** del CMS | Simple History, WP Activity Log |
| ¿Hay ataques? | Registros de acceso y de error | `grep wp-login.php`, `fail2ban` |

Una línea del registro en formato *combined*:

```text
192.168.56.1 - - [13/Mar/2027:20:31:02 +0100] "GET /presentacio-de-la-bellea-2027/ HTTP/1.1" 200 18234 "https://foguera.test/" "Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0"
```

| Campo | Valor |
|---|---|
| IP del cliente | `192.168.56.1` |
| Fecha y hora | `13/Mar/2027:20:31:02 +0100` |
| Petición | `GET /presentacio-de-la-bellea-2027/` |
| Código y bytes | `200` · `18234` |
| Procedencia (*referer*) | `https://foguera.test/` |
| Navegador (*user agent*) | Firefox en Linux |

> [!IMPORTANT]
> Las IP son **datos personales** según el RGPD. Los registros se guardan el tiempo necesario (rotación con `logrotate`), con acceso restringido, y las herramientas de analítica que usan cookies o envían datos a terceros requieren **consentimiento**. Por eso se prefieren las que se alojan en el propio servidor y no usan cookies.

---

## 9. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| Pantalla blanca tras activar un plugin | Error fatal del plugin | `wp plugin deactivate nombre` (o renombrar su carpeta); revisar el registro de PHP |
| «Lo siento, no tienes permisos» a un editor | Su rol no tiene esa capacidad | `wp user get usuario --field=roles`; revisar el rol |
| La copia de la base de datos no se restaura | Copia incompleta, versión distinta, prefijo distinto | Probar la restauración en otra instancia |
| La importación WXR no trae las imágenes | El WXR solo lleva referencias | Marcar «Descargar e importar adjuntos» con el sitio de origen accesible, o copiar `uploads` |
| Tras actualizar, el sitio va mal | Incompatibilidad de un plugin o tema | Restaurar la copia o desactivar el componente; reportarlo |
| GoAccess muestra solo `127.0.0.1` | Estás leyendo los registros del contenedor, detrás del proxy | Usar los de Apache, que ven la IP real |

## 10. Resumen

- Roles con mínimo privilegio, perfiles a medida si hace falta, 2FA y cuentas personales.
- Plugins solo para requisitos reales, de fuentes fiables, mantenidos; los que no se usan, se borran.
- El diseño se gestiona con plantillas, partes y estilos globales; el código del tema no se toca.
- Copias de base de datos **y** ficheros, automatizadas, fuera del servidor y **restauradas** de prueba.
- WXR, SQL, CSV, JSON y RSS para mover y compartir contenido.
- Actualizar con copia previa y en pruebas; informes de acceso con los registros, cuidando la privacidad.

## 11. Autoevaluación

{{< quiz >}}
- q: "Una persona de la junta tiene que publicar crónicas suyas, pero no tocar las de los demás ni los ajustes. ¿Qué rol le das?"
  options: ["Administrador", "Editor", "Autor", "Suscriptor"]
  answer: 2
  explain: "El autor publica y edita sus propias entradas. El editor puede modificar las de todos; el administrador, todo el sitio."
- q: "¿Qué hay que copiar para poder restaurar un WordPress completo?"
  options: ["Solo la base de datos", "Solo `wp-content`", "La base de datos y `wp-content` (y `wp-config.php`)", "Solo el núcleo de WordPress"]
  answer: 2
  explain: "El contenido y los ajustes están en la base de datos; los medios, plugins y temas, en `wp-content`. El núcleo se puede volver a descargar."
- q: "Exportas el sitio en WXR e importas en otro WordPress. Los textos llegan, pero no las imágenes. ¿Por qué?"
  options: ["El WXR no admite imágenes", "El WXR solo incluye referencias a los medios; hay que descargarlos del origen o copiar `uploads`", "El prefijo de las tablas es distinto", "Faltan las traducciones"]
  answer: 1
  explain: "El importador puede descargar los adjuntos si el sitio original es accesible; si no, se copian los ficheros aparte."
- q: "¿Qué dirección da las últimas entradas de la categoría «Notícies» en RSS?"
  options: ["`/noticies.rss`", "`/category/noticies/feed/`", "`/wp-admin/rss.php`", "`/wp-json/rss`"]
  answer: 1
  explain: "WordPress genera una fuente por categoría añadiendo `/feed/` a la URL de la categoría."
- q: "Un plugin que ya no se usa está desactivado. ¿Qué haces?"
  options: ["Nada, desactivado no supone riesgo", "Borrarlo: sus ficheros siguen accesibles y pueden tener vulnerabilidades", "Actualizarlo y dejarlo desactivado", "Cambiarle el nombre a la carpeta"]
  answer: 1
  explain: "Los ficheros de un plugin desactivado siguen en el servidor y algunos se pueden ejecutar directamente por URL."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud05-administracion-cms/ud05-juego/): quiz, parejas y caza de errores.

## Referencias

- [WordPress: Roles y capacidades](https://wordpress.org/documentation/article/roles-and-capabilities/)
- [WordPress: Copias de seguridad](https://developer.wordpress.org/advanced-administration/security/backup/) · [Actualizar WordPress](https://wordpress.org/documentation/article/updating-wordpress/)
- [WP-CLI: wp db, wp export, wp role](https://developer.wordpress.org/cli/commands/)
- [GoAccess](https://goaccess.io/) · [Apache: Log Files](https://httpd.apache.org/docs/2.4/logs.html)
- [Agencia Española de Protección de Datos: Guía sobre el uso de las cookies](https://www.aepd.es/guias/guia-cookies.pdf)
