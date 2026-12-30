---
title: "UD03 · Teoría"
weight: 1
bookToc: true
---

# UD03 · PHP y bases de datos

## Resumen del tema

Casi todas las aplicaciones web son, en el fondo, una interfaz para leer y escribir en una base de datos. PHP se comunica con el gestor a través de una **extensión** y le envía sentencias SQL; el gestor devuelve filas que PHP convierte en HTML. Hacerlo bien significa tres cosas: que los datos lleguen **íntegros** (validación, restricciones, transacciones), que nadie pueda **colar SQL** a través de un formulario y que la aplicación siga **respondiendo rápido** cuando haya miles de registros.

{{< ra "RA6:a,b,c,d,e,f,g" >}}

### Objetivos de aprendizaje

- Elegir el gestor de bases de datos adecuado para una aplicación web.
- Comprobar la integración de PHP con el gestor y configurar la conexión con PDO.
- Crear bases de datos y tablas, consultar y modificar datos desde PHP.
- Usar transacciones y restricciones para mantener la integridad.
- Evitar la inyección SQL y aplicar el mínimo privilegio.
- Medir el rendimiento y mejorarlo con índices y consultas bien escritas.

---

## 1. Gestores de bases de datos en entornos web (CE RA6.a)

| Gestor | Tipo | Licencia | Dónde lo encontrarás |
|---|---|---|---|
| **MariaDB** / **MySQL** | Relacional | GPL (MySQL también comercial) | WordPress, Joomla, Moodle, Nextcloud, PrestaShop: el estándar de LAMP |
| **PostgreSQL** | Relacional | PostgreSQL (libre, permisiva) | Aplicaciones a medida, Django, sistemas con datos geográficos (PostGIS) |
| **SQLite** | Relacional en un fichero | Dominio público | Aplicaciones pequeñas, pruebas, móviles; sin servidor |
| **SQL Server** / **Oracle** | Relacional | Comercial | Empresas con entornos Microsoft u Oracle |
| **MongoDB** | Documentos (NoSQL) | SSPL | APIs con datos poco estructurados |
| **Redis** / **Valkey** | Clave-valor en memoria | BSD / RSAL | Caché, sesiones, colas (Nextcloud la usa en la UD07) |

Para una aplicación como la de socios, con datos bien estructurados (socios, cuotas, pagos) y relaciones entre ellos, lo adecuado es un **gestor relacional**. Se elige MariaDB porque es el que ya tienes en el servidor y el que usan los CMS del módulo.

---

## 2. Integración de PHP con el gestor (CE RA6.b)

PHP habla con cada gestor mediante extensiones:

| Extensión | Gestores | Estilo |
|---|---|---|
| `mysqli` | Solo MySQL/MariaDB | Procedimental u orientado a objetos |
| **PDO** + controlador (`pdo_mysql`, `pdo_pgsql`, `pdo_sqlite`…) | Muchos, con la misma interfaz | Orientado a objetos |

Se usa **PDO** porque la misma forma de trabajar sirve para cualquier gestor y porque sus consultas preparadas son sencillas. Para comprobar que la integración está:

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
> `php -m` muestra las extensiones de la **CLI**. Las de PHP-FPM pueden ser distintas: compruébalo también con una página que llame a `PDO::getAvailableDrivers()` (y bórrala después).

---

## 3. La conexión (CE RA6.c)

Una conexión PDO necesita un **DSN** (cadena que indica gestor, servidor y base de datos), un usuario y una contraseña:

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

| DSN | Cuándo |
|---|---|
| `mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=foguera;charset=utf8mb4` | Gestor en la misma máquina (más rápido; no abre puerto) |
| `mysql:host=db;port=3306;dbname=foguera;charset=utf8mb4` | Gestor en otra máquina o en otro contenedor |
| `pgsql:host=localhost;dbname=foguera` | PostgreSQL |
| `sqlite:/var/www/socis/dades/foguera.sqlite` | SQLite |

> [!IMPORTANT]
> El fichero con las credenciales va **fuera del `DocumentRoot`**, con permisos `640` y legible solo por el usuario del pool. **No** se sube a Git: se sube un `config.ejemplo.php` sin contraseñas.

---

## 4. Crear bases de datos y tablas desde PHP (CE RA6.d)

Las aplicaciones web suelen traer un **instalador** que crea las tablas la primera vez (lo verás en WordPress en la UD04). Se hace con `exec()`, que ejecuta sentencias sin resultados:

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

Las sentencias DDL (`CREATE`, `ALTER`, `DROP`) se ejecutan con un **usuario de administración** distinto del de la aplicación, y solo durante la instalación. Después, el instalador se borra o se bloquea.

---

## 5. Obtener información (CE RA6.e)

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

| Método | Devuelve |
|---|---|
| `fetch()` | La siguiente fila (o `false`) |
| `fetchAll()` | Todas las filas en un array (cuidado con tablas enormes) |
| `fetchColumn()` | El valor de la primera columna (ideal para `COUNT(*)`) |
| `rowCount()` | Filas afectadas por un `INSERT`/`UPDATE`/`DELETE` |
| `lastInsertId()` | El `id` autoincremental recién creado |

Para listados largos se **pagina** con `LIMIT` y `OFFSET`, que también se pasan como parámetros (enteros).

> [!TIP]
> **Prueba primero la consulta en el cliente `mariadb`.** Si allí falla, el problema es el SQL. Si allí funciona, busca en el PHP.

---

## 6. Modificar información y transacciones (CE RA6.e)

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

Una **transacción** agrupa varias operaciones que tienen que hacerse **todas o ninguna**: si la tesorería cobra tres plazos de golpe y falla el tercero, no puede quedar a medias.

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

{{< ilustra id="ud03-transaccion" alt="Se cobran tres plazos y falla el tercero. Sin transacción quedan dos cobrados y uno no. Con transacción, el ROLLBACK deshace los dos primeros y todo queda como al principio." pie="O los tres o ninguno: la transacción no deja cobros a medias." >}}

> [!NOTE]
> Las transacciones solo funcionan con motores transaccionales (**InnoDB**, el de serie en MariaDB). Las sentencias DDL provocan un `COMMIT` implícito: no se pueden deshacer.

---

## 7. Verificación de la información

La integridad se protege en **dos sitios**:

| Dónde | Qué | Ejemplo |
|---|---|---|
| **PHP** | Validar formato y reglas antes de enviar | Correo válido, fecha no futura, categoría permitida |
| **Base de datos** | Restricciones que nadie se puede saltar | `NOT NULL`, `UNIQUE`, `FOREIGN KEY`, `CHECK`, tipos, `ENUM` |

Si una restricción salta, PDO lanza una `PDOException` con el código SQLSTATE `23000`. Se captura para dar un mensaje útil:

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

## 8. Gestión de errores

Con `PDO::ERRMODE_EXCEPTION`, cualquier fallo (conexión, sintaxis, restricción) es una excepción. La aplicación debe:

1. **Capturarla** donde pueda hacer algo útil (mostrar un error de formulario, deshacer una transacción).
2. **Registrar** el detalle técnico con `error_log()`.
3. Mostrar al usuario un mensaje **genérico**, sin la consulta ni el mensaje del gestor (que revelarían nombres de tablas y columnas).

```php
<?php
set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    echo 'Se ha producido un error. Inténtalo más tarde.';
});
```

---

## 9. Seguridad en el acceso (CE RA6.f)

### 9.1 Inyección SQL

Si se construye la sentencia **pegando** datos del usuario, el usuario puede cambiar la sentencia:

```php
<?php
// ❌ VULNERABLE
$sql = "SELECT * FROM usuaris WHERE login = '" . $_POST['login'] . "'";
```

Con el login `' OR '1'='1' -- ` la sentencia queda `SELECT * FROM usuaris WHERE login = '' OR '1'='1' -- '` y devuelve **todos** los usuarios. Con otras variantes se pueden leer otras tablas o, si el usuario tiene permisos, borrarlas.

La solución es usar **consultas preparadas**: la sentencia y los datos viajan por separado y el gestor nunca interpreta los datos como SQL.

```php
<?php
// ✅ SEGURO
$st = bd()->prepare('SELECT * FROM usuaris WHERE login = ?');
$st->execute([$_POST['login']]);
```

> [!CAUTION]
> Los parámetros solo sustituyen **valores**, no nombres de tablas o columnas ni `ASC`/`DESC`. Si el usuario elige la columna de ordenación, compárala con una **lista blanca**: `$ordre = in_array($_GET['o'], ['nom', 'cognoms', 'alta'], true) ? $_GET['o'] : 'cognoms';`.

{{< ilustra id="ud06-pdo" alt="Si el texto del usuario se pega dentro de la consulta, puede cambiarla y devolver todas las filas. Con una consulta preparada, el texto viaja aparte y se trata siempre como un dato." pie="Con prepare y execute, lo que escribe el usuario nunca se convierte en parte de la orden." >}}

### 9.2 Las demás capas

| Medida | Por qué |
|---|---|
| Usuario de la aplicación con `SELECT, INSERT, UPDATE, DELETE` sobre su base de datos | Una inyección no podrá borrar tablas ni leer otras bases |
| Gestor escuchando solo en `localhost` o en una red interna | No se puede atacar directamente desde Internet |
| Contraseñas de los usuarios de la aplicación con `password_hash` en la tabla `usuaris` | Si roban la base de datos, no tienen las contraseñas |
| Autorización por rol en el servidor (UD02) y por registro | La consulta incluye la condición (`WHERE id = ? AND soci_id = ?`) |
| `htmlspecialchars` al mostrar lo leído | Lo que hay en la base de datos también puede contener HTML malicioso |
| Copias de seguridad (`mariadb-dump`) | Ante un error o un ataque, poder volver atrás |

---

## 10. Funcionamiento y rendimiento (CE RA6.g)

Una aplicación que funciona con 5 socios puede ser inutilizable con 100 000. Lo que hay que vigilar:

| Problema | Cómo se detecta | Solución |
|---|---|---|
| Consultas que recorren toda la tabla | `EXPLAIN SELECT ...` muestra `type: ALL` y muchas filas | **Índice** en las columnas del `WHERE`, `JOIN` y `ORDER BY` |
| Consultas lentas en producción | *Slow query log* de MariaDB | Revisarlas con `EXPLAIN` |
| **N+1 consultas** | Un bucle que hace una consulta por cada fila | Un `JOIN` o un `WHERE id IN (...)` |
| Listados enormes | Página lenta, mucha memoria | Paginación (`LIMIT`) |
| PHP recompila en cada petición | — | **OPcache** activado (lo está por defecto en PHP-FPM) |

```sql
EXPLAIN SELECT * FROM socis WHERE cognoms LIKE 'Pastor%';
CREATE INDEX idx_cognoms ON socis (cognoms);
```

Para medir la aplicación completa se hacen **pruebas de carga** con muchas peticiones simultáneas:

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

Lo importante no es el número absoluto, sino **comparar** antes y después de un cambio (un índice, una consulta reescrita) en las mismas condiciones.

---

## 11. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| `SQLSTATE[HY000] [2002] No such file or directory` | Ruta del socket incorrecta o MariaDB parado | `systemctl status mariadb`; `ls /run/mysqld/` |
| `SQLSTATE[HY000] [1045] Access denied` | Usuario, contraseña o host | Probar con el cliente `mariadb -u ... -p` |
| `SQLSTATE[42S02] Base table or view not found` | Tabla inexistente o base de datos equivocada en el DSN | `SHOW TABLES` |
| `SQLSTATE[HY093] Invalid parameter number` | No coinciden los `?`/`:nombre` con los valores pasados | Contar parámetros |
| `SQLSTATE[42000] ... command denied` | El usuario de la aplicación no tiene ese privilegio (¡bien!) | Si es DDL, hacerlo con el usuario de administración |
| Acentos y eñes rotos | Falta `charset=utf8mb4` en el DSN o tablas en `latin1` | UTF-8 de punta a punta |

## 12. Resumen

- MariaDB es el gestor de referencia en LAMP; PHP lo usa a través de **PDO**.
- La conexión se centraliza en una función con `ERRMODE_EXCEPTION`, y las credenciales viven fuera del `DocumentRoot`.
- DDL con un usuario de administración y solo al instalar; la aplicación usa un usuario de mínimo privilegio.
- **Todo dato del usuario va como parámetro** de una consulta preparada. Los nombres de columnas, por lista blanca.
- Transacciones para operaciones que deben ser atómicas; restricciones en la base de datos para la integridad.
- Rendimiento: `EXPLAIN`, índices, evitar N+1, paginar y medir con `ab`.

## 13. Autoevaluación

{{< quiz >}}
- q: "¿Qué ventaja tiene PDO frente a `mysqli`?"
  options: ["Es más rápido con MariaDB", "Usa la misma interfaz para distintos gestores", "No necesita contraseña", "Evita automáticamente la inyección SQL aunque se concatenen cadenas"]
  answer: 1
  explain: "PDO es una capa común: con otro controlador (`pdo_pgsql`, `pdo_sqlite`) el código casi no cambia. La inyección solo se evita si usas parámetros."
- q: "¿Cuál de estas consultas es segura frente a inyección SQL?"
  options: ["`query(\"SELECT * FROM socis WHERE id = $id\")`", "`query('SELECT * FROM socis WHERE id = ' . (int) $id)` y `prepare('... WHERE id = ?')` con `execute([$id])`", "`query(\"SELECT * FROM socis WHERE id = '\" . addslashes($id) . \"'\")`", "Ninguna: hay que usar un cortafuegos de aplicaciones"]
  answer: 1
  explain: "Forzar a entero elimina cualquier SQL, y la consulta preparada separa sentencia y datos. `addslashes` no es una defensa fiable."
- q: "La tesorería marca tres plazos como pagados y el tercero falla. ¿Qué garantiza que no queden dos pagados y uno no?"
  options: ["Un índice", "Una transacción con `rollBack()` al fallar", "`ERRMODE_SILENT`", "Hacer tres páginas distintas"]
  answer: 1
  explain: "La transacción hace que el conjunto sea atómico: o se confirman todos los cambios con `commit()` o se deshacen todos."
- q: "`EXPLAIN` muestra `type: ALL` y `rows: 100000` en la búsqueda por apellidos. ¿Qué haces?"
  options: ["Aumentar `memory_limit`", "Crear un índice sobre `cognoms`", "Cambiar a SQLite", "Quitar el `ORDER BY`"]
  answer: 1
  explain: "`ALL` significa que recorre la tabla entera. Un índice permite localizar las filas sin leerlas todas."
- q: "El usuario de MariaDB de la aplicación recibe `DROP command denied`. ¿Qué significa?"
  options: ["Que la instalación está mal y hay que darle `ALL PRIVILEGES`", "Que el mínimo privilegio funciona: la aplicación no debe borrar tablas", "Que MariaDB está parado", "Que falta el controlador PDO"]
  answer: 1
  explain: "Es el comportamiento deseado. Las operaciones de estructura se hacen con otro usuario, solo al instalar o actualizar."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud03-php-bases-datos/ud03-juego/): quiz, parejas y caza de errores.

## Referencias

- [PHP: PDO](https://www.php.net/manual/es/book.pdo.php) · [Sentencias preparadas](https://www.php.net/manual/es/pdo.prepared-statements.php)
- [MariaDB: EXPLAIN](https://mariadb.com/kb/en/explain/) · [Slow Query Log](https://mariadb.com/kb/en/slow-query-log-overview/)
- [OWASP: SQL Injection Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html)
- [Apache: ab - Apache HTTP server benchmarking tool](https://httpd.apache.org/docs/2.4/programs/ab.html)
