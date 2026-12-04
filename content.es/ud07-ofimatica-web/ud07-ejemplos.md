---
title: "UD07 · Ejemplos"
weight: 2
bookToc: true
---

# UD07 · Ejemplos resueltos

Tareas de administración de la intranet `https://nuvol.foguera.test`. Las órdenes `occ` se ejecutan en `~/foguera-nuvol` con el alias de la práctica 7.1 (`alias occ='docker compose exec -u www-data app php occ'`). Las llamadas con `curl` usan una **contraseña de aplicación** (*Ajustes personales → Seguridad → Crear nueva contraseña de aplicación*), nunca la contraseña principal.

{{< ra "RA4:a,b,c,d,e,f,g,h" >}}

---

## Ejemplo 7.1 · Decidir entre SaaS y autoalojado

| Situación | Recomendación | Motivo principal |
|---|---|---|
| Comisión con 10 personas, sin nadie técnico, sin datos sensibles | SaaS con contrato y servidores en la UE | Nadie podría mantener un servidor propio |
| FogueraAlacant: 250 socios, datos de menores, alguien que administra | **Nextcloud propio** | Control de los datos y coste bajo |
| Centro educativo de la Conselleria | La plataforma que facilita la administración | La decisión y el contrato no son del centro |
| Empresa de 300 personas que ya usa Microsoft 365 para el correo | Microsoft 365 | Integración, soporte y licencias ya pagadas |

**Qué observar.** No hay una respuesta única (CE RA4.a, RA4.b): pesan la capacidad técnica, los datos que se tratan, el coste y lo que ya existe. Lo importante es poder **justificarla**.

---

## Ejemplo 7.2 · Fotografía rápida del servidor con occ

```bash
occ status
occ app:list --shipped=false | head -15
occ user:list --limit=5
occ user:lastseen presidencia
occ user:info tresorer
```

```text
  - installed: true
  - version: 31.0.9.1
  - versionstring: 31.0.9
  - maintenance: false
  - needsDbUpgrade: false
presidencia's last login: 04.12.2026 19:22
  - user_id: tresorer
  - display_name: Tresoreria
  - groups:
    - junta
    - tresoreria
  - quota: 5 GB
  - storage:
    - free: 5.2 GB
    - used: 152.4 MB
  - last_seen: 2026-12-03T18:05:11+00:00
```

**Qué observar.** `user:lastseen` ayuda en la revisión de cuentas: alguien que no entra desde hace un año probablemente ya no debería tener acceso.

---

## Ejemplo 7.3 · Alta de todas las cuentas desde un CSV

```text
usuari;nom;grups;quota
presidencia;Presidència;junta;5 GB
tresorer;Tresoreria;junta,tresoreria;5 GB
secretaria;Secretaria;junta,secretaria;5 GB
vocal1;Vocal d'actes;comissio-actes;2 GB
vocal2;Vocal de cultura;comissio-actes;2 GB
```

```bash
tail -n +2 comptes.csv | while IFS=';' read -r usuari nom grups quota; do
  clau=$(openssl rand -base64 15)
  args=(); IFS=',' read -ra gs <<< "$grups"; for g in "${gs[@]}"; do args+=(--group="$g"); done
  docker compose exec -T -u www-data -e OC_PASS="$clau" app php occ user:add \
    --password-from-env --display-name="$nom" "${args[@]}" "$usuari" < /dev/null
  docker compose exec -T -u www-data app php occ user:setting "$usuari" files quota "$quota" < /dev/null
  printf '%s;%s\n' "$usuari" "$clau" >> claus-inicials.csv
done
chmod 600 claus-inicials.csv
```

**Qué observar.** Cada cuenta recibe una contraseña inicial aleatoria que se entrega en mano y que el 2FA obligatorio (práctica 7.4) obliga a completar en el primer acceso. `claus-inicials.csv` se **borra** cuando todos han entrado: es un fichero de contraseñas.

---

## Ejemplo 7.4 · Ficheros por WebDAV con curl

```bash
NC=https://nuvol.foguera.test/remote.php/dav/files/secretaria
AUTH='secretaria:XXXXX-XXXXX-XXXXX-XXXXX-XXXXX'

curl -sk -u "$AUTH" -X MKCOL "$NC/Junta/Actes"                         # crear carpeta
curl -sk -u "$AUTH" -T acta-2027-01-10.odt "$NC/Junta/Actes/acta-2027-01-10.odt"   # subir
curl -sk -u "$AUTH" -X PROPFIND -H 'Depth: 1' "$NC/Junta/Actes/" \
  | grep -o '<d:href>[^<]*</d:href>'                                    # listar
curl -sk -u "$AUTH" -o copia.odt "$NC/Junta/Actes/acta-2027-01-10.odt" # descargar
```

```text
<d:href>/remote.php/dav/files/secretaria/Junta/Actes/</d:href>
<d:href>/remote.php/dav/files/secretaria/Junta/Actes/acta-2027-01-10.odt</d:href>
```

**Qué observar.** WebDAV es HTTP con métodos extra (`MKCOL`, `PROPFIND`, `MOVE`…). Es lo mismo que usa el gestor de archivos del escritorio al montar `davs://…` y lo que permite **automatizar** copias o subidas desde cualquier sistema (CE RA4.d).

---

## Ejemplo 7.5 · Un enlace público seguro creado por la API

**Situación.** Compartir la carpeta de fotos de la plantà con la prensa, solo lectura, con contraseña y durante 15 días.

```bash
curl -sk -u "$AUTH" -H 'OCS-APIRequest: true' \
  -X POST https://nuvol.foguera.test/ocs/v2.php/apps/files_sharing/api/v1/shares \
  -d path=/Junta/Fotos/Planta-2027 -d shareType=3 -d permissions=1 \
  -d password='Premsa-Planta-27!' -d expireDate=2027-07-05 \
  | grep -oE '<(url|expiration|permissions)>[^<]*'
```

```text
<url>https://nuvol.foguera.test/s/Fq8xKp2aLm3ZtQw
<expiration>2027-07-05 00:00:00
<permissions>1
```

| Parámetro | Valor | Significado |
|---|---|---|
| `shareType` | `3` | Enlace público (0 = usuario, 1 = grupo) |
| `permissions` | `1` | Solo lectura (1 leer · 2 modificar · 4 crear · 8 borrar · 16 compartir; se suman) |

**Qué observar.** Si la política del servidor obliga a contraseña y caducidad (práctica 7.4), la misma llamada **sin** `password` devuelve un error: la política se aplica también por la API.

---

## Ejemplo 7.6 · Un acto en el calendario compartido por CalDAV

```bash
cat > planta-2027.ics <<'EOF'
BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//FogueraAlacant//IAW//ES
BEGIN:VEVENT
UID:planta-2027@foguera.test
DTSTART;TZID=Europe/Madrid:20270620T080000
DTEND;TZID=Europe/Madrid:20270620T140000
SUMMARY:Plantà
LOCATION:Plaça de la foguera
DESCRIPTION:Muntatge del monument. Cal portar guants.
END:VEVENT
END:VCALENDAR
EOF
curl -sk -u "$AUTH" -T planta-2027.ics -H 'Content-Type: text/calendar; charset=utf-8' \
  https://nuvol.foguera.test/remote.php/dav/calendars/secretaria/junta/planta-2027.ics -w '%{http_code}\n'
```

```text
201
```

**Qué observar.** `junta` es el **identificador** del calendario en la URL (se ve en *Calendario → ⋯ → Copiar enlace privado*). El acto aparece al momento en el navegador y en los móviles de la junta suscritos por CalDAV: es la integración de aplicaciones heterogéneas de la teoría.

---

## Ejemplo 7.7 · Partes de `config.php` que conviene conocer

```bash
docker compose exec -u www-data app php occ config:list system --private | head -40
```

```php
'trusted_domains' => [ 0 => 'localhost', 1 => 'nuvol.foguera.test' ],
'overwriteprotocol' => 'https',
'overwrite.cli.url' => 'https://nuvol.foguera.test',
'trusted_proxies' => [ 0 => '172.16.0.0/12' ],
'default_phone_region' => 'ES',
'memcache.local' => '\\OC\\Memcache\\APCu',
'memcache.locking' => '\\OC\\Memcache\\Redis',
'redis' => [ 'host' => 'redis', 'port' => 6379 ],
'trashbin_retention_obligation' => 'auto, 30',
'versions_retention_obligation' => 'auto, 90',
'maintenance' => false,
```

```bash
occ config:system:set trashbin_retention_obligation --value="auto, 30"
occ config:system:set versions_retention_obligation --value="auto, 90"
```

**Qué observar.** La papelera guarda lo borrado **30 días** como máximo y las versiones **90**; `auto` permite borrar antes si falta espacio. Son decisiones de la política de datos que hay que documentar en el manual de administración (CE RA4.h). Sin `--private`, `occ` oculta contraseñas y secretos.

---

## Ejemplo 7.8 · Informe de uso de espacio por persona

```bash
occ user:report
for u in $(occ user:list --output=json | jq -r 'keys[]'); do
  occ user:info "$u" --output=json | jq -r '"\(.user_id)\t\(.quota)\t\(.storage.used / 1048576 | floor) MB"'
done | column -t
```

```text
presidencia  5 GB  312 MB
secretaria   5 GB  1240 MB
tresorer     5 GB  152 MB
vocal1       2 GB  1980 MB
```

**Qué observar.** `vocal1` está a punto de llenar su cuota: casi siempre son fotos que deberían estar en una **carpeta de equipo** de la comisión, no en su espacio personal.

---

## Ejemplo 7.9 · Copia y restauración completas

```bash
#!/usr/bin/env bash
# copia-nuvol.sh
set -euo pipefail
cd ~/foguera-nuvol
D=~/copies/nuvol/$(date +%F_%H%M); mkdir -p "$D"
occ() { docker compose exec -T -u www-data app php occ "$@"; }

occ maintenance:mode --on
trap 'occ maintenance:mode --off' EXIT            # se desactiva aunque algo falle
docker compose exec -T db sh -c 'mariadb-dump -u nextcloud -p"$MARIADB_PASSWORD" --single-transaction nextcloud' > "$D/bd.sql"
docker compose exec -T app tar czf - -C /var/www/html config data themes > "$D/fitxers.tgz"
sha256sum "$D"/* > "$D/SHA256SUMS"
```

Restaurar en una instancia nueva (mismo `compose.yaml`, volúmenes vacíos):

```bash
docker compose up -d db && sleep 15
docker compose exec -T db sh -c 'mariadb -u nextcloud -p"$MARIADB_PASSWORD" nextcloud' < "$D/bd.sql"
docker compose up -d app && sleep 20
docker compose exec -T app tar xzf - -C /var/www/html < "$D/fitxers.tgz"
docker compose exec app chown -R www-data:www-data /var/www/html/config /var/www/html/data
occ maintenance:mode --off
occ files:scan --all
occ maintenance:data-fingerprint
```

**Qué observar.** El `trap` garantiza que el servicio no se queda en mantenimiento si la copia falla. `maintenance:data-fingerprint` avisa a los clientes de escritorio de que los datos se han restaurado, para que no «resuciten» ficheros borrados después de la copia.

---

## Ejemplo 7.10 · Actualizar Nextcloud en Docker sin saltarse versiones

```bash
grep 'image: nextcloud' compose.yaml          # nextcloud:31-apache
occ status | grep versionstring              # 31.0.9
~/bin/copia-nuvol.sh                          # siempre antes
sed -i 's/nextcloud:31-apache/nextcloud:32-apache/' compose.yaml
docker compose pull app cron
docker compose up -d
docker compose logs -f app | grep -iE 'upgrad|error'
occ status | grep versionstring
occ app:update --all
occ db:add-missing-indices
```

**Qué observar.** Nextcloud solo admite subir **una versión mayor cada vez** (31 → 32 → 33). Saltar de 30 a 32 deja la instancia sin arrancar. El contenedor detecta la versión nueva y ejecuta la actualización él solo al arrancar; después se actualizan las aplicaciones y se revisan los avisos de la vista general.

---

## Ejemplo 7.11 · Buscar en el registro de auditoría

```bash
docker compose exec app tail -n 2000 /var/www/html/data/audit.log \
  | jq -r 'select(.message | test("Share|deleted|Login"; "i")) | "\(.time)  \(.user)  \(.message)"' \
  | tail -5
```

```text
2027-01-10T19:02:11+00:00  secretaria  The folder "/Junta/Fotos/Planta-2027" was shared by link
2027-01-10T19:05:40+00:00  tresorer    File deleted: "/Tresoreria/Pressupost 2027 (còpia).ods"
2027-01-11T08:12:03+00:00  presidencia Login successful: "presidencia"
```

**Qué observar.** Cada línea del registro es un objeto JSON, así que `jq` permite filtrar por usuario, por acción o por fecha. Es la respuesta a «¿quién compartió esto y cuándo?» que pide el CE RA4.f.

---

## Ejemplo 7.12 · Índice del manual de uso para la junta

```markdown
# Intranet de FogueraAlacant · Guía rápida

1. Primer acceso: https://nuvol.foguera.test, tu usuario y la contraseña que te han dado.
2. Doble factor: instala una app de autenticación (Aegis, Google Authenticator…), escanea el código
   y GUARDA los códigos de recuperación en papel.
3. Dónde guardar cada cosa:
   - Junta/         lo que es de toda la junta (actas, convocatorias)
   - Tresoreria/    presupuestos y justificantes (solo tesorería escribe)
   - Personal       borradores tuyos; nada que necesite otra persona
4. Editar entre varios: abre el documento; si hay alguien más, verás su cursor. No hace falta descargar.
5. Compartir fuera: botón Compartir → Enlace → contraseña y fecha de caducidad (obligatorias).
6. Calendario en el móvil: Ajustes del calendario → Copiar enlace CalDAV → añádelo en el móvil.
7. ¿Has perdido el móvil? Avisa a secretaria@foguera.test para revocar las sesiones.
```

**Qué observar.** Siete puntos, sin jerga técnica y con lo que la gente pregunta de verdad (CE RA4.h). El manual de **administración** es otro documento, con la arquitectura, las copias y los procedimientos de la teoría.
