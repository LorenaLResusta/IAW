---
title: "UD07 · Prácticas"
weight: 2
bookToc: true
---

# UD07 · Prácticas

{{< ra "RA4:a,b,c,d,e,f,g,h" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [7.1 Nextcloud tras el proxy](#práctica-71--nextcloud-tras-el-proxy) | Guiada | ●●○ | 2 | RA4: c, d |
| [7.2 Cuentas, grupos y carpetas de equipo](#práctica-72--cuentas-grupos-y-carpetas-de-equipo) | Guiada | ●○○ | 1,5 | RA4: e |
| [7.3 Collabora y edición conjunta](#práctica-73--collabora-y-edición-conjunta) | Guiada | ●●● | 1,5 | RA4: c, d, g |
| [7.4 Seguridad del acceso y de las comparticiones](#práctica-74--seguridad-del-acceso-y-de-las-comparticiones) | Guiada | ●●○ | 1 | RA4: f |
| [7.5 Integración con otros clientes](#práctica-75--integración-con-otros-clientes) | Autónoma | ●●○ | 1 | RA4: b, d, g |
| [7.6 Práctica final: la intranet de FogueraAlacant](#práctica-76--práctica-final-la-intranet-de-fogueraalacant) | Proyecto | ●●● | 1 | RA4: a – h |
| **Total** | | | **8 h** | |

---

## Práctica 7.1 · Nextcloud tras el proxy

{{< practica num="7.1" tipo="Guiada" duracion="2 h" nivel="2" ra="RA4: c, d" entorno="iaw-lab · Docker Compose · Nextcloud · Apache" entrega="no" >}}

#### Objetivo

Instalar Nextcloud con MariaDB, Redis y cron en contenedores y publicarlo en `https://nuvol.foguera.test` tras Apache, sin avisos en la vista general.

#### Desarrollo

{{% steps %}}

1. **Prepara el proyecto** con los ficheros de la [página del proyecto](/guia/proyecto-foguera/):

    ```bash
    mkdir -p ~/foguera-nuvol && cd ~/foguera-nuvol
    cp ~/descargas/compose-nextcloud.yaml compose.yaml
    cp ~/descargas/env.ejemplo .env && nano .env && chmod 600 .env
    docker compose up -d db redis app cron
    docker compose logs -f app        # espera a «Nextcloud was successfully installed»
    ```

2. **Host virtual** `/etc/apache2/sites-available/nuvol.conf`:

    ```apache
    <VirtualHost *:80>
        ServerName nuvol.foguera.test
        Redirect permanent / https://nuvol.foguera.test/
    </VirtualHost>

    <VirtualHost *:443>
        ServerName nuvol.foguera.test
        SSLEngine on
        SSLCertificateFile    /etc/ssl/foguera/foguera.pem
        SSLCertificateKeyFile /etc/ssl/foguera/foguera-key.pem
        Header always set Strict-Transport-Security "max-age=15552000"

        LimitRequestBody 0
        ProxyPreserveHost On
        RequestHeader set X-Forwarded-Proto "https"
        ProxyPass        / http://127.0.0.1:8081/
        ProxyPassReverse / http://127.0.0.1:8081/

        ErrorLog ${APACHE_LOG_DIR}/nuvol-error.log
        CustomLog ${APACHE_LOG_DIR}/nuvol-access.log combined
    </VirtualHost>
    ```

    ```bash
    sudo a2ensite nuvol && sudo apachectl configtest && sudo systemctl reload apache2
    ```

3. **Comprueba con `occ`**:

    ```bash
    alias occ='docker compose exec -u www-data app php occ'
    occ status
    occ config:system:get trusted_domains
    occ config:system:get overwriteprotocol
    occ background:cron
    ```

4. **Ajustes recomendados** que suele pedir la vista general:

    ```bash
    occ config:system:set default_phone_region --value=ES
    occ config:system:set maintenance_window_start --type=integer --value=1
    occ maintenance:repair --include-expensive
    occ db:add-missing-indices
    ```

5. Entra en `https://nuvol.foguera.test` con el administrador del `.env` y revisa **Ajustes de administración → Vista general**. Anota cada aviso y cómo lo resuelves.

{{% /steps %}}

#### Comprobación

- [ ] Nextcloud carga con el candado y sin bucles de redirección.
- [ ] La vista general dice «Todas las comprobaciones pasadas» o solo quedan avisos que sabes justificar.
- [ ] *Ajustes de administración → Ajustes básicos → Trabajos en segundo plano* muestra **Cron** con una ejecución reciente.

#### Problemas habituales

- **«Acceso a través de un dominio no confiable»**: revisa `NEXTCLOUD_TRUSTED_DOMAINS` en el `compose.yaml` y la salida de `occ config:system:get trusted_domains`.
- La instalación automática solo ocurre la primera vez con el volumen vacío: si cambias variables después, aplícalas con `occ`.

---

## Práctica 7.2 · Cuentas, grupos y carpetas de equipo

{{< practica num="7.2" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA4: e" entorno="iaw-lab · Nextcloud · occ" entrega="no" >}}

#### Objetivo

Organizar las cuentas de la comisión con grupos, cuotas, administración delegada y carpetas que pertenecen al grupo y no a las personas.

#### Desarrollo

{{% steps %}}

1. **Grupos**:

    ```bash
    for g in junta tresoreria secretaria comissio-actes; do occ group:add "$g"; done
    occ group:list
    ```

2. **Cuentas** (pide la contraseña con `--password-from-env` para no dejarla en el historial):

    ```bash
    read -s OC_PASS && export OC_PASS
    docker compose exec -u www-data -e OC_PASS app php occ user:add --password-from-env \
      --display-name="Presidència" --group=junta presidencia
    docker compose exec -u www-data -e OC_PASS app php occ user:add --password-from-env \
      --display-name="Tresoreria" --group=junta --group=tresoreria tresorer
    docker compose exec -u www-data -e OC_PASS app php occ user:add --password-from-env \
      --display-name="Secretaria" --group=junta --group=secretaria secretaria
    docker compose exec -u www-data -e OC_PASS app php occ user:add --password-from-env \
      --display-name="Vocal d'actes" --group=comissio-actes vocal1
    unset OC_PASS
    ```

3. **Cuotas**: 5 GB para la junta, 2 GB para el resto.

    ```bash
    for u in presidencia tresorer secretaria; do occ user:setting "$u" files quota "5 GB"; done
    occ user:setting vocal1 files quota "2 GB"
    ```

4. **Carpetas de equipo**: instala la aplicación y crea una carpeta por grupo.

    ```bash
    occ app:install groupfolders
    occ groupfolders:create "Junta"            # devuelve un id, por ejemplo 1
    occ groupfolders:group 1 junta write share delete
    occ groupfolders:quota 1 10G
    occ groupfolders:create "Tresoreria"
    occ groupfolders:group 2 tresoreria write share delete
    occ groupfolders:group 2 junta              # el resto de la junta solo lee
    occ groupfolders:list
    ```

    > Si `occ app:install groupfolders` no la encuentra, búscala en *Aplicaciones* por «Team folders» (nombre actual) y usa el identificador que muestre.

5. **Administración delegada**: haz a `secretaria` administradora del grupo `comissio-actes` (*Cuentas → editar grupo*) y comprueba que puede dar de alta a vocales en ese grupo y en ningún otro.

6. **Baja**: `vocal1` deja la comisión. Traspasa sus ficheros y desactívalo:

    ```bash
    occ files:transfer-ownership vocal1 secretaria
    occ user:disable vocal1
    ```

{{% /steps %}}

#### Comprobación

- [ ] `tresorer` puede escribir en «Tresoreria»; `presidencia` la ve pero no puede modificarla.
- [ ] Las carpetas de equipo no cuentan en la cuota personal.
- [ ] `vocal1` no puede iniciar sesión y sus ficheros están en la cuenta de `secretaria`.

---

## Práctica 7.3 · Collabora y edición conjunta

{{< practica num="7.3" tipo="Guiada" duracion="1,5 h" nivel="3" ra="RA4: c, d, g" entorno="iaw-lab · Collabora Online (CODE) · Nextcloud · Apache" entrega="no" >}}

#### Objetivo

Integrar el editor de documentos en Nextcloud y redactar un acta entre dos personas a la vez, con comentarios y versiones.

#### Desarrollo

{{% steps %}}

1. **Arranca Collabora** y comprueba que responde:

    ```bash
    docker compose up -d collabora
    docker compose logs collabora | tail -20
    curl -s http://127.0.0.1:9980/hosting/discovery | head -c 300
    ```

2. **Host virtual** `/etc/apache2/sites-available/office.conf`, con soporte de WebSocket:

    ```apache
    <VirtualHost *:443>
        ServerName office.foguera.test
        SSLEngine on
        SSLCertificateFile    /etc/ssl/foguera/foguera.pem
        SSLCertificateKeyFile /etc/ssl/foguera/foguera-key.pem

        AllowEncodedSlashes NoDecode
        ProxyPreserveHost On
        ProxyPass        / http://127.0.0.1:9980/ upgrade=websocket nocanon
        ProxyPassReverse / http://127.0.0.1:9980/
    </VirtualHost>
    ```

    ```bash
    sudo a2ensite office && sudo apachectl configtest && sudo systemctl reload apache2
    curl -s https://office.foguera.test/hosting/capabilities
    ```

3. **Conecta Nextcloud con Collabora**. Nextcloud habla con Collabora por la red interna de Docker y le dice al navegador que use `https://office.foguera.test`:

    ```bash
    occ app:install richdocuments
    occ config:app:set richdocuments wopi_url        --value=http://collabora:9980
    occ config:app:set richdocuments public_wopi_url --value=https://office.foguera.test
    occ config:app:set richdocuments wopi_callback_url --value=http://app
    occ richdocuments:activate-config
    ```

    > Los nombres de estas opciones pueden cambiar entre versiones de la aplicación *Nextcloud Office*: si alguno no existe, consulta su documentación y configura lo mismo desde *Ajustes de administración → Office*.

4. **Edición conjunta**: con `secretaria` crea en «Junta» un documento `Acta 2027-03-01.odt` con la plantilla del acta (orden del día, asistentes, acuerdos). Ábrelo a la vez con `presidencia` en otro navegador:
    - Escribid a la vez en apartados distintos: cada uno ve el cursor del otro.
    - Deja un **comentario** mencionando a `@tresorer` en el apartado del presupuesto.
    - Cierra y comprueba las **versiones** del fichero; restaura la anterior y vuelve a la última.

5. Crea también una hoja de cálculo «Pressupost 2027.ods» en «Tresoreria» y comprueba que `presidencia` puede abrirla pero no modificarla.

{{% /steps %}}

#### Comprobación

- [ ] Los documentos se abren dentro de Nextcloud, sin descargarlos.
- [ ] Dos personas editan a la vez y se ven.
- [ ] El comentario genera una notificación a `tresorer`.

#### Problemas habituales

- **«Failed to load Nextcloud Office»**: abre las herramientas del navegador. Si falla `office.foguera.test`, es el proxy o el certificado; si el editor carga pero no el documento, es la conexión WOPI interna (`wopi_callback_url`, `aliasgroup1`).

---

## Práctica 7.4 · Seguridad del acceso y de las comparticiones

{{< practica num="7.4" tipo="Guiada" duracion="1 h" nivel="2" ra="RA4: f" entorno="iaw-lab · Nextcloud · occ" entrega="no" >}}

#### Objetivo

Aplicar la política de seguridad de la comisión: doble factor obligatorio para la junta, contraseñas robustas, comparticiones públicas controladas y registro de auditoría.

#### Desarrollo

{{% steps %}}

1. **Doble factor obligatorio** para el grupo `junta` y el grupo `admin`:

    ```bash
    occ app:install twofactor_totp
    occ twofactorauth:enforce --on --group=junta --group=admin
    occ twofactorauth:state presidencia
    ```

    Inicia sesión con `presidencia`: te obliga a configurar TOTP antes de continuar. Guarda los códigos de recuperación.

2. **Política de contraseñas**: en *Ajustes de administración → Seguridad*, longitud mínima 12 y comprobación contra contraseñas filtradas.

3. **Comparticiones**: en *Ajustes de administración → Compartir*:
    - Enlaces públicos con **contraseña obligatoria**.
    - **Fecha de caducidad** por defecto de 15 días y obligatoria.
    - No permitir a los usuarios subir ficheros mediante enlaces públicos (salvo que se active a propósito).

    Comprueba que `secretaria` no puede crear un enlace a «Junta/Actes» sin contraseña.

4. **Auditoría**:

    ```bash
    occ app:enable admin_audit
    occ config:app:set admin_audit logfile --value=/var/www/html/data/audit.log
    docker compose exec app tail -f /var/www/html/data/audit.log
    ```

    Inicia sesión, comparte un fichero y bórralo, y localiza cada acción en el registro.

5. **Copia de seguridad** (en modo mantenimiento):

    ```bash
    occ maintenance:mode --on
    docker compose exec -T db sh -c 'mariadb-dump -u nextcloud -p"$MARIADB_PASSWORD" --single-transaction nextcloud' > nc-bd.sql
    docker compose exec -T app tar czf - -C /var/www/html config data > nc-fitxers.tgz
    occ maintenance:mode --off
    ls -lh nc-*
    ```

{{% /steps %}}

#### Comprobación

- [ ] Nadie de la junta entra sin segundo factor.
- [ ] Ningún enlace público se puede crear sin contraseña y sin caducidad.
- [ ] El registro de auditoría muestra quién compartió y borró qué.
- [ ] Tienes una copia de base de datos y ficheros hecha con el servicio en mantenimiento.

---

## Práctica 7.5 · Integración con otros clientes

{{< practica num="7.5" tipo="Autónoma" duracion="1 h" nivel="2" ra="RA4: b, d, g" entorno="iaw-lab · Nextcloud · Thunderbird · cliente de escritorio · móvil" entrega="ud07/p7_5.md + capturas" >}}

#### Encargo

Demuestra que la intranet se integra con aplicaciones distintas:

1. **Calendario compartido** «Junta» con los actos del año, compartido con el grupo `junta`, y suscrito por **CalDAV** desde Thunderbird o desde el móvil.
2. **Ficheros** de la carpeta «Junta» en el escritorio: con el **cliente de sincronización** de Nextcloud o montando la carpeta por **WebDAV** (en Linux, `davs://nuvol.foguera.test/remote.php/dav/files/USUARIO/` en el gestor de archivos).
3. **Tablero Deck** «Plantà 2027» con tres columnas (Pendent, En marxa, Fet), tarjetas asignadas a varios usuarios y fechas de vencimiento.
4. **Enlace desde la web**: en el menú de WordPress, un elemento «Intranet» que lleve a `https://nuvol.foguera.test`, y en Nextcloud, la fuente RSS de noticias de la web en la aplicación *News* o en el panel principal.
5. **Comparativa**: una tabla con una alternativa SaaS a cada una de estas funciones, su modelo de licencia y dónde se guardan los datos.

Si el clúster tiene un servidor LDAP del módulo de Administración de Sistemas Operativos, conecta Nextcloud a él (aplicación *LDAP user and group backend*) como ampliación.

---

## Práctica 7.6 · Práctica final: la intranet de FogueraAlacant

{{< practica num="7.6" tipo="Proyecto" duracion="1 h" nivel="3" ra="RA4: a, b, c, d, e, f, g, h" entorno="iaw-lab · Nextcloud · Collabora · Apache" entrega="ud07/ + defensa oral" >}}

#### Objetivo

Entregar la intranet de la comisión funcionando y documentada, y **defender** el proyecto completo del módulo.

#### Entrega

| Parte | Contenido |
|---|---|
| Justificación | Utilidad para la comisión y comparativa SaaS frente a autoalojado (funciones, licencia, coste, datos) |
| Instalación | `compose.yaml` (sin `.env`), hosts virtuales de Apache, resultado de la vista general |
| Cuentas | Grupos, cuentas, cuotas, carpetas de equipo, administración delegada, procedimiento de alta y baja |
| Seguridad | 2FA, contraseñas, comparticiones, auditoría, copias y actualizaciones |
| Integración | Calendario, WebDAV o cliente, Deck, enlace con la web |
| **Manual de uso** | Dos páginas para la junta, con capturas |
| **Manual de administración** | El de la sección 9 de la teoría |

#### Defensa oral (15 minutos)

En la defensa recorres **todo el proyecto FogueraAlacant**: el servidor (UD01), la aplicación de socios (UD02 – UD03), la web (UD04 – UD06) y la intranet (UD07). El tribunal te pedirá que hagas en directo alguna operación (dar de alta a un usuario en la aplicación y en la intranet, restaurar una copia, explicar un fragmento de código o de configuración, localizar un error en los registros).

> [!IMPORTANT]
> Antes de la defensa: instantánea de `iaw-lab`, todos los servicios arriba (`docker compose ps` en cada proyecto, `systemctl status apache2 php8.4-fpm mariadb`) y el repositorio `iaw-<alumno>` al día.
