---
title: "UD05 · Ejemplos"
weight: 2
bookToc: true
---

# UD05 · Ejemplos resueltos

Tareas reales de administración de la web de FogueraAlacant, casi todas con WP-CLI para que se puedan repetir y automatizar. Se ejecutan en `~/foguera-web` con el alias `wp='docker compose run --rm wpcli wp'`.

{{< ra "RA3:a,b,c,d,e,f,g,h,i" >}}

---

## Ejemplo 5.1 · Qué puede hacer cada rol

```bash
wp cap list editor | wc -l
wp cap list author
wp cap list cronista
```

```text
34
delete_posts
delete_published_posts
edit_posts
edit_published_posts
publish_posts
read
upload_files
level_2
level_1
level_0
```

**Qué observar.** El autor puede **borrar sus entradas publicadas** (`delete_published_posts`). Si la comisión no quiere que una crónica desaparezca sin que nadie se entere, se crea un rol a medida sin esa capacidad. Las capacidades `level_*` son restos de versiones antiguas.

---

## Ejemplo 5.2 · Revisión trimestral de cuentas

```bash
wp user list --role=administrator --fields=user_login,user_email,user_registered
wp user list --fields=user_login,roles --format=csv | sort -t, -k2
wp user list --role=subscriber --format=count
```

```text
+------------+--------------------------+---------------------+
| user_login | user_email               | user_registered     |
+------------+--------------------------+---------------------+
| secretaria | secretaria@foguera.test  | 2026-11-24 09:12:03 |
| marcos     | marcos@example.com       | 2025-02-10 18:40:55 |
+------------+--------------------------+---------------------+
```

**Qué observar.** `marcos` es administrador y ya no está en la junta: es exactamente lo que busca la revisión. Se le quita el rol (`wp user set-role marcos subscriber`) o se elimina reasignando su contenido.

---

## Ejemplo 5.3 · Publicar desde otra aplicación con la API REST

**Situación.** La aplicación de socios (UD03) quiere publicar automáticamente en la web el aviso «Cuotas del segundo plazo abiertas».

```bash
wp user application-password create comunicacio "app-socis" --porcelain
```

```text
Ab12 Cd34 Ef56 Gh78 Ij90 Kl12
```

```bash
curl -sk -u 'comunicacio:Ab12 Cd34 Ef56 Gh78 Ij90 Kl12' \
  -H 'Content-Type: application/json' \
  -d '{"title":"Quotes del segon termini","content":"Ja es pot pagar el segon termini.","status":"draft","categories":[2]}' \
  https://foguera.test/wp-json/wp/v2/posts | jq '{id, status, link}'
```

```json
{ "id": 58, "status": "draft", "link": "https://foguera.test/?p=58" }
```

**Qué observar.** La contraseña de aplicación es **distinta** de la del usuario, no permite entrar al panel y se revoca sola sin afectar al resto. Se crea como borrador (`draft`) para que una persona lo revise antes de publicar.

---

## Ejemplo 5.4 · Elegir entre dos plugins con datos

```bash
wp plugin search "contact form" --fields=slug,active_installs,rating,last_updated,requires_php --per-page=4
```

```text
+----------------------+-----------------+--------+---------------------+--------------+
| slug                 | active_installs | rating | last_updated        | requires_php |
+----------------------+-----------------+--------+---------------------+--------------+
| contact-form-7       | 10000000        | 80     | 2026-10-28 2:13pm   | 7.4          |
| wpforms-lite         | 6000000         | 98     | 2026-11-19 11:02am  | 7.4          |
| formulario-abandonado| 900             | 70     | 2021-03-02 8:00am   | 5.6          |
+----------------------+-----------------+--------+---------------------+--------------+
```

**Qué observar.** El tercero no se actualiza desde 2021: queda descartado aunque haga lo que se pide. Entre los dos primeros se decide por funcionalidad, por qué datos envían a terceros y por su historial de vulnerabilidades.

---

## Ejemplo 5.5 · Copia con systemd en lugar de cron

```ini
# ~/.config/systemd/user/copia-foguera.service
[Unit]
Description=Copia de la web de FogueraAlacant

[Service]
Type=oneshot
ExecStart=%h/bin/copia-foguera.sh
```

```ini
# ~/.config/systemd/user/copia-foguera.timer
[Unit]
Description=Copia diaria de la web

[Timer]
OnCalendar=*-*-* 03:15
Persistent=true
RandomizedDelaySec=10min

[Install]
WantedBy=timers.target
```

```bash
systemctl --user daemon-reload
systemctl --user enable --now copia-foguera.timer
loginctl enable-linger $USER          # que funcione sin sesión abierta
systemctl --user list-timers
journalctl --user -u copia-foguera --since today
```

**Qué observar.** `Persistent=true` ejecuta la copia al arrancar si la máquina estaba apagada a las 3:15 (con `cron` se perdería). La salida queda en el diario del sistema y se consulta con `journalctl`.

---

## Ejemplo 5.6 · Recuperar una sola página borrada

**Situación.** Alguien vació la papelera y la página «Història de la foguera» ha desaparecido. Restaurar la copia entera pisaría las noticias de esta semana.

```bash
# 1. Restaurar la copia en una instancia aparte (práctica 5.4) y localizar la página
cd ~/foguera-restaura
docker compose run --rm wpcli wp post list --post_type=page --s="Història" --fields=ID,post_title
# 2. Exportarla sola
docker compose run --rm -T wpcli wp export --post__in=31 --stdout > historia.xml
# 3. Importarla en producción
cd ~/foguera-web
docker compose cp historia.xml wordpress:/var/www/html/wp-content/historia.xml
wp import wp-content/historia.xml --authors=skip
docker compose exec wordpress rm wp-content/historia.xml
```

**Qué observar.** El fichero se deja en `wp-content` porque es el volumen que comparten los contenedores `wordpress` y `wpcli` (el `/tmp` de uno no lo ve el otro). Copia completa para desastres; **exportación selectiva** para recuperar piezas sueltas. Si la página tenía imágenes que también se borraron, hay que copiarlas desde `uploads` de la copia.

---

## Ejemplo 5.7 · Cargar el calendario de actos desde un CSV

**Situación.** La comisión de actos tiene el calendario en una hoja de cálculo. Se exporta a `actes.csv`:

```text
titol;data;lloc
Presentació de la Bellea;2027-03-13 20:30;Casal
Plantà;2027-06-20 08:00;Plaça de la foguera
Cremà;2027-06-24 01:00;Plaça de la foguera
```

```bash
tail -n +2 actes.csv | while IFS=';' read -r titol data lloc; do
  id=$(wp post create --post_type=acte --post_status=publish --post_title="$titol" --porcelain </dev/null)
  wp post meta update "$id" foguera_inici "${data/ /T}" </dev/null
  wp post meta update "$id" foguera_lloc "$lloc" </dev/null
  echo "Creado $id: $titol"
done
```

**Qué observar.** Usa el tipo de contenido `acte` del plugin de la UD06. `${data/ /T}` cambia el espacio por la `T` del formato `datetime-local`. El `</dev/null` evita que `docker compose run` se coma el resto del fichero que lee el bucle.

---

## Ejemplo 5.8 · Leer una fuente RSS desde la terminal

```bash
curl -sk https://foguera.test/category/noticies/feed/ \
  | xmllint --xpath '//item/title/text() | //item/pubDate/text()' - 2>/dev/null
```

```text
Presentació de la Bellea 2027
Sat, 13 Mar 2027 20:30:00 +0000
Crònica de la plantà
Sun, 20 Jun 2027 10:15:00 +0000
```

Y el equivalente en JSON con la API REST:

```bash
curl -sk 'https://foguera.test/wp-json/wp/v2/posts?per_page=3&_fields=date,title' | jq -r '.[] | "\(.date[:10])  \(.title.rendered)"'
```

**Qué observar.** Cualquier herramienta puede consumir el contenido sin entrar en WordPress: un lector de RSS, un *script*, un flujo de **n8n** que envíe las noticias al canal de la comisión o la web de la Federació.

---

## Ejemplo 5.9 · Ajustar lo que sale en la fuente RSS

```php
<?php
// En el tema hijo (UD06): solo la categoría Notícies y con imagen destacada
add_action( 'pre_get_posts', function ( WP_Query $q ) {
    if ( $q->is_feed() && $q->is_main_query() && ! $q->is_category() ) {
        $q->set( 'category_name', 'noticies' );
    }
} );
add_filter( 'the_excerpt_rss', function ( $extracte ) {
    return has_post_thumbnail() ? get_the_post_thumbnail( null, 'medium' ) . $extracte : $extracte;
} );
```

**Qué observar.** La fuente general `/feed/` deja de incluir avisos internos de otras categorías. Es un ejemplo de cómo la sindicación también se **configura**, no solo se activa.

---

## Ejemplo 5.10 · Actualizar un plugin y volver atrás

```bash
wp plugin list --name=contact-form-7 --fields=name,version,update_version
wp db export /tmp/antes-cf7.sql
wp plugin update contact-form-7
# ... la página de contacto falla tras la actualización
wp plugin install contact-form-7 --version=6.0.6 --force
```

```text
+----------------+---------+----------------+
| name           | version | update_version |
+----------------+---------+----------------+
| contact-form-7 | 6.0.6   | 6.1.2          |
+----------------+---------+----------------+
Success: Updated 1 of 1 plugins.
Success: Installed 1 of 1 plugins.
```

**Qué observar.** Volver a la versión anterior de los **ficheros** es fácil; si la actualización cambió la **base de datos**, también hay que restaurar el volcado previo. Por eso siempre hay copia antes de actualizar. Después se anota en el registro de cambios qué falló y se espera a la siguiente versión.

---

## Ejemplo 5.11 · Las diez páginas más visitadas sin herramientas extra

```bash
LOG=/var/log/apache2/foguera-access.log
awk '$9 == 200 && $7 !~ /\.(css|js|png|jpg|webp|svg|ico)/ {print $7}' "$LOG" \
  | sort | uniq -c | sort -rn | head -10
```

```text
    412 /
    187 /calendari/
    151 /presentacio-de-la-bellea-2027/
     96 /fes-te-soci/
```

Y los 404 más frecuentes, que suelen ser enlaces rotos o bots buscando fallos:

```bash
awk '$9 == 404 {print $7}' "$LOG" | sort | uniq -c | sort -rn | head -5
```

```text
    230 /wp-login.php.bak
    118 /.env
     74 /phpmyadmin/
      9 /galeria-2025/
```

**Qué observar.** Solo `/galeria-2025/` es un error real (un enlace roto que hay que redirigir). Los otros son **escáneres automáticos** buscando copias de configuración y paneles: normales en cualquier web pública y un buen motivo para no dejar nada de eso en el servidor.

---

## Ejemplo 5.12 · Detectar un ataque de fuerza bruta

```bash
grep 'POST /wp-login.php' /var/log/apache2/foguera-access.log \
  | awk '{print $1}' | sort | uniq -c | sort -rn | head
```

```text
   1843 203.0.113.45
     12 192.168.56.1
```

Un filtro de fail2ban para bloquearlo:

```ini
# /etc/fail2ban/filter.d/wordpress-login.conf
[Definition]
failregex = ^<HOST> .* "POST /wp-login\.php
```

```ini
# /etc/fail2ban/jail.d/wordpress.conf
[wordpress-login]
enabled  = true
filter   = wordpress-login
logpath  = /var/log/apache2/foguera-access.log
maxretry = 10
findtime = 10m
bantime  = 1h
```

**Qué observar.** 1843 intentos desde una IP son un *script*, no una persona. El filtro cuenta cualquier `POST` a `wp-login.php` (también los correctos), por eso el umbral es generoso. `203.0.113.0/24` es un rango reservado para documentación.

---

## Ejemplo 5.13 · Conservar los registros el tiempo justo

```text
# /etc/logrotate.d/apache2 (fragmento)
/var/log/apache2/*.log {
    weekly
    rotate 26
    compress
    delaycompress
    missingok
    notifempty
    create 640 root adm
}
```

**Qué observar.** Semanal con 26 rotaciones son unos **seis meses**: suficiente para investigar un incidente y para las estadísticas, y un plazo que se puede justificar ante el RGPD. `create 640 root adm` deja los registros legibles solo por administradores, porque contienen IP (datos personales).
