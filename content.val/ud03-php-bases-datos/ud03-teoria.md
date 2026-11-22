---
title: "UD03 · Teoria"
weight: 1
bookToc: true
---

# UD03 · PHP i bases de dades

## Resum del tema

Quasi totes les aplicacions web són, en el fons, una interfície per a llegir i escriure en una base de dades. PHP es comunica amb el gestor a través d'una **extensió** i li envia sentències SQL; el gestor torna files que PHP convertix en HTML. Fer-ho bé significa tres coses: que les dades arriben **íntegres** (validació, restriccions, transaccions), que ningú no puga **colar SQL** a través d'un formulari i que l'aplicació continue **responent ràpid** quan hi haja milers de registres.

{{< ra "RA6:a,b,c,d,e,f,g" >}}

### Objectius d'aprenentatge

- Triar el gestor de bases de dades adequat per a una aplicació web.
- Comprovar la integració de PHP amb el gestor i configurar la connexió amb PDO.
- Crear bases de dades i taules, consultar i modificar dades des de PHP.
- Utilitzar transaccions i restriccions per a mantindre la integritat.
- Evitar la injecció SQL i aplicar el mínim privilegi.
- Mesurar el rendiment i millorar-lo amb índexs i consultes ben escrites.

---

## 1. Gestors de bases de dades en entorns web (CA RA6.a)

| Gestor | Tipus | Llicència | On el trobaràs |
|---|---|---|---|
| **MariaDB** / **MySQL** | Relacional | GPL (MySQL també comercial) | WordPress, Joomla, Moodle, Nextcloud, PrestaShop: l'estàndard de LAMP |
| **PostgreSQL** | Relacional | PostgreSQL (lliure, permissiva) | Aplicacions a mida, Django, sistemes amb dades geogràfiques (PostGIS) |
| **SQLite** | Relacional en un fitxer | Domini públic | Aplicacions xicotetes, proves, mòbils; sense servidor |
| **SQL Server** / **Oracle** | Relacional | Comercial | Empreses amb entorns Microsoft o Oracle |
| **MongoDB** | Documents (NoSQL) | SSPL | API amb dades poc estructurades |
| **Redis** / **Valkey** | Clau-valor en memòria | BSD / RSAL | Memòria cau, sessions, cues (Nextcloud la utilitza en la UD07) |

Per a una aplicació com la de socis, amb dades ben estructurades (socis, quotes, pagaments) i relacions entre elles, l'adequat és un **gestor relacional**. Es tria MariaDB perquè és el que ja tens en el servidor i el que utilitzen els CMS del mòdul.

---

## 2. Integració de PHP amb el gestor (CA RA6.b)

PHP parla amb cada gestor mitjançant extensions:

| Extensió | Gestors | Estil |
|---|---|---|
| `mysqli` | Només MySQL/MariaDB | Procedimental o orientat a objectes |
| **PDO** + controlador (`pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`…) | Molts, amb la mateixa interfície | Orientat a objectes |

S'utilitza **PDO** perquè la mateixa manera de treballar servix per a qualsevol gestor i perquè les seues consultes preparades són senzilles. Per a comprovar que la integració hi és:

```bash
php -m | grep -i -E 'pdo|mysql'
php -r 'print_r(PDO::getAvailableDrivers());'
```

```text
mysqli
mysqlnd
PDO
pdo_mysql
Array ( [0] => mysql )
```

> [!WARNING]
> `php -m` mostra les extensions de la **CLI**. Les de PHP-FPM poden ser distintes: comprova-ho també amb una pàgina que cride `PDO::getAvailableDrivers()` (i esborra-la després).

---

## 3. La connexió (CA RA6.c)

Una connexió PDO necessita un **DSN** (cadena que indica gestor, servidor i base de dades), un usuari i una contrasenya:

```php
<?php
// inc/bd.php
declare(strict_types=1);

function bd(): PDO
{
    static $pdo = null;                       // una sola conexión por petición
    if ($pdo === null) {
        $cfg = require __DIR__ . '/../config.php';
        $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // los errores lanzan excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // filas como arrays asociativos
            PDO::ATTR_EMULATE_PREPARES   => false,                    // preparación real en el servidor
        ]);
    }
    return $pdo;
}
```

| DSN | Quan |
|---|---|
| `mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=foguera;charset=utf8mb4` | Gestor en la mateixa màquina (més ràpid; no obri port) |
| `mysql:host=db;port=3306;dbname=foguera;charset=utf8mb4` | Gestor en una altra màquina o en un altre contenidor |
| `pgsql:host=localhost;dbname=foguera` | PostgreSQL |
| `sqlite:/var/www/socis/dades/foguera.sqlite` | SQLite |

> [!IMPORTANT]
> El fitxer amb les credencials va **fora del `DocumentRoot`**, amb permisos `640` i llegible només per l'usuari del pool. **No** es puja a Git: es puja un `config.ejemplo.php` sense contrasenyes.

---

## 4. Crear bases de dades i taules des de PHP (CA RA6.d)

Les aplicacions web solen portar un **instal·lador** que crea les taules la primera vegada (ho veuràs en WordPress en la UD04). Es fa amb `exec()`, que executa sentències sense resultats:

```php
<?php
$admin = new PDO('mysql:unix_socket=/run/mysqld/mysqld.sock;charset=utf8mb4',
                 'foguera_admin', $claveAdmin, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$admin->exec('CREATE DATABASE IF NOT EXISTS foguera CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci');
$admin->exec('USE foguera');
$admin->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS socis (
      id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      nom       VARCHAR(60) NOT NULL,
      cognoms   VARCHAR(90) NOT NULL,
      email     VARCHAR(120) UNIQUE,
      categoria ENUM('adult','infantil','jubilat') NOT NULL DEFAULT 'adult'
    ) ENGINE=InnoDB
    SQL);
```

Les sentències DDL (`CREATE`, `ALTER`, `DROP`) s'executen amb un **usuari d'administració** distint del de l'aplicació, i només durant la instal·lació. Després, l'instal·lador s'esborra o es bloqueja.

---

## 5. Obtindre informació (CA RA6.e)

```php
<?php
// Sin datos del usuario: query()
$socis = bd()->query('SELECT id, nom, cognoms, categoria FROM socis ORDER BY cognoms')->fetchAll();

// Con datos del usuario: SIEMPRE prepare() + execute()
$st = bd()->prepare('SELECT * FROM socis WHERE id = :id');
$st->execute(['id' => $id]);
$soci = $st->fetch();                 // un array o false si no existe

// Búsqueda con LIKE: el comodín va en el valor, no en la sentencia
$st = bd()->prepare('SELECT id, nom, cognoms FROM socis WHERE cognoms LIKE :q LIMIT 50');
$st->execute(['q' => '%' . $busca . '%']);
foreach ($st as $fila) {
    echo htmlspecialchars($fila['cognoms'] . ', ' . $fila['nom']), '<br>';
}
```

| Mètode | Torna |
|---|---|
| `fetch()` | La fila següent (o `false`) |
| `fetchAll()` | Totes les files en un array (compte amb taules enormes) |
| `fetchColumn()` | El valor de la primera columna (ideal per a `COUNT(*)`) |
| `rowCount()` | Files afectades per un `INSERT`/`UPDATE`/`DELETE` |
| `lastInsertId()` | L'`id` autoincremental acabat de crear |

Per a llistats llargs es **pagina** amb `LIMIT` i `OFFSET`, que també es passen com a paràmetres (enters).

---

## 6. Modificar informació i transaccions (CA RA6.e)

```php
<?php
$st = bd()->prepare('INSERT INTO socis (nom, cognoms, email, categoria) VALUES (?, ?, ?, ?)');
$st->execute([$nom, $cognoms, $email ?: null, $categoria]);
$nouId = (int) bd()->lastInsertId();

$st = bd()->prepare('UPDATE quotes SET pagada = CURRENT_DATE WHERE id = ? AND pagada IS NULL');
$st->execute([$idQuota]);
if ($st->rowCount() === 0) {
    // ya estaba pagada o no existe
}
```

Una **transacció** agrupa diverses operacions que s'han de fer **totes o cap**: si la tresoreria cobra tres terminis de colp i falla el tercer, no pot quedar a mitges.

```php
<?php
$pdo = bd();
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('UPDATE quotes SET pagada = CURRENT_DATE WHERE id = ? AND soci_id = ? AND pagada IS NULL');
    foreach ($idsQuotes as $idq) {
        $st->execute([$idq, $idSoci]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException("La cuota $idq no se puede cobrar");
        }
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    $error = 'No se ha registrado ningún pago.';
}
```

> [!NOTE]
> Les transaccions només funcionen amb motors transaccionals (**InnoDB**, el de sèrie en MariaDB). Les sentències DDL provoquen un `COMMIT` implícit: no es poden desfer.

---

## 7. Verificació de la informació

La integritat es protegix en **dos llocs**:

| On | Què | Exemple |
|---|---|---|
| **PHP** | Validar format i regles abans d'enviar | Correu vàlid, data no futura, categoria permesa |
| **Base de dades** | Restriccions que ningú no es pot saltar | `NOT NULL`, `UNIQUE`, `FOREIGN KEY`, `CHECK`, tipus, `ENUM` |

Si una restricció salta, PDO llança una `PDOException` amb el codi SQLSTATE `23000`. Es captura per a donar un missatge útil:

```php
<?php
try {
    $st->execute([$nom, $cognoms, $email, $categoria]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        $errors['email'] = 'Ya hay un socio con ese correo.';
    } else {
        throw $e;      // otros errores: que los gestione el nivel superior
    }
}
```

---

## 8. Gestió d'errors

Amb `PDO::ERRMODE_EXCEPTION`, qualsevol error (connexió, sintaxi, restricció) és una excepció. L'aplicació ha de:

1. **Capturar-la** on puga fer alguna cosa útil (mostrar un error de formulari, desfer una transacció).
2. **Registrar** el detall tècnic amb `error_log()`.
3. Mostrar a l'usuari un missatge **genèric**, sense la consulta ni el missatge del gestor (que revelarien noms de taules i columnes).

```php
<?php
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    echo 'Se ha producido un error. Inténtalo más tarde.';
});
```

---

## 9. Seguretat en l'accés (CA RA6.f)

### 9.1 Injecció SQL

Si es construïx la sentència **apegant** dades de l'usuari, l'usuari pot canviar la sentència:

```php
<?php
// ❌ VULNERABLE
$sql = "SELECT * FROM usuaris WHERE login = '" . $_POST['login'] . "'";
```

Amb el login `' OR '1'='1' -- ` la sentència queda `SELECT * FROM usuaris WHERE login = '' OR '1'='1' -- '` i torna **tots** els usuaris. Amb altres variants es poden llegir altres taules o, si l'usuari té permisos, esborrar-les.

La solució és utilitzar **consultes preparades**: la sentència i les dades viatgen per separat i el gestor no interpreta mai les dades com a SQL.

```php
<?php
// ✅ SEGURO
$st = bd()->prepare('SELECT * FROM usuaris WHERE login = ?');
$st->execute([$_POST['login']]);
```

> [!CAUTION]
> Els paràmetres només substituïxen **valors**, no noms de taules o columnes ni `ASC`/`DESC`. Si l'usuari tria la columna d'ordenació, compara-la amb una **llista blanca**: `$ordre = in_array($_GET['o'], ['nom', 'cognoms', 'alta'], true) ? $_GET['o'] : 'cognoms';`.

### 9.2 Les altres capes

| Mesura | Per què |
|---|---|
| Usuari de l'aplicació amb `SELECT, INSERT, UPDATE, DELETE` sobre la seua base de dades | Una injecció no podrà esborrar taules ni llegir altres bases |
| Gestor escoltant només en `localhost` o en una xarxa interna | No es pot atacar directament des d'Internet |
| Contrasenyes dels usuaris de l'aplicació amb `password_hash` en la taula `usuaris` | Si roben la base de dades, no tenen les contrasenyes |
| Autorització per rol en el servidor (UD02) i per registre | La consulta inclou la condició (`WHERE id = ? AND soci_id = ?`) |
| `htmlspecialchars` en mostrar el que s'ha llegit | El que hi ha en la base de dades també pot contindre HTML maliciós |
| Còpies de seguretat (`mariadb-dump`) | Davant d'un error o un atac, poder tornar arrere |

---

## 10. Funcionament i rendiment (CA RA6.g)

Una aplicació que funciona amb 5 socis pot ser inutilitzable amb 100 000. El que cal vigilar:

| Problema | Com es detecta | Solució |
|---|---|---|
| Consultes que recorren tota la taula | `EXPLAIN SELECT ...` mostra `type: ALL` i moltes files | **Índex** en les columnes del `WHERE`, `JOIN` i `ORDER BY` |
| Consultes lentes en producció | *Slow query log* de MariaDB | Revisar-les amb `EXPLAIN` |
| **N+1 consultes** | Un bucle que fa una consulta per cada fila | Un `JOIN` o un `WHERE id IN (...)` |
| Llistats enormes | Pàgina lenta, molta memòria | Paginació (`LIMIT`) |
| PHP recompila en cada petició | — | **OPcache** activat (ho està per defecte en PHP-FPM) |

```sql
EXPLAIN SELECT * FROM socis WHERE cognoms LIKE 'Pastor%';
CREATE INDEX idx_cognoms ON socis (cognoms);
```

Per a mesurar l'aplicació completa es fan **proves de càrrega** amb moltes peticions simultànies:

```bash
sudo apt install -y apache2-utils
ab -n 1000 -c 20 https://socis.foguera.test/llistat.php
```

```text
Requests per second:    412.35 [#/sec] (mean)
Time per request:       48.502 [ms] (mean)
Percentage of the requests served within a certain time (ms)
  95%     71
```

L'important no és el número absolut, sinó **comparar** abans i després d'un canvi (un índex, una consulta reescrita) en les mateixes condicions.

---

## 11. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| `SQLSTATE[HY000] [2002] No such file or directory` | Ruta del sòcol incorrecta o MariaDB aturat | `systemctl status mariadb`; `ls /run/mysqld/` |
| `SQLSTATE[HY000] [1045] Access denied` | Usuari, contrasenya o host | Provar amb el client `mariadb -u ... -p` |
| `SQLSTATE[42S02] Base table or view not found` | Taula inexistent o base de dades equivocada en el DSN | `SHOW TABLES` |
| `SQLSTATE[HY093] Invalid parameter number` | No coincidixen els `?`/`:nom` amb els valors passats | Comptar paràmetres |
| `SQLSTATE[42000] ... command denied` | L'usuari de l'aplicació no té eixe privilegi (bé!) | Si és DDL, fer-ho amb l'usuari d'administració |
| Accents i enyes trencats | Falta `charset=utf8mb4` en el DSN o taules en `latin1` | UTF-8 de punta a punta |

## 12. Resum

- MariaDB és el gestor de referència en LAMP; PHP l'utilitza a través de **PDO**.
- La connexió es centralitza en una funció amb `ERRMODE_EXCEPTION`, i les credencials viuen fora del `DocumentRoot`.
- DDL amb un usuari d'administració i només en instal·lar; l'aplicació utilitza un usuari de mínim privilegi.
- **Tota dada de l'usuari va com a paràmetre** d'una consulta preparada. Els noms de columnes, per llista blanca.
- Transaccions per a operacions que han de ser atòmiques; restriccions en la base de dades per a la integritat.
- Rendiment: `EXPLAIN`, índexs, evitar N+1, paginar i mesurar amb `ab`.

## 13. Autoavaluació

{{< quiz >}}
- q: "Quin avantatge té PDO enfront de `mysqli`?"
  options: ["És més ràpid amb MariaDB", "Utilitza la mateixa interfície per a gestors distints", "No necessita contrasenya", "Evita automàticament la injecció SQL encara que es concatenen cadenes"]
  answer: 1
  explain: "PDO és una capa comuna: amb un altre controlador (`pdo_pgsql`, `pdo_sqlite`) el codi quasi no canvia. La injecció només s'evita si utilitzes paràmetres."
- q: "Quina d'estes consultes és segura davant de la injecció SQL?"
  options: ["`query(\"SELECT * FROM socis WHERE id = $id\")`", "`query('SELECT * FROM socis WHERE id = ' . (int) $id)` i `prepare('... WHERE id = ?')` amb `execute([$id])`", "`query(\"SELECT * FROM socis WHERE id = '\" . addslashes($id) . \"'\")`", "Cap: cal utilitzar un tallafoc d'aplicacions"]
  answer: 1
  explain: "Forçar a enter elimina qualsevol SQL, i la consulta preparada separa sentència i dades. `addslashes` no és una defensa fiable."
- q: "La tresoreria marca tres terminis com a pagats i el tercer falla. Què garantix que no en queden dos pagats i un no?"
  options: ["Un índex", "Una transacció amb `rollBack()` en fallar", "`ERRMODE_SILENT`", "Fer tres pàgines distintes"]
  answer: 1
  explain: "La transacció fa que el conjunt siga atòmic: o es confirmen tots els canvis amb `commit()` o es desfan tots."
- q: "`EXPLAIN` mostra `type: ALL` i `rows: 100000` en la cerca per cognoms. Què fas?"
  options: ["Augmentar `memory_limit`", "Crear un índex sobre `cognoms`", "Canviar a SQLite", "Llevar l'`ORDER BY`"]
  answer: 1
  explain: "`ALL` significa que recorre la taula sencera. Un índex permet localitzar les files sense llegir-les totes."
- q: "L'usuari de MariaDB de l'aplicació rep `DROP command denied`. Què significa?"
  options: ["Que la instal·lació està malament i cal donar-li `ALL PRIVILEGES`", "Que el mínim privilegi funciona: l'aplicació no ha d'esborrar taules", "Que MariaDB està aturat", "Que falta el controlador PDO"]
  answer: 1
  explain: "És el comportament desitjat. Les operacions d'estructura es fan amb un altre usuari, només en instal·lar o actualitzar."
{{< /quiz >}}

## Referències

- [PHP: PDO](https://www.php.net/manual/es/book.pdo.php) · [Sentències preparades](https://www.php.net/manual/es/pdo.prepared-statements.php)
- [MariaDB: EXPLAIN](https://mariadb.com/kb/en/explain/) · [Slow Query Log](https://mariadb.com/kb/en/slow-query-log-overview/)
- [OWASP: SQL Injection Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html)
- [Apache: ab - Apache HTTP server benchmarking tool](https://httpd.apache.org/docs/2.4/programs/ab.html)
