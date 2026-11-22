---
title: "UD07 · Teoria"
weight: 1
bookToc: true
---

# UD07 · Ofimàtica web

## Resum del tema

L'ofimàtica web trasllada al navegador el que abans feien els programes d'escriptori —documents, fulls de càlcul, presentacions, calendari, correu— i li afig el que l'escriptori no tenia: **accés des de qualsevol lloc** i **treball simultani** de diverses persones sobre el mateix document. Una organització pot contractar-la com a servei o **allotjar-la en el seu propi servidor**. Esta unitat tracta de la segona opció: com s'instal·la, s'integra en una intranet, es gestionen els comptes, es protegix i es documenta.

{{< ra "RA4:a,b,c,d,e,f,g,h" >}}

### Objectius d'aprenentatge

- Reconéixer la utilitat de l'ofimàtica web i classificar les solucions existents.
- Instal·lar una suite autoallotjada (Nextcloud + Collabora Online) i integrar-la en una intranet.
- Gestionar comptes, grups, quotes i espais compartits.
- Aplicar criteris de seguretat en l'accés i en la compartició de la informació.
- Organitzar el treball cooperatiu i documentar-ne l'ús i l'administració.

---

## 1. Utilitat de l'ofimàtica web (CA RA4.a)

| Avantatge | Per a la comissió |
|---|---|
| Sense instal·lar res, des de qualsevol dispositiu | La junta treballa des de casa, el casal o el mòbil |
| **Una sola versió** de cada document | S'ha acabat «acta_v3_final_BONA.docx» |
| Edició **simultània** amb comentaris i versions | El pressupost el revisen tresoreria i presidència alhora |
| Permisos per persona i grup | Cada comissió veu el que és seu |
| Còpies centralitzades | Si es perd un mòbil, no es perden les fotos |

| Inconvenient o risc | Com es mitiga |
|---|---|
| Depén de la connexió i del servidor | Clients de sincronització amb còpia local |
| Dades personals en un servidor | Allotjament propi o proveïdor amb garanties (RGPD), xifratge, control d'accés |
| Dependència del proveïdor (*lock-in*) | Formats oberts (ODF) i possibilitat d'exportar |
| Un únic punt d'atac | 2FA, actualitzacions, auditoria |

---

## 2. Classificació de les aplicacions (CA RA4.b)

### 2.1 Per model de desplegament

| Model | Exemples | Dades | Llicència | Administració |
|---|---|---|---|---|
| **SaaS** (servei d'un proveïdor) | Google Workspace, Microsoft 365, Zoho Workplace | En els servidors del proveïdor | Propietària, per subscripció | Mínima: el proveïdor ho fa quasi tot |
| **Autoallotjada** (en el teu servidor) | **Nextcloud** + Collabora Online o ONLYOFFICE, CryptPad, Etherpad | En el teu servidor | Lliure (AGPL) amb suport comercial opcional | Tota: instal·lació, còpies, actualitzacions |
| **Autoallotjada gestionada** | Nextcloud o Collabora en un proveïdor europeu | En el proveïdor triat | Lliure + contracte de servei | Compartida |

> [!IMPORTANT]
> Amb el RGPD, allotjar dades personals (i les d'una foguera inclouen menors) en un proveïdor implica un **contracte d'encàrrec de tractament** i, si el proveïdor transferix dades fora de l'Espai Econòmic Europeu, garanties addicionals. Moltes administracions i centres educatius opten per solucions autoallotjades precisament per esta **sobirania de les dades**.

### 2.2 Per funcionalitat

| Funció | En Nextcloud | Equivalent SaaS |
|---|---|---|
| Fitxers i sincronització | *Files* + clients d'escriptori i mòbil | Google Drive, OneDrive |
| Documents, fulls, presentacions | **Collabora Online** o ONLYOFFICE (integrats) | Docs, Word en línia |
| Calendari i contactes | *Calendar*, *Contacts* (CalDAV, CardDAV) | Google Calendar, Outlook |
| Tasques i taulers | *Deck*, *Tasks* | Trello, Planner |
| Xat i videotrucada | *Talk* | Meet, Teams |
| Formularis i enquestes | *Forms*, *Polls* | Google Forms, Microsoft Forms |
| Notes i wiki | *Notes*, *Collectives* | Keep, OneNote |
| Correu | *Mail* (client IMAP) | Gmail, Outlook |

---

## 3. Arquitectura de Nextcloud amb Collabora

```mermaid
flowchart LR
    N[Navegador o<br/>client d'escriptori] -- "https://nuvol.foguera.test" --> AP[Apache iaw-lab<br/>TLS · intermediari invers]
    N -- "https://office.foguera.test<br/>(editor, WebSocket)" --> AP
    AP --> NC[Nextcloud<br/>PHP · Apache]
    AP --> CO[Collabora Online<br/>CODE]
    NC --> DB[(MariaDB)]
    NC --> R[(Redis<br/>memòria cau i bloquejos)]
    NC --> D[/Dades dels usuaris<br/>volum/]
    CR[cron<br/>cada 5 min] --> NC
    CO <-- "WOPI (xarxa interna)" --> NC
```

| Component | Funció |
|---|---|
| **Nextcloud** | Aplicació PHP: usuaris, fitxers, comparticions, aplicacions |
| **MariaDB** | Metadades: usuaris, comparticions, calendaris, activitat (els fitxers no) |
| **Redis** | Memòria cau i bloqueig de fitxers perquè dos processos no escriguen alhora |
| **cron** | Tasques en segon pla: neteja, previsualitzacions, notificacions |
| **Collabora Online** | Motor de LibreOffice en el servidor; el navegador només rep la imatge del document i envia les pulsacions |
| **WOPI** | Protocol amb què l'editor demana el fitxer a Nextcloud i li torna els canvis |

---

## 4. Instal·lació (CA RA4.c)

Les maneres habituals són el paquet manual sobre LAMP (com WordPress en la pràctica 4.1), la imatge **oficial** de Docker (la del projecte) o *Nextcloud All-in-One*, que ho gestiona tot amb un contenidor mestre. La ferramenta d'administració en línia d'ordres és **`occ`**:

```bash
docker compose exec -u www-data app php occ status
docker compose exec -u www-data app php occ app:list
docker compose exec -u www-data app php occ user:list
```

Després d'instal·lar es revisa *Configuració d'administració → Visió general*: Nextcloud comprova la configuració (HTTPS, capçaleres, memòria cau, cron, versions de PHP) i avisa del que falta.

---

## 5. Integració en una intranet (CA RA4.d)

Integrar és que la ferramenta **forme part** de la resta de serveis de l'organització, no que siga una illa.

| Aspecte | Com |
|---|---|
| **Nom i HTTPS** | `nuvol.foguera.test` darrere de l'intermediari invers, amb `trusted_domains`, `overwriteprotocol` i `trusted_proxies` |
| **Accés només des de la xarxa interna** (si es vol) | `Require ip` en Apache o en el tallafoc; accés extern per VPN |
| **Comptes comuns** | Connexió amb un directori **LDAP** o Active Directory (aplicació *LDAP user and group backend*) o inici de sessió únic (SAML, OpenID Connect) |
| **Clients d'escriptori i mòbil** | Sincronització de carpetes; **WebDAV** per a muntar l'espai com una unitat de xarxa |
| **Calendari i contactes** | **CalDAV** i **CardDAV**, que lligen Thunderbird, el mòbil, macOS… |
| **Altres aplicacions web** | Enllaços des de la web (WordPress), fonts RSS, API REST, automatitzacions (n8n té nodes de Nextcloud) |
| **Correu** | Servidor SMTP per a notificacions i restablir contrasenyes |

> [!NOTE]
> «Integració d'aplicacions heterogènies» vol dir açò: que un calendari creat en el navegador aparega en el mòbil, que una carpeta del servidor es veja en l'explorador de fitxers i que l'usuari de la intranet siga el mateix que el d'altres serveis.

---

## 6. Gestió de comptes (CA RA4.e)

| Tasca | Interfície | `occ` |
|---|---|---|
| Crear usuari | *Comptes → Compte nou* | `user:add --display-name="Maria" --group=junta maria` |
| Grup | *Comptes → Grups* | `group:add tresoreria`, `group:adduser tresoreria maria` |
| Quota d'espai | Columna *Quota* | `user:setting maria files quota "5 GB"` |
| Administrador d'un grup | *Comptes → Administra grups* | — (delegar la gestió del seu grup) |
| Desactivar (baixa temporal) | *Desactiva* | `user:disable maria` |
| Eliminar | *Elimina* (esborra els seus fitxers) | `user:delete maria` |
| Traspassar fitxers abans d'eliminar | — | `files:transfer-ownership maria secretaria` |

Els **espais compartits per equips** es creen amb l'aplicació **Team folders** (abans *Group folders*): una carpeta que pertany a un grup, no a una persona, amb quota i permisos propis. Així, si algú deixa la junta, els documents de la junta s'hi queden.

---

## 7. Seguretat en l'accés (CA RA4.f)

| Mesura | On |
|---|---|
| **2FA obligatori** per a administradors i per a la junta | Aplicació *Two-Factor TOTP* + *Seguretat → Aplicació obligatòria de 2FA* per grups |
| Política de contrasenyes | Aplicació *Password policy*: longitud, comprovació contra contrasenyes filtrades |
| Protecció contra força bruta | Integrada (retarda els intents fallits per IP) |
| **Comparticions controlades** | *Configuració → Compartició*: enllaços públics amb **contrasenya obligatòria** i **caducitat**; limitar amb qui es pot compartir |
| Sessions i dispositius | *Configuració personal → Seguretat*: revocar sessions i contrasenyes d'aplicació |
| Xifratge | En trànsit (HTTPS) sempre; **xifratge en el servidor** opcional (protegix davant d'emmagatzematge extern, no davant de l'administrador; complica còpies i recuperació) |
| Auditoria | Aplicació *Auditing / Logging*: qui accedix, compartix o esborra què |
| Actualitzacions | Nextcloud i les seues aplicacions (`occ update:check`, `occ app:update --all`) |
| Còpies | **Base de dades + carpeta de dades + `config.php`**, en mode manteniment (`occ maintenance:mode --on`) |

> [!CAUTION]
> Un enllaç públic sense contrasenya ni caducitat a la carpeta «Socis» és una filtració de dades personals esperant a ocórrer. Configura per defecte **contrasenya obligatòria** i **caducitat** en els enllaços públics.

---

## 8. Treball cooperatiu (CA RA4.g)

| Funcionalitat | Ús en la comissió |
|---|---|
| Compartir amb persones i grups, amb permisos (veure, editar, tornar a compartir, esborrar) | La carpeta «Junta» amb el grup `junta` |
| **Edició simultània** amb Collabora | Acta redactada alhora per secretaria i presidència |
| Comentaris i **mencions** (`@maria`) | Demanar una revisió sobre un fitxer concret |
| **Versions** | Recuperar el pressupost d'ahir |
| Paperera | Recuperar un fitxer esborrat (amb retenció configurable) |
| Activitat | Què ha canviat i qui |
| Deck | Tauler de tasques de la plantà |
| Calendari compartit | Calendari de la junta, visible en els mòbils |

---

## 9. Documentació d'ús i gestió (CA RA4.h)

S'escriuen **dos documents** distints, perquè el públic és distint:

| Manual | Per a qui | Contingut |
|---|---|---|
| **D'ús** | La junta i els socis | Primer accés i 2FA, pujar i compartir fitxers, editar alhora, calendari en el mòbil, què fer si es perd el mòbil (codis de recuperació) |
| **D'administració** | Qui administre | Arquitectura, instal·lació, `config.php` rellevant, usuaris i grups, política de comparticions, còpies i restauració, actualitzacions, registres i auditoria, incidències |

> [!TIP]
> Un bon manual d'ús cap en dues pàgines, amb captures, i respon a les preguntes que de veritat es fan. Passa'l a algú que no haja utilitzat mai Nextcloud i corregix on s'entrebanque.

---

## 10. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| «Accés a través d'un domini no fiable» | El nom no és en `trusted_domains` | `occ config:system:set trusted_domains 1 --value=nuvol.foguera.test` |
| Bucles de redirecció o enllaços `http://` | Nextcloud no sap que està darrere d'un intermediari HTTPS | `overwriteprotocol`, `overwrite.cli.url`, `trusted_proxies` |
| Avisos en *Visió general* (capçaleres, memòria cau, cron) | Configuració incompleta | Seguir cada avís; `occ background:cron` |
| «Failed to load Collabora Online» | Nextcloud no arriba a Collabora o el navegador no arriba a `office.foguera.test` | Revisar `wopi_url`, `public_wopi_url`, l'intermediari amb WebSocket i `aliasgroup1` |
| No puja fitxers grans | Límit de pujada de PHP o de l'intermediari | `PHP_UPLOAD_LIMIT` en la imatge; `LimitRequestBody` en Apache |
| Fitxers que «no apareixen» després de copiar-los a mà en el volum | Nextcloud no els té indexats | `occ files:scan --all` |

## 11. Resum

- L'ofimàtica web dona accés des de qualsevol lloc i edició simultània; es pot contractar (SaaS) o allotjar (Nextcloud + Collabora).
- L'elecció depén de la funcionalitat, la llicència, el cost i **on queden les dades**.
- Nextcloud: PHP + MariaDB + Redis + cron; Collabora edita els documents en el servidor i parla amb Nextcloud per WOPI.
- Integració: intermediari HTTPS, LDAP o SSO, WebDAV, CalDAV/CardDAV, API.
- Comptes amb grups, quotes i carpetes d'equip; seguretat amb 2FA obligatori, comparticions amb contrasenya i caducitat, auditoria, còpies i actualitzacions.
- Dos manuals: d'ús i d'administració.

## 12. Autoavaluació

{{< quiz >}}
- q: "Quin avantatge principal té una suite autoallotjada enfront d'un SaaS per a una associació amb dades de menors?"
  options: ["És sempre més barata", "El control d'on són les dades i de qui hi accedix", "No necessita còpies de seguretat", "No cal actualitzar-la"]
  answer: 1
  explain: "La sobirania de les dades és l'argument principal. A canvi, l'administració (còpies, actualitzacions, seguretat) és responsabilitat pròpia."
- q: "Quin protocol permet que el calendari de la junta aparega en el mòbil?"
  options: ["WOPI", "CalDAV", "SMTP", "RSS"]
  answer: 1
  explain: "CalDAV sincronitza calendaris; CardDAV, contactes; WebDAV, fitxers. WOPI és el protocol entre Nextcloud i l'editor de documents."
- q: "Una persona deixa la junta. Com s'evita perdre els documents de la junta que va pujar ella?"
  options: ["No es pot, cal demanar-li que els torne a pujar", "Utilitzant carpetes d'equip que pertanyen al grup, o traspassant els seus fitxers abans d'eliminar el compte", "Desactivant el cron", "Canviant-li la contrasenya"]
  answer: 1
  explain: "Les carpetes d'equip no depenen d'una persona; per al que és personal, `files:transfer-ownership`."
- q: "Quina configuració d'enllaços públics és la més adequada per a la carpeta de fotos d'un acte?"
  options: ["Enllaç públic permanent sense contrasenya", "Enllaç amb contrasenya i data de caducitat, només lectura", "Enllaç amb permís d'edició per a qualsevol", "Desactivar Nextcloud"]
  answer: 1
  explain: "Contrasenya i caducitat limiten el dany si l'enllaç circula més del compte; només lectura evita que algú esborre fitxers o en puge."
- q: "Què cal incloure en una còpia de seguretat de Nextcloud?"
  options: ["Només la carpeta de dades", "Només la base de dades", "La base de dades, la carpeta de dades i `config.php`, en mode manteniment", "Només el contenidor de Collabora"]
  answer: 2
  explain: "Els fitxers són en la carpeta de dades, però qui els compartix i les seues versions són en la base de dades, i `config.php` té els secrets de la instància."
{{< /quiz >}}

## Referències

- [Nextcloud Administration Manual](https://docs.nextcloud.com/server/latest/admin_manual/) · [Reverse proxy](https://docs.nextcloud.com/server/latest/admin_manual/configuration_server/reverse_proxy_configuration.html) · [occ](https://docs.nextcloud.com/server/latest/admin_manual/occ_command.html)
- [Imatge oficial de Nextcloud](https://github.com/nextcloud/docker)
- [Collabora Online: integració amb Nextcloud](https://sdk.collaboraonline.com/docs/installation/index.html) · [CODE en Docker](https://sdk.collaboraonline.com/docs/installation/CODE_Docker_image.html)
- [Nextcloud User Manual](https://docs.nextcloud.com/server/latest/user_manual/ca/)
- [AEPD: Guia per a clients que contracten serveis de cloud computing](https://www.aepd.es/guias/guia-cloud-clientes.pdf)
