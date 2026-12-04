---
title: "UD05 · Exemples"
weight: 2
bookToc: true
---

# UD05 · Exemples resolts

Tasques reals d'administració de la web de FogueraAlacant, quasi totes amb WP-CLI perquè es puguen repetir i automatitzar. S'executen en `~/foguera-web` amb l'àlies `wp='docker compose run --rm wpcli wp'`.

{{< ra "RA3:a,b,c,d,e,f,g,h,i" >}}

---

## Exemple 5.1 · Què pot fer cada rol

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

**Què cal observar.** L'autor pot **esborrar les seues entrades publicades** (`delete_published_posts`). Si la comissió no vol que una crònica desaparega sense que ningú se n'assabente, es crea un rol a mida sense eixa capacitat. Les capacitats `level_*` són restes de versions antigues.

---

## Exemple 5.2 · Revisió trimestral de comptes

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

**Què cal observar.** `marcos` és administrador i ja no és en la junta: és exactament el que busca la revisió. Se li lleva el rol (`wp user set-role marcos subscriber`) o s'elimina reassignant el seu contingut.

---

## Exemple 5.3 · Publicar des d'una altra aplicació amb l'API REST

**Situació.** L'aplicació de socis (UD03) vol publicar automàticament en la web l'avís «Quotes del segon termini obertes».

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

**Què cal observar.** La contrasenya d'aplicació és **distinta** de la de l'usuari, no permet entrar al tauler i es revoca a soles sense afectar la resta. Es crea com a esborrany (`draft`) perquè una persona la revise abans de publicar.

---

## Exemple 5.4 · Triar entre dos plugins amb dades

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

**Què cal observar.** El tercer no s'actualitza des de 2021: queda descartat encara que faça el que es demana. Entre els dos primers es decidix per funcionalitat, per quines dades envien a tercers i pel seu historial de vulnerabilitats.

---

## Exemple 5.5 · Còpia amb systemd en lloc de cron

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

**Què cal observar.** `Persistent=true` executa la còpia en arrancar si la màquina estava apagada a les 3:15 (amb `cron` es perdria). L'eixida queda en el diari del sistema i es consulta amb `journalctl`.

---

## Exemple 5.6 · Recuperar una sola pàgina esborrada

**Situació.** Algú va buidar la paperera i la pàgina «Història de la foguera» ha desaparegut. Restaurar la còpia sencera trepitjaria les notícies d'esta setmana.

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

**Què cal observar.** El fitxer es deixa en `wp-content` perquè és el volum que compartixen els contenidors `wordpress` i `wpcli` (el `/tmp` de l'un no el veu l'altre). Còpia completa per a desastres; **exportació selectiva** per a recuperar peces soltes. Si la pàgina tenia imatges que també es van esborrar, cal copiar-les des d'`uploads` de la còpia.

---

## Exemple 5.7 · Carregar el calendari d'actes des d'un CSV

**Situació.** La comissió d'actes té el calendari en un full de càlcul. S'exporta a `actes.csv`:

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

**Què cal observar.** Utilitza el tipus de contingut `acte` del plugin de la UD06. `${data/ /T}` canvia l'espai per la `T` del format `datetime-local`. El `</dev/null` evita que `docker compose run` es menge la resta del fitxer que llig el bucle.

---

## Exemple 5.8 · Llegir una font RSS des del terminal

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

I l'equivalent en JSON amb l'API REST:

```bash
curl -sk 'https://foguera.test/wp-json/wp/v2/posts?per_page=3&_fields=date,title' | jq -r '.[] | "\(.date[:10])  \(.title.rendered)"'
```

**Què cal observar.** Qualsevol ferramenta pot consumir el contingut sense entrar en WordPress: un lector de RSS, un *script*, un flux d'**n8n** que envie les notícies al canal de la comissió o la web de la Federació.

---

## Exemple 5.9 · Ajustar el que ix en la font RSS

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

**Què cal observar.** La font general `/feed/` deixa d'incloure avisos interns d'altres categories. És un exemple de com la sindicació també es **configura**, no només s'activa.

---

## Exemple 5.10 · Actualitzar un plugin i tornar arrere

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

**Què cal observar.** Tornar a la versió anterior dels **fitxers** és fàcil; si l'actualització va canviar la **base de dades**, també cal restaurar el bolcat previ. Per això sempre hi ha còpia abans d'actualitzar. Després s'anota en el registre de canvis què va fallar i s'espera a la versió següent.

---

## Exemple 5.11 · Les deu pàgines més visitades sense ferramentes extra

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

I els 404 més freqüents, que solen ser enllaços trencats o robots buscant errors:

```bash
awk '$9 == 404 {print $7}' "$LOG" | sort | uniq -c | sort -rn | head -5
```

```text
    230 /wp-login.php.bak
    118 /.env
     74 /phpmyadmin/
      9 /galeria-2025/
```

**Què cal observar.** Només `/galeria-2025/` és un error real (un enllaç trencat que cal redirigir). Els altres són **escàners automàtics** buscant còpies de configuració i taulers: normals en qualsevol web pública i un bon motiu per a no deixar res d'això en el servidor.

---

## Exemple 5.12 · Detectar un atac de força bruta

```bash
grep 'POST /wp-login.php' /var/log/apache2/foguera-access.log \
  | awk '{print $1}' | sort | uniq -c | sort -rn | head
```

```text
   1843 203.0.113.45
     12 192.168.56.1
```

Un filtre de fail2ban per a bloquejar-lo:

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

**Què cal observar.** 1843 intents des d'una IP són un *script*, no una persona. El filtre compta qualsevol `POST` a `wp-login.php` (també els correctes), per això el llindar és generós. `203.0.113.0/24` és un rang reservat per a documentació.

---

## Exemple 5.13 · Conservar els registres el temps just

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

**Què cal observar.** Setmanal amb 26 rotacions són uns **sis mesos**: prou per a investigar un incident i per a les estadístiques, i un termini que es pot justificar davant del RGPD. `create 640 root adm` deixa els registres llegibles només per administradors, perquè contenen IP (dades personals).
