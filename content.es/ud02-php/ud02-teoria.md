---
title: "UD02 · Teoría"
weight: 1
bookToc: true
---

# UD02 · Programación en PHP

## Resumen del tema

PHP se ejecuta en el servidor cada vez que llega una petición: lee lo que envía el navegador, hace cálculos, consulta datos y **escribe HTML** como respuesta. Al terminar, todo lo que había en memoria desaparece. Esta unidad explica cómo se escribe ese código y, sobre todo, cómo se hace **seguro**: validar lo que entra, escapar lo que sale, recordar al usuario con sesiones y comprobar en cada página que tiene permiso.

{{< ra "RA5:a,b,c,d,e,f,g,h,i" >}}

> [!NOTE]
> **¿Nunca has programado en PHP?** Antes de seguir, repasa [Lenguajes de partida](/guia/repaso-lenguajes/): variables, condiciones, bucles y funciones comparados con Bash, más lo mínimo de HTML y SQL.

### Objetivos de aprendizaje

- Situar PHP entre los lenguajes de servidor y entender su relación con HTML.
- Escribir scripts con variables, tipos, arrays, estructuras de control y funciones.
- Recoger, validar y mostrar datos de formularios sin abrir agujeros de seguridad.
- Mantener información entre páginas con cookies y sesiones.
- Autenticar usuarios con contraseñas cifradas y controlar el acceso por roles.
- Verificar que cada usuario solo ve y modifica lo suyo, y configurar el intérprete.

---

## 1. Lenguajes de guiones de servidor (CE RA5.a)

| Lenguaje | Cómo se ejecuta en la web | Dónde se usa |
|---|---|---|
| **PHP** | PHP-FPM detrás de Apache o Nginx | La mayoría de sitios web con lenguaje de servidor conocido: WordPress, Drupal, Joomla, Moodle, Nextcloud, Laravel |
| **Python** | Gunicorn/uWSGI (WSGI) o Uvicorn (ASGI) | Django, Flask, FastAPI; APIs y ciencia de datos |
| **JavaScript** | Node.js, Deno, Bun | Express, Next.js; APIs y aplicaciones en tiempo real |
| **Java** | Tomcat, WildFly, Spring Boot | Banca, administración pública, grandes empresas |
| **C#** | Kestrel (ASP.NET Core) | Entornos Microsoft |
| **Ruby** | Puma | Ruby on Rails |

Se elige PHP en este módulo porque es el lenguaje de los gestores de contenidos y de la ofimática web que vas a administrar: entender PHP es entender qué hace WordPress cuando falla.

> [!NOTE]
> El nombre oficial de «lenguaje de guiones» es *scripting language*: un lenguaje interpretado (o compilado al vuelo) que se ejecuta sin un paso de compilación manual. Desde PHP 8 existe además un compilador JIT, pero para ti sigue siendo «guardar y recargar».

---

## 2. PHP y HTML (CE RA5.b)

Un fichero `.php` es un documento HTML con **bloques de código** entre `<?php` y `?>`. El servidor ejecuta los bloques y sustituye cada uno por lo que imprima; el navegador solo recibe HTML.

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

- `<?= expresión ?>` es la forma corta de `<?php echo expresión; ?>`.
- En ficheros que solo contienen PHP, **no se cierra** el `?>` final: así no se cuela un salto de línea en la respuesta.
- `htmlspecialchars()` convierte `<`, `>`, `&` y comillas en entidades. Se usa **siempre** que se escribe en la página un dato que viene de fuera (sección 7).

---

## 3. Sintaxis básica (CE RA5.c)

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

| Operadores | Ejemplos |
|---|---|
| Aritméticos | `+ - * / % **` |
| Comparación | `==` (igual valor), **`===`** (igual valor **y** tipo), `!=`, `!==`, `<`, `>`, `<=>` |
| Lógicos | `&&`, `\|\|`, `!` |
| Asignación | `=`, `+=`, `.=`, `??=` |
| Fusión de null | `$x ?? 'por defecto'` (si `$x` no existe o es `null`) |

> [!WARNING]
> Usa `===` y `!==`. Con `==` PHP convierte tipos y a veces da resultados sorprendentes (`'1e3' == '1000'` es `true`). En comprobaciones de seguridad, una comparación laxa puede ser un agujero.

> [!WARNING]
> **Error típico:** olvidar el punto y coma. PHP avisa en la línea **siguiente**, así que si la línea que señala parece correcta, mira la anterior.

---

## 4. Estructuras de control (CE RA5.d)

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

| Estructura | Cuándo |
|---|---|
| `if / elseif / else` | Decidir entre caminos |
| `match` | Elegir un valor según otro (más estricto y corto que `switch`) |
| `for` | Repetir un número conocido de veces |
| `foreach` | **Recorrer arrays** (la que más usarás) |
| `while` / `do…while` | Repetir mientras se cumpla una condición |
| `break` / `continue` | Salir del bucle / pasar a la siguiente vuelta |

---

## 5. Funciones (CE RA5.e)

PHP tiene **miles de funciones integradas** (cadenas, fechas, arrays, ficheros…) y permite definir las tuyas:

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

| Funciones integradas útiles | Para qué |
|---|---|
| `strlen`, `mb_strlen`, `trim`, `strtolower`, `mb_strtoupper`, `str_contains`, `sprintf` | Cadenas (las `mb_` respetan acentos y la ñ) |
| `count`, `in_array`, `array_keys`, `array_map`, `array_filter`, `sort`, `usort` | Arrays |
| `date`, `DateTimeImmutable`, `strtotime` | Fechas |
| `number_format` | Importes: `number_format(1234.5, 2, ',', '.')` → `1.234,50` |
| `filter_var`, `filter_input` | Validar datos (sección 7) |
| `password_hash`, `password_verify` | Contraseñas (sección 9) |

Para reutilizar código entre páginas se separa en ficheros y se incluye:

```php
require __DIR__ . '/../inc/funcions.php';    // si no existe, error fatal
include __DIR__ . '/capcalera.php';          // si no existe, aviso y sigue
require_once __DIR__ . '/../inc/bd.php';     // no lo incluye dos veces
```

> [!IMPORTANT]
> Usa siempre rutas con `__DIR__` y **nunca** incluyas un fichero cuyo nombre venga del usuario (`include $_GET['pagina']`): es una vulnerabilidad de inclusión de ficheros que permite leer o ejecutar lo que el atacante quiera.

---

## 6. Gestión de errores

| Directiva de `php.ini` | Desarrollo | **Producción** |
|---|---|---|
| `display_errors` | `On` | **`Off`**: el usuario no debe ver rutas ni consultas |
| `log_errors` | `On` | `On` |
| `error_log` | — | Un fichero por aplicación (lo pusiste en el pool en la UD01) |
| `error_reporting` | `E_ALL` | `E_ALL` |

Los errores graves de PHP 8 son **excepciones** y se capturan con `try … catch`:

```php
<?php
try {
    $data = new DateTimeImmutable($_POST['data_naix'] ?? '');
} catch (Exception $e) {
    error_log('Fecha no válida: ' . $e->getMessage());
    $errors[] = 'La fecha de nacimiento no es válida.';
}
```

La regla: **el detalle técnico al registro; al usuario, un mensaje comprensible** que no revele nada del servidor.

---

## 7. Formularios (CE RA5.f)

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
| Dónde van los datos | En la URL (`?nom=Maria`) | En el cuerpo de la petición |
| Se guardan en el historial y en los registros | Sí | No |
| Uso | Búsquedas, filtros, enlaces que se pueden compartir | **Altas, cambios, inicios de sesión**: todo lo que modifica algo |
| En PHP | `$_GET['nom']` | `$_POST['nom']` |

### 7.1 Las tres reglas de los datos de entrada

1. **Nunca confíes** en lo que llega: los campos pueden faltar, venir vacíos, ser enormes o contener código. El `required` y el `maxlength` del HTML se saltan con `curl`.
2. **Valida en el servidor** con reglas claras (tipo, longitud, formato, valores permitidos) y vuelve a mostrar el formulario con los errores.
3. **Escapa al mostrar**: todo dato externo que se escribe en HTML pasa por `htmlspecialchars()`. Si no, alguien puede escribir `<script>…</script>` como nombre y ejecutar código en el navegador de quien lo vea (**XSS**, *cross-site scripting*).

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

{{< ilustra id="ud02-entrada" alt="Un dato escrito por el usuario pasa por dos filtros. Al entrar se valida: tipo, longitud y formato. Al mostrarlo se escapa: el signo menor se convierte en &lt; y el navegador lo enseña como texto en lugar de ejecutarlo." pie="Dos controles distintos: validar al entrar y escapar al salir." >}}

### 7.2 Patrón PRG y protección CSRF

- **Post/Redirect/Get**: después de procesar un `POST` correcto, redirige (`header('Location: gracies.php'); exit;`). Así, si el usuario recarga, no se envía el formulario dos veces.
- **CSRF** (*cross-site request forgery*): otra web puede hacer que el navegador de un usuario con sesión iniciada envíe un formulario a tu aplicación. Se evita con un **token** aleatorio guardado en la sesión e incluido como campo oculto, que se comprueba al recibir el `POST`.

{{< ilustra id="ud02-prg" alt="Sin redirección, recargar la página repite el POST y se guardan dos inscripciones. Con Post, Redirect, Get, tras guardar se redirige a otra página con GET y recargar solo vuelve a pedir esa página." pie="Tras la redirección, recargar solo repite el GET, que no guarda nada." >}}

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

### 7.3 Subida de ficheros

Un formulario con `enctype="multipart/form-data"` y `<input type="file">` deja el fichero en `$_FILES`. Para aceptarlo con seguridad: comprueba el error y el tamaño, averigua el tipo **real** con `finfo` (no te fíes de la extensión), genera tú el nombre y guárdalo **fuera** de cualquier carpeta donde se ejecute PHP.

> [!TIP]
> **Mira lo que llega antes de programar.** Escribe `var_dump($_POST);` al principio del script mientras aprendes. Verás si el campo se llama como crees. Quítalo al terminar.

---

## 8. Persistencia entre documentos: cookies y sesiones (CE RA5.g)

HTTP no tiene memoria. Para que la segunda página sepa quién eres hay varios mecanismos:

| Mecanismo | Dónde se guarda | Uso | Riesgo |
|---|---|---|---|
| Parámetros en la URL | En el enlace | Paginación, filtros | Visible, se comparte al copiar el enlace |
| Campos ocultos | En el formulario | Formularios en varios pasos | El usuario puede cambiarlos |
| **Cookies** | En el navegador | Preferencias (idioma, tema) | El usuario puede leerlas y cambiarlas |
| **Sesiones** | En el **servidor**; el navegador solo guarda un identificador en una cookie | Usuario autenticado, carrito, mensajes | Robo del identificador (se protege con HTTPS y flags) |

{{< ilustra id="ud06-cookies-sesiones" alt="Con cookies, el dato se guarda en el navegador y viaja en cada petición. Con sesiones, el dato se guarda en el servidor y el navegador solo tiene un identificador." pie="Fíjate en dónde está el dato: en el navegador o en el servidor." >}}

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
> En una cookie solo se guarda lo que no importa que el usuario cambie. **Quién es** el usuario y **qué rol tiene** van en la sesión, en el servidor. Una cookie `rol=admin` es una invitación a cambiarla.

La configuración segura de las sesiones en `php.ini` (o en el pool):

```ini
session.cookie_secure = 1
session.cookie_httponly = 1
session.cookie_samesite = Lax
session.use_strict_mode = 1
session.gc_maxlifetime = 1800
```

---

## 9. Autenticación y control de acceso (CE RA5.h)

**Autenticar** es comprobar quién eres; **autorizar** es decidir qué puedes hacer. Las contraseñas **nunca** se guardan en claro ni con MD5 o SHA-1: se guarda un **hash lento con sal**, que PHP hace por ti.

```php
<?php
$hash = password_hash('ContrasenyaDeProva', PASSWORD_DEFAULT);   // $2y$12$... o $argon2id$...
password_verify('ContrasenyaDeProva', $hash);                    // true
```

Flujo de inicio de sesión:

```mermaid
sequenceDiagram
    participant N as Navegador
    participant L as login.php
    participant P as privat.php
    N->>L: POST usuario + contraseña (HTTPS)
    L->>L: buscar usuario · password_verify()
    L->>L: session_regenerate_id(true)<br/>$_SESSION['usuari'], ['rol']
    L-->>N: 302 a privat.php + cookie de sesión
    N->>P: GET privat.php + cookie
    P->>P: ¿hay usuario en la sesión? ¿tiene el rol?
    P-->>N: 200 contenido o 302 a login.php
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

- `session_regenerate_id(true)` al iniciar sesión evita la **fijación de sesión** (que un atacante te haga usar un identificador que él ya conoce).
- El mismo mensaje para «usuario no existe» y «contraseña incorrecta»: no des pistas.
- Limita los intentos (contador en la sesión o, mejor, `fail2ban` sobre el registro).
- Cerrar sesión: `$_SESSION = []; session_destroy();` y borrar la cookie.

---

## 10. Aislamiento del entorno de cada usuario (CE RA5.i)

Que un usuario esté autenticado no significa que pueda ver **cualquier** dato. Errores típicos:

| Fallo | Ejemplo | Cómo se evita |
|---|---|---|
| **Referencia directa insegura** (IDOR) | `fitxa.php?id=7` muestra la ficha del socio 7 a cualquiera que cambie el número | Comprobar en el servidor que el registro pertenece al usuario o que su rol lo permite |
| Datos de otro usuario en la sesión | Variables globales o cachés compartidas entre usuarios | Todo lo personal, en `$_SESSION` |
| Sesiones compartidas entre aplicaciones | Dos aplicaciones en la misma máquina con la misma carpeta de sesiones | `session.save_path` propio en cada pool de PHP-FPM y `session.name` distinto |
| Ficheros subidos accesibles por URL | `uploads/dni_maria.pdf` | Guardarlos fuera del `DocumentRoot` y servirlos con un script que compruebe permisos |

{{< ilustra id="ud02-idor" alt="La socia 5 cambia en la barra de direcciones id=5 por id=7. Si el servidor no comprueba nada, ve la ficha de otra persona. Si comprueba que el registro es suyo, responde 403." pie="Tener la sesión iniciada no basta: hay que comprobar de quién es cada registro." >}}

Para **verificarlo** se prueba con dos navegadores (o una ventana privada) y dos usuarios distintos: lo que ve uno no lo tiene que ver el otro, ni cambiando parámetros en la URL.

---

## 11. Configuración del intérprete y herramientas

| Directiva | Para qué | Valor razonable |
|---|---|---|
| `memory_limit` | Memoria máxima por petición | `128M` – `256M` |
| `max_execution_time` | Segundos máximos por petición | `30` |
| `upload_max_filesize` / `post_max_size` | Tamaño de subida | `8M` / `10M` (o lo que necesite la aplicación) |
| `date.timezone` | Zona horaria | `Europe/Madrid` |
| `display_errors` / `log_errors` | Ver sección 6 | `Off` / `On` en producción |
| `expose_php` | Cabecera `X-Powered-By` | `Off` |
| `open_basedir` | Carpetas accesibles | La de la aplicación y `/tmp` |
| `disable_functions` | Funciones prohibidas | `exec,shell_exec,system,passthru,proc_open,popen` si la aplicación no las necesita |

Con PHP-FPM es mejor fijar estos valores **en el pool** con `php_admin_value` (no se pueden cambiar desde el código) que en el `php.ini` global.

| Herramienta | Para qué |
|---|---|
| VS Code + *PHP Intelephense* | Autocompletado, errores mientras escribes |
| `php -l fichero.php` | Comprobar la sintaxis sin ejecutar |
| `php -S localhost:8000 -t public` | Servidor de pruebas rápido |
| `var_dump()`, `error_log()` | Depurar (y borrarlos después) |
| Xdebug | Depuración paso a paso desde el editor |

---

## 12. Problemas habituales

| Problema | Causa | Solución |
|---|---|---|
| Página en blanco | Error fatal con `display_errors = Off` | Mira el `error_log` del pool |
| `Cannot modify header information - headers already sent` | Se ha enviado HTML (o un espacio, o un BOM) antes de `header()`, `setcookie()` o `session_start()` | Mueve la lógica arriba, quita el `?>` final y los espacios |
| `Undefined array key "nom"` | El campo no ha llegado | `$_POST['nom'] ?? ''` |
| La sesión «se pierde» | Cookie `secure` por HTTP, falta `session_start()` o se ha cambiado de dominio | Revisa las cookies en las herramientas del navegador |
| Los acentos salen mal | Mezcla de codificaciones | UTF-8 en todo: ficheros, `<meta charset>`, base de datos (`utf8mb4`), funciones `mb_` |

## 13. Resumen

- PHP se ejecuta en el servidor y produce HTML; el navegador nunca ve el código.
- Usa `declare(strict_types=1)`, `===`, `match` y funciones con tipos.
- Datos de entrada: no confíes, valida en el servidor, escapa al mostrar (`htmlspecialchars`).
- `POST` para todo lo que cambia algo, con PRG y token CSRF.
- Cookies para preferencias; **sesiones** para la identidad y los permisos.
- Contraseñas con `password_hash`; `session_regenerate_id` al entrar; comprobar permisos en **cada** página y para **cada** registro.

## 14. Autoevaluación

{{< quiz >}}
- q: "¿Qué hace `htmlspecialchars($nom)` antes de escribir un nombre en la página?"
  options: ["Valida que el nombre no esté vacío", "Convierte los caracteres especiales de HTML en entidades para que no se interpreten como código", "Cifra el nombre", "Quita los acentos"]
  answer: 1
  explain: "Así `<script>` se muestra como texto en lugar de ejecutarse: es la defensa básica contra XSS."
- q: "¿Dónde debe guardarse el rol del usuario que ha iniciado sesión?"
  options: ["En una cookie `rol`", "En un campo oculto del formulario", "En `$_SESSION`", "En la URL"]
  answer: 2
  explain: "La sesión se guarda en el servidor; el navegador solo tiene un identificador. Una cookie o un campo oculto los puede cambiar el usuario."
- q: "Al guardar la contraseña de un usuario nuevo, ¿qué haces?"
  options: ["`md5($clau)`", "`password_hash($clau, PASSWORD_DEFAULT)`", "`base64_encode($clau)`", "Guardarla tal cual en una tabla con permisos restringidos"]
  answer: 1
  explain: "`password_hash` usa un algoritmo lento con sal (bcrypt o Argon2). MD5 se rompe en segundos y Base64 no es cifrado."
- q: "Un socio ve su ficha en `fitxa.php?id=12`. Cambia el número a 13 y ve la de otra persona. ¿Qué fallo es?"
  options: ["XSS", "Fijación de sesión", "Referencia directa insegura a un objeto (IDOR): falta comprobar la propiedad del registro", "CSRF"]
  answer: 2
  explain: "Estar autenticado no basta: en cada acceso hay que comprobar que ese registro concreto pertenece al usuario o que su rol permite verlo."
- q: "Aparece `headers already sent` al llamar a `session_start()`. ¿Por qué?"
  options: ["La sesión ya había caducado", "Se ha enviado salida (HTML o espacios) antes de iniciar la sesión", "Falta la extensión de sesiones", "El servidor no tiene HTTPS"]
  answer: 1
  explain: "Las cabeceras (y la cookie de sesión es una) se envían antes que el cuerpo. Cualquier salida previa, aunque sea un espacio, lo impide."
{{< /quiz >}}

> [!TIP]
> **Ponte a prueba.** ¿Has terminado la unidad? Intenta ganar la medalla en el [juego](/ud02-php/ud02-juego/): quiz, parejas y caza de errores.

## Referencias

- [Manual de PHP](https://www.php.net/manual/es/) · [Novedades de PHP 8.4](https://www.php.net/releases/8.4/es.php)
- [PHP: Sesiones](https://www.php.net/manual/es/book.session.php) · [Hash de contraseñas](https://www.php.net/manual/es/book.password.php)
- [OWASP Top 10](https://owasp.org/Top10/es/) · [OWASP Cheat Sheet: XSS Prevention](https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html) · [Session Management](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html)
- [PHP: The Right Way](https://phptherightway.com/)
