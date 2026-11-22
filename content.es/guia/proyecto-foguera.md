---
title: "Proyecto: FogueraAlacant"
weight: 40
bookToc: true
---

# Proyecto transversal: FogueraAlacant

**FogueraAlacant** es la comisión ficticia de una foguera de un barrio de Alicante. Tiene unos 250 socios y socias, un casal, una junta directiva que cambia cada pocos años y, hasta ahora, todo en papel, hojas de cálculo sueltas y un grupo de mensajería. La nueva junta te ha encargado montar su infraestructura web. Tú eres la persona que la administra.

## Lo que necesita la comisión

| Necesidad | Quién la usa | Solución | Unidad |
|---|---|---|---|
| Un servidor propio, seguro y con HTTPS | Todas las aplicaciones | Apache + PHP-FPM + MariaDB en `iaw-lab` | UD01 |
| Un formulario de inscripción y un área privada sencilla | Socios y secretaría | Páginas PHP con formularios y sesiones | UD02 |
| Gestionar socios, cuotas y pagos | Secretaría y tesorería | Aplicación `socis` en PHP + MariaDB | UD03 |
| Una web pública con noticias, calendario y galería | Público y prensa | WordPress en `foguera.test` | UD04 |
| Que la junta publique sin romper nada y que haya copias | Junta directiva | Roles, plugins, copias y actualizaciones | UD05 |
| Que la web tenga la imagen de la foguera y una agenda de actos | Público | Tema hijo y plugin `foguera-actes` | UD06 |
| Compartir actas, presupuestos y fotos, y editar documentos a la vez | Junta y comisiones | Nextcloud + Collabora en `nuvol.foguera.test` | UD07 |

## Lo que haces en cada unidad

```mermaid
flowchart TB
    U1["UD01 · Servidor iaw-lab con hosts virtuales,<br/>PHP-FPM, MariaDB y HTTPS"] --> U2["UD02 · Formulario de inscripción<br/>y área privada con sesiones"]
    U2 --> U3["UD03 · Aplicación socis:<br/>socios, cuotas y pagos"]
    U1 --> U4["UD04 · WordPress publicado<br/>en https://foguera.test"]
    U4 --> U5["UD05 · Roles de la junta, plugins,<br/>copias automáticas y RSS"]
    U5 --> U6["UD06 · Tema hijo foguera-child<br/>y plugin foguera-actes"]
    U3 --> U6
    U1 --> U7["UD07 · Intranet Nextcloud con Collabora<br/>y práctica final"]
```

## Recursos del proyecto

El esquema de la base de datos de la aplicación de socios, con datos de ejemplo:

{{< descarga "recursos/foguera/esquema.sql" >}}

Los ficheros de Docker Compose de la web y de la intranet, y el modelo de fichero `.env`:

{{< descarga "recursos/foguera/compose-wordpress.yaml" >}}

{{< descarga "recursos/foguera/compose-nextcloud.yaml" >}}

{{< descarga "recursos/foguera/env.ejemplo" "bash" >}}

> [!IMPORTANT]
> Los datos de socios son **datos personales** (nombre, teléfono, fecha de nacimiento, también de menores). Aunque sean ficticios, trátalos como si fueran reales: nada de datos en el repositorio, contraseñas fuertes, HTTPS siempre y acceso solo para quien lo necesita. Es lo que exige el RGPD y lo que se evalúa en los criterios de seguridad.
