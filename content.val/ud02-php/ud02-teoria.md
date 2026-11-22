---
title: "UD02 · Teoria"
weight: 1
bookToc: true
---

# UD02 · Programació en PHP

## Resum del tema

PHP s'executa en el servidor cada vegada que arriba una petició: llig el que envia el navegador, fa càlculs, consulta dades i **escriu HTML** com a resposta. En acabar, tot el que hi havia en memòria desapareix. Esta unitat explica com s'escriu eixe codi i, sobretot, com es fa **segur**: validar el que entra, escapar el que ix, recordar l'usuari amb sessions i comprovar en cada pàgina que té permís.

{{< ra "RA5:a,b,c,d,e,f,g,h,i" >}}

### Objectius d'aprenentatge

- Situar PHP entre els llenguatges de servidor i entendre la seua relació amb HTML.
- Escriure scripts amb variables, tipus, arrays, estructures de control i funcions.
- Arreplegar, validar i mostrar dades de formularis sense obrir forats de seguretat.
- Mantindre informació entre pàgines amb galetes i sessions.
- Autenticar usuaris amb contrasenyes xifrades i controlar l'accés per rols.
- Verificar que cada usuari només veu i modifica el que és seu, i configurar l'intèrpret.

---

## 1. Llenguatges de guions de servidor (CA RA5.a)

| Llenguatge | Com s'executa en la web | On s'utilitza |
|---|---|---|
| **PHP** | PHP-FPM darrere d'Apache o Nginx | La majoria de llocs web amb llenguatge de servidor conegut: WordPress, Drupal, Joomla, Moodle, Nextcloud, Laravel |
| **Python** | Gunicorn/uWSGI (WSGI) o Uvicorn (ASGI) | Django, Flask, FastAPI; API i ciència de dades |
| **JavaScript** | Node.js, Deno, Bun | Express, Next.js; API i aplicacions en temps real |
| **Java** | Tomcat, WildFly, Spring Boot | Banca, administració pública, grans empreses |
| **C#** | Kestrel (ASP.NET Core) | Entorns Microsoft |
| **Ruby** | Puma | Ruby on Rails |

En este mòdul es tria PHP perquè és el llenguatge dels gestors de continguts i de l'ofimàtica web que administraràs: entendre PHP és entendre què fa WordPress quan falla.

> [!NOTE]
> El nom oficial de «llenguatge de guions» és *scripting language*: un llenguatge interpretat (o compilat al vol) que s'executa sense un pas de compilació manual. Des de PHP 8 hi ha a més un compilador JIT, però per a tu continua sent «guardar i recarregar».

---

## 2. PHP i HTML (CA RA5.b)

Un fitxer `.php` és un document HTML amb **blocs de codi** entre `<?php` i `?>`. El servidor executa els blocs i substituïx cadascun pel que imprimisca; el navegador només rep HTML.

```php
<?php
$foguera = 'FogueraAlacant';
$socis = ['Maria', 'Pere', 'Laia'];
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title><?= $foguera ?></title></head>
<body>
  <h1>Socis de <?= $foguera ?></h1>
  <ul>
    <?php foreach ($socis as $nom): ?>
      <li><?= htmlspecialchars($nom) ?></li>
    <?php endforeach; ?>
  </ul>
  <p>Generado a las <?= date('H:i') ?></p>
</body>
</html>
```

- `<?= expressió ?>` és la forma curta de `<?php echo expressió; ?>`.
- En fitxers que només contenen PHP, **no es tanca** el `?>` final: així no es cola un salt de línia en la resposta.
- `htmlspecialchars()` convertix `<`, `>`, `&` i cometes en entitats. S'utilitza **sempre** que s'escriu en la pàgina una dada que ve de fora (secció 7).

---

## 3. Sintaxi bàsica (CA RA5.c)

```php
<?php
declare(strict_types=1);        // los tipos de las funciones se comprueban de verdad

// Comentario de una línea
/* Comentario
   de varias líneas */

const QUOTA_ADULT = 30.0;       // constante
$nom = 'Maria';                 // string
$edat = 42;                     // int
$quota = 30.5;                  // float
$actiu = true;                  // bool
$baixa = null;                  // sin valor

echo "Hola, $nom\n";            // las comillas dobles interpolan variables
echo 'Hola, $nom' . "\n";       // las simples no; el punto concatena
echo "Paga {$quota} €\n";

$categories = ['adult', 'infantil', 'jubilat'];          // array indexado
$soci = ['nom' => 'Maria', 'edat' => 42, 'categoria' => 'adult'];   // array asociativo
echo $soci['nom'];
$soci['email'] = 'maria@example.com';                    // añadir
echo count($categories);                                 // 3
```

| Operadors | Exemples |
|---|---|
| Aritmètics | `+ - * / % **` |
| Comparació | `==` (igual valor), **`===`** (igual valor **i** tipus), `!=`, `!==`, `<`, `>`, `<=>` |
| Lògics | `&&`, `\|\|`, `!` |
| Assignació | `=`, `+=`, `.=`, `??=` |
| Fusió de null | `$x ?? 'per defecte'` (si `$x` no existix o és `null`) |

> [!WARNING]
> Utilitza `===` i `!==`. Amb `==` PHP convertix tipus i de vegades dona resultats sorprenents (`'1e3' == '1000'` és `true`). En comprovacions de seguretat, una comparació laxa pot ser un forat.

---

## 4. Estructures de control (CA RA5.d)

```php
<?php
// Condicional
if ($edat < 14) {
    $categoria = 'infantil';
} elseif ($edat >= 65) {
    $categoria = 'jubilat';
} else {
    $categoria = 'adult';
}

// match (PHP 8): devuelve un valor y compara con ===
$import = match ($categoria) {
    'infantil' => 10.0,
    'jubilat'  => 15.0,
    'adult'    => 30.0,
};

// Bucles
for ($t = 1; $t <= 10; $t++) {
    echo "Plazo $t: $import €\n";
}

foreach ($soci as $camp => $valor) {
    echo "$camp: $valor\n";
}

$intents = 0;
while ($intents < 3) {
    $intents++;
}
```

| Estructura | Quan |
|---|---|
| `if / elseif / else` | Decidir entre camins |
| `match` | Triar un valor segons un altre (més estricte i curt que `switch`) |
| `for` | Repetir un nombre conegut de vegades |
| `foreach` | **Recórrer arrays** (la que més utilitzaràs) |
| `while` / `do…while` | Repetir mentre es complisca una condició |
| `break` / `continue` | Eixir del bucle / passar a la volta següent |

---

## 5. Funcions (CA RA5.e)

PHP té **milers de funcions integrades** (cadenes, dates, arrays, fitxers…) i permet definir les teues:

```php
<?php
declare(strict_types=1);

/** Calcula la cuota anual según la categoría. */
function quotaAnual(string $categoria, int $terminis = 10, float $descompte = 0.0): float
{
    $mensual = match ($categoria) {
        'infantil' => 10.0,
        'jubilat'  => 15.0,
        default    => 30.0,
    };
    return round($mensual * $terminis * (1 - $descompte), 2);
}

echo quotaAnual('adult');                          // 300
echo quotaAnual('adult', descompte: 0.1);          // argumentos con nombre: 270
```

| Funcions integrades útils | Per a què |
|---|---|
| `strlen`, `mb_strlen`, `trim`, `strtolower`, `mb_strtoupper`, `str_contains`, `sprintf` | Cadenes (les `mb_` respecten accents i la ny) |
| `count`, `in_array`, `array_keys`, `array_map`, `array_filter`, `sort`, `usort` | Arrays |
| `date`, `DateTimeImmutable`, `strtotime` | Dates |
| `number_format` | Imports: `number_format(1234.5, 2, ',', '.')` → `1.234,50` |
| `filter_var`, `filter_input` | Validar dades (secció 7) |
| `password_hash`, `password_verify` | Contrasenyes (secció 9) |

Per a reutilitzar codi entre pàgines se separa en fitxers i s'inclou:

```php
require __DIR__ . '/../inc/funcions.php';    // si no existe, error fatal
include __DIR__ . '/capcalera.php';          // si no existe, aviso y sigue
require_once __DIR__ . '/../inc/bd.php';     // no lo incluye dos veces
```

> [!IMPORTANT]
> Utilitza sempre rutes amb `__DIR__` i **mai** no incloguis un fitxer el nom del qual vinga de l'usuari (`include $_GET['pagina']`): és una vulnerabilitat d'inclusió de fitxers que permet llegir o executar el que vulga l'atacant.

---

## 6. Gestió d'errors

| Directiva de `php.ini` | Desenvolupament | **Producció** |
|---|---|---|
| `display_errors` | `On` | **`Off`**: l'usuari no ha de veure rutes ni consultes |
| `log_errors` | `On` | `On` |
| `error_log` | — | Un fitxer per aplicació (el vas posar en el pool en la UD01) |
| `error_reporting` | `E_ALL` | `E_ALL` |

Els errors greus de PHP 8 són **excepcions** i es capturen amb `try … catch`:

```php
<?php
try {
    $data = new DateTimeImmutable($_POST['data_naix'] ?? '');
} catch (Exception $e) {
    error_log('Fecha no válida: ' . $e->getMessage());
    $errors[] = 'La fecha de nacimiento no es válida.';
}
```

La regla: **el detall tècnic al registre; a l'usuari, un missatge comprensible** que no revele res del servidor.

---

## 7. Formularis (CA RA5.f)

```html
<form method="post" action="inscripcio.php">
  <label>Nombre <input name="nom" required maxlength="60"></label>
  <label>Correo <input type="email" name="email"></label>
  <label>Categoría
    <select name="categoria">
      <option value="adult">Adulto</option>
      <option value="infantil">Infantil</option>
      <option value="jubilat">Jubilado</option>
    </select>
  </label>
  <button>Inscribirme</button>
</form>
```

| | `GET` | `POST` |
|---|---|---|
| On van les dades | En la URL (`?nom=Maria`) | En el cos de la petició |
| Es guarden en l'historial i en els registres | Sí | No |
| Ús | Cerques, filtres, enllaços que es poden compartir | **Altes, canvis, inicis de sessió**: tot el que modifica alguna cosa |
| En PHP | `$_GET['nom']` | `$_POST['nom']` |

### 7.1 Les tres regles de les dades d'entrada

1. **No confies mai** en el que arriba: els camps poden faltar, vindre buits, ser enormes o contindre codi. El `required` i el `maxlength` de l'HTML se salten amb `curl`.
2. **Valida en el servidor** amb regles clares (tipus, longitud, format, valors permesos) i torna a mostrar el formulari amb els errors.
3. **Escapa en mostrar**: tota dada externa que s'escriu en HTML passa per `htmlspecialchars()`. Si no, algú pot escriure `<script>…</script>` com a nom i executar codi en el navegador de qui ho veja (**XSS**, *cross-site scripting*).

```php
<?php
$errors = [];
$nom = trim($_POST['nom'] ?? '');
if ($nom === '' || mb_strlen($nom) > 60) {
    $errors['nom'] = 'El nombre es obligatorio (máximo 60 caracteres).';
}
$email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
if ($email === false) {
    $errors['email'] = 'El correo no es válido.';
}
$categoria = $_POST['categoria'] ?? '';
if (!in_array($categoria, ['adult', 'infantil', 'jubilat'], true)) {
    $errors['categoria'] = 'Categoría no válida.';
}
```

### 7.2 Patró PRG i protecció CSRF

- **Post/Redirect/Get**: després de processar un `POST` correcte, redirigix (`header('Location: gracies.php'); exit;`). Així, si l'usuari recarrega, no s'envia el formulari dues vegades.
- **CSRF** (*cross-site request forgery*): una altra web pot fer que el navegador d'un usuari amb sessió iniciada envie un formulari a la teua aplicació. S'evita amb un **testimoni** (*token*) aleatori guardat en la sessió i inclòs com a camp ocult, que es comprova en rebre el `POST`.

```php
<?php
// Al mostrar el formulario
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
echo '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';

// Al recibirlo
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400);
    exit('Petición no válida.');
}
```

### 7.3 Pujada de fitxers

Un formulari amb `enctype="multipart/form-data"` i `<input type="file">` deixa el fitxer en `$_FILES`. Per a acceptar-lo amb seguretat: comprova l'error i la grandària, esbrina el tipus **real** amb `finfo` (no et fies de l'extensió), genera tu el nom i guarda'l **fora** de qualsevol carpeta on s'execute PHP.

---

## 8. Persistència entre documents: galetes i sessions (CA RA5.g)

HTTP no té memòria. Perquè la segona pàgina sàpia qui eres hi ha diversos mecanismes:

| Mecanisme | On es guarda | Ús | Risc |
|---|---|---|---|
| Paràmetres en la URL | En l'enllaç | Paginació, filtres | Visible, es compartix en copiar l'enllaç |
| Camps ocults | En el formulari | Formularis en diversos passos | L'usuari els pot canviar |
| **Galetes** (*cookies*) | En el navegador | Preferències (idioma, tema) | L'usuari les pot llegir i canviar |
| **Sessions** | En el **servidor**; el navegador només guarda un identificador en una galeta | Usuari autenticat, carret, missatges | Robatori de l'identificador (es protegix amb HTTPS i atributs) |

```php
<?php
// Cookie de preferencia: idioma durante un año
setcookie('idioma', 'val', [
    'expires'  => time() + 365 * 24 * 3600,
    'path'     => '/',
    'secure'   => true,       // solo por HTTPS
    'httponly' => true,       // JavaScript no puede leerla
    'samesite' => 'Lax',      // no se envía en peticiones de otras webs (ayuda contra CSRF)
]);
$idioma = $_COOKIE['idioma'] ?? 'es';
```

```php
<?php
session_start();                          // antes de enviar cualquier HTML
$_SESSION['visites'] = ($_SESSION['visites'] ?? 0) + 1;
echo "Has visto {$_SESSION['visites']} páginas.";
```

> [!IMPORTANT]
> En una galeta només es guarda el que no importa que l'usuari canvie. **Qui és** l'usuari i **quin rol té** van en la sessió, en el servidor. Una galeta `rol=admin` és una invitació a canviar-la.

La configuració segura de les sessions en `php.ini` (o en el pool):

```ini
session.cookie_secure = 1
session.cookie_httponly = 1
session.cookie_samesite = Lax
session.use_strict_mode = 1
session.gc_maxlifetime = 1800
```

---

## 9. Autenticació i control d'accés (CA RA5.h)

**Autenticar** és comprovar qui eres; **autoritzar** és decidir què pots fer. Les contrasenyes **mai** no es guarden en clar ni amb MD5 o SHA-1: es guarda un **resum (hash) lent amb sal**, que PHP fa per tu.

```php
<?php
$hash = password_hash('ContrasenyaDeProva', PASSWORD_DEFAULT);   // $2y$12$... o $argon2id$...
password_verify('ContrasenyaDeProva', $hash);                    // true
```

Flux d'inici de sessió:

```mermaid
sequenceDiagram
    participant N as Navegador
    participant L as login.php
    participant P as privat.php
    N->>L: POST usuari + contrasenya (HTTPS)
    L->>L: buscar usuari · password_verify()
    L->>L: session_regenerate_id(true)<br/>$_SESSION['usuari'], ['rol']
    L-->>N: 302 a privat.php + galeta de sessió
    N->>P: GET privat.php + galeta
    P->>P: hi ha usuari en la sessió? té el rol?
    P-->>N: 200 contingut o 302 a login.php
```

```php
<?php
// inc/auth.php: se incluye al principio de cada página privada
function exigeixRol(string ...$rols): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['usuari'])) {
        header('Location: /login.php');
        exit;
    }
    if ($rols && !in_array($_SESSION['rol'], $rols, true)) {
        http_response_code(403);
        exit('No tienes permiso para ver esta página.');
    }
}
```

- `session_regenerate_id(true)` en iniciar sessió evita la **fixació de sessió** (que un atacant et faça utilitzar un identificador que ell ja coneix).
- El mateix missatge per a «l'usuari no existix» i «contrasenya incorrecta»: no dones pistes.
- Limita els intents (comptador en la sessió o, millor, `fail2ban` sobre el registre).
- Tancar la sessió: `$_SESSION = []; session_destroy();` i esborrar la galeta.

---

## 10. Aïllament de l'entorn de cada usuari (CA RA5.i)

Que un usuari estiga autenticat no significa que puga veure **qualsevol** dada. Errors típics:

| Error | Exemple | Com s'evita |
|---|---|---|
| **Referència directa insegura** (IDOR) | `fitxa.php?id=7` mostra la fitxa del soci 7 a qualsevol que canvie el número | Comprovar en el servidor que el registre pertany a l'usuari o que el seu rol ho permet |
| Dades d'un altre usuari en la sessió | Variables globals o memòries cau compartides entre usuaris | Tot el que és personal, en `$_SESSION` |
| Sessions compartides entre aplicacions | Dues aplicacions en la mateixa màquina amb la mateixa carpeta de sessions | `session.save_path` propi en cada pool de PHP-FPM i `session.name` distint |
| Fitxers pujats accessibles per URL | `uploads/dni_maria.pdf` | Guardar-los fora del `DocumentRoot` i servir-los amb un script que comprove permisos |

Per a **verificar-ho** es prova amb dos navegadors (o una finestra privada) i dos usuaris distints: el que veu un no ho ha de veure l'altre, ni canviant paràmetres en la URL.

---

## 11. Configuració de l'intèrpret i ferramentes

| Directiva | Per a què | Valor raonable |
|---|---|---|
| `memory_limit` | Memòria màxima per petició | `128M` – `256M` |
| `max_execution_time` | Segons màxims per petició | `30` |
| `upload_max_filesize` / `post_max_size` | Grandària de pujada | `8M` / `10M` (o el que necessite l'aplicació) |
| `date.timezone` | Zona horària | `Europe/Madrid` |
| `display_errors` / `log_errors` | Vegeu la secció 6 | `Off` / `On` en producció |
| `expose_php` | Capçalera `X-Powered-By` | `Off` |
| `open_basedir` | Carpetes accessibles | La de l'aplicació i `/tmp` |
| `disable_functions` | Funcions prohibides | `exec,shell_exec,system,passthru,proc_open,popen` si l'aplicació no les necessita |

Amb PHP-FPM és millor fixar estos valors **en el pool** amb `php_admin_value` (no es poden canviar des del codi) que en el `php.ini` global.

| Ferramenta | Per a què |
|---|---|
| VS Code + *PHP Intelephense* | Autocompletat, errors mentre escrius |
| `php -l fitxer.php` | Comprovar la sintaxi sense executar |
| `php -S localhost:8000 -t public` | Servidor de proves ràpid |
| `var_dump()`, `error_log()` | Depurar (i esborrar-los després) |
| Xdebug | Depuració pas a pas des de l'editor |

---

## 12. Problemes habituals

| Problema | Causa | Solució |
|---|---|---|
| Pàgina en blanc | Error fatal amb `display_errors = Off` | Mira l'`error_log` del pool |
| `Cannot modify header information - headers already sent` | S'ha enviat HTML (o un espai, o un BOM) abans de `header()`, `setcookie()` o `session_start()` | Mou la lògica amunt, lleva el `?>` final i els espais |
| `Undefined array key "nom"` | El camp no ha arribat | `$_POST['nom'] ?? ''` |
| La sessió «es perd» | Galeta `secure` per HTTP, falta `session_start()` o s'ha canviat de domini | Revisa les galetes en les ferramentes del navegador |
| Els accents ixen malament | Mescla de codificacions | UTF-8 en tot: fitxers, `<meta charset>`, base de dades (`utf8mb4`), funcions `mb_` |

## 13. Resum

- PHP s'executa en el servidor i produïx HTML; el navegador no veu mai el codi.
- Utilitza `declare(strict_types=1)`, `===`, `match` i funcions amb tipus.
- Dades d'entrada: no confies, valida en el servidor, escapa en mostrar (`htmlspecialchars`).
- `POST` per a tot el que canvia alguna cosa, amb PRG i testimoni CSRF.
- Galetes per a preferències; **sessions** per a la identitat i els permisos.
- Contrasenyes amb `password_hash`; `session_regenerate_id` en entrar; comprovar permisos en **cada** pàgina i per a **cada** registre.

## 14. Autoavaluació

{{< quiz >}}
- q: "Què fa `htmlspecialchars($nom)` abans d'escriure un nom en la pàgina?"
  options: ["Valida que el nom no estiga buit", "Convertix els caràcters especials d'HTML en entitats perquè no s'interpreten com a codi", "Xifra el nom", "Lleva els accents"]
  answer: 1
  explain: "Així `<script>` es mostra com a text en lloc d'executar-se: és la defensa bàsica contra XSS."
- q: "On s'ha de guardar el rol de l'usuari que ha iniciat sessió?"
  options: ["En una galeta `rol`", "En un camp ocult del formulari", "En `$_SESSION`", "En la URL"]
  answer: 2
  explain: "La sessió es guarda en el servidor; el navegador només té un identificador. Una galeta o un camp ocult els pot canviar l'usuari."
- q: "En guardar la contrasenya d'un usuari nou, què fas?"
  options: ["`md5($clau)`", "`password_hash($clau, PASSWORD_DEFAULT)`", "`base64_encode($clau)`", "Guardar-la tal qual en una taula amb permisos restringits"]
  answer: 1
  explain: "`password_hash` utilitza un algoritme lent amb sal (bcrypt o Argon2). MD5 es trenca en segons i Base64 no és xifratge."
- q: "Un soci veu la seua fitxa en `fitxa.php?id=12`. Canvia el número a 13 i veu la d'una altra persona. Quin error és?"
  options: ["XSS", "Fixació de sessió", "Referència directa insegura a un objecte (IDOR): falta comprovar la propietat del registre", "CSRF"]
  answer: 2
  explain: "Estar autenticat no basta: en cada accés cal comprovar que eixe registre concret pertany a l'usuari o que el seu rol permet veure'l."
- q: "Apareix `headers already sent` en cridar `session_start()`. Per què?"
  options: ["La sessió ja havia caducat", "S'ha enviat eixida (HTML o espais) abans d'iniciar la sessió", "Falta l'extensió de sessions", "El servidor no té HTTPS"]
  answer: 1
  explain: "Les capçaleres (i la galeta de sessió n'és una) s'envien abans que el cos. Qualsevol eixida prèvia, encara que siga un espai, ho impedix."
{{< /quiz >}}

## Referències

- [Manual de PHP](https://www.php.net/manual/es/) · [Novetats de PHP 8.4](https://www.php.net/releases/8.4/es.php)
- [PHP: Sessions](https://www.php.net/manual/es/book.session.php) · [Hash de contrasenyes](https://www.php.net/manual/es/book.password.php)
- [OWASP Top 10](https://owasp.org/Top10/es/) · [OWASP Cheat Sheet: XSS Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html) · [Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)
- [PHP: The Right Way](https://phptherightway.com/)
