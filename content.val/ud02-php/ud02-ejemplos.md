---
title: "UD02 · Exemples"
weight: 2
bookToc: true
---

# UD02 · Exemples resolts

Fragments curts de PHP 8.4 amb la seua eixida. Prova'ls en el terminal (`php exemple.php`) o en `socis.foguera.test`; canvia les dades i torna a executar-los per a veure què passa.

{{< ra "RA5:a,b,c,d,e,f,g,h,i" >}}

---

## Exemple 2.1 · `==` enfront de `===`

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

**Què cal observar.** Amb `==` PHP convertix tipus. Si compares un codi de verificació, un testimoni o un rol amb `==`, `'1e1'` i `'10'` poden passar per iguals. Utilitza `===`, `in_array(..., true)` i, per a secrets, `hash_equals()`.

---

## Exemple 2.2 · Cadenes amb format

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

**Què cal observar.** `strlen` compta **bytes**: la `à` n'ocupa dos en UTF-8. Per a text amb accents utilitza les funcions `mb_`. `ucfirst` no és multibyte: amb «àrea» no funcionaria; `mb_convert_case` sí.

---

## Exemple 2.3 · Treballar amb arrays de socis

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

**Què cal observar.** `array_filter` conserva les claus originals (ací 0 i 3); si necessites una llista seguida, embolica-ho en `array_values()`. L'operador `<=>` torna -1, 0 o 1 i és el que espera `usort`.

---

## Exemple 2.4 · Dates: edat, dies que falten i format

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

**Què cal observar.** `DateTimeImmutable::modify()` torna **una altra** data i no canvia l'original: així no hi ha sorpreses quan la mateixa data s'utilitza en diversos càlculs. Els noms de dies i mesos en valencià els dona l'extensió `intl`.

---

## Exemple 2.5 · `match` en lloc de `switch`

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

**Què cal observar.** `match` compara amb `===`, admet diversos valors per branca, **torna** un valor i llança `UnhandledMatchError` si cap branca no coincidix. Amb `switch` és fàcil oblidar un `break` i que s'execute la branca següent.

---

## Exemple 2.6 · Funcions: tipus, valors per defecte i noms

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

**Què cal observar.** Els **arguments amb nom** (`urgent: true`) permeten saltar-se els opcionals intermedis. `?string` significa «string o null». Amb `strict_types` els errors de tipus es detecten en cridar, no tres funcions més enllà.

---

## Exemple 2.7 · Plantilla comuna amb capçalera i peu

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

**Què cal observar.** La variable `$titol` definida abans del `require` és visible dins de la plantilla: `require` inserix el fitxer en eixe punt. Canviar el menú en `capcalera.php` el canvia en totes les pàgines.

---

## Exemple 2.8 · Formulari de cerca per GET que recorda el que s'ha escrit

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

**Què cal observar.** Una cerca **no canvia res**, així que va per `GET` i l'URL es pot guardar o compartir. `http_build_query` codifica bé espais i accents (`q=Pastor+Llorca`).

---

## Exemple 2.9 · Validar amb filter_var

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

**Què cal observar.** `FILTER_VALIDATE_URL` accepta `javascript://…` (el `%0A` és un salt de línia que convertix la resta en codi): si l'URL es posarà en un enllaç, comprova a més que comença per `https://`. El telèfon amb espais falla: **normalitza** abans de validar (`str_replace(' ', '', $tel)`).

---

## Exemple 2.10 · XSS: la mateixa entrada amb escapament i sense

```php
<?php
$nom = $_GET['nom'] ?? '';
echo "<p>Hola, $nom</p>";                                        // ❌ vulnerable
echo '<p>Hola, ', htmlspecialchars($nom, ENT_QUOTES, 'UTF-8'), '</p>';  // ✅
echo '<input value="', htmlspecialchars($nom, ENT_QUOTES, 'UTF-8'), '">';
```

Amb `?nom=<script>alert(document.cookie)</script>`:

```text
<p>Hola, <script>alert(document.cookie)</script></p>
<p>Hola, &lt;script&gt;alert(document.cookie)&lt;/script&gt;</p>
```

I amb `?nom=" onfocus="alert(1)" autofocus="` dins d'un atribut, sense `ENT_QUOTES` l'atacant tancaria les cometes del `value`.

**Què cal observar.** L'escapament depén del **context**: HTML i atributs amb `htmlspecialchars(..., ENT_QUOTES)`, URL amb `urlencode`, JavaScript amb `json_encode`. La galeta de sessió amb `httponly` fa que `document.cookie` no la veja, però l'XSS continua sent greu.

---

## Exemple 2.11 · Missatges *flash* entre pàgines

**Situació.** Després de guardar un soci i redirigir (PRG), la pàgina següent ha de dir «Soci guardat» una sola vegada.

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

**Què cal observar.** El missatge viatja en la **sessió** perquè entre el `POST` i la pàgina següent hi ha una redirecció: una variable normal es perdria.

---

## Exemple 2.12 · Limitar els intents d'inici de sessió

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

**Què cal observar.** Un atacant pot esborrar la seua galeta i començar de zero: el comptador en la sessió frena una persona, no un *script*. Per això es registra cada error amb la IP en l'`error_log` i es deixa que **fail2ban** bloquege la IP en el tallafoc.

---

## Exemple 2.13 · Pujada d'una foto pas a pas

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

Si algú canvia el nom de `shell.php` a `foto.jpg`:

```text
Tipo no permitido (text/x-php).
```

**Què cal observar.** Es decidix pel **contingut** (`finfo`), l'extensió la posa el servidor i el nom és aleatori. Així no es pot trepitjar un altre fitxer ni endevinar la ruta.

---

## Exemple 2.14 · Una xicoteta API que torna JSON

**Situació.** La web de WordPress vol mostrar el nombre de socis sense accedir a la base de dades de l'aplicació.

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

**Què cal observar.** Només es publica una dada agregada, sense dades personals. La capçalera `Content-Type` fa que el client sàpia que és JSON, i `Cache-Control` evita repetir la consulta en cada visita.

---

## Exemple 2.15 · Excepcions pròpies i un gestor global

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

**Què cal observar.** Els errors **previstos** (quota ja pagada) es capturen on es pot fer alguna cosa; els imprevistos arriben al gestor global, que els registra i mostra un missatge genèric.

---

## Exemple 2.16 · Dos usuaris, dues sessions

**Situació.** Verificar l'aïllament (CA RA5.i) des del terminal, sense navegador.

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

**Què cal observar.** Cada «navegador» (fitxer de galetes) té un identificador distint i, per tant, el seu propi fitxer en `/var/lib/php/sessions-socis/`. El prefix `#HttpOnly_` confirma l'atribut `httponly`.
