---
title: "UD07 · Exemples"
weight: 2
bookToc: true
---

# UD07 · Exemples resolts

Tasques d'administració de la intranet `https://nuvol.foguera.test`. Les ordres `occ` s'executen en `~/foguera-nuvol` amb l'àlies de la pràctica 7.1 (`alias occ='docker compose exec -u www-data app php occ'`). Les crides amb `curl` utilitzen una **contrasenya d'aplicació** (*Configuració personal → Seguretat → Crea una contrasenya d'aplicació nova*), mai la contrasenya principal.

{{< ra "RA4:a,b,c,d,e,f,g,h" >}}

---

## Exemple 7.1 · Decidir entre SaaS i autoallotjat

| Situació | Recomanació | Motiu principal |
|---|---|---|
| Comissió amb 10 persones, sense ningú tècnic, sense dades sensibles | SaaS amb contracte i servidors en la UE | Ningú no podria mantindre un servidor propi |
| FogueraAlacant: 250 socis, dades de menors, algú que administra | **Nextcloud propi** | Control de les dades i cost baix |
| Centre educatiu de la Conselleria | La plataforma que facilita l'administració | La decisió i el contracte no són del centre |
| Empresa de 300 persones que ja utilitza Microsoft 365 per al correu | Microsoft 365 | Integració, suport i llicències ja pagades |

**Què cal observar.** No hi ha una resposta única (CA RA4.a, RA4.b): hi pesen la capacitat tècnica, les dades que es tracten, el cost i el que ja existix. L'important és poder **justificar-la**.

---

## Exemple 7.2 · Fotografia ràpida del servidor amb occ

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

**Què cal observar.** `user:lastseen` ajuda en la revisió de comptes: algú que no entra des de fa un any probablement ja no hauria de tindre accés.

---

## Exemple 7.3 · Alta de tots els comptes des d'un CSV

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

**Què cal observar.** Cada compte rep una contrasenya inicial aleatòria que es lliura en mà i que el 2FA obligatori (pràctica 7.4) obliga a completar en el primer accés. `claus-inicials.csv` s'**esborra** quan tots han entrat: és un fitxer de contrasenyes.

---

## Exemple 7.4 · Fitxers per WebDAV amb curl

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

**Què cal observar.** WebDAV és HTTP amb mètodes extra (`MKCOL`, `PROPFIND`, `MOVE`…). És el mateix que utilitza el gestor de fitxers de l'escriptori en muntar `davs://…` i el que permet **automatitzar** còpies o pujades des de qualsevol sistema (CA RA4.d).

---

## Exemple 7.5 · Un enllaç públic segur creat per l'API

**Situació.** Compartir la carpeta de fotos de la plantà amb la premsa, només lectura, amb contrasenya i durant 15 dies.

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

| Paràmetre | Valor | Significat |
|---|---|---|
| `shareType` | `3` | Enllaç públic (0 = usuari, 1 = grup) |
| `permissions` | `1` | Només lectura (1 llegir · 2 modificar · 4 crear · 8 esborrar · 16 compartir; se sumen) |

**Què cal observar.** Si la política del servidor obliga a contrasenya i caducitat (pràctica 7.4), la mateixa crida **sense** `password` torna un error: la política s'aplica també per l'API.

---

## Exemple 7.6 · Un acte en el calendari compartit per CalDAV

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

**Què cal observar.** `junta` és l'**identificador** del calendari en l'URL (es veu en *Calendari → ⋯ → Copia l'enllaç privat*). L'acte apareix al moment en el navegador i en els mòbils de la junta subscrits per CalDAV: és la integració d'aplicacions heterogènies de la teoria.

---

## Exemple 7.7 · Parts de `config.php` que convé conéixer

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

**Què cal observar.** La paperera guarda el que s'ha esborrat **30 dies** com a màxim i les versions **90**; `auto` permet esborrar abans si falta espai. Són decisions de la política de dades que cal documentar en el manual d'administració (CA RA4.h). Sense `--private`, `occ` amaga contrasenyes i secrets.

---

## Exemple 7.8 · Informe d'ús d'espai per persona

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

**Què cal observar.** `vocal1` està a punt d'omplir la seua quota: quasi sempre són fotos que haurien d'estar en una **carpeta d'equip** de la comissió, no en el seu espai personal.

---

## Exemple 7.9 · Còpia i restauració completes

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

Restaurar en una instància nova (el mateix `compose.yaml`, volums buits):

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

**Què cal observar.** El `trap` garantix que el servei no es queda en manteniment si la còpia falla. `maintenance:data-fingerprint` avisa els clients d'escriptori que les dades s'han restaurat, perquè no «ressusciten» fitxers esborrats després de la còpia.

---

## Exemple 7.10 · Actualitzar Nextcloud en Docker sense saltar-se versions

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

**Què cal observar.** Nextcloud només admet pujar **una versió major cada vegada** (31 → 32 → 33). Saltar de 30 a 32 deixa la instància sense arrancar. El contenidor detecta la versió nova i executa l'actualització ell a soles en arrancar; després s'actualitzen les aplicacions i es revisen els avisos de la visió general.

---

## Exemple 7.11 · Buscar en el registre d'auditoria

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

**Què cal observar.** Cada línia del registre és un objecte JSON, així que `jq` permet filtrar per usuari, per acció o per data. És la resposta a «qui va compartir açò i quan?» que demana el CA RA4.f.

---

## Exemple 7.12 · Índex del manual d'ús per a la junta

```markdown
# Intranet de FogueraAlacant · Guia ràpida

1. Primer accés: https://nuvol.foguera.test, el teu usuari i la contrasenya que t'han donat.
2. Doble factor: instal·la una app d'autenticació (Aegis, Google Authenticator…), escaneja el codi
   i GUARDA els codis de recuperació en paper.
3. On guardar cada cosa:
   - Junta/         el que és de tota la junta (actes, convocatòries)
   - Tresoreria/    pressupostos i justificants (només tresoreria hi escriu)
   - Personal       esborranys teus; res que necessite una altra persona
4. Editar entre diversos: obri el document; si hi ha algú més, veuràs el seu cursor. No cal descarregar-lo.
5. Compartir fora: botó Compartix → Enllaç → contrasenya i data de caducitat (obligatòries).
6. Calendari en el mòbil: Configuració del calendari → Copia l'enllaç CalDAV → afig-lo en el mòbil.
7. Has perdut el mòbil? Avisa secretaria@foguera.test perquè revoque les sessions.
```

**Què cal observar.** Set punts, sense argot tècnic i amb el que la gent pregunta de veritat (CA RA4.h). El manual d'**administració** és un altre document, amb l'arquitectura, les còpies i els procediments de la teoria.
