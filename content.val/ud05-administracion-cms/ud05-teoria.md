---
title: "UD05 · Teoria"
weight: 1
bookToc: true
---

# UD05 · Administrar gestors de continguts

## Resum del tema

Instal·lar un CMS porta una vesprada; administrar-lo dura anys. L'administració consistix a mantindre quatre coses sota control: **qui** pot fer **què** (usuaris i rols), **quin codi** s'executa (plugins, temes i actualitzacions), **que les dades no es perden** (còpies, importació i exportació) i **què està passant** (registres, estadístiques, auditoria). Els exemples són de WordPress, però els conceptes s'apliquen igual a Joomla, Drupal o Moodle.

{{< ra "RA3:a,b,c,d,e,f,g,h,i" >}}

### Objectius d'aprenentatge

- Crear usuaris amb el rol adequat i definir perfils a mida amb el mínim privilegi.
- Seleccionar, integrar i configurar plugins segons requisits, amb criteris de seguretat.
- Gestionar temes, plantilles i parts de plantilla.
- Planificar, automatitzar i **provar** còpies de seguretat.
- Importar i exportar continguts en formats distints i integrar sindicació.
- Actualitzar de manera segura i obtindre informes d'accés i d'activitat.

---

## 1. Usuaris, rols i capacitats (CA RA3.b)

WordPress assigna a cada usuari un **rol**, i cada rol és un conjunt de **capacitats** (*capabilities*): `edit_posts`, `publish_posts`, `manage_options`, `install_plugins`…

| Rol | Què pot fer | En la foguera |
|---|---|---|
| **Administrador** | Tot: configuració, plugins, temes, usuaris | Tu i, com a molt, una persona de la junta |
| **Editor** | Publicar i editar qualsevol entrada i pàgina, moderar comentaris | Secretaria i responsable de comunicació |
| **Autor** | Publicar i editar **les seues** entrades, pujar mèdia | Vocals que escriuen cròniques |
| **Col·laborador** | Escriure les seues entrades, però **no publicar-les** (les revisa un editor) | Socis que envien una crònica puntual |
| **Subscriptor** | Només llegir i editar el seu perfil | Socis amb àrea privada (si n'hi haguera) |

> [!IMPORTANT]
> **Mínim privilegi** també ací: la majoria de la junta no necessita ser administradora. Un administrador pot instal·lar un plugin, i un plugin pot fer *qualsevol cosa* en el servidor. Cada compte d'administrador és una porta d'entrada més.

Quan cap rol no encaixa es crea un **perfil a mida** copiant-ne un d'existent i llevant o afegint capacitats:

```bash
wp role create cronista "Cronista" --clone=author
wp cap remove cronista delete_published_posts
wp cap list cronista
```

En Joomla el model és més fi: **grups** d'usuaris amb permisos heretats i **nivells d'accés** que decidixen qui veu cada contingut.

### 1.1 Control d'accessos

| Mesura | Com |
|---|---|
| Un compte per persona, mai compartit | Si algú deixa la junta, es desactiva **el seu** compte |
| Contrasenyes fortes i **2FA** per a editors i administradors | Plugin *Two-Factor* (UD04) |
| Contrasenyes d'aplicació per a integracions | *Perfil → Contrasenyes d'aplicació*: es revoquen sense tocar la contrasenya principal |
| Baixes | En eliminar un usuari, **atribuir el seu contingut** a un altre per a no perdre'l |
| Revisió periòdica | `wp user list --role=administrator` cada trimestre |

---

## 2. Mòduls i plugins (CA RA3.a, RA3.c)

Un **plugin** (mòdul o extensió en altres CMS) afig funcionalitat sense tocar el nucli. La clau és partir d'un **requisit** i triar amb criteri:

| Requisit de la comissió | Tipus de plugin | Exemples |
|---|---|---|
| Formulari de contacte amb protecció contra correu brossa | Formularis | Contact Form 7, WPForms Lite |
| Web en castellà i valencià | Multilingüe | Polylang |
| Avisar de les galetes i la privadesa (RGPD) | Consentiment | Complianz, CookieYes |
| Saber què es visita sense enviar dades a tercers | Estadístiques | Koko Analytics, Independent Analytics |
| Còpies automàtiques | Còpies | UpdraftPlus (o un script en el servidor, secció 4) |
| Saber qui ha canviat què | Registre d'activitat | Simple History, WP Activity Log |

**Criteris per a triar un plugin:**

1. **Necessitat real**: ho fa ja el nucli o un bloc? Cada plugin és codi que cal mantindre.
2. **Manteniment**: última actualització recent, compatible amb la teua versió de WordPress i PHP.
3. **Comunitat**: instal·lacions actives, valoracions, fòrum de suport amb respostes.
4. **Seguretat**: historial de vulnerabilitats (consultable en bases de dades públiques com WPScan o Patchstack) i rapidesa a corregir-les.
5. **Origen**: el directori oficial o l'autor. **Mai** versions «nulled» (prèmium piratejades): solen portar portes posteriors.
6. **Rendiment i dades**: quina càrrega afig i on envia informació.

```bash
wp plugin search contact --fields=name,slug,active_installs,last_updated --per-page=5
wp plugin install contact-form-7 --activate
wp plugin list
```

> [!WARNING]
> Un plugin **desactivat** continua en el servidor i els seus fitxers es poden demanar per URL. Si no s'utilitza, s'**esborra**.

---

## 3. Temes i plantilles (CA RA3.f)

El **tema** decidix la presentació. Els temes actuals de WordPress són **temes de blocs**: tot el disseny s'edita en *Aparença → Editor* amb els mateixos blocs que el contingut.

| Concepte | Què és | Exemple |
|---|---|---|
| **Plantilla** (*template*) | Disseny d'un tipus de pàgina | `single` (entrada), `page`, `archive`, `404`, `front-page` |
| **Part de plantilla** | Tros reutilitzable | Capçalera, peu |
| **Patró** | Grup de blocs predissenyat que s'inserix i es modifica | «Crida a l'acció: fes-te soci» |
| **Estils globals** | Colors, tipografies, espaiats del lloc | Paleta amb els colors de la foguera |
| **`theme.json`** | Fitxer del tema on es definixen eixos estils | El modificaràs en la UD06 |

Els canvis fets en l'editor es guarden **en la base de dades**, no en els fitxers del tema. Es poden exportar (*Editor → Ferramentes → Exporta*) per a portar-los a un altre lloc, i es perden si es canvia de tema. Les modificacions de codi del tema es fan en un **tema fill** (UD06), mai editant el tema original, perquè es perden en actualitzar.

---

## 4. Còpies de seguretat (CA RA3.d)

Una còpia d'un CMS té **dues parts** que han de ser coherents entre si:

| Part | Conté | Com es copia |
|---|---|---|
| **Base de dades** | Entrades, pàgines, usuaris, configuració, configuració de plugins | `wp db export` / `mariadb-dump` |
| **Fitxers** | `wp-content/` (uploads, plugins, temes) i `wp-config.php` | `tar` del volum o de la carpeta |

El nucli de WordPress no cal copiar-lo: es descarrega de nou.

| Mètode | Avantatges | Inconvenients |
|---|---|---|
| Plugin (UpdraftPlus) | El maneja la junta des del tauler; puja al núvol | Si el lloc està trencat, el plugin també; la còpia la fa el mateix lloc compromés |
| **Script en el servidor** (WP-CLI + `tar` + `cron`) | Independent del CMS, automatitzable, auditable | Requerix accés al servidor |
| Instantània de la màquina o del volum | Copia tot de colp | Gran; restaurar una sola entrada és difícil |

La regla **3-2-1** (vista en Seguretat i Alta Disponibilitat): **3** còpies, en **2** suports distints, **1** fora del servidor. I, sobretot:

> [!CAUTION]
> Una còpia que no s'ha **restaurat** mai no és una còpia, és una esperança. Programa una prova de restauració periòdica en una instància a banda.

---

## 5. Importar i exportar continguts (CA RA3.e)

| Format | Què porta | Ferramenta |
|---|---|---|
| **WXR** (XML de WordPress) | Entrades, pàgines, comentaris, categories, autors, referències a mèdia | *Eines → Exporta / Importa*; `wp export`, `wp import` |
| **SQL** | La base de dades completa | `wp db export` / `wp db import` |
| **CSV** | Dades tabulars (productes, usuaris, esdeveniments) | Plugins d'importació CSV; `wp user import-csv` |
| **JSON** | Contingut per l'API REST; patrons i plantilles de l'editor | `/wp-json/wp/v2/...`; exportació de l'editor del lloc |
| **RSS/Atom** | Les últimes entrades | Importador RSS |

Casos típics: migrar d'un altre CMS (Joomla, Blogger) a WordPress, carregar de colp una llista d'usuaris, passar contingut de proves a producció, o **endur-se les dades** si es canvia de plataforma.

---

## 6. Sindicació de continguts (CA RA3.g)

**Sindicar** és publicar el contingut en un format que altres programes poden llegir i mostrar automàticament. WordPress genera **fonts RSS** sense configurar res:

| URL | Contingut |
|---|---|
| `/feed/` | Últimes entrades |
| `/category/noticies/feed/` | Entrades d'una categoria |
| `/comments/feed/` | Últims comentaris |
| `/wp-json/wp/v2/posts` | Les entrades en JSON (API REST) |

I en l'altre sentit, pot **mostrar fonts alienes** amb el bloc *RSS*: per exemple, les notícies de la Federació de Fogueres o de l'Ajuntament en una columna lateral.

```xml
<item>
  <title>Presentació de la Bellea 2027</title>
  <link>https://foguera.test/presentacio-de-la-bellea-2027/</link>
  <pubDate>Sat, 13 Mar 2027 20:30:00 +0000</pubDate>
  <category>Notícies</category>
  <description>La comissió presenta la seua Bellea...</description>
</item>
```

Els lectors de RSS, els agregadors de notícies, les ferramentes d'automatització (com **n8n**) i molts serveis de butlletins per correu s'alimenten d'estes fonts.

---

## 7. Actualitzacions (CA RA3.h)

| Què | Freqüència | Risc |
|---|---|---|
| Versions menors del nucli (6.x.**y**) | Automàtiques per defecte | Baix: són correccions |
| Versions majors del nucli (6.**x**) | Diverses a l'any | Mitjà: poden trencar plugins o temes |
| Plugins i temes | Constants | Variable; és on hi ha la majoria de vulnerabilitats |
| Traduccions | Constants | Molt baix |
| PHP i MariaDB | Amb el sistema o la imatge | Mitjà: comprova la compatibilitat |

**Procediment segur:**

```mermaid
flowchart LR
    A[Còpia de<br/>seguretat] --> B[Actualitzar<br/>en proves]
    B --> C{Funciona?}
    C -- sí --> D[Actualitzar<br/>en producció]
    C -- no --> E[Investigar,<br/>esperar o substituir]
    D --> F[Comprovar i<br/>registrar]
```

```bash
wp core check-update
wp plugin list --update=available
wp core update && wp core update-db
wp plugin update --all
wp theme update --all
wp language core update
```

> [!NOTE]
> Amb la imatge oficial de Docker, WordPress es copia al volum **la primera vegada**; després, el nucli s'actualitza des del mateix WordPress (o WP-CLI) dins del volum. Canviar l'etiqueta de la imatge actualitza PHP i Apache del contenidor, no el WordPress ja instal·lat.

---

## 8. Informes d'accés (CA RA3.i)

| Pregunta | Font | Ferramenta |
|---|---|---|
| Quantes visites, d'on, a quines pàgines, amb quins errors? | **Registres d'Apache** (`foguera-access.log`) | **GoAccess**, AWStats |
| Quins continguts interessen més? | Estadístiques dins de WordPress | Koko Analytics (sense galetes, dades en el teu servidor) |
| Qui ha iniciat sessió, qui ha canviat o esborrat alguna cosa? | **Registre d'activitat** del CMS | Simple History, WP Activity Log |
| Hi ha atacs? | Registres d'accés i d'error | `grep wp-login.php`, `fail2ban` |

Una línia del registre en format *combined*:

```text
192.168.56.1 - - [13/Mar/2027:20:31:02 +0100] "GET /presentacio-de-la-bellea-2027/ HTTP/1.1" 200 18234 "https://foguera.test/" "Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0"
```

| Camp | Valor |
|---|---|
| IP del client | `192.168.56.1` |
| Data i hora | `13/Mar/2027:20:31:02 +0100` |
| Petició | `GET /presentacio-de-la-bellea-2027/` |
| Codi i bytes | `200` · `18234` |
| Procedència (*referer*) | `https://foguera.test/` |
| Navegador (*user agent*) | Firefox en Linux |

> [!IMPORTANT]
> Les IP són **dades personals** segons el RGPD. Els registres es guarden el temps necessari (rotació amb `logrotate`), amb accés restringit, i les ferramentes d'analítica que utilitzen galetes o envien dades a tercers requerixen **consentiment**. Per això es preferixen les que s'allotgen en el mateix servidor i no utilitzen galetes.

---

## 9. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| Pantalla blanca després d'activar un plugin | Error fatal del plugin | `wp plugin deactivate nom` (o canviar el nom de la seua carpeta); revisar el registre de PHP |
| «No tens permisos» a un editor | El seu rol no té eixa capacitat | `wp user get usuari --field=roles`; revisar el rol |
| La còpia de la base de dades no es restaura | Còpia incompleta, versió distinta, prefix distint | Provar la restauració en una altra instància |
| La importació WXR no porta les imatges | El WXR només porta referències | Marcar «Descarrega i importa adjunts» amb el lloc d'origen accessible, o copiar `uploads` |
| Després d'actualitzar, el lloc va malament | Incompatibilitat d'un plugin o tema | Restaurar la còpia o desactivar el component; informar-ne |
| GoAccess mostra només `127.0.0.1` | Estàs llegint els registres del contenidor, darrere de l'intermediari | Utilitzar els d'Apache, que veuen la IP real |

## 10. Resum

- Rols amb mínim privilegi, perfils a mida si cal, 2FA i comptes personals.
- Plugins només per a requisits reals, de fonts fiables, mantinguts; els que no s'utilitzen, s'esborren.
- El disseny es gestiona amb plantilles, parts i estils globals; el codi del tema no es toca.
- Còpies de base de dades **i** fitxers, automatitzades, fora del servidor i **restaurades** de prova.
- WXR, SQL, CSV, JSON i RSS per a moure i compartir contingut.
- Actualitzar amb còpia prèvia i en proves; informes d'accés amb els registres, cuidant la privadesa.

## 11. Autoavaluació

{{< quiz >}}
- q: "Una persona de la junta ha de publicar cròniques seues, però no tocar les dels altres ni la configuració. Quin rol li dones?"
  options: ["Administrador", "Editor", "Autor", "Subscriptor"]
  answer: 2
  explain: "L'autor publica i edita les seues pròpies entrades. L'editor pot modificar les de tots; l'administrador, tot el lloc."
- q: "Què cal copiar per a poder restaurar un WordPress complet?"
  options: ["Només la base de dades", "Només `wp-content`", "La base de dades i `wp-content` (i `wp-config.php`)", "Només el nucli de WordPress"]
  answer: 2
  explain: "El contingut i la configuració són en la base de dades; la mèdia, els plugins i els temes, en `wp-content`. El nucli es pot tornar a descarregar."
- q: "Exportes el lloc en WXR i l'importes en un altre WordPress. Els textos arriben, però no les imatges. Per què?"
  options: ["El WXR no admet imatges", "El WXR només inclou referències a la mèdia; cal descarregar-la de l'origen o copiar `uploads`", "El prefix de les taules és distint", "Falten les traduccions"]
  answer: 1
  explain: "L'importador pot descarregar els adjunts si el lloc original és accessible; si no, es copien els fitxers a banda."
- q: "Quina adreça dona les últimes entrades de la categoria «Notícies» en RSS?"
  options: ["`/noticies.rss`", "`/category/noticies/feed/`", "`/wp-admin/rss.php`", "`/wp-json/rss`"]
  answer: 1
  explain: "WordPress genera una font per categoria afegint `/feed/` a l'URL de la categoria."
- q: "Un plugin que ja no s'utilitza està desactivat. Què fas?"
  options: ["Res, desactivat no suposa risc", "Esborrar-lo: els seus fitxers continuen accessibles i poden tindre vulnerabilitats", "Actualitzar-lo i deixar-lo desactivat", "Canviar-li el nom a la carpeta"]
  answer: 1
  explain: "Els fitxers d'un plugin desactivat continuen en el servidor i alguns es poden executar directament per URL."
{{< /quiz >}}

## Referències

- [WordPress: Rols i capacitats](https://wordpress.org/documentation/article/roles-and-capabilities/)
- [WordPress: Còpies de seguretat](https://developer.wordpress.org/advanced-administration/security/backup/) · [Actualitzar WordPress](https://wordpress.org/documentation/article/updating-wordpress/)
- [WP-CLI: wp db, wp export, wp role](https://developer.wordpress.org/cli/commands/)
- [GoAccess](https://goaccess.io/) · [Apache: Log Files](https://httpd.apache.org/docs/2.4/logs.html)
- [Agència Espanyola de Protecció de Dades: Guia sobre l'ús de les galetes](https://www.aepd.es/guias/guia-cookies.pdf)
