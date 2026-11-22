---
title: "UD07 · Pràctiques"
weight: 2
bookToc: true
---

# UD07 · Pràctiques

{{< ra "RA4:a,b,c,d,e,f,g,h" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [7.1 Nextcloud darrere de l'intermediari](#pràctica-71--nextcloud-darrere-de-lintermediari) | Guiada | ●●○ | 2 | RA4: c, d |
| [7.2 Comptes, grups i carpetes d'equip](#pràctica-72--comptes-grups-i-carpetes-dequip) | Guiada | ●○○ | 1,5 | RA4: e |
| [7.3 Collabora i edició conjunta](#pràctica-73--collabora-i-edició-conjunta) | Guiada | ●●● | 1,5 | RA4: c, d, g |
| [7.4 Seguretat de l'accés i de les comparticions](#pràctica-74--seguretat-de-laccés-i-de-les-comparticions) | Guiada | ●●○ | 1 | RA4: f |
| [7.5 Integració amb altres clients](#pràctica-75--integració-amb-altres-clients) | Autònoma | ●●○ | 1 | RA4: b, d, g |
| [7.6 Pràctica final: la intranet de FogueraAlacant](#pràctica-76--pràctica-final-la-intranet-de-fogueraalacant) | Projecte | ●●● | 1 | RA4: a – h |
| **Total** | | | **8 h** | |

---

## Pràctica 7.1 · Nextcloud darrere de l'intermediari

{{< practica num="7.1" tipo="Guiada" duracion="2 h" nivel="2" ra="RA4: c, d" entorno="iaw-lab · Docker Compose · Nextcloud · Apache" entrega="no" >}}

#### Objectiu

Instal·lar Nextcloud amb MariaDB, Redis i cron en contenidors i publicar-lo en `https://nuvol.foguera.test` darrere d'Apache, sense avisos en la visió general.

#### Desenvolupament

{{% steps %}}

1. **Prepara el projecte** amb els fitxers de la [pàgina del projecte](/guia/proyecto-foguera/):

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

3. **Comprova amb `occ`**:

    ```bash
    alias occ='docker compose exec -u www-data app php occ'
    occ status
    occ config:system:get trusted_domains
    occ config:system:get overwriteprotocol
    occ background:cron
    ```

4. **Ajustos recomanats** que sol demanar la visió general:

    ```bash
    occ config:system:set default_phone_region --value=ES
    occ config:system:set maintenance_window_start --type=integer --value=1
    occ maintenance:repair --include-expensive
    occ db:add-missing-indices
    ```

5. Entra en `https://nuvol.foguera.test` amb l'administrador del `.env` i revisa **Configuració d'administració → Visió general**. Anota cada avís i com el resols.

{{% /steps %}}

#### Comprovació

- [ ] Nextcloud carrega amb el cadenat i sense bucles de redirecció.
- [ ] La visió general diu «Totes les comprovacions superades» o només queden avisos que saps justificar.
- [ ] *Configuració d'administració → Configuració bàsica → Treballs en segon pla* mostra **Cron** amb una execució recent.

#### Problemes habituals

- **«Accés a través d'un domini no fiable»**: revisa `NEXTCLOUD_TRUSTED_DOMAINS` en el `compose.yaml` i l'eixida d'`occ config:system:get trusted_domains`.
- La instal·lació automàtica només ocorre la primera vegada amb el volum buit: si canvies variables després, aplica-les amb `occ`.

---

## Pràctica 7.2 · Comptes, grups i carpetes d'equip

{{< practica num="7.2" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA4: e" entorno="iaw-lab · Nextcloud · occ" entrega="no" >}}

#### Objectiu

Organitzar els comptes de la comissió amb grups, quotes, administració delegada i carpetes que pertanyen al grup i no a les persones.

#### Desenvolupament

{{% steps %}}

1. **Grups**:

    ```bash
    for g in junta tresoreria secretaria comissio-actes; do occ group:add "$g"; done
    occ group:list
    ```

2. **Comptes** (demana la contrasenya amb `--password-from-env` per a no deixar-la en l'historial):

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

3. **Quotes**: 5 GB per a la junta, 2 GB per a la resta.

    ```bash
    for u in presidencia tresorer secretaria; do occ user:setting "$u" files quota "5 GB"; done
    occ user:setting vocal1 files quota "2 GB"
    ```

4. **Carpetes d'equip**: instal·la l'aplicació i crea una carpeta per grup.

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

    > Si `occ app:install groupfolders` no la troba, busca-la en *Aplicacions* per «Team folders» (nom actual) i utilitza l'identificador que mostre.

5. **Administració delegada**: fes `secretaria` administradora del grup `comissio-actes` (*Comptes → edita el grup*) i comprova que pot donar d'alta vocals en eixe grup i en cap altre.

6. **Baixa**: `vocal1` deixa la comissió. Traspassa els seus fitxers i desactiva'l:

    ```bash
    occ files:transfer-ownership vocal1 secretaria
    occ user:disable vocal1
    ```

{{% /steps %}}

#### Comprovació

- [ ] `tresorer` pot escriure en «Tresoreria»; `presidencia` la veu però no la pot modificar.
- [ ] Les carpetes d'equip no compten en la quota personal.
- [ ] `vocal1` no pot iniciar sessió i els seus fitxers són en el compte de `secretaria`.

---

## Pràctica 7.3 · Collabora i edició conjunta

{{< practica num="7.3" tipo="Guiada" duracion="1,5 h" nivel="3" ra="RA4: c, d, g" entorno="iaw-lab · Collabora Online (CODE) · Nextcloud · Apache" entrega="no" >}}

#### Objectiu

Integrar l'editor de documents en Nextcloud i redactar una acta entre dues persones alhora, amb comentaris i versions.

#### Desenvolupament

{{% steps %}}

1. **Arranca Collabora** i comprova que respon:

    ```bash
    docker compose up -d collabora
    docker compose logs collabora | tail -20
    curl -s http://127.0.0.1:9980/hosting/discovery | head -c 300
    ```

2. **Host virtual** `/etc/apache2/sites-available/office.conf`, amb suport de WebSocket:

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

3. **Connecta Nextcloud amb Collabora**. Nextcloud parla amb Collabora per la xarxa interna de Docker i li diu al navegador que utilitze `https://office.foguera.test`:

    ```bash
    occ app:install richdocuments
    occ config:app:set richdocuments wopi_url        --value=http://collabora:9980
    occ config:app:set richdocuments public_wopi_url --value=https://office.foguera.test
    occ config:app:set richdocuments wopi_callback_url --value=http://app
    occ richdocuments:activate-config
    ```

    > Els noms d'estes opcions poden canviar entre versions de l'aplicació *Nextcloud Office*: si algun no existix, consulta'n la documentació i configura el mateix des de *Configuració d'administració → Office*.

4. **Edició conjunta**: amb `secretaria` crea en «Junta» un document `Acta 2027-03-01.odt` amb la plantilla de l'acta (ordre del dia, assistents, acords). Obri'l alhora amb `presidencia` en un altre navegador:
    - Escriviu alhora en apartats distints: cadascú veu el cursor de l'altre.
    - Deixa un **comentari** mencionant `@tresorer` en l'apartat del pressupost.
    - Tanca i comprova les **versions** del fitxer; restaura l'anterior i torna a l'última.

5. Crea també un full de càlcul «Pressupost 2027.ods» en «Tresoreria» i comprova que `presidencia` pot obrir-lo però no modificar-lo.

{{% /steps %}}

#### Comprovació

- [ ] Els documents s'obrin dins de Nextcloud, sense descarregar-los.
- [ ] Dues persones editen alhora i es veuen.
- [ ] El comentari genera una notificació a `tresorer`.

#### Problemes habituals

- **«Failed to load Nextcloud Office»**: obri les ferramentes del navegador. Si falla `office.foguera.test`, és l'intermediari o el certificat; si l'editor carrega però no el document, és la connexió WOPI interna (`wopi_callback_url`, `aliasgroup1`).

---

## Pràctica 7.4 · Seguretat de l'accés i de les comparticions

{{< practica num="7.4" tipo="Guiada" duracion="1 h" nivel="2" ra="RA4: f" entorno="iaw-lab · Nextcloud · occ" entrega="no" >}}

#### Objectiu

Aplicar la política de seguretat de la comissió: doble factor obligatori per a la junta, contrasenyes robustes, comparticions públiques controlades i registre d'auditoria.

#### Desenvolupament

{{% steps %}}

1. **Doble factor obligatori** per al grup `junta` i el grup `admin`:

    ```bash
    occ app:install twofactor_totp
    occ twofactorauth:enforce --on --group=junta --group=admin
    occ twofactorauth:state presidencia
    ```

    Inicia sessió amb `presidencia`: t'obliga a configurar TOTP abans de continuar. Guarda els codis de recuperació.

2. **Política de contrasenyes**: en *Configuració d'administració → Seguretat*, longitud mínima 12 i comprovació contra contrasenyes filtrades.

3. **Comparticions**: en *Configuració d'administració → Compartició*:
    - Enllaços públics amb **contrasenya obligatòria**.
    - **Data de caducitat** per defecte de 15 dies i obligatòria.
    - No permetre als usuaris pujar fitxers mitjançant enllaços públics (llevat que s'active a propòsit).

    Comprova que `secretaria` no pot crear un enllaç a «Junta/Actes» sense contrasenya.

4. **Auditoria**:

    ```bash
    occ app:enable admin_audit
    occ config:app:set admin_audit logfile --value=/var/www/html/data/audit.log
    docker compose exec app tail -f /var/www/html/data/audit.log
    ```

    Inicia sessió, compartix un fitxer i esborra'l, i localitza cada acció en el registre.

5. **Còpia de seguretat** (en mode manteniment):

    ```bash
    occ maintenance:mode --on
    docker compose exec -T db sh -c 'mariadb-dump -u nextcloud -p"$MARIADB_PASSWORD" --single-transaction nextcloud' > nc-bd.sql
    docker compose exec -T app tar czf - -C /var/www/html config data > nc-fitxers.tgz
    occ maintenance:mode --off
    ls -lh nc-*
    ```

{{% /steps %}}

#### Comprovació

- [ ] Ningú de la junta no entra sense segon factor.
- [ ] Cap enllaç públic no es pot crear sense contrasenya i sense caducitat.
- [ ] El registre d'auditoria mostra qui va compartir i esborrar què.
- [ ] Tens una còpia de base de dades i fitxers feta amb el servei en manteniment.

---

## Pràctica 7.5 · Integració amb altres clients

{{< practica num="7.5" tipo="Autónoma" duracion="1 h" nivel="2" ra="RA4: b, d, g" entorno="iaw-lab · Nextcloud · Thunderbird · client d'escriptori · mòbil" entrega="ud07/p7_5.md + captures" >}}

#### Encàrrec

Demostra que la intranet s'integra amb aplicacions distintes:

1. **Calendari compartit** «Junta» amb els actes de l'any, compartit amb el grup `junta`, i subscrit per **CalDAV** des de Thunderbird o des del mòbil.
2. **Fitxers** de la carpeta «Junta» en l'escriptori: amb el **client de sincronització** de Nextcloud o muntant la carpeta per **WebDAV** (en Linux, `davs://nuvol.foguera.test/remote.php/dav/files/USUARIO/` en el gestor de fitxers).
3. **Tauler Deck** «Plantà 2027» amb tres columnes (Pendent, En marxa, Fet), targetes assignades a diversos usuaris i dates de venciment.
4. **Enllaç des de la web**: en el menú de WordPress, un element «Intranet» que porte a `https://nuvol.foguera.test`, i en Nextcloud, la font RSS de notícies de la web en l'aplicació *News* o en el tauler principal.
5. **Comparativa**: una taula amb una alternativa SaaS a cadascuna d'estes funcions, el seu model de llicència i on es guarden les dades.

Si el clúster té un servidor LDAP del mòdul d'Administració de Sistemes Operatius, connecta-hi Nextcloud (aplicació *LDAP user and group backend*) com a ampliació.

---

## Pràctica 7.6 · Pràctica final: la intranet de FogueraAlacant

{{< practica num="7.6" tipo="Proyecto" duracion="1 h" nivel="3" ra="RA4: a, b, c, d, e, f, g, h" entorno="iaw-lab · Nextcloud · Collabora · Apache" entrega="ud07/ + defensa oral" >}}

#### Objectiu

Lliurar la intranet de la comissió funcionant i documentada, i **defendre** el projecte complet del mòdul.

#### Lliurament

| Part | Contingut |
|---|---|
| Justificació | Utilitat per a la comissió i comparativa SaaS enfront d'autoallotjat (funcions, llicència, cost, dades) |
| Instal·lació | `compose.yaml` (sense `.env`), hosts virtuals d'Apache, resultat de la visió general |
| Comptes | Grups, comptes, quotes, carpetes d'equip, administració delegada, procediment d'alta i baixa |
| Seguretat | 2FA, contrasenyes, comparticions, auditoria, còpies i actualitzacions |
| Integració | Calendari, WebDAV o client, Deck, enllaç amb la web |
| **Manual d'ús** | Dues pàgines per a la junta, amb captures |
| **Manual d'administració** | El de la secció 9 de la teoria |

#### Defensa oral (15 minuts)

En la defensa recorres **tot el projecte FogueraAlacant**: el servidor (UD01), l'aplicació de socis (UD02 – UD03), la web (UD04 – UD06) i la intranet (UD07). El tribunal et demanarà que faces en directe alguna operació (donar d'alta un usuari en l'aplicació i en la intranet, restaurar una còpia, explicar un fragment de codi o de configuració, localitzar un error en els registres).

> [!IMPORTANT]
> Abans de la defensa: instantània d'`iaw-lab`, tots els serveis en marxa (`docker compose ps` en cada projecte, `systemctl status apache2 php8.4-fpm mariadb`) i el repositori `iaw-<alumne>` al dia.
