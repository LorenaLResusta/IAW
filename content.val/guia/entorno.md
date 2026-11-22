---
title: "Entorn de treball"
weight: 30
bookToc: true
---

# Entorn de treball

Tot el mòdul es fa en **una màquina virtual pròpia**, `iaw-lab`, que fa de servidor de la comissió. Dins hi conviuen dues maneres d'instal·lar aplicacions, i convé que sàpies les dues:

| Manera | Per a què | Unitats |
|---|---|---|
| **Paquets de Debian** (Apache, PHP-FPM, MariaDB) | Entendre cada peça, els seus fitxers de configuració i els seus registres | UD01 – UD03 |
| **Contenidors** (Docker Compose) | Desplegar aplicacions completes (WordPress, Nextcloud) de manera reproduïble i sense embrutar el sistema | UD04 – UD07 |

```mermaid
flowchart LR
    NAV[Navegador de<br/>l'equip amfitrió] -- https --> AP
    subgraph LAB["iaw-lab · Debian 13"]
      AP[Apache 2.4<br/>:80 / :443<br/>hosts virtuals] --> FPM[PHP-FPM 8.4]
      FPM --> DB[(MariaDB 11.8)]
      AP -- servidor intermediari invers --> WP[Contenidor<br/>WordPress :8080]
      AP -- servidor intermediari invers --> NC[Contenidor<br/>Nextcloud :8081]
      WP --> WDB[(MariaDB<br/>contenidor)]
      NC --> NDB[(MariaDB<br/>contenidor)]
    end
```

## 1. La màquina virtual

| Paràmetre | Valor |
|---|---|
| Sistema | Debian 13 «trixie», instal·lació mínima amb servidor SSH (sense entorn gràfic) |
| Recursos | 2 CPU · 4 GB de RAM (6 GB si utilitzaràs Collabora) · disc de 30 GB |
| Xarxa | Adaptador NAT + adaptador **només amfitrió** (`192.168.56.10/24` fixa) |
| Usuari | El teu, amb `sudo` |
| Nom | `iaw-lab` |

Perquè el navegador de l'equip amfitrió trobe els llocs, afig en el seu fitxer de hosts (`/etc/hosts` en Linux i macOS, `C:\Windows\System32\drivers\etc\hosts` en Windows):

```text
192.168.56.10  iaw-lab foguera.test www.foguera.test socis.foguera.test nuvol.foguera.test office.foguera.test
```

> [!NOTE]
> El domini **`.test`** està reservat (RFC 2606) per a proves: no existirà mai a Internet, així que no pot xocar amb un domini real. No utilitzes `.local`, que l'empra mDNS.

## 2. Programari base

L'instal·laràs pas a pas en la UD01. Esta és la llista completa perquè sàpies què tindràs al final:

```bash
sudo apt update
sudo apt install -y apache2 php-fpm php-mysql php-mbstring php-xml php-curl php-zip php-gd php-intl \
  mariadb-server mkcert libnss3-tools composer git curl unzip
sudo apt install -y docker.io docker-compose
sudo usermod -aG docker "$USER"     # cierra la sesión y vuelve a entrar
```

Comprova les versions:

```bash
apache2 -v | head -1
php -v | head -1
mariadb --version
docker compose version
```

```text
Server version: Apache/2.4.65 (Debian)
PHP 8.4.11 (cli) (built: ...)
mariadb from 11.8.3-MariaDB, client 15.2 for debian-linux-gnu
Docker Compose version 2.x
```

> [!TIP]
> Fes una **instantània** de la màquina virtual en acabar cada unitat («UD01 acabada», «UD02 acabada»…). Si alguna cosa es trenca, tornes arrere en segons en lloc de reinstal·lar.

## 3. Editor i accés

- Treballa des de l'equip amfitrió amb **VS Code** i l'extensió **Remote - SSH** (o qualsevol editor amb SFTP). Així edites els fitxers d'`iaw-lab` amb ressaltat i autocompletat de PHP.
- Extensions recomanades: *PHP Intelephense*, *EditorConfig* i *GitLens*.
- Per a la base de dades: el client `mariadb` en el terminal i **Adminer** (un únic fitxer PHP) quan vulgues veure-la en el navegador. En la UD01 veuràs per què no es deixa Adminer ni phpMyAdmin publicat.

## 4. Repositori de lliuraments

Tots els lliuraments van en **un únic repositori Git privat** per alumne, `iaw-<alumne>`, amb una carpeta per unitat:

```text
iaw-<alumno>/
├── ud01/   README.md (informe) · conf/ (ficheros de Apache, PHP) · img/
├── ud02/   código PHP de las prácticas
├── ud03/   app-socis/ · sql/
├── ud04/   compose.yaml · README.md
├── ud05/   scripts de copia · informes
├── ud06/   foguera-child/ · foguera-actes/
└── ud07/   compose.yaml · manual de uso
```

> [!CAUTION]
> **Mai** pugues al repositori fitxers `.env`, `wp-config.php` amb contrasenyes reals, bolcats de bases de dades amb dades personals ni claus privades de certificats. Afig un `.gitignore` des de la primera pràctica.

## 5. Normes de la màquina

1. Abans de canviar un fitxer de configuració, **còpia de seguretat**: `sudo cp fitxer fitxer.orig`.
2. Després de canviar la configuració d'Apache, **comprova abans de recarregar**: `sudo apachectl configtest && sudo systemctl reload apache2`.
3. Si alguna cosa no funciona, **mira els registres** abans de preguntar: `/var/log/apache2/error.log`, `journalctl -u php8.4-fpm`, `docker compose logs`.
4. Cap servei d'administració (Adminer, el port de MariaDB, el tauler de Collabora) es publica fora de `127.0.0.1` sense una raó i sense control d'accés.
