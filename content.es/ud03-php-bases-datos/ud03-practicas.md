---
title: "UD03 · Prácticas"
weight: 2
bookToc: true
---

# UD03 · Prácticas

{{< ra "RA6:a,b,c,d,e,f,g" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [3.1 Conexión y listado de socios](#práctica-31--conexión-y-listado-de-socios) | Guiada | ●○○ | 2 | RA6: a, b, c, e |
| [3.2 Un instalador en PHP](#práctica-32--un-instalador-en-php) | Guiada | ●●○ | 2 | RA6: c, d |
| [3.3 Altas, bajas y modificaciones](#práctica-33--altas-bajas-y-modificaciones) | Guiada | ●●○ | 3 | RA6: e |
| [3.4 Inyección SQL: ataque y defensa](#práctica-34--inyección-sql-ataque-y-defensa) | Guiada | ●●○ | 2 | RA6: f |
| [3.5 Cobro de cuotas con transacciones](#práctica-35--cobro-de-cuotas-con-transacciones) | Guiada | ●●○ | 2 | RA6: e, g |
| [3.6 Usuarios de la aplicación en la base de datos](#práctica-36--usuarios-de-la-aplicación-en-la-base-de-datos) | Autónoma | ●●○ | 2 | RA6: e, f |
| [3.7 Cien mil socios](#práctica-37--cien-mil-socios) | Reto | ●●● | 1 | RA6: g |
| [3.8 La aplicación socis](#práctica-38--la-aplicación-socis) | Proyecto | ●●● | 2 | RA6: a – g |
| **Total** | | | **16 h** | |

Se trabaja sobre la estructura de la práctica 2.8 en `/var/www/socis` (pool `socis`), con la base de datos `foguera` y el usuario `foguera_app` de la práctica 1.3.

---

## Práctica 3.1 · Conexión y listado de socios

{{< practica num="3.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA6: a, b, c, e" entorno="iaw-lab · PHP 8.4 · PDO · MariaDB 11.8" entrega="no" >}}

#### Objetivo

Centralizar la conexión en una función y mostrar el listado de socios con búsqueda y paginación.

#### Desarrollo

{{% steps %}}

1. **Comprueba la integración** en la CLI y en PHP-FPM:

    ```bash
    php -r 'print_r(PDO::getAvailableDrivers());'
    echo '<?php print_r(PDO::getAvailableDrivers());' > /var/www/socis/public/drivers.php
    curl -sk https://socis.foguera.test/drivers.php && rm /var/www/socis/public/drivers.php
    ```

2. **Función de conexión** en `/var/www/socis/inc/bd.php`, tal como está en la sección 3 de la teoría. Comprueba que `config.php` (UD01) tiene el DSN con `charset=utf8mb4`.

3. **Listado** `public/socis.php` (rol `admin` o `consulta`):

    ```php
    <?php
    declare(strict_types=1);
    require __DIR__ . '/../inc/auth.php';
    require __DIR__ . '/../inc/bd.php';
    exigeixRol('admin', 'consulta', 'tresoreria');

    const PER_PAGINA = 20;
    $busca  = trim($_GET['q'] ?? '');
    $pagina = max(1, (int) ($_GET['p'] ?? 1));

    $where = $busca !== '' ? 'WHERE cognoms LIKE :q1 OR nom LIKE :q2' : '';
    $params = $busca !== '' ? ['q1' => "%$busca%", 'q2' => "%$busca%"] : [];

    $st = bd()->prepare("SELECT COUNT(*) FROM socis $where");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $st = bd()->prepare("SELECT id, nom, cognoms, categoria, alta FROM socis $where
                         ORDER BY cognoms, nom LIMIT :lim OFFSET :off");
    foreach ($params as $k => $v) { $st->bindValue($k, $v); }
    $st->bindValue('lim', PER_PAGINA, PDO::PARAM_INT);
    $st->bindValue('off', ($pagina - 1) * PER_PAGINA, PDO::PARAM_INT);
    $st->execute();
    $socis = $st->fetchAll();

    function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
    ?>
    <!DOCTYPE html>
    <html lang="es"><head><meta charset="utf-8"><title>Socis</title></head><body>
    <h1>Socis (<?= $total ?>)</h1>
    <form><input name="q" value="<?= e($busca) ?>" placeholder="Buscar"> <button>Buscar</button></form>
    <table border="1">
      <tr><th>Apellidos</th><th>Nombre</th><th>Categoría</th><th>Alta</th></tr>
      <?php foreach ($socis as $s): ?>
      <tr><td><?= e($s['cognoms']) ?></td><td><?= e($s['nom']) ?></td>
          <td><?= e($s['categoria']) ?></td><td><?= date('d/m/Y', strtotime($s['alta'])) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <?php if ($pagina > 1): ?><a href="?q=<?= urlencode($busca) ?>&p=<?= $pagina - 1 ?>">« Anterior</a><?php endif; ?>
    <?php if ($pagina * PER_PAGINA < $total): ?><a href="?q=<?= urlencode($busca) ?>&p=<?= $pagina + 1 ?>">Siguiente »</a><?php endif; ?>
    </body></html>
    ```

    Con `ATTR_EMULATE_PREPARES` desactivado, cada marcador con nombre se usa **una sola vez**: por eso hay `:q1` y `:q2` con el mismo valor. Fíjate también en que la parte variable de la sentencia (`$where`) la escribe el programa, nunca el usuario; lo que escribe el usuario va siempre como parámetro.

{{% /steps %}}

#### Comprobación

- [ ] El listado muestra los 5 socios del esquema y la búsqueda «Pastor» devuelve dos.
- [ ] Buscar `%` o `'` no produce errores.
- [ ] Con MariaDB parado (`sudo systemctl stop mariadb`) la página muestra un error genérico y el detalle va al registro del pool. Vuelve a arrancarlo.

---

## Práctica 3.2 · Un instalador en PHP

{{< practica num="3.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA6: c, d" entorno="iaw-lab · PHP 8.4 CLI · MariaDB" entrega="no" >}}

#### Objetivo

Escribir un script que **cree la base de datos y las tablas** con un usuario de administración, para poder reinstalar la aplicación en otra máquina con una orden.

#### Desarrollo

{{% steps %}}

1. **Usuario de administración** de la aplicación, solo para instalar:

    ```bash
    sudo mariadb -e "CREATE USER 'foguera_admin'@'localhost' IDENTIFIED BY 'OTRA_CLAVE_LARGA';
      GRANT ALL PRIVILEGES ON foguera_prova.* TO 'foguera_admin'@'localhost';"
    ```

    Trabajaremos sobre `foguera_prova` para no estropear la base de datos buena.

2. **Script** `/var/www/socis/bin/installa.php`, que se ejecuta desde la terminal (no está en `public/`):

    ```php
    <?php
    declare(strict_types=1);
    if (PHP_SAPI !== 'cli') { exit("Solo desde la línea de órdenes\n"); }

    $bd = $argv[1] ?? 'foguera_prova';
    if (!preg_match('/^[a-z_]{1,32}$/', $bd)) { exit("Nombre de base de datos no válido\n"); }
    $clau = getenv('FOGUERA_ADMIN_PASS') ?: exit("Define FOGUERA_ADMIN_PASS\n");

    $pdo = new PDO('mysql:unix_socket=/run/mysqld/mysqld.sock;charset=utf8mb4', 'foguera_admin', $clau,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$bd` CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci");
    $pdo->exec("USE `$bd`");

    $sql = file_get_contents(__DIR__ . '/../sql/esquema.sql');
    // Quitamos la creación de la base de datos del esquema y ejecutamos el resto sentencia a sentencia
    $sql = preg_replace('/^(CREATE DATABASE|USE)\b.*?;\s*$/ims', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $sentencia) {
        $pdo->exec($sentencia);
    }
    $n = $pdo->query('SELECT COUNT(*) FROM socis')->fetchColumn();
    echo "Base de datos $bd instalada con $n socis.\n";
    ```

3. **Ejecuta** el instalador (copia antes el `esquema.sql` a `/var/www/socis/sql/`):

    ```bash
    read -s FOGUERA_ADMIN_PASS && export FOGUERA_ADMIN_PASS
    php /var/www/socis/bin/installa.php foguera_prova
    php /var/www/socis/bin/installa.php "prova; DROP DATABASE foguera"     # debe rechazarse
    ```

4. **Vuelve a ejecutarlo**: falla porque las tablas ya existen. Modifícalo para que, con la opción `--reinstalla`, borre la base de datos antes de crearla, **pidiendo confirmación** (`readline()`).

{{% /steps %}}

#### Comprobación

- [ ] `sudo mariadb foguera_prova -e 'SHOW TABLES'` muestra las cuatro tablas.
- [ ] El nombre de base de datos con `;` se rechaza antes de llegar a MariaDB: los nombres de bases y tablas no se pueden parametrizar, por eso se validan con una expresión regular.
- [ ] El instalador no se puede ejecutar desde el navegador.

#### Limpieza

```bash
sudo mariadb -e "DROP DATABASE foguera_prova;"
unset FOGUERA_ADMIN_PASS
```

---

## Práctica 3.3 · Altas, bajas y modificaciones

{{< practica num="3.3" tipo="Guiada" duracion="3 h" nivel="2" ra="RA6: e" entorno="iaw-lab · PHP 8.4 · PDO" entrega="no" >}}

#### Objetivo

Completar el mantenimiento de socios (CRUD): ver la ficha, dar de alta, modificar y dar de baja, reutilizando la validación del formulario de la UD02.

#### Desarrollo

{{% steps %}}

1. **Una función de validación** en `inc/socis.php`, que reciba `$_POST` y devuelva `[$dades, $errors]` (adapta la de la práctica 2.3).

2. **Ficha y modificación** en `public/soci.php?id=N`:

    ```php
    <?php
    declare(strict_types=1);
    require __DIR__ . '/../inc/auth.php';
    require __DIR__ . '/../inc/bd.php';
    require __DIR__ . '/../inc/socis.php';
    exigeixRol('admin');

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $st = bd()->prepare('SELECT * FROM socis WHERE id = ?');
    $st->execute([$id]);
    $soci = $st->fetch() ?: null;
    if ($id && !$soci) { http_response_code(404); exit('Socio no encontrado.'); }

    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        comprovaCsrf();
        [$dades, $errors] = validaSoci($_POST);
        if (!$errors) {
            try {
                if ($soci) {
                    $st = bd()->prepare('UPDATE socis SET nom=?, cognoms=?, email=?, telefon=?, data_naix=?, categoria=? WHERE id=?');
                    $st->execute([...array_values($dades), $id]);
                } else {
                    $st = bd()->prepare('INSERT INTO socis (nom, cognoms, email, telefon, data_naix, categoria) VALUES (?,?,?,?,?,?)');
                    $st->execute(array_values($dades));
                    $id = (int) bd()->lastInsertId();
                }
                header("Location: soci.php?id=$id&ok=1", true, 303);
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }
                $errors['email'] = 'Ya hay un socio con ese correo.';
            }
        }
        $soci = array_merge($soci ?? [], $dades);
    }
    // ... formulario con los valores de $soci y los $errors
    ```

    `validaSoci()` tiene que devolver las claves **en el mismo orden** que las columnas de la sentencia. Escribe tú el formulario (pista: el de la práctica 2.3).

3. **Baja lógica**: en lugar de borrar, `UPDATE socis SET baixa = CURRENT_DATE WHERE id = ?`, desde un formulario `POST` con confirmación. Los socios de baja salen en gris en el listado y un filtro permite ocultarlos.

4. **Borrado real** solo para el rol `admin` y solo si el socio **no tiene cuotas pagadas**. ¿Qué pasa con sus cuotas pendientes? (Mira la clave foránea en `esquema.sql`).

{{% /steps %}}

#### Comprobación

- [ ] Alta con un correo repetido → mensaje junto al campo, sin pantalla de error.
- [ ] Modificar y recargar la página no duplica cambios.
- [ ] `soci.php?id=9999` devuelve 404 y `soci.php?id=abc` no rompe nada.
- [ ] El borrado elimina también sus cuotas pendientes (`ON DELETE CASCADE`).

---

## Práctica 3.4 · Inyección SQL: ataque y defensa

{{< practica num="3.4" tipo="Guiada" duracion="2 h" nivel="2" ra="RA6: f" entorno="iaw-lab · PHP 8.4 · curl" entrega="no" >}}

#### Objetivo

Ver con tus ojos lo que permite una inyección SQL en una página mal escrita y comprobar que las consultas preparadas y el mínimo privilegio la neutralizan.

> [!CAUTION]
> Esta página es **vulnerable a propósito**. Créala solo en `iaw-lab`, limitada a la red del laboratorio, y **bórrala al terminar**. Probar estas técnicas contra sistemas ajenos es delito.

#### Desarrollo

{{% steps %}}

1. **Página vulnerable** `public/p3_4/cerca-mal.php`:

    ```php
    <?php
    require __DIR__ . '/../../inc/bd.php';
    $q = $_GET['q'] ?? '';
    $sql = "SELECT nom, cognoms FROM socis WHERE cognoms = '$q'";
    echo "<pre>$sql</pre>";
    foreach (bd()->query($sql) as $f) {
        echo htmlspecialchars($f['nom'] . ' ' . $f['cognoms']), '<br>';
    }
    ```

2. **Ataca** (desde el navegador o con `curl -G --data-urlencode`):

    | Valor de `q` | Qué consigue |
    |---|---|
    | `Pastor Ivorra` | Uso normal: un socio |
    | `' OR '1'='1` | Todos los socios |
    | `' UNION SELECT login, hash FROM usuaris -- ` | Los usuarios y sus hashes (si has hecho la práctica 3.6) |
    | `' UNION SELECT user, host FROM mysql.user -- ` | Falla: `foguera_app` no tiene permisos sobre `mysql` |
    | `'; DROP TABLE actes; -- ` | Falla: PDO no ejecuta varias sentencias así y el usuario no tiene `DROP` |

    ```bash
    curl -sk -G https://socis.foguera.test/p3_4/cerca-mal.php --data-urlencode "q=' OR '1'='1"
    ```

3. **Corrígela** en `cerca-be.php` con `prepare()` y `execute([$q])`, y repite todos los ataques.

4. **Mira el registro** de consultas de MariaDB para ver qué le llega al gestor en cada caso:

    ```bash
    sudo mariadb -e "SET GLOBAL general_log_file='/var/log/mysql/general.log'; SET GLOBAL general_log=ON;"
    sudo tail -f /var/log/mysql/general.log
    ```

    Con la versión preparada verás `Prepare` y `Execute` por separado, y el valor tratado siempre como texto.

{{% /steps %}}

#### Comprobación

- [ ] Has reproducido los ataques de la tabla y entiendes por qué fallan los dos últimos.
- [ ] Con `cerca-be.php` ningún ataque devuelve más que el socio cuyo apellido coincide literalmente (ninguno).

#### Limpieza

```bash
rm -r /var/www/socis/public/p3_4
sudo mariadb -e "SET GLOBAL general_log=OFF;"
```

---

## Práctica 3.5 · Cobro de cuotas con transacciones

{{< practica num="3.5" tipo="Guiada" duracion="2 h" nivel="2" ra="RA6: e, g" entorno="iaw-lab · PHP 8.4 · PDO" entrega="no" >}}

#### Objetivo

Una pantalla de tesorería que muestra las cuotas pendientes de un socio y permite cobrar varias a la vez de forma **atómica**, sin consultas repetidas.

#### Desarrollo

{{% steps %}}

1. **Resumen de cuotas** con una sola consulta (sin N+1) en `public/quotes.php` (roles `admin` y `tresoreria`):

    ```sql
    SELECT s.id, s.cognoms, s.nom,
           COUNT(q.id)                                   AS terminis,
           SUM(q.pagada IS NULL)                         AS pendents,
           COALESCE(SUM(CASE WHEN q.pagada IS NULL THEN q.import END), 0) AS deute
    FROM socis s
    LEFT JOIN quotes q ON q.soci_id = s.id AND q.exercici = :exercici
    WHERE s.baixa IS NULL
    GROUP BY s.id, s.cognoms, s.nom
    ORDER BY deute DESC, s.cognoms;
    ```

2. **Pantalla de cobro** `public/cobra.php?soci=N`: lista de cuotas pendientes con una casilla cada una (`name="quota[]"`). Al enviar, aplica la **transacción** de la sección 6 de la teoría, comprobando que cada cuota pertenece a ese socio.

3. **Prueba el fallo**: con las herramientas del navegador, cambia el valor de una casilla por el `id` de una cuota de **otro** socio y envía. No debe registrarse **ningún** pago.

4. **Mide** cuántas consultas hace la página de resumen con el `general_log` de la práctica anterior. Escribe una versión con N+1 (una consulta de socios y otra de cuotas por cada socio) y compara con `ab -n 200 -c 10`.

{{% /steps %}}

#### Comprobación

- [ ] La deuda total coincide con `SELECT SUM(import) FROM quotes WHERE pagada IS NULL`.
- [ ] Un formulario manipulado no cambia nada (todo o nada).
- [ ] Anotas los *requests per second* de las dos versiones del resumen.

---

## Práctica 3.6 · Usuarios de la aplicación en la base de datos

{{< practica num="3.6" tipo="Autónoma" duracion="2 h" nivel="2" ra="RA6: e, f" entorno="iaw-lab · PHP 8.4 · PDO" entrega="ud03/p3_6.md + código" >}}

#### Encargo

Pasa los usuarios de `inc/usuaris.php` (práctica 2.5) a la tabla `usuaris` del esquema:

1. Script de terminal `bin/nou-usuari.php` que pida login, rol y contraseña (sin eco) e inserte el usuario con `password_hash`.
2. `login()` consulta la tabla con una consulta preparada, comprueba `actiu` y, si `password_needs_rehash()` lo indica, actualiza el hash.
3. Página `usuaris.php` (solo `admin`) para activar y desactivar usuarios y cambiar su rol. Un administrador no puede desactivarse a sí mismo.
4. Registra en una tabla `accessos` (créala con el usuario de administración) cada inicio de sesión correcto o fallido con fecha, login e IP, y muestra los últimos 50 a `admin`.

En el informe, explica qué privilegios necesita `foguera_app` sobre la nueva tabla y concédeselos.

---

## Práctica 3.7 · Cien mil socios

{{< practica num="3.7" tipo="Reto" duracion="1 h" nivel="3" ra="RA6: g" entorno="iaw-lab · MariaDB · ab" entrega="ud03/p3_7.md" >}}

#### Encargo

1. Genera **100 000 socios** ficticios en una copia de la base de datos (pista: un script PHP con una sentencia preparada y una transacción cada 1000 inserciones; mide cuánto tarda con y sin transacción).
2. Mide con `ab -n 500 -c 20` la búsqueda por apellidos **sin** el índice `idx_cognoms` y **con** él. Usa `EXPLAIN` en los dos casos.
3. Comprueba que `LIKE '%Pastor%'` no aprovecha el índice y `LIKE 'Pastor%'` sí. Propón cómo buscar por cualquier parte del apellido (pista: índice `FULLTEXT`).
4. Activa el *slow query log* con `long_query_time = 0.2` y localiza la consulta más lenta de tu aplicación.

Entrega una tabla con las mediciones y tus conclusiones.

---

## Práctica 3.8 · La aplicación socis

{{< practica num="3.8" tipo="Proyecto" duracion="2 h" nivel="3" ra="RA6: a, b, c, d, e, f, g" entorno="iaw-lab · PHP 8.4 · MariaDB · Git" entrega="ud03/app-socis/ + README.md" >}}

#### Objetivo

Entregar la aplicación de socios completa y lista para instalar en otro servidor.

#### Requisitos

| Parte | Qué debe hacer |
|---|---|
| Instalación | `bin/installa.php` crea la base de datos y las tablas; `config.ejemplo.php` en Git, `config.php` no |
| Socios | Listado con búsqueda y paginación, ficha, alta, modificación, baja lógica |
| Cuotas | Resumen de deuda por socio y cobro de varias cuotas en una transacción |
| Usuarios | En la tabla `usuaris`, con roles y registro de accesos |
| Actos | Listado y alta de actos del calendario (la tabla `actes` se usará en la UD06) |
| Seguridad | Todas las consultas con parámetros, mínimo privilegio, CSRF, escape de salidas, errores solo al registro |
| Rendimiento | Índices justificados; ninguna página con N+1 |

#### Entrega

Código en `ud03/app-socis/` y `README.md` con: requisitos (versiones de PHP y extensiones, MariaDB), instalación paso a paso, usuarios de MariaDB y sus privilegios, tabla de pruebas funcionales y de seguridad (incluida la inyección SQL) y las mediciones de rendimiento.
