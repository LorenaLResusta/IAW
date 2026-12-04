---
title: "UD03 · Ejemplos"
weight: 2
bookToc: true
---

# UD03 · Ejemplos resueltos

Consultas y fragmentos de PDO sobre la base de datos `foguera` del proyecto (descárgala en la [página del proyecto](/guia/proyecto-foguera/)). Todos usan la función `bd()` de la teoría.

{{< ra "RA6:a,b,c,d,e,f,g" >}}

---

## Ejemplo 3.1 · Elegir cómo recibir las filas

```php
<?php
// Un array asociativo por fila (lo habitual)
$socis = bd()->query('SELECT id, nom, cognoms FROM socis ORDER BY cognoms')->fetchAll();

// Una sola columna: lista de correos
$emails = bd()->query('SELECT email FROM socis WHERE email IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN);

// Pares clave → valor: perfecto para un <select>
$opcions = bd()->query("SELECT id, CONCAT(cognoms, ', ', nom) FROM socis ORDER BY cognoms")
               ->fetchAll(PDO::FETCH_KEY_PAIR);

// Agrupar por la primera columna
$perCat = bd()->query('SELECT categoria, nom FROM socis')->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);

print_r($opcions);
print_r($perCat);
```

```text
Array
(
    [5] => Bernabeu Soler, Carmen
    [2] => Llorca Sempere, Pere
    [4] => Navarro Gil, Hugo
    [1] => Pastor Ivorra, Maria
    [3] => Pastor Llorca, Laia
)
Array
(
    [adult] => Array ( [0] => Maria [1] => Hugo [2] => Carmen )
    [jubilat] => Array ( [0] => Pere )
    [infantil] => Array ( [0] => Laia )
)
```

**Qué observar.** Elegir bien el modo ahorra bucles en PHP. `FETCH_KEY_PAIR` exige exactamente dos columnas.

---

## Ejemplo 3.2 · Un `<select>` de socios con el valor elegido

```php
<?php
$opcions = bd()->query("SELECT id, CONCAT(cognoms, ', ', nom) FROM socis WHERE baixa IS NULL ORDER BY 2")
               ->fetchAll(PDO::FETCH_KEY_PAIR);
$triat = (int) ($_POST['soci_id'] ?? 0);
?>
<select name="soci_id" required>
  <option value="">— Elige un socio —</option>
  <?php foreach ($opcions as $id => $nom): ?>
    <option value="<?= $id ?>" <?= $id === $triat ? 'selected' : '' ?>><?= htmlspecialchars($nom) ?></option>
  <?php endforeach; ?>
</select>
```

**Qué observar.** Al recibir el formulario **no basta** con que el `id` venga de la lista: el usuario puede enviar cualquier número. Se vuelve a comprobar con `array_key_exists($triat, $opcions)` o con la consulta.

---

## Ejemplo 3.3 · Deuda por socio con JOIN y agregados

```sql
SELECT s.cognoms, s.nom,
       COUNT(q.id)                                          AS terminis,
       SUM(q.pagada IS NOT NULL)                            AS pagats,
       COALESCE(SUM(CASE WHEN q.pagada IS NULL THEN q.import END), 0) AS deute
FROM socis s
LEFT JOIN quotes q ON q.soci_id = s.id AND q.exercici = 2027
GROUP BY s.id, s.cognoms, s.nom
HAVING deute > 0
ORDER BY deute DESC;
```

```text
+----------------+-------+----------+--------+-------+
| cognoms        | nom   | terminis | pagats | deute |
+----------------+-------+----------+--------+-------+
| Pastor Ivorra  | Maria |        3 |      2 | 30.00 |
| Navarro Gil    | Hugo  |        1 |      0 | 30.00 |
| Llorca Sempere | Pere  |        2 |      1 | 15.00 |
+----------------+-------+----------+--------+-------+
```

**Qué observar.** El `LEFT JOIN` mantiene a los socios sin cuotas (aparecerían con 0). La condición del ejercicio va en el `ON` y no en el `WHERE`: en el `WHERE` convertiría el `LEFT JOIN` en un `JOIN` normal. `SUM(q.pagada IS NOT NULL)` cuenta las verdaderas porque en MariaDB una comparación vale 1 o 0.

---

## Ejemplo 3.4 · Paginación que no se rompe

```php
<?php
$porPagina = 20;
$pagina = max(1, filter_input(INPUT_GET, 'p', FILTER_VALIDATE_INT) ?: 1);
$total = (int) bd()->query('SELECT COUNT(*) FROM socis')->fetchColumn();
$pagines = max(1, (int) ceil($total / $porPagina));
$pagina = min($pagina, $pagines);

$st = bd()->prepare('SELECT id, cognoms, nom FROM socis ORDER BY cognoms, id LIMIT :n OFFSET :o');
$st->bindValue('n', $porPagina, PDO::PARAM_INT);
$st->bindValue('o', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
$st->execute();
```

| Entrada | Resultado |
|---|---|
| `?p=3` | Página 3 |
| `?p=-5` o `?p=abc` | Página 1 |
| `?p=9999` | Última página |

**Qué observar.** El `ORDER BY` incluye `id` para que dos socios con los mismos apellidos no cambien de página de una carga a otra. `bindValue(..., PDO::PARAM_INT)` evita que `LIMIT '20'` dé error de sintaxis.

---

## Ejemplo 3.5 · Ordenar por la columna que elija el usuario

```php
<?php
$columnes = ['cognoms' => 's.cognoms', 'alta' => 's.alta', 'deute' => 'deute'];
$ordre = $columnes[$_GET['ordre'] ?? ''] ?? 's.cognoms';
$sentit = ($_GET['sentit'] ?? '') === 'desc' ? 'DESC' : 'ASC';

$sql = "SELECT s.id, s.cognoms, s.alta, COALESCE(SUM(q.import), 0) AS deute
        FROM socis s LEFT JOIN quotes q ON q.soci_id = s.id AND q.pagada IS NULL
        GROUP BY s.id, s.cognoms, s.alta
        ORDER BY $ordre $sentit";
$files = bd()->query($sql)->fetchAll();
```

**Qué observar.** Aquí sí se concatena, pero **solo valores que escribe el programa**: el usuario elige una clave del array y el array decide el texto SQL. `?ordre=1;DROP TABLE socis` acaba en `s.cognoms ASC`.

---

## Ejemplo 3.6 · Alta de un socio con sus diez cuotas

```php
<?php
$pdo = bd();
$pdo->beginTransaction();
try {
    $st = $pdo->prepare('INSERT INTO socis (nom, cognoms, email, categoria) VALUES (?, ?, ?, ?)');
    $st->execute(['Carla', 'Ruiz Pérez', 'carla@example.com', 'adult']);
    $id = (int) $pdo->lastInsertId();

    $import = ['adult' => 30, 'jubilat' => 15, 'infantil' => 10]['adult'];
    $q = $pdo->prepare('INSERT INTO quotes (soci_id, exercici, termini, import) VALUES (?, 2027, ?, ?)');
    for ($t = 1; $t <= 10; $t++) {
        $q->execute([$id, $t, $import]);
    }
    $pdo->commit();
    echo "Socio $id creado con 10 cuotas.";
} catch (Throwable $e) {
    $pdo->rollBack();
    throw $e;
}
```

**Qué observar.** La sentencia se **prepara una vez** y se ejecuta diez: es más rápido y más limpio. Si fallara la séptima cuota, el `rollBack()` también deshace el alta del socio: no queda ningún socio a medias.

---

## Ejemplo 3.7 · Traducir los errores de la base de datos

```php
<?php
try {
    $st->execute([$nom, $cognoms, $email, $categoria]);
} catch (PDOException $e) {
    $codi = $e->errorInfo[1] ?? 0;          // código propio de MariaDB
    $errors['general'] = match ($codi) {
        1062 => 'Ya existe un socio con ese correo.',              // clave duplicada
        1451 => 'No se puede borrar: tiene cuotas asociadas.',      // FK al borrar
        1452 => 'El socio indicado no existe.',                     // FK al insertar
        1406 => 'Algún campo es demasiado largo.',                  // dato demasiado largo
        default => throw $e,
    };
}
```

**Qué observar.** `getCode()` da el SQLSTATE genérico (`23000` para todo lo de integridad); `errorInfo[1]` da el código concreto de MariaDB, que permite un mensaje preciso. Los demás errores se relanzan.

---

## Ejemplo 3.8 · `IN (...)` con una lista variable

**Situación.** La tesorería marca varias cuotas con casillas (`quota[]`).

```php
<?php
$ids = array_values(array_filter(array_map('intval', $_POST['quota'] ?? []), fn($i) => $i > 0));
if ($ids) {
    $marques = implode(',', array_fill(0, count($ids), '?'));     // "?,?,?"
    $st = bd()->prepare("SELECT id, termini, import FROM quotes
                         WHERE soci_id = ? AND pagada IS NULL AND id IN ($marques)");
    $st->execute([$idSoci, ...$ids]);
    $quotes = $st->fetchAll();
}
```

**Qué observar.** No se puede pasar un array a un único `?`. Se generan tantos marcadores como elementos y se pasan los valores con el operador `...`. La condición `soci_id = ?` impide cobrar cuotas de otro socio aunque se manipule el formulario.

---

## Ejemplo 3.9 · Buscar con LIKE sin que `%` y `_` sean comodines

```php
<?php
function escapaLike(string $s): string
{
    return addcslashes($s, '%_\\');
}
$st = bd()->prepare('SELECT nom, cognoms FROM socis WHERE cognoms LIKE ?');
$st->execute(['%' . escapaLike($_GET['q'] ?? '') . '%']);
```

| Búsqueda | Sin escapar | Escapando |
|---|---|---|
| `Pastor` | Los dos Pastor | Los dos Pastor |
| `%` | **Todos** los socios | Solo apellidos con `%` (ninguno) |
| `_` | Todos (cualquier carácter) | Ninguno |

**Qué observar.** La consulta preparada ya evita la inyección; esto evita otra cosa: que la búsqueda haga algo distinto de lo que el usuario cree (y que `%%%` sirva para volcar la tabla entera).

---

## Ejemplo 3.10 · Exportar el listado a CSV para la hoja de cálculo

```php
<?php
exigeixRol('admin', 'tresoreria');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="socis-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");                                   // BOM: que Excel lea bien los acentos
fputcsv($out, ['Apellidos', 'Nombre', 'Categoría', 'Deuda'], ';');
$st = bd()->query('SELECT s.cognoms, s.nom, s.categoria, COALESCE(SUM(q.import),0)
                   FROM socis s LEFT JOIN quotes q ON q.soci_id = s.id AND q.pagada IS NULL
                   GROUP BY s.id ORDER BY s.cognoms');
while ($fila = $st->fetch(PDO::FETCH_NUM)) {
    $fila[3] = number_format((float) $fila[3], 2, ',', '');
    fputcsv($out, $fila, ';');
}
```

```text
Apellidos;Nombre;Categoría;Deuda
"Bernabeu Soler";Carmen;adult;0,00
"Llorca Sempere";Pere;jubilat;15,00
```

**Qué observar.** Se usa `;` como separador y la coma decimal porque es lo que espera una hoja de cálculo en español. El fichero va directo a la salida con `fetch()` en bucle, sin cargar toda la tabla en memoria. Es un **tratamiento de datos personales**: solo para los roles que lo necesitan.

---

## Ejemplo 3.11 · EXPLAIN antes y después de un índice

```sql
EXPLAIN SELECT id, nom FROM socis WHERE cognoms LIKE 'Pastor%';
```

```text
+------+-------------+-------+------+---------------+------+---------+------+--------+-------------+
| id   | select_type | table | type | possible_keys | key  | key_len | ref  | rows   | Extra       |
+------+-------------+-------+------+---------------+------+---------+------+--------+-------------+
|    1 | SIMPLE      | socis | ALL  | NULL          | NULL | NULL    | NULL | 100005 | Using where |
+------+-------------+-------+------+---------------+------+---------+------+--------+-------------+
```

```sql
CREATE INDEX idx_cognoms ON socis (cognoms);
EXPLAIN SELECT id, nom FROM socis WHERE cognoms LIKE 'Pastor%';
```

```text
| 1 | SIMPLE | socis | range | idx_cognoms | idx_cognoms | 362 | NULL | 212 | Using index condition |
```

**Qué observar.** De `ALL` (toda la tabla, 100 005 filas) a `range` (un tramo del índice, 212 filas). Con `LIKE '%Pastor%'` volvería a `ALL`: un índice ordenado no sirve si no se conoce el principio del texto.

---

## Ejemplo 3.12 · El problema N+1 contado en consultas

```php
<?php
// ❌ N+1: 1 consulta de socios + 1 por cada socio
$socis = bd()->query('SELECT id, nom FROM socis')->fetchAll();
$st = bd()->prepare('SELECT SUM(import) FROM quotes WHERE soci_id = ? AND pagada IS NULL');
foreach ($socis as &$s) {
    $st->execute([$s['id']]);
    $s['deute'] = $st->fetchColumn();
}

// ✅ 1 consulta
$socis = bd()->query('SELECT s.id, s.nom, SUM(q.import) AS deute
                      FROM socis s LEFT JOIN quotes q ON q.soci_id = s.id AND q.pagada IS NULL
                      GROUP BY s.id, s.nom')->fetchAll();
```

| Socios | Consultas (N+1) | Consultas (JOIN) |
|--:|--:|--:|
| 5 | 6 | 1 |
| 250 | 251 | 1 |
| 100 000 | 100 001 | 1 |

**Qué observar.** Con 5 socios no se nota; con los de una federación entera, sí. Los CMS sufren mucho este problema con plugins mal escritos: Query Monitor (UD06) lo detecta.

---

## Ejemplo 3.13 · Actualizar el hash de una contraseña al entrar

```php
<?php
$st = bd()->prepare('SELECT id, hash, rol FROM usuaris WHERE login = ? AND actiu = 1');
$st->execute([$login]);
$u = $st->fetch();

if ($u && password_verify($clau, $u['hash'])) {
    if (password_needs_rehash($u['hash'], PASSWORD_DEFAULT, ['cost' => 12])) {
        bd()->prepare('UPDATE usuaris SET hash = ? WHERE id = ?')
            ->execute([password_hash($clau, PASSWORD_DEFAULT, ['cost' => 12]), $u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['usuari'] = $u['id'];
    $_SESSION['rol'] = $u['rol'];
}
```

**Qué observar.** El único momento en que la aplicación tiene la contraseña en claro es el inicio de sesión: es cuando se aprovecha para migrar hashes antiguos (de coste menor o de otro algoritmo) sin pedir a nadie que la cambie.

---

## Ejemplo 3.14 · Capa de acceso a datos

**Situación.** Las consultas de socios están repetidas en cinco páginas. Se agrupan en funciones.

```php
<?php
// inc/repo-socis.php
function sociPerId(int $id): ?array
{
    $st = bd()->prepare('SELECT * FROM socis WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function cercaSocis(string $text, int $limit = 50): array
{
    $st = bd()->prepare('SELECT id, nom, cognoms FROM socis WHERE cognoms LIKE ? ORDER BY cognoms LIMIT ?');
    $st->bindValue(1, '%' . addcslashes($text, '%_\\') . '%');
    $st->bindValue(2, $limit, PDO::PARAM_INT);
    $st->execute();
    return $st->fetchAll();
}

function donaDeBaixa(int $id): bool
{
    $st = bd()->prepare('UPDATE socis SET baixa = CURRENT_DATE WHERE id = ? AND baixa IS NULL');
    $st->execute([$id]);
    return $st->rowCount() === 1;
}
```

**Qué observar.** Las páginas solo llaman a `sociPerId(7)` y no ven SQL. Toda la seguridad de las consultas está en un único sitio, que es el que hay que revisar.
