---
title: "UD05 · Prácticas"
weight: 3
bookToc: true
---

# UD05 · Prácticas

{{< ra "RA3:a,b,c,d,e,f,g,h,i" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [5.1 Los roles de la junta](#práctica-51--los-roles-de-la-junta) | Guiada | ●○○ | 2 | RA3: b |
| [5.2 Plugins para los requisitos de la comisión](#práctica-52--plugins-para-los-requisitos-de-la-comisión) | Guiada | ●●○ | 2 | RA3: a, c |
| [5.3 Plantillas con el editor del sitio](#práctica-53--plantillas-con-el-editor-del-sitio) | Guiada | ●○○ | 1,5 | RA3: f |
| [5.4 Copias de seguridad y restauración](#práctica-54--copias-de-seguridad-y-restauración) | Guiada | ●●○ | 2 | RA3: d |
| [5.5 Importar, exportar y sindicar](#práctica-55--importar-exportar-y-sindicar) | Guiada | ●●○ | 1,5 | RA3: e, g |
| [5.6 Actualizaciones e informes de acceso](#práctica-56--actualizaciones-e-informes-de-acceso) | Autónoma | ●●○ | 1 | RA3: h, i |
| [5.7 Plan de administración de la web](#práctica-57--plan-de-administración-de-la-web) | Proyecto | ●●○ | 1 | RA3: a – i |
| **Total** | | | **11 h** | |

Todas se hacen sobre la web de la práctica 4.7 (`~/foguera-web`, `https://foguera.test`), con el alias `wp='docker compose run --rm wpcli wp'` definido dentro de esa carpeta.

> [!TIP]
> Antes de empezar la unidad, haz una instantánea de `iaw-lab`. Vas a romper y restaurar cosas a propósito.

---

## Práctica 5.1 · Los roles de la junta

{{< practica num="5.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA3: b" entorno="iaw-lab · WordPress · WP-CLI" entrega="no" >}}

#### Objetivo

Dar de alta a la junta con el rol adecuado a cada cargo, crear un perfil a medida y comprobar qué ve cada uno.

#### Desarrollo

{{% steps %}}

1. **Analiza los cargos** y decide el rol de cada uno:

    | Persona | Cargo | Necesita | Rol |
    |---|---|---|---|
    | `presidencia` | Presidencia | Revisar y publicar todo | Editor |
    | `comunicacio` | Comunicación | Publicar noticias y galerías de todos | Editor |
    | `vocal1` | Vocal de actos | Escribir y publicar sus crónicas | Autor |
    | `cronista` | Socio cronista | Escribir crónicas que revise comunicación | ? |

2. **Crea los usuarios** (la contraseña se la mandará WordPress por correo; en el laboratorio, usa `--prompt=user_pass`):

    ```bash
    wp user create presidencia presidencia@foguera.test --role=editor --display_name="Presidència" --prompt=user_pass
    wp user create comunicacio comunicacio@foguera.test --role=editor --prompt=user_pass
    wp user create vocal1 vocal1@foguera.test --role=author --prompt=user_pass
    wp user list --fields=user_login,roles
    ```

3. **Perfil a medida** para el cronista: como el colaborador (no publica), pero que pueda **subir fotos**:

    ```bash
    wp role create cronista "Cronista" --clone=contributor
    wp cap add cronista upload_files
    wp cap list cronista
    wp user create cronista cronista@foguera.test --role=cronista --prompt=user_pass
    ```

4. **Prueba cada rol** en una ventana privada: qué menús ve, si puede publicar, si puede editar la entrada de otro, si puede entrar en *Plugins*. Apúntalo en una tabla.

5. **Baja de un miembro**: `vocal1` deja la junta. Elimínalo atribuyendo su contenido a `comunicacio`:

    ```bash
    wp user delete vocal1 --reassign=$(wp user get comunicacio --field=ID)
    ```

{{% /steps %}}

#### Comprobación

- [ ] Solo hay **un** administrador (`wp user list --role=administrator`).
- [ ] El cronista puede subir una foto y enviar una crónica a revisión, pero no publicarla.
- [ ] Las entradas de `vocal1` siguen publicadas, ahora a nombre de `comunicacio`.

---

## Práctica 5.2 · Plugins para los requisitos de la comisión

{{< practica num="5.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA3: a, c" entorno="iaw-lab · WordPress · WP-CLI" entrega="no" >}}

#### Objetivo

Cubrir cuatro requisitos de la comisión con plugins elegidos con criterio y configurados correctamente.

#### Desarrollo

{{% steps %}}

1. **Evalúa antes de instalar**. Para cada requisito, compara dos candidatos en el directorio oficial (última actualización, instalaciones activas, valoración, compatibilidad) y búscalos en una base de datos pública de vulnerabilidades:

    | Requisito | Candidatos |
    |---|---|
    | Formulario de contacto | Contact Form 7 · WPForms Lite |
    | Web bilingüe castellano/valenciano | Polylang · TranslatePress |
    | Estadísticas sin cookies | Koko Analytics · Independent Analytics |
    | Registro de actividad | Simple History · WP Activity Log |

2. **Instala los elegidos**, por ejemplo:

    ```bash
    wp plugin install contact-form-7 polylang koko-analytics simple-history --activate
    wp plugin list --status=active
    ```

3. **Configura** cada uno:
    - **Formulario**: crea el formulario «Contacte» con nombre, correo, asunto y mensaje, y una pregunta de comprobación (o el *quiz* de Contact Form 7) contra el spam. Insértalo en la página *Contacte*.
    - **Polylang**: idiomas castellano (por defecto) y valenciano; traduce las páginas *La comissió* y *Contacte*; añade el selector de idioma al menú.
    - **Estadísticas**: excluye a los usuarios con sesión iniciada.
    - **Registro de actividad**: comprueba que aparecen los inicios de sesión y los cambios de la práctica 5.1.

4. **Comprueba el impacto**: vuelve a medir la portada con `ab -n 300 -c 10` y compara con la cifra de la práctica 4.4.

5. **Limpieza**: desinstala (no solo desactives) el plugin que hayas probado y descartado.

    ```bash
    wp plugin deactivate --uninstall translatepress-multilingual
    ```

{{% /steps %}}

#### Comprobación

- [ ] El formulario envía (en el laboratorio, mira que no da error; el correo real no sale de `iaw-lab`).
- [ ] La web se ve en los dos idiomas y el selector funciona.
- [ ] No queda ningún plugin desactivado en `wp plugin list`.

---

## Práctica 5.3 · Plantillas con el editor del sitio

{{< practica num="5.3" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA3: f" entorno="iaw-lab · WordPress · tema de bloques" entrega="no" >}}

#### Objetivo

Dar a la web la imagen de la foguera con estilos globales, plantillas, partes de plantilla y un patrón propio, sin tocar código.

#### Desarrollo

{{% steps %}}

1. Comprueba que usas un tema de bloques (el de serie, *Twenty Twenty-Five*) en *Apariencia → Temas*.
2. **Estilos globales** (*Apariencia → Editor → Estilos*): paleta con el rojo y el amarillo de la foguera, tipografía de títulos y ancho del contenido.
3. **Partes de plantilla**: cabecera con el logotipo y el menú; pie con la dirección del casal, enlace a la política de privacidad y el selector de idioma.
4. **Plantillas**: modifica la de entrada individual para mostrar la categoría y la fecha arriba y un bloque «Entradas relacionadas» (bloque *Consulta* filtrado por la misma categoría) abajo. Crea una plantilla personalizada «Página sin título» y asígnala a *Fes-te soci*.
5. **Patrón propio** «Fes-te soci»: un grupo con fondo de color, un título, un párrafo y un botón al formulario. Guárdalo como patrón sincronizado y úsalo en la portada y en dos noticias.
6. **Exporta** el resultado (*Editor → menú ⋮ → Herramientas → Exportar*) y guarda el ZIP: lo usarás como base del tema hijo en la UD06.

{{% /steps %}}

#### Comprobación

- [ ] Al cambiar el texto del patrón sincronizado, cambia en todas las páginas donde está.
- [ ] Sabes explicar dónde se guardan estos cambios (pista: `wp post list --post_type=wp_template,wp_template_part,wp_block`).

---

## Práctica 5.4 · Copias de seguridad y restauración

{{< practica num="5.4" tipo="Guiada" duracion="2 h" nivel="2" ra="RA3: d" entorno="iaw-lab · WP-CLI · Docker Compose · cron" entrega="no" >}}

#### Objetivo

Automatizar una copia diaria de la base de datos y de `wp-content`, con retención, y **demostrar** que se puede restaurar en una instancia nueva.

#### Desarrollo

{{% steps %}}

1. **Script de copia** `~/bin/copia-foguera.sh`:

    ```bash
    #!/usr/bin/env bash
    # Copia de seguridad de la web de FogueraAlacant (base de datos + wp-content)
    set -euo pipefail
    PROYECTO=~/foguera-web
    DESTINO=~/copies/foguera
    RETENCION_DIAS=14
    FECHA=$(date +%F_%H%M)

    mkdir -p "$DESTINO/$FECHA"
    cd "$PROYECTO"
    docker compose run --rm -T wpcli wp db export - > "$DESTINO/$FECHA/bd.sql"
    docker compose run --rm -T wpcli tar czf - -C /var/www/html wp-content > "$DESTINO/$FECHA/wp-content.tgz"
    sha256sum "$DESTINO/$FECHA"/* > "$DESTINO/$FECHA/SHA256SUMS"
    find "$DESTINO" -mindepth 1 -maxdepth 1 -type d -mtime +"$RETENCION_DIAS" -exec rm -rf {} +
    echo "$(date -Is) copia correcta en $DESTINO/$FECHA" >> "$DESTINO/copies.log"
    ```

    ```bash
    chmod 700 ~/bin/copia-foguera.sh
    ~/bin/copia-foguera.sh && ls -lh ~/copies/foguera/*/
    ```

2. **Programa** la copia cada noche a las 3:15 con `crontab -e`:

    ```text
    15 3 * * * $HOME/bin/copia-foguera.sh 2>> $HOME/copies/foguera/errors.log
    ```

3. **Desastre simulado**: borra una página y una imagen desde el panel.

4. **Restaura en una instancia nueva**, sin tocar la de producción. En `~/foguera-restaura` copia el `compose.yaml` y el `.env`, cambia el `name:` a `foguera-restaura` y el puerto a `127.0.0.1:8085:80`:

    ```bash
    cd ~/foguera-restaura
    docker compose up -d && sleep 20
    ULTIMA=$(ls -d ~/copies/foguera/*/ | tail -1)
    (cd "$ULTIMA" && sha256sum -c SHA256SUMS)
    docker compose run --rm -T wpcli wp db import - < "$ULTIMA/bd.sql"
    docker compose run --rm -T wpcli tar xzf - -C /var/www/html < "$ULTIMA/wp-content.tgz"
    docker compose run --rm wpcli wp option update home 'http://localhost:8085'
    docker compose run --rm wpcli wp option update siteurl 'http://localhost:8085'
    ```

    Con un túnel SSH (`ssh -L 8085:127.0.0.1:8085 iaw-lab`), comprueba en `http://localhost:8085` que la página y la imagen borradas están.

5. **Recupera** la página en producción exportándola en WXR desde la copia restaurada e importándola en producción (te servirá de introducción a la práctica 5.5), o restaurando la copia completa si el daño fuera mayor.

{{% /steps %}}

#### Comprobación

- [ ] El `cron` ha generado al menos una copia sin intervención (mira `copies.log`).
- [ ] La instancia restaurada tiene el contenido de antes del desastre.
- [ ] Sabes cuánto tarda una restauración completa (es tu RTO) y cuánto contenido como máximo perderías (tu RPO).

#### Limpieza

```bash
cd ~/foguera-restaura && docker compose down -v
```

#### Ampliación

Envía cada copia fuera de `iaw-lab` (regla 3-2-1) con `rsync` a otra máquina o con `rclone` a un almacenamiento de objetos, cifrada.

---

## Práctica 5.5 · Importar, exportar y sindicar

{{< practica num="5.5" tipo="Guiada" duracion="1,5 h" nivel="2" ra="RA3: e, g" entorno="iaw-lab · WordPress · WP-CLI · curl" entrega="no" >}}

#### Objetivo

Mover contenido entre sitios en distintos formatos y publicar y consumir fuentes RSS.

#### Desarrollo

{{% steps %}}

1. **Exporta en WXR** solo las noticias:

    ```bash
    wp plugin install wordpress-importer --activate
    docker compose run --rm -T wpcli wp export --post_type=post --category=noticies --stdout > noticies.xml
    grep -c '<item>' noticies.xml
    ```

    El contenedor de `wpcli` se borra al terminar (`--rm`), por eso el fichero se saca por la salida estándar (`--stdout`) y se redirige a un fichero de `iaw-lab`. Ábrelo y localiza un `<item>`, su `<wp:post_type>` y las referencias a imágenes.

2. **Importa usuarios desde CSV**. Crea `socis-web.csv`:

    ```text
    user_login,user_email,display_name,role
    maria.pastor,maria.pastor@example.com,Maria Pastor,subscriber
    hugo.navarro,hugo.navarro@example.com,Hugo Navarro,subscriber
    ```

    ```bash
    docker compose run --rm -T wpcli wp user import-csv - < socis-web.csv
    ```

3. **Sindicación de salida**: consulta las fuentes de tu web.

    ```bash
    curl -sk https://foguera.test/feed/ | head -30
    curl -sk https://foguera.test/category/noticies/feed/ | grep -c '<item>'
    curl -sk 'https://foguera.test/wp-json/wp/v2/posts?per_page=3&_fields=title,link,date'
    ```

    Abre la fuente en un lector de RSS (Thunderbird, por ejemplo) y suscríbete.

4. **Sindicación de entrada**: añade en la barra lateral o en el pie de la portada un bloque **RSS** con las últimas noticias de una fuente externa (por ejemplo, la de la web del Ayuntamiento o de la Federació de Fogueres, o la fuente de la web de un compañero o compañera del aula).

5. **Exporta el contenido de la API** a JSON para otra aplicación:

    ```bash
    curl -sk 'https://foguera.test/wp-json/wp/v2/pages?_fields=id,slug,title' > pagines.json
    ```

{{% /steps %}}

#### Comprobación

- [ ] El WXR contiene solo las noticias (cuenta los `<item>`).
- [ ] Los dos socios aparecen como suscriptores.
- [ ] La portada muestra las noticias de una fuente externa.

---

## Práctica 5.6 · Actualizaciones e informes de acceso

{{< practica num="5.6" tipo="Autónoma" duracion="1 h" nivel="2" ra="RA3: h, i" entorno="iaw-lab · WP-CLI · GoAccess · Apache" entrega="ud05/p5_6.md" >}}

#### Encargo

1. **Actualizaciones**: siguiendo el procedimiento de la sección 7 de la teoría (copia → pruebas → producción → comprobación), actualiza el núcleo, los plugins, los temas y las traducciones. Si no hay nada pendiente, instala una versión anterior de un plugin (`wp plugin install contact-form-7 --version=X.Y --force`) para practicar. Documenta cada paso y el resultado.
2. **Informe de accesos**: instala GoAccess en `iaw-lab` y genera un informe HTML del registro de Apache de la web:

    ```bash
    sudo apt install -y goaccess
    sudo goaccess /var/log/apache2/foguera-access.log --log-format=COMBINED -o ~/informe-foguera.html
    ```

    Publícalo **solo** en `https://socis.foguera.test/informes/` (red del laboratorio, rol `admin` o autenticación básica), nunca en la web pública.
3. Responde con los datos del informe: páginas más visitadas, códigos 404 más frecuentes, navegadores, y si hay peticiones sospechosas a `wp-login.php` o `xmlrpc.php`.
4. Compara lo que dice GoAccess con lo que dicen las estadísticas del plugin de la práctica 5.2 y explica las diferencias (bots, usuarios con sesión, caché).
5. Comprueba la configuración de `logrotate` de Apache: cuánto tiempo se guardan los registros y si es coherente con el RGPD.

---

## Práctica 5.7 · Plan de administración de la web

{{< practica num="5.7" tipo="Proyecto" duracion="1 h" nivel="2" ra="RA3: a, b, c, d, e, f, g, h, i" entorno="iaw-lab · WordPress" entrega="ud05/README.md" >}}

#### Objetivo

Dejar por escrito **cómo se administra** la web para que la próxima junta (o la próxima persona técnica) pueda hacerlo sin ti.

#### Contenido del documento

| Apartado | Qué incluye |
|---|---|
| Usuarios y roles | Tabla cargo → usuario → rol; perfil `cronista`; procedimiento de alta y baja; 2FA obligatorio |
| Plugins | Tabla requisito → plugin → versión → justificación; criterios para añadir uno nuevo |
| Diseño | Qué se ha cambiado en el editor del sitio y cómo exportarlo |
| Copias | Qué se copia, cuándo, dónde, retención, cómo se restaura (con el tiempo medido) |
| Importación, exportación y sindicación | Fuentes RSS de la web, formatos de exportación, fuente externa integrada |
| Actualizaciones | Procedimiento y calendario (semanal / mensual) |
| Informes | Dónde se consultan las visitas y la actividad, y quién puede verlos |
| Registro de cambios | Fecha, persona, cambio, motivo |

> [!TIP]
> Escríbelo pensando en alguien de la junta que **no es informático**. Si una tarea solo la puede hacer quien sabe Docker, indícalo claramente.
