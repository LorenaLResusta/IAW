---
title: "UD01 · Teoria"
weight: 1
bookToc: true
---

# UD01 · Servidors d'aplicacions web

## Resum del tema

Una pàgina estàtica és un fitxer que el servidor lliura tal qual. Una **aplicació web** és un programa: rep la petició, executa codi, consulta una base de dades i genera la resposta en eixe moment. Perquè això funcione calen diverses peces que parlen entre si —servidor web, intèrpret, base de dades— i la faena de l'administrador és instal·lar-les, connectar-les i protegir-les. Esta unitat tracta exactament d'això.

{{< ra "RA1:a,b,c,d,e,f,g,h,i" >}}

### Objectius d'aprenentatge

- Descriure l'arquitectura d'una aplicació web i el paper de cada component.
- Llegir una petició i una resposta HTTP i diagnosticar amb `curl`.
- Distingir què es processa en el client i què en el servidor.
- Instal·lar i configurar Apache amb hosts virtuals, PHP-FPM i MariaDB.
- Aplicar mesures bàsiques de seguretat: HTTPS, permisos, capçaleres, usuaris amb mínim privilegi.
- Valorar les plataformes integrades per a desenvolupament i documentar la instal·lació.

---

## 1. Què és una aplicació web (CA RA1.a, RA1.b)

Una aplicació web s'utilitza des d'un navegador, però la seua lògica i les seues dades són en un servidor. Quasi totes seguixen una **arquitectura en tres capes**:

```mermaid
flowchart LR
    C["Capa de presentació<br/>navegador: HTML, CSS, JavaScript"] -- HTTP(S) --> S["Capa d'aplicació<br/>servidor web + intèrpret<br/>Apache · PHP-FPM"]
    S -- SQL --> D[("Capa de dades<br/>MariaDB")]
    S -- fitxers --> F[/"Fitxers pujats<br/>/var/www/.../uploads"/]
```

| Component | Què fa | Exemples |
|---|---|---|
| **Servidor web** | Atén HTTP, servix fitxers estàtics, aplica TLS, reenvia el que és dinàmic | Apache, Nginx, Caddy, LiteSpeed |
| **Intèrpret o servidor d'aplicacions** | Executa el codi i genera la resposta | PHP-FPM, Gunicorn (Python), Node.js, Tomcat (Java) |
| **Sistema gestor de bases de dades** | Guarda i consulta les dades | MariaDB, MySQL, PostgreSQL, SQLite |
| **Emmagatzematge de fitxers** | Imatges, documents pujats, memòries cau | Disc local, NFS, emmagatzematge d'objectes |
| **Serveis auxiliars** | Memòria cau, cues, correu | Redis, Valkey, un servidor SMTP |

El **programari necessari** per a una aplicació concreta l'indica la seua documentació com a **requisits**: versió del llenguatge i extensions, motor de base de dades, mòduls del servidor web, memòria. Llegir-los és el primer que fa un administrador abans d'instal·lar res.

> [!IMPORTANT]
> La pregunta que has de saber respondre davant de qualsevol aplicació web és: **on s'executa cada part i com es comuniquen?** Quasi tots els errors (un 502, una pàgina en blanc, un «Error establishing a database connection») s'expliquen per una peça que no parla amb la següent.

---

## 2. HTTP en deu minuts

HTTP és un protocol de **petició i resposta** sense estat: cada petició és independent i el servidor no recorda l'anterior (per això caldran les galetes i les sessions de la UD02).

```bash
curl -v http://foguera.test/
```

```text
> GET / HTTP/1.1
> Host: foguera.test
> User-Agent: curl/8.14.1
> Accept: */*
>
< HTTP/1.1 200 OK
< Date: Sun, 22 Nov 2026 10:00:00 GMT
< Server: Apache
< Content-Type: text/html; charset=UTF-8
<
<!DOCTYPE html> ...
```

| Element | Per a què servix |
|---|---|
| **Mètode** | `GET` (demanar), `POST` (enviar dades), `PUT`/`PATCH` (modificar), `DELETE` (esborrar), `HEAD` (només capçaleres) |
| **Capçalera `Host`** | Indica quin lloc es demana; amb ella un mateix servidor allotja molts dominis (hosts virtuals) |
| **Codi d'estat** | `2xx` èxit · `3xx` redirecció · `4xx` error del client · `5xx` error del servidor |
| **Capçaleres de resposta** | Tipus de contingut, memòria cau, galetes (`Set-Cookie`), seguretat (`Strict-Transport-Security`…) |

Els codis que més veuràs com a administrador:

| Codi | Significat | Causa típica |
|---|---|---|
| `301` / `302` | Redirecció permanent / temporal | Pas d'HTTP a HTTPS, URL canviada |
| `403 Forbidden` | Prohibit | Permisos del sistema de fitxers o `Require` d'Apache |
| `404 Not Found` | No existix | Ruta mal escrita, `DocumentRoot` equivocat, reescriptura sense activar |
| `500 Internal Server Error` | Error en l'aplicació | Error de PHP, `.htaccess` incorrecte |
| `502 Bad Gateway` | L'intermediari no obté resposta | PHP-FPM aturat o sòcol incorrecte |
| `503 Service Unavailable` | Servei no disponible | Manteniment, sobrecàrrega |

---

## 3. Processament en el client i en el servidor (CA RA1.d)

| | En el **client** (navegador) | En el **servidor** |
|---|---|---|
| Llenguatge | JavaScript (i WebAssembly) | PHP, Python, JavaScript (Node.js), Java, Go, C#… |
| Qui veu el codi | L'usuari: el pot llegir i modificar | Ningú: només arriba el resultat |
| Accés a dades | Només al que el servidor li envie | A la base de dades, fitxers, altres serveis |
| Ús típic | Interactivitat, validació ràpida, interfícies dinàmiques | Lògica de negoci, seguretat, persistència |
| Fiabilitat | **No és de fiar**: es pot saltar | És on es prenen les decisions |

> [!CAUTION]
> Una validació feta només amb JavaScript **no protegix res**: qualsevol pot enviar la petició amb `curl` sense passar pel formulari. Tota comprovació de seguretat (permisos, dades vàlides, preus) es repetix en el servidor.

Hui conviuen dos models: **renderització en el servidor** (PHP genera l'HTML complet; és el que fan WordPress i l'aplicació de socis) i **aplicacions d'una sola pàgina** (SPA), on el servidor només oferix una API en JSON i el navegador construïx la interfície amb JavaScript. Per a l'administrador canvia poc: en els dos casos hi ha un servidor que executar, protegir i vigilar.

---

## 4. Piles de programari (CA RA1.b)

Una **pila** és la combinació de sistema operatiu, servidor web, base de dades i llenguatge.

| Pila | Components | On la trobaràs |
|---|---|---|
| **LAMP** | Linux + Apache + MariaDB/MySQL + PHP | La més estesa en allotjament compartit; WordPress, Moodle, Nextcloud |
| **LEMP** | Linux + Nginx (*engine-x*) + MariaDB/MySQL + PHP | Llocs amb molt de trànsit; Nginx consumix menys memòria amb moltes connexions |
| **Python** | Nginx + Gunicorn/uWSGI + Django/Flask + PostgreSQL | Aplicacions a mida, API |
| **Node.js** | Nginx (intermediari) + Node.js + MongoDB/PostgreSQL | API, aplicacions en temps real |
| **Java** | Apache/Nginx + Tomcat o WildFly + Oracle/PostgreSQL | Administració pública, banca, grans empreses |

Este mòdul utilitza **LAMP amb PHP-FPM**, perquè és la base dels gestors de continguts i de l'ofimàtica web que veuràs després. El que aprengues (hosts virtuals, servidor intermediari invers, usuaris de la base de dades, permisos) es trasllada a qualsevol altra pila.

---

## 5. Apache en Debian (CA RA1.c)

### 5.1 On és cada cosa

```text
/etc/apache2/
├── apache2.conf          configuración global (no se toca casi nunca)
├── ports.conf            puertos de escucha (80, 443)
├── mods-available/       módulos instalados      → a2enmod / a2dismod
├── mods-enabled/         módulos activos (enlaces)
├── conf-available/       fragmentos de configuración → a2enconf / a2disconf
├── conf-enabled/
├── sites-available/      un fichero por sitio      → a2ensite / a2dissite
└── sites-enabled/
/var/www/                 contenido de los sitios
/var/log/apache2/         access.log · error.log (y los de cada sitio)
```

| Orde | Per a què |
|---|---|
| `sudo apachectl configtest` | Comprova la sintaxi abans d'aplicar canvis |
| `sudo systemctl reload apache2` | Aplica canvis sense tallar les connexions actives |
| `sudo apachectl -S` | Llista els hosts virtuals i quin fitxer definix cada un |
| `sudo apachectl -M` | Llista els mòduls carregats |

### 5.2 Hosts virtuals

Un **host virtual** permet servir diversos llocs en la mateixa IP i port: Apache tria quin segons la capçalera `Host`.

```apache
# /etc/apache2/sites-available/foguera.conf
<VirtualHost *:80>
    ServerName foguera.test
    ServerAlias www.foguera.test
    DocumentRoot /var/www/foguera/public

    <Directory /var/www/foguera/public>
        Options -Indexes +FollowSymLinks
        AllowOverride None
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/foguera-error.log
    CustomLog ${APACHE_LOG_DIR}/foguera-access.log combined
</VirtualHost>
```

| Directiva | Què fa |
|---|---|
| `ServerName` / `ServerAlias` | Noms als quals respon este lloc |
| `DocumentRoot` | Carpeta pública. El que no estiga dins no es pot demanar per URL |
| `Options -Indexes` | No mostrar el llistat d'una carpeta sense `index` |
| `AllowOverride` | Si es permeten fitxers `.htaccess` (`None` és més ràpid i segur; alguns CMS necessiten `All`) |
| `Require` | Qui hi pot accedir (`all granted`, `ip 192.168.56.0/24`, `valid-user`) |

> [!TIP]
> Posa el `DocumentRoot` en una subcarpeta `public/` i deixa'n fora la configuració, les biblioteques i els fitxers amb contrasenyes. Així, encara que PHP fallara i el servidor mostrara el codi font, no es veuria res sensible.

---

## 6. Integrar PHP: mòdul o PHP-FPM (CA RA1.e)

Apache pot executar PHP de dues maneres:

| | `mod_php` (libapache2-mod-php) | **PHP-FPM** + `mod_proxy_fcgi` |
|---|---|---|
| Com funciona | L'intèrpret va dins de cada procés d'Apache | PHP és un servei a banda; Apache li passa les peticions per un sòcol |
| MPM d'Apache | Obliga a `prefork` (un procés per connexió) | Permet `event`, molt més eficient |
| Usuaris distints per lloc | No | Sí: un **pool** per aplicació, cadascun amb el seu usuari |
| Reiniciar PHP sense tocar Apache | No | Sí |
| Ús hui | Heretat | **Recomanat** |

```mermaid
flowchart LR
    N[Navegador] --> A[Apache<br/>MPM event]
    A -- "*.css, *.jpg" --> F[/Fitxers estàtics/]
    A -- "*.php · FastCGI<br/>/run/php/php8.4-fpm.sock" --> P[PHP-FPM<br/>pool www]
    P --> DB[(MariaDB)]
```

Un **pool** de PHP-FPM es definix en `/etc/php/8.4/fpm/pool.d/`. El de sèrie es diu `www` i s'executa com a `www-data`. Per a aïllar aplicacions es crea un pool per aplicació amb el seu propi usuari i el seu propi sòcol (ho faràs en la pràctica 1.2).

La configuració de l'intèrpret és en `php.ini`. En Debian n'hi ha un per **SAPI** (manera d'executar PHP), i és un error habitual canviar el que no és:

| Fitxer | S'aplica a |
|---|---|
| `/etc/php/8.4/fpm/php.ini` | PHP executat pel servidor web (PHP-FPM) |
| `/etc/php/8.4/cli/php.ini` | PHP en el terminal (`php script.php`, WP-CLI, Composer) |

Les **extensions** amplien PHP (accés a MariaDB, imatges, internacionalització…). En Debian s'instal·len com a paquets `php-<extensió>` i s'activen soles; `php -m` les llista.

---

## 7. MariaDB (CA RA1.c, RA1.f)

MariaDB és la bifurcació lliure de MySQL i el motor que instal·la Debian. Després d'instal·lar-lo:

- L'usuari `root` de MariaDB s'autentica per **sòcol Unix**: `sudo mariadb` entra sense contrasenya, però només des del `root` del sistema. No li poses contrasenya ni l'utilitzes des de les aplicacions.
- Per defecte només escolta en `127.0.0.1` (`bind-address` en `/etc/mysql/mariadb.conf.d/50-server.cnf`). Mantín-ho així mentre l'aplicació estiga en la mateixa màquina.
- Cada aplicació té **la seua base de dades i el seu usuari**, amb privilegis només sobre ella:

```sql
CREATE DATABASE foguera CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
CREATE USER 'foguera_app'@'localhost' IDENTIFIED BY 'UnaClaveLargaYAleatoria';
GRANT SELECT, INSERT, UPDATE, DELETE ON foguera.* TO 'foguera_app'@'localhost';
```

> [!IMPORTANT]
> **Mínim privilegi**: l'aplicació llig i escriu dades, però no crea ni esborra taules. Si algú aconseguix injectar SQL a través de l'aplicació, només podrà fer el que eixe usuari té permés. Les taules es creen amb un altre usuari (o amb `sudo mariadb`) en instal·lar.

Per a administrar la base de dades des del navegador hi ha **phpMyAdmin** i **Adminer**. Són còmodes, però són també un dels objectius preferits dels atacs automatitzats: si els instal·les, que només escolten en `127.0.0.1` o en una xarxa d'administració, amb HTTPS i autenticació.

---

## 8. Seguretat en els accessos al servidor (CA RA1.g)

| Capa | Mesura | Com |
|---|---|---|
| Xarxa | Només els ports necessaris | Tallafoc (`nftables`/`ufw`): 22 des de la xarxa d'administració, 80 i 443 |
| Transport | **HTTPS** sempre, amb redirecció des d'HTTP | Certificat (Let's Encrypt a Internet, **mkcert** o una CA pròpia en el laboratori), `mod_ssl` |
| Servidor | No donar pistes | `ServerTokens Prod`, `ServerSignature Off`, `expose_php = Off` |
| Navegador | Capçaleres de seguretat | `Strict-Transport-Security`, `X-Content-Type-Options`, `Content-Security-Policy`, `Referrer-Policy` |
| Fitxers | Permisos mínims | Codi propietat del teu usuari, llegible per `www-data`; només `uploads/` escrivible pel servidor |
| Zones privades | Autenticació o filtre per IP | `Require ip`, autenticació bàsica amb `htpasswd` **sobre HTTPS** |
| Força bruta | Bloqueig d'intents | `fail2ban` llegint els registres d'Apache |

### 8.1 Permisos de fitxers

El servidor web (i PHP-FPM) s'executa com a `www-data`. Si `www-data` pot escriure en el codi, un error en l'aplicació permet que un atacant **modifique l'aplicació**. La regla general:

```bash
sudo chown -R $USER:www-data /var/www/foguera
sudo find /var/www/foguera -type d -exec chmod 750 {} \;
sudo find /var/www/foguera -type f -exec chmod 640 {} \;
sudo chmod -R g+w /var/www/foguera/public/uploads    # solo lo que tiene que escribir
```

> [!CAUTION]
> `chmod -R 777` «perquè funcione» és la pitjor solució possible: qualsevol procés de la màquina pot modificar l'aplicació. Si alguna cosa no té permisos, esbrina **quin usuari** necessita **quin permís** sobre **quina carpeta**.

### 8.2 HTTPS

TLS xifra la comunicació i demostra que el servidor és qui diu ser. Per a això necessita un **certificat** signat per una autoritat en què confie el navegador.

| Entorn | Certificat |
|---|---|
| Producció a Internet | **Let's Encrypt** amb `certbot` o l'ACME integrat de Caddy: gratuït, automàtic, 90 dies |
| Laboratori i desenvolupament | **mkcert**: crea una CA local, la instal·la en el sistema i emet certificats per a `*.test` |
| Intranet d'una empresa | CA interna de l'organització |

Un certificat **autosignat** també xifra, però el navegador avisa que no pot comprovar la identitat, i acostuma els usuaris a acceptar avisos de seguretat. Per això en el laboratori utilitzem mkcert.

---

## 9. Plataformes integrades de desenvolupament i prova (CA RA1.h)

Instal·lar i configurar peça a peça és el que es fa en un servidor. Per a **desenvolupar i provar** s'utilitzen plataformes que ho porten tot integrat:

| Plataforma | Què és | Avantatges | Inconvenients |
|---|---|---|---|
| **XAMPP**, MAMP, Laragon | Paquet amb Apache, MariaDB, PHP i phpMyAdmin per a Windows/macOS/Linux | S'instal·la en minuts | Configuració insegura per defecte; versions distintes de les del servidor real |
| **Servidor integrat de PHP** (`php -S localhost:8000`) | Servidor web mínim inclòs en PHP | Sense instal·lar res més | Només per a desenvolupament: un procés, sense `.htaccess` |
| **Docker Compose** | Cada peça en un contenidor, definit en un `compose.yaml` | Reproduïble, igual en tots els equips, fàcil d'esborrar | Cal entendre contenidors, xarxes i volums |
| **DDEV**, Lando, wp-env | Capes sobre Docker preparades per a PHP i CMS | Molt ràpids per a WordPress, Drupal… | Una altra ferramenta més que aprendre |

> [!WARNING]
> No publiques mai a Internet una plataforma de desenvolupament com XAMPP: ve amb `root` sense contrasenya, phpMyAdmin obert i missatges d'error detallats. Són ferramentes per al teu equip, no servidors.

---

## 10. Documentar el que fas (CA RA1.i)

Un servidor que només sap configurar qui el va muntar és un risc. Cada instal·lació es documenta en un `README.md` amb:

1. **Inventari**: màquina, sistema, versions de cada component, noms i ports.
2. **Procediment**: les ordres en l'ordre en què s'executen, per a poder repetir-ho.
3. **Fitxers modificats**: ruta i només les línies canviades (o un `diff` amb el `.orig`).
4. **Credencials**: **on** són (gestor de contrasenyes, fitxer amb permisos 600), mai les contrasenyes en si.
5. **Comprovacions**: com es verifica que funciona (`curl`, `apachectl -S`, una consulta).
6. **Incidències**: què va fallar i com es va resoldre.

> [!TIP]
> Guarda en Git una còpia dels fitxers de configuració que canvies (`conf/apache/foguera.conf`, `conf/php/pool-foguera.conf`). És documentació i, a més, còpia de seguretat.

---

## 11. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| Es veu el codi PHP en el navegador o es descarrega el fitxer | PHP no està connectat amb Apache | `a2enconf php8.4-fpm`, `a2enmod proxy_fcgi`, recarregar |
| `502 Bad Gateway` / `503` en fitxers `.php` | PHP-FPM aturat o el sòcol no coincidix | `systemctl status php8.4-fpm`; revisar `SetHandler` i `listen` del pool |
| Ix la pàgina per defecte d'Apache en lloc del lloc | El nom no coincidix amb cap `ServerName` o guanya `000-default` | `apachectl -S`; revisar `/etc/hosts` del client |
| `403 Forbidden` | Permisos de carpeta o falta `Require all granted` | `namei -l /var/www/foguera/public/index.php` |
| `Access denied for user` | Usuari, contrasenya o host (`localhost` enfront de `127.0.0.1`) de MariaDB | Comprovar-ho amb el client `mariadb -u usuari -p` |
| Canvi en `php.ini` que no té efecte | Has editat el `php.ini` de la CLI o no has reiniciat PHP-FPM | `php --ini` enfront de `phpinfo()`; `systemctl restart php8.4-fpm` |

## 12. Resum

- Una aplicació web té tres capes: presentació (navegador), aplicació (servidor web + intèrpret) i dades (SGBD).
- HTTP és petició/resposta sense estat; els codis d'estat són la teua primera ferramenta de diagnòstic.
- El que s'executa en el client no és de fiar; les decisions es prenen en el servidor.
- En Debian: Apache amb hosts virtuals en `sites-available`, PHP amb **PHP-FPM** i un pool per aplicació, MariaDB amb un usuari per aplicació i mínim privilegi.
- Seguretat: HTTPS, permisos mínims, capçaleres, serveis d'administració no exposats.
- Les plataformes integrades són per a desenvolupar; el servidor es munta i es documenta peça a peça.

## 13. Autoavaluació

{{< quiz >}}
- q: "Un usuari rep un **502 Bad Gateway** en obrir qualsevol `.php`, però les imatges del lloc es veuen. Què és el primer que revises?"
  options: ["Els permisos de les imatges", "Que PHP-FPM estiga en marxa i que el sòcol coincidisca amb el d'Apache", "El certificat TLS", "La contrasenya de MariaDB"]
  answer: 1
  explain: "Apache funciona (servix els estàtics), però l'intermediari a qui passa els `.php` no respon: quasi sempre PHP-FPM aturat o un sòcol distint."
- q: "Quin avantatge principal té PHP-FPM enfront de `mod_php`?"
  options: ["Executa PHP més ràpid en tots els casos", "Permet l'MPM event i un pool amb usuari propi per aplicació", "No necessita `php.ini`", "Xifra el codi PHP"]
  answer: 1
  explain: "PHP-FPM és un servei a banda: Apache pot utilitzar `event` i cada aplicació es pot executar amb el seu usuari, aïllada de les altres."
- q: "El formulari d'inscripció valida amb JavaScript que l'edat siga major que 0. És suficient?"
  options: ["Sí, el navegador no deixa enviar dades incorrectes", "No, cal repetir la validació en el servidor", "Sí, si a més s'utilitza HTTPS", "No, cal validar-ho en la base de dades i no en PHP"]
  answer: 1
  explain: "Qualsevol pot enviar la petició sense passar pel formulari (amb `curl`, per exemple). La validació del client és comoditat; la del servidor és seguretat."
- q: "Quins privilegis hauria de tindre l'usuari de MariaDB amb què es connecta l'aplicació de socis?"
  options: ["`ALL PRIVILEGES ON *.*`", "`ALL PRIVILEGES ON foguera.*`", "`SELECT, INSERT, UPDATE, DELETE ON foguera.*`", "Cap: es connecta com a `root`"]
  answer: 2
  explain: "Mínim privilegi: l'aplicació manipula dades de la seua base de dades, però no crea, modifica ni esborra taules, ni toca altres bases."
- q: "Per a què servix la capçalera `Host` d'HTTP?"
  options: ["Per a indicar la IP del client", "Perquè el servidor trie el host virtual que ha de respondre", "Per a xifrar la petició", "Per a indicar el navegador utilitzat"]
  answer: 1
  explain: "Diversos llocs compartixen IP i port; Apache compara `Host` amb els `ServerName` i `ServerAlias`."
{{< /quiz >}}

## Referències

- [Documentació d'Apache HTTP Server 2.4](https://httpd.apache.org/docs/2.4/es/) · [Hosts virtuals](https://httpd.apache.org/docs/2.4/vhosts/)
- [PHP: FastCGI Process Manager (FPM)](https://www.php.net/manual/es/install.fpm.php)
- [MariaDB: Account Management SQL Statements](https://mariadb.com/kb/en/account-management-sql-commands/)
- [MDN: Visió general d'HTTP](https://developer.mozilla.org/es/docs/Web/HTTP/Overview) · [Codis d'estat](https://developer.mozilla.org/es/docs/Web/HTTP/Status)
- [mkcert](https://github.com/FiloSottile/mkcert) · [Mozilla SSL Configuration Generator](https://ssl-config.mozilla.org/)
- [OWASP: HTTP Security Response Headers Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/HTTP_Headers_Cheat_Sheet.html)
