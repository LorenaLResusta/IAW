---
title: "UD07 · Teoría"
weight: 1
bookToc: true
---

# UD07 · Ofimática web

## Resumen del tema

La ofimática web traslada al navegador lo que antes hacían los programas de escritorio —documentos, hojas de cálculo, presentaciones, calendario, correo— y le añade lo que el escritorio no tenía: **acceso desde cualquier sitio** y **trabajo simultáneo** de varias personas sobre el mismo documento. Una organización puede contratarla como servicio o **alojarla en su propio servidor**. Esta unidad trata de la segunda opción: cómo se instala, se integra en una intranet, se gestionan las cuentas, se protege y se documenta.

{{< ra "RA4:a,b,c,d,e,f,g,h" >}}

### Objetivos de aprendizaje

- Reconocer la utilidad de la ofimática web y clasificar las soluciones existentes.
- Instalar una suite autoalojada (Nextcloud + Collabora Online) e integrarla en una intranet.
- Gestionar cuentas, grupos, cuotas y espacios compartidos.
- Aplicar criterios de seguridad en el acceso y en la compartición de la información.
- Organizar el trabajo cooperativo y documentar el uso y la administración.

---

## 1. Utilidad de la ofimática web (CE RA4.a)

| Ventaja | Para la comisión |
|---|---|
| Sin instalar nada, desde cualquier dispositivo | La junta trabaja desde casa, el casal o el móvil |
| **Una sola versión** de cada documento | Se acabó «acta_v3_final_BUENA.docx» |
| Edición **simultánea** con comentarios y versiones | El presupuesto lo revisan tesorería y presidencia a la vez |
| Permisos por persona y grupo | Cada comisión ve lo suyo |
| Copias centralizadas | Si se pierde un móvil, no se pierden las fotos |

| Inconveniente o riesgo | Cómo se mitiga |
|---|---|
| Depende de la conexión y del servidor | Clientes de sincronización con copia local |
| Datos personales en un servidor | Alojamiento propio o proveedor con garantías (RGPD), cifrado, control de acceso |
| Dependencia del proveedor (*lock-in*) | Formatos abiertos (ODF) y posibilidad de exportar |
| Un único punto de ataque | 2FA, actualizaciones, auditoría |

---

## 2. Clasificación de las aplicaciones (CE RA4.b)

### 2.1 Por modelo de despliegue

| Modelo | Ejemplos | Datos | Licencia | Administración |
|---|---|---|---|---|
| **SaaS** (servicio de un proveedor) | Google Workspace, Microsoft 365, Zoho Workplace | En los servidores del proveedor | Propietaria, por suscripción | Mínima: el proveedor lo hace casi todo |
| **Autoalojada** (en tu servidor) | **Nextcloud** + Collabora Online u ONLYOFFICE, CryptPad, Etherpad | En tu servidor | Libre (AGPL) con soporte comercial opcional | Toda: instalación, copias, actualizaciones |
| **Autoalojada gestionada** | Nextcloud o Collabora en un proveedor europeo | En el proveedor elegido | Libre + contrato de servicio | Compartida |

> [!IMPORTANT]
> Con el RGPD, alojar datos personales (y los de una foguera incluyen menores) en un proveedor implica un **contrato de encargo de tratamiento** y, si el proveedor transfiere datos fuera del Espacio Económico Europeo, garantías adicionales. Muchas administraciones y centros educativos optan por soluciones autoalojadas precisamente por esta **soberanía de los datos**.

### 2.2 Por funcionalidad

| Función | En Nextcloud | Equivalente SaaS |
|---|---|---|
| Ficheros y sincronización | *Files* + clientes de escritorio y móvil | Google Drive, OneDrive |
| Documentos, hojas, presentaciones | **Collabora Online** u ONLYOFFICE (integrados) | Docs, Word en línea |
| Calendario y contactos | *Calendar*, *Contacts* (CalDAV, CardDAV) | Google Calendar, Outlook |
| Tareas y tableros | *Deck*, *Tasks* | Trello, Planner |
| Chat y videollamada | *Talk* | Meet, Teams |
| Formularios y encuestas | *Forms*, *Polls* | Google Forms, Microsoft Forms |
| Notas y wiki | *Notes*, *Collectives* | Keep, OneNote |
| Correo | *Mail* (cliente IMAP) | Gmail, Outlook |

---

## 3. Arquitectura de Nextcloud con Collabora

```mermaid
flowchart LR
    N[Navegador o<br/>cliente de escritorio] -- "https://nuvol.foguera.test" --> AP[Apache iaw-lab<br/>TLS · proxy inverso]
    N -- "https://office.foguera.test<br/>(editor, WebSocket)" --> AP
    AP --> NC[Nextcloud<br/>PHP · Apache]
    AP --> CO[Collabora Online<br/>CODE]
    NC --> DB[(MariaDB)]
    NC --> R[(Redis<br/>caché y bloqueos)]
    NC --> D[/Datos de los usuarios<br/>volumen/]
    CR[cron<br/>cada 5 min] --> NC
    CO <-- "WOPI (red interna)" --> NC
```

| Componente | Función |
|---|---|
| **Nextcloud** | Aplicación PHP: usuarios, ficheros, comparticiones, aplicaciones |
| **MariaDB** | Metadatos: usuarios, comparticiones, calendarios, actividad (los ficheros no) |
| **Redis** | Caché y bloqueo de ficheros para que dos procesos no escriban a la vez |
| **cron** | Tareas en segundo plano: limpieza, previsualizaciones, notificaciones |
| **Collabora Online** | Motor de LibreOffice en el servidor; el navegador solo recibe la imagen del documento y envía las pulsaciones |
| **WOPI** | Protocolo con el que el editor pide el fichero a Nextcloud y le devuelve los cambios |

---

## 4. Instalación (CE RA4.c)

Las formas habituales son el paquete manual sobre LAMP (como WordPress en la práctica 4.1), la imagen **oficial** de Docker (la del proyecto) o *Nextcloud All-in-One*, que lo gestiona todo con un contenedor maestro. La herramienta de administración en línea de órdenes es **`occ`**:

```bash
docker compose exec -u www-data app php occ status
docker compose exec -u www-data app php occ app:list
docker compose exec -u www-data app php occ user:list
```

Después de instalar se revisa *Ajustes de administración → Vista general*: Nextcloud comprueba la configuración (HTTPS, cabeceras, caché, cron, versiones de PHP) y avisa de lo que falta.

---

## 5. Integración en una intranet (CE RA4.d)

Integrar es que la herramienta **forme parte** del resto de servicios de la organización, no que sea una isla.

| Aspecto | Cómo |
|---|---|
| **Nombre y HTTPS** | `nuvol.foguera.test` tras el proxy inverso, con `trusted_domains`, `overwriteprotocol` y `trusted_proxies` |
| **Acceso solo desde la red interna** (si se quiere) | `Require ip` en Apache o en el cortafuegos; acceso externo por VPN |
| **Cuentas comunes** | Conexión con un directorio **LDAP** o Active Directory (aplicación *LDAP user and group backend*) o inicio de sesión único (SAML, OpenID Connect) |
| **Clientes de escritorio y móvil** | Sincronización de carpetas; **WebDAV** para montar el espacio como una unidad de red |
| **Calendario y contactos** | **CalDAV** y **CardDAV**, que leen Thunderbird, el móvil, macOS… |
| **Otras aplicaciones web** | Enlaces desde la web (WordPress), fuentes RSS, API REST, automatizaciones (n8n tiene nodos de Nextcloud) |
| **Correo** | Servidor SMTP para notificaciones y restablecer contraseñas |

> [!NOTE]
> «Integración de aplicaciones heterogéneas» quiere decir esto: que un calendario creado en el navegador aparezca en el móvil, que una carpeta del servidor se vea en el explorador de archivos y que el usuario de la intranet sea el mismo que el de otros servicios.

---

## 6. Gestión de cuentas (CE RA4.e)

| Tarea | Interfaz | `occ` |
|---|---|---|
| Crear usuario | *Cuentas → Nueva cuenta* | `user:add --display-name="Maria" --group=junta maria` |
| Grupo | *Cuentas → Grupos* | `group:add tresoreria`, `group:adduser tresoreria maria` |
| Cuota de espacio | Columna *Cuota* | `user:setting maria files quota "5 GB"` |
| Administrador de un grupo | *Cuentas → Administrar grupos* | — (delegar la gestión de su grupo) |
| Desactivar (baja temporal) | *Desactivar* | `user:disable maria` |
| Eliminar | *Eliminar* (borra sus ficheros) | `user:delete maria` |
| Traspasar ficheros antes de eliminar | — | `files:transfer-ownership maria secretaria` |

Los **espacios compartidos por equipos** se crean con la aplicación **Team folders** (antes *Group folders*): una carpeta que pertenece a un grupo, no a una persona, con cuota y permisos propios. Así, si alguien deja la junta, los documentos de la junta se quedan.

---

## 7. Seguridad en el acceso (CE RA4.f)

| Medida | Dónde |
|---|---|
| **2FA obligatorio** para administradores y para la junta | Aplicación *Two-Factor TOTP* + *Seguridad → Aplicación obligatoria de 2FA* por grupos |
| Política de contraseñas | Aplicación *Password policy*: longitud, comprobación contra contraseñas filtradas |
| Protección contra fuerza bruta | Integrada (retrasa los intentos fallidos por IP) |
| **Comparticiones controladas** | *Ajustes → Compartir*: enlaces públicos con **contraseña obligatoria** y **caducidad**; limitar con quién se puede compartir |
| Sesiones y dispositivos | *Ajustes personales → Seguridad*: revocar sesiones y contraseñas de aplicación |
| Cifrado | En tránsito (HTTPS) siempre; **cifrado en el servidor** opcional (protege frente a almacenamiento externo, no frente al administrador; complica copias y recuperación) |
| Auditoría | Aplicación *Auditing / Logging*: quién accede, comparte o borra qué |
| Actualizaciones | Nextcloud y sus aplicaciones (`occ update:check`, `occ app:update --all`) |
| Copias | **Base de datos + carpeta de datos + `config.php`**, en modo mantenimiento (`occ maintenance:mode --on`) |

> [!CAUTION]
> Un enlace público sin contraseña ni caducidad a la carpeta «Socis» es una filtración de datos personales esperando a ocurrir. Configura por defecto **contraseña obligatoria** y **caducidad** en los enlaces públicos.

---

## 8. Trabajo cooperativo (CE RA4.g)

| Funcionalidad | Uso en la comisión |
|---|---|
| Compartir con personas y grupos, con permisos (ver, editar, compartir de nuevo, borrar) | La carpeta «Junta» con el grupo `junta` |
| **Edición simultánea** con Collabora | Acta redactada a la vez por secretaría y presidencia |
| Comentarios y **menciones** (`@maria`) | Pedir una revisión sobre un fichero concreto |
| **Versiones** | Recuperar el presupuesto de ayer |
| Papelera | Recuperar un fichero borrado (con retención configurable) |
| Actividad | Qué ha cambiado y quién |
| Deck | Tablero de tareas de la plantà |
| Calendario compartido | Calendario de la junta, visible en los móviles |

{{< ilustra id="ud07-cooperativo" alt="Por correo, cada persona modifica su copia y acaban tres versiones distintas. Con un documento compartido, todas escriben en el mismo y hay una sola versión." pie="Tres copias que hay que juntar a mano, o un solo documento." >}}

> [!TIP]
> **Haz la prueba con dos navegadores.** Abre el mismo documento con dos cuentas distintas y escribe en los dos. Entenderás la edición a la vez mejor que con cualquier explicación.

---

## 9. Documentación de uso y gestión (CE RA4.h)

Se escriben **dos documentos** distintos, porque el público es distinto:

| Manual | Para quién | Contenido |
|---|---|---|
| **De uso** | La junta y los socios | Primer acceso y 2FA, subir y compartir ficheros, editar a la vez, calendario en el móvil, qué hacer si se pierde el móvil (códigos de recuperación) |
| **De administración** | Quien administre | Arquitectura, instalación, `config.php` relevante, usuarios y grupos, política de comparticiones, copias y restauración, actualizaciones, registros y auditoría, incidencias |

> [!TIP]
> Un buen manual de uso cabe en dos páginas, con capturas, y responde a las preguntas que de verdad se hacen. Pásaselo a alguien que no haya usado nunca Nextcloud y corrige donde se atasque.

---

## 10. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| «Acceso a través de un dominio no confiable» | El nombre no está en `trusted_domains` | `occ config:system:set trusted_domains 1 --value=nuvol.foguera.test` |
| Bucles de redirección o enlaces `http://` | Nextcloud no sabe que está tras un proxy HTTPS | `overwriteprotocol`, `overwrite.cli.url`, `trusted_proxies` |
| Avisos en *Vista general* (cabeceras, caché, cron) | Configuración incompleta | Seguir cada aviso; `occ background:cron` |
| «Failed to load Collabora Online» | Nextcloud no llega a Collabora o el navegador no llega a `office.foguera.test` | Revisar `wopi_url`, `public_wopi_url`, el proxy con WebSocket y `aliasgroup1` |
| No sube ficheros grandes | Límite de subida de PHP o del proxy | `PHP_UPLOAD_LIMIT` en la imagen; `LimitRequestBody` en Apache |
| Ficheros que «no aparecen» tras copiarlos a mano en el volumen | Nextcloud no los tiene indexados | `occ files:scan --all` |

## 11. Resumen

- La ofimática web da acceso desde cualquier sitio y edición simultánea; se puede contratar (SaaS) o alojar (Nextcloud + Collabora).
- La elección depende de la funcionalidad, la licencia, el coste y **dónde quedan los datos**.
- Nextcloud: PHP + MariaDB + Redis + cron; Collabora edita los documentos en el servidor y habla con Nextcloud por WOPI.
- Integración: proxy HTTPS, LDAP o SSO, WebDAV, CalDAV/CardDAV, API.
- Cuentas con grupos, cuotas y carpetas de equipo; seguridad con 2FA obligatorio, comparticiones con contraseña y caducidad, auditoría, copias y actualizaciones.
- Dos manuales: de uso y de administración.

## 12. Autoevaluación

{{< quiz >}}
- q: "¿Qué ventaja principal tiene una suite autoalojada frente a un SaaS para una asociación con datos de menores?"
  options: ["Es siempre más barata", "El control de dónde están los datos y quién accede a ellos", "No necesita copias de seguridad", "No hace falta actualizarla"]
  answer: 1
  explain: "La soberanía de los datos es el argumento principal. A cambio, la administración (copias, actualizaciones, seguridad) es responsabilidad propia."
- q: "¿Qué protocolo permite que el calendario de la junta aparezca en el móvil?"
  options: ["WOPI", "CalDAV", "SMTP", "RSS"]
  answer: 1
  explain: "CalDAV sincroniza calendarios; CardDAV, contactos; WebDAV, ficheros. WOPI es el protocolo entre Nextcloud y el editor de documentos."
- q: "Una persona deja la junta. ¿Cómo se evita perder los documentos de la junta que subió ella?"
  options: ["No se puede, hay que pedirle que los vuelva a subir", "Usando carpetas de equipo que pertenecen al grupo, o traspasando sus ficheros antes de eliminar la cuenta", "Desactivando el cron", "Cambiándole la contraseña"]
  answer: 1
  explain: "Las carpetas de equipo no dependen de una persona; para lo personal, `files:transfer-ownership`."
- q: "¿Qué configuración de enlaces públicos es la más adecuada para la carpeta de fotos de un acto?"
  options: ["Enlace público permanente sin contraseña", "Enlace con contraseña y fecha de caducidad, solo lectura", "Enlace con permiso de edición para cualquiera", "Desactivar Nextcloud"]
  answer: 1
  explain: "Contraseña y caducidad limitan el daño si el enlace circula más de la cuenta; solo lectura evita que alguien borre o suba ficheros."
- q: "¿Qué hay que incluir en una copia de seguridad de Nextcloud?"
  options: ["Solo la carpeta de datos", "Solo la base de datos", "La base de datos, la carpeta de datos y `config.php`, en modo mantenimiento", "Solo el contenedor de Collabora"]
  answer: 2
  explain: "Los ficheros están en la carpeta de datos, pero quién los comparte y sus versiones están en la base de datos, y `config.php` tiene los secretos de la instancia."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud07-ofimatica-web/ud07-juego/): quiz, parejas y caza de errores.

## Referencias

- [Nextcloud Administration Manual](https://docs.nextcloud.com/server/latest/admin_manual/) · [Reverse proxy](https://docs.nextcloud.com/server/latest/admin_manual/configuration_server/reverse_proxy_configuration.html) · [occ](https://docs.nextcloud.com/server/latest/admin_manual/occ_command.html)
- [Imagen oficial de Nextcloud](https://github.com/nextcloud/docker)
- [Collabora Online: integración con Nextcloud](https://sdk.collaboraonline.com/docs/installation/index.html) · [CODE en Docker](https://sdk.collaboraonline.com/docs/installation/CODE_Docker_image.html)
- [Nextcloud User Manual](https://docs.nextcloud.com/server/latest/user_manual/es/)
- [AEPD: Guía para clientes que contraten servicios de cloud computing](https://www.aepd.es/guias/guia-cloud-clientes.pdf)
