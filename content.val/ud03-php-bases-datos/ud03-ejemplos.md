---
title: "UD03 · Exemples"
weight: 2
bookToc: true
---

# UD03 · Exemples resolts

Consultes i fragments de PDO sobre la base de dades `foguera` del projecte (descarrega-la en la [pàgina del projecte](/guia/proyecto-foguera/)). Tots utilitzen la funció `bd()` de la teoria.

{{< ra "RA6:a,b,c,d,e,f,g" >}}

---

## Exemple 3.1 · Triar com rebre les files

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

**Què cal observar.** Triar bé el mode estalvia bucles en PHP. `FETCH_KEY_PAIR` exigix exactament dues columnes.

---

## Exemple 3.2 · Un `<select>` de socis amb el valor triat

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

**Què cal observar.** En rebre el formulari **no n'hi ha prou** que l'`id` vinga de la llista: l'usuari pot enviar qualsevol número. Es torna a comprovar amb `array_key_exists($triat, $opcions)` o amb la consulta.

---

## Exemple 3.3 · Deute per soci amb JOIN i agregats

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

**Què cal observar.** El `LEFT JOIN` manté els socis sense quotes (apareixerien amb 0). La condició de l'exercici va en l'`ON` i no en el `WHERE`: en el `WHERE` convertiria el `LEFT JOIN` en un `JOIN` normal. `SUM(q.pagada IS NOT NULL)` compta les vertaderes perquè en MariaDB una comparació val 1 o 0.

---

## Exemple 3.4 · Paginació que no es trenca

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

| Entrada | Resultat |
|---|---|
| `?p=3` | Pàgina 3 |
| `?p=-5` o `?p=abc` | Pàgina 1 |
| `?p=9999` | Última pàgina |

**Què cal observar.** L'`ORDER BY` inclou `id` perquè dos socis amb els mateixos cognoms no canvien de pàgina d'una càrrega a una altra. `bindValue(..., PDO::PARAM_INT)` evita que `LIMIT '20'` done error de sintaxi.

---

## Exemple 3.5 · Ordenar per la columna que trie l'usuari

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

**Què cal observar.** Ací sí que es concatena, però **només valors que escriu el programa**: l'usuari tria una clau de l'array i l'array decidix el text SQL. `?ordre=1;DROP TABLE socis` acaba en `s.cognoms ASC`.

---

## Exemple 3.6 · Alta d'un soci amb les seues deu quotes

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

**Què cal observar.** La sentència es **prepara una vegada** i s'executa deu: és més ràpid i més net. Si fallara la setena quota, el `rollBack()` també desfà l'alta del soci: no queda cap soci a mitges.

---

## Exemple 3.7 · Traduir els errors de la base de dades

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

**Què cal observar.** `getCode()` dona l'SQLSTATE genèric (`23000` per a tot el que és d'integritat); `errorInfo[1]` dona el codi concret de MariaDB, que permet un missatge precís. Els altres errors es tornen a llançar.

---

## Exemple 3.8 · `IN (...)` amb una llista variable

**Situació.** La tresoreria marca diverses quotes amb caselles (`quota[]`).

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

**Què cal observar.** No es pot passar un array a un únic `?`. Es generen tants marcadors com elements i es passen els valors amb l'operador `...`. La condició `soci_id = ?` impedix cobrar quotes d'un altre soci encara que es manipule el formulari.

---

## Exemple 3.9 · Buscar amb LIKE sense que `%` i `_` siguen comodins

```php
<?php
function escapaLike(string $s): string
{
    return addcslashes($s, '%_\\');
}
$st = bd()->prepare('SELECT nom, cognoms FROM socis WHERE cognoms LIKE ?');
$st->execute(['%' . escapaLike($_GET['q'] ?? '') . '%']);
```

| Cerca | Sense escapar | Escapant |
|---|---|---|
| `Pastor` | Els dos Pastor | Els dos Pastor |
| `%` | **Tots** els socis | Només cognoms amb `%` (cap) |
| `_` | Tots (qualsevol caràcter) | Cap |

**Què cal observar.** La consulta preparada ja evita la injecció; açò evita una altra cosa: que la cerca faça una cosa distinta de la que l'usuari creu (i que `%%%` servisca per a bolcar la taula sencera).

---

## Exemple 3.10 · Exportar el llistat a CSV per al full de càlcul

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

**Què cal observar.** S'utilitza `;` com a separador i la coma decimal perquè és el que espera un full de càlcul en espanyol. El fitxer va directe a l'eixida amb `fetch()` en bucle, sense carregar tota la taula en memòria. És un **tractament de dades personals**: només per als rols que el necessiten.

---

## Exemple 3.11 · EXPLAIN abans i després d'un índex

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

**Què cal observar.** De `ALL` (tota la taula, 100 005 files) a `range` (un tram de l'índex, 212 files). Amb `LIKE '%Pastor%'` tornaria a `ALL`: un índex ordenat no servix si no es coneix el principi del text.

---

## Exemple 3.12 · El problema N+1 comptat en consultes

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

| Socis | Consultes (N+1) | Consultes (JOIN) |
|--:|--:|--:|
| 5 | 6 | 1 |
| 250 | 251 | 1 |
| 100 000 | 100 001 | 1 |

**Què cal observar.** Amb 5 socis no es nota; amb els d'una federació sencera, sí. Els CMS patixen molt este problema amb plugins mal escrits: Query Monitor (UD06) el detecta.

---

## Exemple 3.13 · Actualitzar el resum d'una contrasenya en entrar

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

**Què cal observar.** L'únic moment en què l'aplicació té la contrasenya en clar és l'inici de sessió: és quan s'aprofita per a migrar resums antics (de cost menor o d'un altre algoritme) sense demanar a ningú que la canvie.

---

## Exemple 3.14 · Capa d'accés a dades

**Situació.** Les consultes de socis estan repetides en cinc pàgines. S'agrupen en funcions.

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

**Què cal observar.** Les pàgines només criden `sociPerId(7)` i no veuen SQL. Tota la seguretat de les consultes està en un únic lloc, que és el que cal revisar.
