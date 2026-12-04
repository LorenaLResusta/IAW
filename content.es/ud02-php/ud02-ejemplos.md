---
title: "UD02 · Ejemplos"
weight: 2
bookToc: true
---

# UD02 · Ejemplos resueltos

Fragmentos cortos de PHP 8.4 con su salida. Pruébalos en la terminal (`php ejemplo.php`) o en `socis.foguera.test`; cambia los datos y vuelve a ejecutarlos para ver qué pasa.

{{< ra "RA5:a,b,c,d,e,f,g,h,i" >}}

---

## Ejemplo 2.1 · `==` frente a `===`

```php
<?php
var_dump(0 == 'a');          // PHP 8: false (antes de PHP 8 era true)
var_dump('1' == '01');       // true: dos cadenas numéricas se comparan como números
var_dump('10' == '1e1');     // true
var_dump(100 == '1e2');      // true
var_dump(null == false);     // true
var_dump('1' === '01');      // false
var_dump(null === false);    // false
var_dump(in_array('1e1', ['10']));        // true
var_dump(in_array('1e1', ['10'], true));  // false
```

**Qué observar.** Con `==` PHP convierte tipos. Si comparas un código de verificación, un token o un rol con `==`, `'1e1'` y `'10'` pueden pasar por iguales. Usa `===`, `in_array(..., true)` y, para secretos, `hash_equals()`.

---

## Ejemplo 2.2 · Cadenas con formato

```php
<?php
$numero = 427;
$import = 1234.5;
$nom = 'maría pastor';

echo str_pad((string) $numero, 5, '0', STR_PAD_LEFT), "\n";           // 00427
echo number_format($import, 2, ',', '.'), " €\n";                     // 1.234,50 €
echo mb_convert_case($nom, MB_CASE_TITLE, 'UTF-8'), "\n";              // María Pastor
echo strlen('Plantà'), ' / ', mb_strlen('Plantà'), "\n";               // 7 / 6
printf("%-12s|%6.2f €|\n", 'Quota adult', 30);                         // Quota adult | 30.00 €|
echo sprintf('FG-%04d-%s', 12, date('Y')), "\n";                       // FG-0012-2026
echo str_contains('Fogueres de Sant Joan', 'Sant') ? "sí\n" : "no\n";  // sí
echo ucfirst(trim("  cremà  ")), "\n";                                 // Cremà
```

**Qué observar.** `strlen` cuenta **bytes**: la `à` ocupa dos en UTF-8. Para texto con acentos usa las funciones `mb_`. `ucfirst` no es multibyte: con «àrea» no funcionaría; `mb_convert_case` sí.

---

## Ejemplo 2.3 · Trabajar con arrays de socios

```php
<?php
$socis = [
    ['nom' => 'Maria',  'cat' => 'adult',    'quota' => 30, 'alta' => 2015],
    ['nom' => 'Pere',   'cat' => 'jubilat',  'quota' => 15, 'alta' => 1990],
    ['nom' => 'Laia',   'cat' => 'infantil', 'quota' => 10, 'alta' => 2017],
    ['nom' => 'Hugo',   'cat' => 'adult',    'quota' => 30, 'alta' => 2022],
];

$noms     = array_column($socis, 'nom');                                  // ['Maria','Pere','Laia','Hugo']
$adults   = array_filter($socis, fn($s) => $s['cat'] === 'adult');        // Maria y Hugo
$total    = array_sum(array_column($socis, 'quota'));                     // 85
$antics   = array_map(fn($s) => $s['nom'] . ' (' . (2026 - $s['alta']) . ' anys)', $socis);
usort($socis, fn($a, $b) => $a['alta'] <=> $b['alta']);                   // por antigüedad

$perCat = [];
foreach ($socis as $s) {
    $perCat[$s['cat']] = ($perCat[$s['cat']] ?? 0) + 1;
}
print_r($perCat);
echo implode(', ', $antics), "\n";
echo 'Más antiguo: ', $socis[0]['nom'], "\n";
```

```text
Array
(
    [jubilat] => 1
    [adult] => 2
    [infantil] => 1
)
Maria (11 anys), Pere (36 anys), Laia (9 anys), Hugo (4 anys)
Más antiguo: Pere
```

**Qué observar.** `array_filter` conserva las claves originales (aquí 0 y 3); si necesitas una lista seguida, envuélvelo en `array_values()`. El operador `<=>` devuelve -1, 0 o 1 y es lo que espera `usort`.

---

## Ejemplo 2.4 · Fechas: edad, días que faltan y formato

```php
<?php
$tz   = new DateTimeZone('Europe/Madrid');
$avui = new DateTimeImmutable('2026-12-04', $tz);
$naix = new DateTimeImmutable('1984-03-12', $tz);
$crema = new DateTimeImmutable('2027-06-24 01:00', $tz);

echo 'Edad: ', $naix->diff($avui)->y, " años\n";                     // 42
echo 'Faltan ', $avui->diff($crema)->days, " días para la cremà\n";   // 202
echo $crema->format('d/m/Y H:i'), "\n";                               // 24/06/2027 01:00
echo $avui->modify('+1 month')->format('Y-m-d'), "\n";                // 2027-01-04
echo $avui->format('Y-m-d'), "\n";                                    // 2026-12-04: inmutable

$fmt = new IntlDateFormatter('ca_ES', IntlDateFormatter::FULL, IntlDateFormatter::NONE, $tz);
echo $fmt->format($crema), "\n";                                      // dijous, 24 de juny del 2027
```

**Qué observar.** `DateTimeImmutable::modify()` devuelve **otra** fecha y no cambia la original: así no hay sorpresas cuando la misma fecha se usa en varios cálculos. Los nombres de días y meses en valenciano los da la extensión `intl`.

---

## Ejemplo 2.5 · `match` en lugar de `switch`

```php
<?php
function preu(string $categoria, bool $familiaNombrosa = false): float
{
    $base = match ($categoria) {
        'infantil'          => 10.0,
        'jubilat', 'aturat' => 15.0,
        'adult'             => 30.0,
        default             => throw new InvalidArgumentException("Categoría desconocida: $categoria"),
    };
    return $familiaNombrosa ? $base * 0.9 : $base;
}

echo preu('aturat'), "\n";        // 15
echo preu('adult', true), "\n";   // 27
echo preu('soci'), "\n";          // Fatal error: Uncaught InvalidArgumentException
```

**Qué observar.** `match` compara con `===`, admite varios valores por rama, **devuelve** un valor y lanza `UnhandledMatchError` si ninguna rama coincide. Con `switch` es fácil olvidar un `break` y que se ejecute la rama siguiente.

---

## Ejemplo 2.6 · Funciones: tipos, valores por defecto y nombres

```php
<?php
declare(strict_types=1);

function rebut(string $nom, float ...$imports): string        // variádica: cualquier número de importes
{
    return sprintf('%s: %d pagos, %.2f €', $nom, count($imports), array_sum($imports));
}

function avis(string $text, ?string $email = null, bool $urgent = false): string
{
    return ($urgent ? '[URGENT] ' : '') . $text . ($email ? " → $email" : '');
}

echo rebut('Maria', 30, 30, 30), "\n";                     // Maria: 3 pagos, 90.00 €
echo avis('Reunió de junta', urgent: true), "\n";          // [URGENT] Reunió de junta
echo avis('Quota pendent', 'pere@example.com'), "\n";      // Quota pendent → pere@example.com

$iva = fn(float $x): float => round($x * 1.21, 2);         // función flecha
echo $iva(100), "\n";                                       // 121
echo rebut('Laia', '10'), "\n";                             // TypeError: con strict_types no convierte '10'
```

**Qué observar.** Los **argumentos con nombre** (`urgent: true`) permiten saltarse los opcionales intermedios. `?string` significa «string o null». Con `strict_types` los errores de tipo se detectan al llamar, no tres funciones más allá.

---

## Ejemplo 2.7 · Plantilla común con cabecera y pie

```php
<?php
// inc/capcalera.php
/** @var string $titol */
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title><?= htmlspecialchars($titol) ?> · FogueraAlacant</title>
<link rel="stylesheet" href="/estil.css"></head>
<body>
<nav><a href="/">Inicio</a> · <a href="/socis.php">Socis</a> · <a href="/quotes.php">Cuotas</a></nav>
<main>
```

```php
<?php
// public/quotes.php
declare(strict_types=1);
$titol = 'Cuotas pendientes';
require __DIR__ . '/../inc/capcalera.php';
?>
<h1><?= htmlspecialchars($titol) ?></h1>
<p>...</p>
<?php require __DIR__ . '/../inc/peu.php';
```

**Qué observar.** La variable `$titol` definida antes del `require` es visible dentro de la plantilla: `require` inserta el fichero en ese punto. Cambiar el menú en `capcalera.php` lo cambia en todas las páginas.

---

## Ejemplo 2.8 · Formulario de búsqueda por GET que recuerda lo escrito

```php
<?php
$q   = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';
$cats = ['' => 'Todas', 'adult' => 'Adulto', 'infantil' => 'Infantil', 'jubilat' => 'Jubilado'];
?>
<form method="get">
  <input name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Apellidos">
  <select name="cat">
    <?php foreach ($cats as $v => $t): ?>
      <option value="<?= $v ?>" <?= $v === $cat ? 'selected' : '' ?>><?= $t ?></option>
    <?php endforeach; ?>
  </select>
  <button>Buscar</button>
</form>
<p>Enlace para compartir: <a href="?<?= htmlspecialchars(http_build_query(['q' => $q, 'cat' => $cat])) ?>">esta búsqueda</a></p>
```

**Qué observar.** Una búsqueda **no cambia nada**, así que va por `GET` y la URL se puede guardar o compartir. `http_build_query` codifica bien espacios y acentos (`q=Pastor+Llorca`).

---

## Ejemplo 2.9 · Validar con filter_var

```php
<?php
$proves = [
    'edat'    => ['42',   FILTER_VALIDATE_INT,   ['options' => ['min_range' => 0, 'max_range' => 120]]],
    'edat2'   => ['-3',   FILTER_VALIDATE_INT,   ['options' => ['min_range' => 0, 'max_range' => 120]]],
    'email'   => ['maria@example', FILTER_VALIDATE_EMAIL, []],
    'web'     => ['javascript://%0Aalert(1)', FILTER_VALIDATE_URL, []],
    'import'  => ['30,5', FILTER_VALIDATE_FLOAT, ['options' => ['decimal' => ',']]],
    'telefon' => ['600 11 22 33', FILTER_VALIDATE_REGEXP, ['options' => ['regexp' => '/^[6-9]\d{8}$/']]],
];
foreach ($proves as $camp => [$valor, $filtre, $opc]) {
    printf("%-8s %-22s → %s\n", $camp, $valor, var_export(filter_var($valor, $filtre, $opc), true));
}
```

```text
edat     42                     → 42
edat2    -3                     → false
email    maria@example          → false
web      javascript://%0Aalert(1) → 'javascript://%0Aalert(1)'
import   30,5                   → 30.5
telefon  600 11 22 33           → false
```

**Qué observar.** `FILTER_VALIDATE_URL` acepta `javascript://…` (el `%0A` es un salto de línea que convierte el resto en código): si la URL se va a poner en un enlace, comprueba además que empieza por `https://`. El teléfono con espacios falla: **normaliza** antes de validar (`str_replace(' ', '', $tel)`).

---

## Ejemplo 2.10 · XSS: la misma entrada con y sin escape

```php
<?php
$nom = $_GET['nom'] ?? '';
echo "<p>Hola, $nom</p>";                                        // ❌ vulnerable
echo '<p>Hola, ', htmlspecialchars($nom, ENT_QUOTES, 'UTF-8'), '</p>';  // ✅
echo '<input value="', htmlspecialchars($nom, ENT_QUOTES, 'UTF-8'), '">';
```

Con `?nom=<script>alert(document.cookie)</script>`:

```text
<p>Hola, <script>alert(document.cookie)</script></p>
<p>Hola, &lt;script&gt;alert(document.cookie)&lt;/script&gt;</p>
```

Y con `?nom=" onfocus="alert(1)" autofocus="` dentro de un atributo, sin `ENT_QUOTES` el atacante cerraría las comillas del `value`.

**Qué observar.** El escape depende del **contexto**: HTML y atributos con `htmlspecialchars(..., ENT_QUOTES)`, URL con `urlencode`, JavaScript con `json_encode`. La cookie de sesión con `httponly` hace que `document.cookie` no la vea, pero el XSS sigue siendo grave.

---

## Ejemplo 2.11 · Mensajes *flash* entre páginas

**Situación.** Tras guardar un socio y redirigir (PRG), la página siguiente debe decir «Socio guardado» una sola vez.

```php
<?php
// inc/flash.php
function flash(string $tipus, string $text): void
{
    $_SESSION['flash'][] = ['tipus' => $tipus, 'text' => $text];
}

function mostraFlash(): void
{
    foreach ($_SESSION['flash'] ?? [] as $m) {
        printf('<p class="avis avis-%s">%s</p>', $m['tipus'], htmlspecialchars($m['text']));
    }
    unset($_SESSION['flash']);              // se muestran una vez y se borran
}
```

```php
<?php
// soci.php, tras el UPDATE correcto
flash('ok', 'Socio guardado.');
header('Location: socis.php', true, 303);
exit;
```

**Qué observar.** El mensaje viaja en la **sesión** porque entre el `POST` y la página siguiente hay una redirección: una variable normal se perdería.

---

## Ejemplo 2.12 · Limitar los intentos de inicio de sesión

```php
<?php
const MAX_INTENTS = 5;
const ESPERA = 300;   // segundos

$intents = $_SESSION['intents'] ?? 0;
$des = $_SESSION['bloquejat_des'] ?? 0;

if ($intents >= MAX_INTENTS && time() - $des < ESPERA) {
    $falta = ESPERA - (time() - $des);
    exit("Demasiados intentos. Vuelve a probar en $falta segundos.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (login($_POST['usuari'] ?? '', $_POST['clau'] ?? '')) {
        unset($_SESSION['intents'], $_SESSION['bloquejat_des']);
        header('Location: index.php'); exit;
    }
    $_SESSION['intents'] = ++$intents;
    if ($intents >= MAX_INTENTS) { $_SESSION['bloquejat_des'] = time(); }
    error_log("Login fallido ($intents) para «" . ($_POST['usuari'] ?? '') . '» desde ' . $_SERVER['REMOTE_ADDR']);
    $error = 'Usuario o contraseña incorrectos.';
}
```

**Qué observar.** Un atacante puede borrar su cookie y empezar de cero: el contador en la sesión frena a una persona, no a un *script*. Por eso se registra cada fallo con la IP en el `error_log` y se deja que **fail2ban** bloquee la IP en el cortafuegos.

---

## Ejemplo 2.13 · Subida de una foto paso a paso

```php
<?php
$f = $_FILES['foto'] ?? null;
$errors = [];

if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
    $errors[] = match ($f['error'] ?? UPLOAD_ERR_NO_FILE) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El fichero es demasiado grande.',
        UPLOAD_ERR_NO_FILE => 'No has elegido ningún fichero.',
        default => 'Error al subir el fichero.',
    };
} elseif ($f['size'] > 2 * 1024 * 1024) {
    $errors[] = 'Máximo 2 MB.';
} else {
    $tipus = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$tipus] ?? null;
    if ($ext === null) {
        $errors[] = "Tipo no permitido ($tipus).";
    } else {
        $nom = bin2hex(random_bytes(16)) . ".$ext";
        move_uploaded_file($f['tmp_name'], __DIR__ . "/../dades/fotos/$nom");
    }
}
```

Si alguien renombra `shell.php` a `foto.jpg`:

```text
Tipo no permitido (text/x-php).
```

**Qué observar.** Se decide por el **contenido** (`finfo`), la extensión la pone el servidor y el nombre es aleatorio. Así no se puede pisar otro fichero ni adivinar la ruta.

---

## Ejemplo 2.14 · Una pequeña API que devuelve JSON

**Situación.** La web de WordPress quiere mostrar el número de socios sin acceder a la base de datos de la aplicación.

```php
<?php
// public/api/resum.php
declare(strict_types=1);
require __DIR__ . '/../../inc/bd.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: max-age=300');

$n = (int) bd()->query('SELECT COUNT(*) FROM socis WHERE baixa IS NULL')->fetchColumn();
echo json_encode(['socis' => $n, 'actualitzat' => date(DATE_ATOM)], JSON_UNESCAPED_UNICODE);
```

```bash
curl -sk https://socis.foguera.test/api/resum.php
```

```json
{"socis":5,"actualitzat":"2026-12-04T21:40:00+01:00"}
```

**Qué observar.** Solo se publica un dato agregado, sin datos personales. La cabecera `Content-Type` hace que el cliente sepa que es JSON, y `Cache-Control` evita repetir la consulta en cada visita.

---

## Ejemplo 2.15 · Excepciones propias y un manejador global

```php
<?php
final class QuotaJaPagada extends RuntimeException {}

function cobra(array &$quota): void
{
    if ($quota['pagada'] !== null) {
        throw new QuotaJaPagada("La cuota {$quota['id']} ya se pagó el {$quota['pagada']}");
    }
    $quota['pagada'] = date('Y-m-d');
}

set_exception_handler(function (Throwable $e) {
    error_log($e::class . ': ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo 'Se ha producido un error.';
});

$q = ['id' => 7, 'pagada' => '2026-09-05'];
try {
    cobra($q);
} catch (QuotaJaPagada $e) {
    echo 'Aviso: ', $e->getMessage(), "\n";     // error previsto: se informa
}
cobra($q);                                       // no capturado: lo recoge el manejador global
```

**Qué observar.** Los errores **previstos** (cuota ya pagada) se capturan donde se puede hacer algo; los imprevistos llegan al manejador global, que los registra y muestra un mensaje genérico.

---

## Ejemplo 2.16 · Dos usuarios, dos sesiones

**Situación.** Verificar el aislamiento (CE RA5.i) desde la terminal, sin navegador.

```bash
U=https://socis.foguera.test/p2_5
curl -sk -c a.txt -b a.txt -o /dev/null "$U/login.php"   # obtiene cookie y token (pásalo en el POST)
curl -sk -c b.txt -b b.txt -o /dev/null "$U/login.php"
grep SOCISSESSID a.txt b.txt | awk '{print $1, $NF}'
```

```text
a.txt:#HttpOnly_socis.foguera.test 9u3k7m1c...
b.txt:#HttpOnly_socis.foguera.test p2qa8d0f...
```

**Qué observar.** Cada «navegador» (fichero de cookies) tiene un identificador distinto y, por tanto, su propio fichero en `/var/lib/php/sessions-socis/`. El prefijo `#HttpOnly_` confirma el atributo `httponly`.
