---
title: "Entorno de trabajo"
weight: 30
bookToc: true
---

# Entorno de trabajo

Todo el módulo se hace en **una máquina virtual propia**, `iaw-lab`, que hace de servidor de la comisión. Dentro conviven dos formas de instalar aplicaciones, y conviene que sepas las dos:

| Forma | Para qué | Unidades |
|---|---|---|
| **Paquetes de Debian** (Apache, PHP-FPM, MariaDB) | Entender cada pieza, sus ficheros de configuración y sus registros | UD01 – UD03 |
| **Contenedores** (Docker Compose) | Desplegar aplicaciones completas (WordPress, Nextcloud) de forma reproducible y sin ensuciar el sistema | UD04 – UD07 |

```mermaid
flowchart LR
    NAV[Navegador del<br/>equipo anfitrión] -- https --> AP
    subgraph LAB["iaw-lab · Debian 13"]
      AP[Apache 2.4<br/>:80 / :443<br/>hosts virtuales] --> FPM[PHP-FPM 8.4]
      FPM --> DB[(MariaDB 11.8)]
      AP -- proxy inverso --> WP[Contenedor<br/>WordPress :8080]
      AP -- proxy inverso --> NC[Contenedor<br/>Nextcloud :8081]
      WP --> WDB[(MariaDB<br/>contenedor)]
      NC --> NDB[(MariaDB<br/>contenedor)]
    end
```

## 1. La máquina virtual

| Parámetro | Valor |
|---|---|
| Sistema | Debian 13 «trixie», instalación mínima con servidor SSH (sin entorno gráfico) |
| Recursos | 2 CPU · 4 GB de RAM (6 GB si vas a usar Collabora) · disco de 30 GB |
| Red | Adaptador NAT + adaptador **solo anfitrión** (`192.168.56.10/24` fija) |
| Usuario | El tuyo, con `sudo` |
| Nombre | `iaw-lab` |

Para que el navegador del equipo anfitrión encuentre los sitios, añade en su fichero de hosts (`/etc/hosts` en Linux y macOS, `C:\Windows\System32\drivers\etc\hosts` en Windows):

```text
192.168.56.10  iaw-lab foguera.test www.foguera.test socis.foguera.test nuvol.foguera.test office.foguera.test
```

> [!NOTE]
> El dominio **`.test`** está reservado (RFC 2606) para pruebas: nunca existirá en Internet, así que no puede chocar con un dominio real. No uses `.local`, que lo emplea mDNS.

## 2. Software base

Lo instalarás paso a paso en la UD01. Esta es la lista completa para que sepas qué tendrás al final:

```bash
sudo apt update
sudo apt install -y apache2 php-fpm php-mysql php-mbstring php-xml php-curl php-zip php-gd php-intl \
  mariadb-server mkcert libnss3-tools composer git curl unzip
sudo apt install -y docker.io docker-compose
sudo usermod -aG docker "$USER"     # cierra la sesión y vuelve a entrar
```

Comprueba las versiones:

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
> Haz una **instantánea** de la máquina virtual al terminar cada unidad («UD01 terminada», «UD02 terminada»…). Si algo se rompe, vuelves atrás en segundos en lugar de reinstalar.

## 3. Editor y acceso

- Trabaja desde el equipo anfitrión con **VS Code** y la extensión **Remote - SSH** (o cualquier editor con SFTP). Así editas los ficheros de `iaw-lab` con resaltado y autocompletado de PHP.
- Extensiones recomendadas: *PHP Intelephense*, *EditorConfig* y *GitLens*.
- Para la base de datos: el cliente `mariadb` en la terminal y **Adminer** (un único fichero PHP) cuando quieras verla en el navegador. En la UD01 verás por qué no se deja Adminer ni phpMyAdmin publicado.

## 4. Repositorio de entregas

Todas las entregas van en **un único repositorio Git privado** por alumno, `iaw-<alumno>`, con una carpeta por unidad:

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
> **Nunca** subas al repositorio ficheros `.env`, `wp-config.php` con contraseñas reales, volcados de bases de datos con datos personales ni claves privadas de certificados. Añade un `.gitignore` desde la primera práctica.

## 5. Normas de la máquina

1. Antes de cambiar un fichero de configuración, **copia de seguridad**: `sudo cp fichero fichero.orig`.
2. Después de cambiar la configuración de Apache, **comprueba antes de recargar**: `sudo apachectl configtest && sudo systemctl reload apache2`.
3. Si algo no funciona, **mira los registros** antes de preguntar: `/var/log/apache2/error.log`, `journalctl -u php8.4-fpm`, `docker compose logs`.
4. Ningún servicio de administración (Adminer, el puerto de MariaDB, el panel de Collabora) se publica fuera de `127.0.0.1` sin una razón y sin control de acceso.
