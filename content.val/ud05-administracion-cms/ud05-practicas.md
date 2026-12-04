---
title: "UD05 · Pràctiques"
weight: 3
bookToc: true
---

# UD05 · Pràctiques

{{< ra "RA3:a,b,c,d,e,f,g,h,i" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [5.1 Els rols de la junta](#pràctica-51--els-rols-de-la-junta) | Guiada | ●○○ | 2 | RA3: b |
| [5.2 Plugins per als requisits de la comissió](#pràctica-52--plugins-per-als-requisits-de-la-comissió) | Guiada | ●●○ | 2 | RA3: a, c |
| [5.3 Plantilles amb l'editor del lloc](#pràctica-53--plantilles-amb-leditor-del-lloc) | Guiada | ●○○ | 1,5 | RA3: f |
| [5.4 Còpies de seguretat i restauració](#pràctica-54--còpies-de-seguretat-i-restauració) | Guiada | ●●○ | 2 | RA3: d |
| [5.5 Importar, exportar i sindicar](#pràctica-55--importar-exportar-i-sindicar) | Guiada | ●●○ | 1,5 | RA3: e, g |
| [5.6 Actualitzacions i informes d'accés](#pràctica-56--actualitzacions-i-informes-daccés) | Autònoma | ●●○ | 1 | RA3: h, i |
| [5.7 Pla d'administració de la web](#pràctica-57--pla-dadministració-de-la-web) | Projecte | ●●○ | 1 | RA3: a – i |
| **Total** | | | **11 h** | |

Totes es fan sobre la web de la pràctica 4.7 (`~/foguera-web`, `https://foguera.test`), amb l'àlies `wp='docker compose run --rm wpcli wp'` definit dins d'eixa carpeta.

> [!TIP]
> Abans de començar la unitat, fes una instantània d'`iaw-lab`. Trencaràs i restauraràs coses a propòsit.

---

## Pràctica 5.1 · Els rols de la junta

{{< practica num="5.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA3: b" entorno="iaw-lab · WordPress · WP-CLI" entrega="no" >}}

#### Objectiu

Donar d'alta la junta amb el rol adequat a cada càrrec, crear un perfil a mida i comprovar què veu cadascú.

#### Desenvolupament

{{% steps %}}

1. **Analitza els càrrecs** i decidix el rol de cadascun:

    | Persona | Càrrec | Necessita | Rol |
    |---|---|---|---|
    | `presidencia` | Presidència | Revisar i publicar-ho tot | Editor |
    | `comunicacio` | Comunicació | Publicar notícies i galeries de tots | Editor |
    | `vocal1` | Vocal d'actes | Escriure i publicar les seues cròniques | Autor |
    | `cronista` | Soci cronista | Escriure cròniques que revise comunicació | ? |

2. **Crea els usuaris** (la contrasenya l'enviarà WordPress per correu; en el laboratori, utilitza `--prompt=user_pass`):

    ```bash
    wp user create presidencia presidencia@foguera.test --role=editor --display_name="Presidència" --prompt=user_pass
    wp user create comunicacio comunicacio@foguera.test --role=editor --prompt=user_pass
    wp user create vocal1 vocal1@foguera.test --role=author --prompt=user_pass
    wp user list --fields=user_login,roles
    ```

3. **Perfil a mida** per al cronista: com el col·laborador (no publica), però que puga **pujar fotos**:

    ```bash
    wp role create cronista "Cronista" --clone=contributor
    wp cap add cronista upload_files
    wp cap list cronista
    wp user create cronista cronista@foguera.test --role=cronista --prompt=user_pass
    ```

4. **Prova cada rol** en una finestra privada: quins menús veu, si pot publicar, si pot editar l'entrada d'un altre, si pot entrar en *Extensions*. Anota-ho en una taula.

5. **Baixa d'un membre**: `vocal1` deixa la junta. Elimina'l atribuint el seu contingut a `comunicacio`:

    ```bash
    wp user delete vocal1 --reassign=$(wp user get comunicacio --field=ID)
    ```

{{% /steps %}}

#### Comprovació

- [ ] Només hi ha **un** administrador (`wp user list --role=administrator`).
- [ ] El cronista pot pujar una foto i enviar una crònica a revisió, però no publicar-la.
- [ ] Les entrades de `vocal1` continuen publicades, ara a nom de `comunicacio`.

---

## Pràctica 5.2 · Plugins per als requisits de la comissió

{{< practica num="5.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA3: a, c" entorno="iaw-lab · WordPress · WP-CLI" entrega="no" >}}

#### Objectiu

Cobrir quatre requisits de la comissió amb plugins triats amb criteri i configurats correctament.

#### Desenvolupament

{{% steps %}}

1. **Avalua abans d'instal·lar**. Per a cada requisit, compara dos candidats en el directori oficial (última actualització, instal·lacions actives, valoració, compatibilitat) i busca'ls en una base de dades pública de vulnerabilitats:

    | Requisit | Candidats |
    |---|---|
    | Formulari de contacte | Contact Form 7 · WPForms Lite |
    | Web bilingüe castellà/valencià | Polylang · TranslatePress |
    | Estadístiques sense galetes | Koko Analytics · Independent Analytics |
    | Registre d'activitat | Simple History · WP Activity Log |

2. **Instal·la els triats**, per exemple:

    ```bash
    wp plugin install contact-form-7 polylang koko-analytics simple-history --activate
    wp plugin list --status=active
    ```

3. **Configura** cadascun:
    - **Formulari**: crea el formulari «Contacte» amb nom, correu, assumpte i missatge, i una pregunta de comprovació (o el *quiz* de Contact Form 7) contra el correu brossa. Inserix-lo en la pàgina *Contacte*.
    - **Polylang**: idiomes castellà (per defecte) i valencià; traduïx les pàgines *La comissió* i *Contacte*; afig el selector d'idioma al menú.
    - **Estadístiques**: exclou els usuaris amb sessió iniciada.
    - **Registre d'activitat**: comprova que apareixen els inicis de sessió i els canvis de la pràctica 5.1.

4. **Comprova l'impacte**: torna a mesurar la portada amb `ab -n 300 -c 10` i compara amb la xifra de la pràctica 4.4.

5. **Neteja**: desinstal·la (no només desactives) el plugin que hages provat i descartat.

    ```bash
    wp plugin deactivate --uninstall translatepress-multilingual
    ```

{{% /steps %}}

#### Comprovació

- [ ] El formulari envia (en el laboratori, mira que no dona error; el correu real no ix d'`iaw-lab`).
- [ ] La web es veu en els dos idiomes i el selector funciona.
- [ ] No queda cap plugin desactivat en `wp plugin list`.

---

## Pràctica 5.3 · Plantilles amb l'editor del lloc

{{< practica num="5.3" tipo="Guiada" duracion="1,5 h" nivel="1" ra="RA3: f" entorno="iaw-lab · WordPress · tema de blocs" entrega="no" >}}

#### Objectiu

Donar a la web la imatge de la foguera amb estils globals, plantilles, parts de plantilla i un patró propi, sense tocar codi.

#### Desenvolupament

{{% steps %}}

1. Comprova que utilitzes un tema de blocs (el de sèrie, *Twenty Twenty-Five*) en *Aparença → Temes*.
2. **Estils globals** (*Aparença → Editor → Estils*): paleta amb el roig i el groc de la foguera, tipografia de títols i amplària del contingut.
3. **Parts de plantilla**: capçalera amb el logotip i el menú; peu amb l'adreça del casal, enllaç a la política de privadesa i el selector d'idioma.
4. **Plantilles**: modifica la d'entrada individual per a mostrar la categoria i la data dalt i un bloc «Entrades relacionades» (bloc *Consulta* filtrat per la mateixa categoria) baix. Crea una plantilla personalitzada «Pàgina sense títol» i assigna-la a *Fes-te soci*.
5. **Patró propi** «Fes-te soci»: un grup amb fons de color, un títol, un paràgraf i un botó al formulari. Guarda'l com a patró sincronitzat i utilitza'l en la portada i en dues notícies.
6. **Exporta** el resultat (*Editor → menú ⋮ → Ferramentes → Exporta*) i guarda el ZIP: l'utilitzaràs com a base del tema fill en la UD06.

{{% /steps %}}

#### Comprovació

- [ ] En canviar el text del patró sincronitzat, canvia en totes les pàgines on és.
- [ ] Saps explicar on es guarden estos canvis (pista: `wp post list --post_type=wp_template,wp_template_part,wp_block`).

---

## Pràctica 5.4 · Còpies de seguretat i restauració

{{< practica num="5.4" tipo="Guiada" duracion="2 h" nivel="2" ra="RA3: d" entorno="iaw-lab · WP-CLI · Docker Compose · cron" entrega="no" >}}

#### Objectiu

Automatitzar una còpia diària de la base de dades i de `wp-content`, amb retenció, i **demostrar** que es pot restaurar en una instància nova.

#### Desenvolupament

{{% steps %}}

1. **Script de còpia** `~/bin/copia-foguera.sh`:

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

2. **Programa** la còpia cada nit a les 3:15 amb `crontab -e`:

    ```text
    15 3 * * * $HOME/bin/copia-foguera.sh 2>> $HOME/copies/foguera/errors.log
    ```

3. **Desastre simulat**: esborra una pàgina i una imatge des del tauler.

4. **Restaura en una instància nova**, sense tocar la de producció. En `~/foguera-restaura` copia el `compose.yaml` i el `.env`, canvia el `name:` a `foguera-restaura` i el port a `127.0.0.1:8085:80`:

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

    Amb un túnel SSH (`ssh -L 8085:127.0.0.1:8085 iaw-lab`), comprova en `http://localhost:8085` que la pàgina i la imatge esborrades hi són.

5. **Recupera** la pàgina en producció exportant-la en WXR des de la còpia restaurada i important-la en producció (et servirà d'introducció a la pràctica 5.5), o restaurant la còpia completa si el dany fora més gran.

{{% /steps %}}

#### Comprovació

- [ ] El `cron` ha generat almenys una còpia sense intervenció (mira `copies.log`).
- [ ] La instància restaurada té el contingut d'abans del desastre.
- [ ] Saps quant tarda una restauració completa (és el teu RTO) i quant de contingut com a màxim perdries (el teu RPO).

#### Neteja

```bash
cd ~/foguera-restaura && docker compose down -v
```

#### Ampliació

Envia cada còpia fora d'`iaw-lab` (regla 3-2-1) amb `rsync` a una altra màquina o amb `rclone` a un emmagatzematge d'objectes, xifrada.

---

## Pràctica 5.5 · Importar, exportar i sindicar

{{< practica num="5.5" tipo="Guiada" duracion="1,5 h" nivel="2" ra="RA3: e, g" entorno="iaw-lab · WordPress · WP-CLI · curl" entrega="no" >}}

#### Objectiu

Moure contingut entre llocs en formats distints i publicar i consumir fonts RSS.

#### Desenvolupament

{{% steps %}}

1. **Exporta en WXR** només les notícies:

    ```bash
    wp plugin install wordpress-importer --activate
    docker compose run --rm -T wpcli wp export --post_type=post --category=noticies --stdout > noticies.xml
    grep -c '<item>' noticies.xml
    ```

    El contenidor de `wpcli` s'esborra en acabar (`--rm`), per això el fitxer es trau per l'eixida estàndard (`--stdout`) i es redirigix a un fitxer d'`iaw-lab`. Obri'l i localitza un `<item>`, el seu `<wp:post_type>` i les referències a imatges.

2. **Importa usuaris des de CSV**. Crea `socis-web.csv`:

    ```text
    user_login,user_email,display_name,role
    maria.pastor,maria.pastor@example.com,Maria Pastor,subscriber
    hugo.navarro,hugo.navarro@example.com,Hugo Navarro,subscriber
    ```

    ```bash
    docker compose run --rm -T wpcli wp user import-csv - < socis-web.csv
    ```

3. **Sindicació d'eixida**: consulta les fonts de la teua web.

    ```bash
    curl -sk https://foguera.test/feed/ | head -30
    curl -sk https://foguera.test/category/noticies/feed/ | grep -c '<item>'
    curl -sk 'https://foguera.test/wp-json/wp/v2/posts?per_page=3&_fields=title,link,date'
    ```

    Obri la font en un lector de RSS (Thunderbird, per exemple) i subscriu-t'hi.

4. **Sindicació d'entrada**: afig en la barra lateral o en el peu de la portada un bloc **RSS** amb les últimes notícies d'una font externa (per exemple, la de la web de l'Ajuntament o de la Federació de Fogueres, o la font de la web d'un company o companya de l'aula).

5. **Exporta el contingut de l'API** a JSON per a una altra aplicació:

    ```bash
    curl -sk 'https://foguera.test/wp-json/wp/v2/pages?_fields=id,slug,title' > pagines.json
    ```

{{% /steps %}}

#### Comprovació

- [ ] El WXR conté només les notícies (compta els `<item>`).
- [ ] Els dos socis apareixen com a subscriptors.
- [ ] La portada mostra les notícies d'una font externa.

---

## Pràctica 5.6 · Actualitzacions i informes d'accés

{{< practica num="5.6" tipo="Autónoma" duracion="1 h" nivel="2" ra="RA3: h, i" entorno="iaw-lab · WP-CLI · GoAccess · Apache" entrega="ud05/p5_6.md" >}}

#### Encàrrec

1. **Actualitzacions**: seguint el procediment de la secció 7 de la teoria (còpia → proves → producció → comprovació), actualitza el nucli, els plugins, els temes i les traduccions. Si no hi ha res pendent, instal·la una versió anterior d'un plugin (`wp plugin install contact-form-7 --version=X.Y --force`) per a practicar. Documenta cada pas i el resultat.
2. **Informe d'accessos**: instal·la GoAccess en `iaw-lab` i genera un informe HTML del registre d'Apache de la web:

    ```bash
    sudo apt install -y goaccess
    sudo goaccess /var/log/apache2/foguera-access.log --log-format=COMBINED -o ~/informe-foguera.html
    ```

    Publica'l **només** en `https://socis.foguera.test/informes/` (xarxa del laboratori, rol `admin` o autenticació bàsica), mai en la web pública.
3. Respon amb les dades de l'informe: pàgines més visitades, codis 404 més freqüents, navegadors, i si hi ha peticions sospitoses a `wp-login.php` o `xmlrpc.php`.
4. Compara el que diu GoAccess amb el que diuen les estadístiques del plugin de la pràctica 5.2 i explica les diferències (robots, usuaris amb sessió, memòria cau).
5. Comprova la configuració de `logrotate` d'Apache: quant de temps es guarden els registres i si és coherent amb el RGPD.

---

## Pràctica 5.7 · Pla d'administració de la web

{{< practica num="5.7" tipo="Proyecto" duracion="1 h" nivel="2" ra="RA3: a, b, c, d, e, f, g, h, i" entorno="iaw-lab · WordPress" entrega="ud05/README.md" >}}

#### Objectiu

Deixar per escrit **com s'administra** la web perquè la pròxima junta (o la pròxima persona tècnica) puga fer-ho sense tu.

#### Contingut del document

| Apartat | Què inclou |
|---|---|
| Usuaris i rols | Taula càrrec → usuari → rol; perfil `cronista`; procediment d'alta i baixa; 2FA obligatori |
| Plugins | Taula requisit → plugin → versió → justificació; criteris per a afegir-ne un de nou |
| Disseny | Què s'ha canviat en l'editor del lloc i com exportar-ho |
| Còpies | Què es copia, quan, on, retenció, com es restaura (amb el temps mesurat) |
| Importació, exportació i sindicació | Fonts RSS de la web, formats d'exportació, font externa integrada |
| Actualitzacions | Procediment i calendari (setmanal / mensual) |
| Informes | On es consulten les visites i l'activitat, i qui els pot veure |
| Registre de canvis | Data, persona, canvi, motiu |

> [!TIP]
> Escriu-lo pensant en algú de la junta que **no és informàtic**. Si una tasca només la pot fer qui sap Docker, indica-ho clarament.
