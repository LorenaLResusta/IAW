---
title: "UD02 · Prácticas"
weight: 3
bookToc: true
---

# UD02 · Prácticas

{{< ra "RA5:a,b,c,d,e,f,g,h,i" >}}

| Práctica | Tipo | Nivel | Horas | CE principales |
|---|---|---|--:|---|
| [2.1 Primeros scripts: PHP dentro de HTML](#práctica-21--primeros-scripts-php-dentro-de-html) | Guiada | ●○○ | 2 | RA5: a, b, c |
| [2.2 Cuotas con estructuras y funciones](#práctica-22--cuotas-con-estructuras-y-funciones) | Guiada | ●○○ | 3 | RA5: c, d, e |
| [2.3 Formulario de inscripción](#práctica-23--formulario-de-inscripción) | Guiada | ●●○ | 3 | RA5: f |
| [2.4 Cookies y sesiones](#práctica-24--cookies-y-sesiones) | Guiada | ●●○ | 3 | RA5: g |
| [2.5 Inicio de sesión con roles](#práctica-25--inicio-de-sesión-con-roles) | Guiada | ●●○ | 3 | RA5: g, h |
| [2.6 Subida segura de fotos](#práctica-26--subida-segura-de-fotos) | Autónoma | ●●○ | 2 | RA5: f, h |
| [2.7 Ataca tu propia aplicación](#práctica-27--ataca-tu-propia-aplicación) | Reto | ●●● | 1 | RA5: h, i |
| [2.8 Inscripción y área privada de FogueraAlacant](#práctica-28--inscripción-y-área-privada-de-fogueraalacant) | Proyecto | ●●● | 3 | RA5: a – i |
| **Total** | | | **20 h** | |

Todas las prácticas de la unidad se hacen en el sitio `socis.foguera.test` (pool `socis` de la UD01), en una carpeta por práctica dentro de `public/` (`public/p2_1/`, `public/p2_2/`…). Las funciones y la configuración comunes van en `/var/www/socis/inc/`, **fuera** del `DocumentRoot`.

---

## Práctica 2.1 · Primeros scripts: PHP dentro de HTML

{{< practica num="2.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA5: a, b, c" entorno="iaw-lab · PHP 8.4 · VS Code Remote-SSH" entrega="no" >}}

#### Objetivo

Escribir las primeras páginas PHP, ver qué llega realmente al navegador y aprender a leer los errores.

#### Desarrollo

{{% steps %}}

1. **Conecta el editor** a `iaw-lab` por SSH y abre `/var/www/socis`. Crea `public/p2_1/index.php`:

    ```php
    <?php
    declare(strict_types=1);
    $foguera = 'FogueraAlacant';
    $any = (int) date('Y');
    $actes = [
        ['titol' => 'Presentació', 'data' => '2027-03-13'],
        ['titol' => 'Plantà',      'data' => '2027-06-20'],
        ['titol' => 'Cremà',       'data' => '2027-06-24'],
    ];
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head><meta charset="utf-8"><title>Calendario · <?= $foguera ?></title></head>
    <body>
      <h1>Calendario de <?= $foguera ?> <?= $any + 1 ?></h1>
      <table border="1">
        <tr><th>Acto</th><th>Fecha</th></tr>
        <?php foreach ($actes as $acte): ?>
        <tr>
          <td><?= htmlspecialchars($acte['titol']) ?></td>
          <td><?= date('d/m/Y', strtotime($acte['data'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </table>
    </body>
    </html>
    ```

2. Ábrelo en `https://socis.foguera.test/p2_1/` y mira el **código fuente** de la página: solo hay HTML. Compáralo con `curl -s https://socis.foguera.test/p2_1/`.

3. **Provoca errores** y aprende a leerlos. Quita un `;`, escribe mal una variable (`$acte['titul']`) y llama a `date()` sin argumentos. Para cada uno, mira el navegador y el registro:

    ```bash
    tail -f /var/log/php-socis.log
    php -l /var/www/socis/public/p2_1/index.php
    ```

4. Añade una columna **«Faltan»** con los días que quedan para cada acto (pista: `DateTimeImmutable` y `->diff()`).

{{% /steps %}}

#### Comprobación

- [ ] La tabla muestra los tres actos con la fecha en formato español y los días que faltan.
- [ ] Sabes localizar en el registro el fichero y la línea de un error.

---

## Práctica 2.2 · Cuotas con estructuras y funciones

{{< practica num="2.2" tipo="Guiada" duracion="3 h" nivel="1" ra="RA5: c, d, e" entorno="iaw-lab · PHP 8.4" entrega="no" >}}

#### Objetivo

Calcular las cuotas de los socios con funciones reutilizables guardadas en una biblioteca común.

#### Desarrollo

{{% steps %}}

1. **Biblioteca de funciones** en `/var/www/socis/inc/quotes.php`:

    ```php
    <?php
    declare(strict_types=1);

    const QUOTES = ['adult' => 30.0, 'infantil' => 10.0, 'jubilat' => 15.0];

    function categoria(DateTimeImmutable $naix, ?DateTimeImmutable $avui = null): string
    {
        $edat = $naix->diff($avui ?? new DateTimeImmutable())->y;
        return match (true) {
            $edat < 14  => 'infantil',
            $edat >= 65 => 'jubilat',
            default     => 'adult',
        };
    }

    function quotaAnual(string $categoria, int $terminis = 10, float $descompte = 0.0): float
    {
        if (!array_key_exists($categoria, QUOTES)) {
            throw new InvalidArgumentException("Categoría desconocida: $categoria");
        }
        return round(QUOTES[$categoria] * $terminis * (1 - $descompte), 2);
    }

    function euros(float $import): string
    {
        return number_format($import, 2, ',', '.') . ' €';
    }
    ```

2. **Página que la usa**, `public/p2_2/index.php`: una familia con varios miembros, descuento del 10 % a partir del tercero.

    ```php
    <?php
    declare(strict_types=1);
    require __DIR__ . '/../../inc/quotes.php';

    $familia = [
        ['nom' => 'Maria', 'naix' => '1984-03-12'],
        ['nom' => 'Joan',  'naix' => '1982-08-01'],
        ['nom' => 'Laia',  'naix' => '2016-11-02'],
        ['nom' => 'Pere',  'naix' => '1951-07-30'],
    ];
    $total = 0.0;
    ?>
    <!DOCTYPE html>
    <html lang="es"><head><meta charset="utf-8"><title>Cuotas</title></head><body>
    <h1>Cuotas de la familia</h1>
    <table border="1">
      <tr><th>Nombre</th><th>Categoría</th><th>Descuento</th><th>Cuota anual</th></tr>
      <?php foreach ($familia as $i => $membre):
          $cat = categoria(new DateTimeImmutable($membre['naix']));
          $desc = $i >= 2 ? 0.10 : 0.0;
          $quota = quotaAnual($cat, descompte: $desc);
          $total += $quota; ?>
      <tr>
        <td><?= htmlspecialchars($membre['nom']) ?></td>
        <td><?= $cat ?></td>
        <td><?= $desc * 100 ?> %</td>
        <td><?= euros($quota) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr><th colspan="3">Total</th><th><?= euros($total) ?></th></tr>
    </table>
    </body></html>
    ```

3. **Prueba los límites**: llama a `quotaAnual('socio')` y a `quotaAnual('adult', '10')` (con `strict_types`). Explica cada error.

4. **Añade una función** `resumPerCategoria(array $socis): array` que devuelva cuántos socios hay de cada categoría y el total que aportan, y muéstralo en otra tabla (pista: `foreach` acumulando en un array asociativo).

{{% /steps %}}

#### Comprobación

- [ ] La familia paga 300 + 300 + 90 + 135 = **825,00 €**.
- [ ] Las funciones están en `inc/`, fuera del `DocumentRoot`, y `https://socis.foguera.test/../inc/quotes.php` no se puede pedir.

---

## Práctica 2.3 · Formulario de inscripción

{{< practica num="2.3" tipo="Guiada" duracion="3 h" nivel="2" ra="RA5: f" entorno="iaw-lab · PHP 8.4" entrega="no" >}}

#### Objetivo

Un formulario que valida en el servidor, vuelve a mostrar los datos con los errores al lado de cada campo, está protegido contra CSRF y sigue el patrón Post/Redirect/Get. Las inscripciones se guardan, de momento, en un fichero JSON fuera del `DocumentRoot`.

#### Desarrollo

{{% steps %}}

1. Crea `/var/www/socis/dades/`, escribible solo por el usuario `socis`:

    ```bash
    mkdir -p /var/www/socis/dades
    sudo chown socis:socis /var/www/socis/dades && sudo chmod 750 /var/www/socis/dades
    ```

2. `public/p2_3/index.php`:

    ```php
    <?php
    declare(strict_types=1);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    const CATEGORIES = ['adult' => 'Adulto', 'infantil' => 'Infantil', 'jubilat' => 'Jubilado'];

    $dades = ['nom' => '', 'cognoms' => '', 'email' => '', 'data_naix' => '', 'categoria' => 'adult'];
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
            http_response_code(400);
            exit('Petición no válida.');
        }
        foreach ($dades as $camp => $_) {
            $dades[$camp] = trim((string) ($_POST[$camp] ?? ''));
        }
        if ($dades['nom'] === '' || mb_strlen($dades['nom']) > 60) {
            $errors['nom'] = 'Obligatorio, máximo 60 caracteres.';
        }
        if ($dades['cognoms'] === '' || mb_strlen($dades['cognoms']) > 90) {
            $errors['cognoms'] = 'Obligatorio, máximo 90 caracteres.';
        }
        if ($dades['email'] !== '' && !filter_var($dades['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Correo no válido.';
        }
        $naix = DateTimeImmutable::createFromFormat('!Y-m-d', $dades['data_naix']);
        if (!$naix || $naix > new DateTimeImmutable()) {
            $errors['data_naix'] = 'Fecha no válida.';
        }
        if (!array_key_exists($dades['categoria'], CATEGORIES)) {
            $errors['categoria'] = 'Categoría no válida.';
        }

        if (!$errors) {
            $dades['rebuda'] = date('c');
            file_put_contents(__DIR__ . '/../../dades/inscripcions.jsonl',
                json_encode($dades, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
            header('Location: gracies.php', true, 303);
            exit;
        }
    }

    function e(string $s): string { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
    function err(array $errors, string $camp): string {
        return isset($errors[$camp]) ? '<span class="error">' . e($errors[$camp]) . '</span>' : '';
    }
    ?>
    <!DOCTYPE html>
    <html lang="es"><head><meta charset="utf-8"><title>Inscripción</title>
    <style>.error{color:#b00;margin-left:.5em} label{display:block;margin:.5em 0}</style></head>
    <body>
    <h1>Inscripción en FogueraAlacant</h1>
    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <label>Nombre <input name="nom" value="<?= e($dades['nom']) ?>"><?= err($errors, 'nom') ?></label>
      <label>Apellidos <input name="cognoms" value="<?= e($dades['cognoms']) ?>"><?= err($errors, 'cognoms') ?></label>
      <label>Correo <input type="email" name="email" value="<?= e($dades['email']) ?>"><?= err($errors, 'email') ?></label>
      <label>Fecha de nacimiento <input type="date" name="data_naix" value="<?= e($dades['data_naix']) ?>"><?= err($errors, 'data_naix') ?></label>
      <label>Categoría
        <select name="categoria">
          <?php foreach (CATEGORIES as $valor => $text): ?>
            <option value="<?= $valor ?>" <?= $valor === $dades['categoria'] ? 'selected' : '' ?>><?= $text ?></option>
          <?php endforeach; ?>
        </select><?= err($errors, 'categoria') ?>
      </label>
      <button>Enviar</button>
    </form>
    </body></html>
    ```

3. Crea `gracies.php` con un mensaje de confirmación.

4. **Prueba como un atacante** (desde `iaw-lab`):

    ```bash
    # Sin token: debe responder 400
    curl -sk -o /dev/null -w '%{http_code}\n' -X POST -d 'nom=Eva&cognoms=Gil&data_naix=2000-01-01&categoria=adult' \
      https://socis.foguera.test/p2_3/
    ```

    Y desde el navegador escribe como nombre `<b>Hola</b><script>alert(1)</script>` dejando otro campo mal: el formulario debe volver a mostrarlo **como texto**.

{{% /steps %}}

#### Comprobación

- [ ] Los errores aparecen junto a su campo y los datos escritos no se pierden.
- [ ] Al recargar la página de agradecimiento no se duplica la inscripción (PRG).
- [ ] Una petición sin token se rechaza; el código HTML del nombre no se ejecuta.
- [ ] `dades/inscripcions.jsonl` no se puede descargar por URL.

---

## Práctica 2.4 · Cookies y sesiones

{{< practica num="2.4" tipo="Guiada" duracion="3 h" nivel="2" ra="RA5: g" entorno="iaw-lab · PHP 8.4 · herramientas del navegador" entrega="no" >}}

#### Objetivo

Mantener información entre páginas: el idioma preferido en una **cookie** y una lista de números de lotería reservados en la **sesión**.

#### Desarrollo

{{% steps %}}

1. **Configura las sesiones del pool** `socis` (`/etc/php/8.4/fpm/pool.d/socis.conf`) para que no compartan carpeta con otras aplicaciones y las cookies sean seguras:

    ```ini
    php_admin_value[session.save_path] = /var/lib/php/sessions-socis
    php_value[session.name] = SOCISSESSID
    php_admin_flag[session.cookie_secure] = on
    php_admin_flag[session.cookie_httponly] = on
    php_admin_value[session.cookie_samesite] = Lax
    php_admin_flag[session.use_strict_mode] = on
    ```

    ```bash
    sudo install -d -o socis -g socis -m 700 /var/lib/php/sessions-socis
    sudo systemctl reload php8.4-fpm
    ```

2. **Cookie de idioma**, `public/p2_4/idioma.php`: dos enlaces `?l=es` y `?l=val`. Si llega `l` y es válido, se guarda en una cookie de un año y se redirige a `index.php`. En `index.php` el saludo sale en el idioma de la cookie (`Hola` / `Bon dia`).

3. **Reserva de lotería en la sesión**, `public/p2_4/index.php`:

    ```php
    <?php
    declare(strict_types=1);
    session_start();
    $_SESSION['loteria'] ??= [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $num = filter_input(INPUT_POST, 'numero', FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 99999]]);
        if ($num !== false && $num !== null && !in_array($num, $_SESSION['loteria'], true)) {
            $_SESSION['loteria'][] = $num;
        }
        header('Location: index.php', true, 303);
        exit;
    }
    $idioma = ($_COOKIE['idioma'] ?? 'es') === 'val' ? 'val' : 'es';
    ?>
    <!DOCTYPE html>
    <html lang="<?= $idioma ?>"><head><meta charset="utf-8"><title>Lotería</title></head><body>
    <p><?= $idioma === 'val' ? 'Bon dia' : 'Hola' ?> · <a href="idioma.php?l=es">ES</a> · <a href="idioma.php?l=val">VAL</a></p>
    <h1>Números reservados</h1>
    <ul>
      <?php foreach ($_SESSION['loteria'] as $n): ?>
        <li><?= str_pad((string) $n, 5, '0', STR_PAD_LEFT) ?></li>
      <?php endforeach; ?>
    </ul>
    <form method="post"><input name="numero" inputmode="numeric"> <button>Reservar</button></form>
    <p><a href="buidar.php">Vaciar la reserva</a></p>
    </body></html>
    ```

4. Crea `buidar.php`, que vacía `$_SESSION['loteria']` y vuelve.

5. **Observa**: en las herramientas del navegador (*Almacenamiento → Cookies*) mira `idioma` y `SOCISSESSID` con sus atributos. En el servidor:

    ```bash
    sudo ls -l /var/lib/php/sessions-socis/
    sudo cat /var/lib/php/sessions-socis/sess_*
    ```

{{% /steps %}}

#### Comprobación

- [ ] El idioma se mantiene al cerrar y abrir el navegador; la lotería no (la cookie de sesión caduca al cerrar).
- [ ] Cambias a mano el valor de la cookie `idioma` a `<script>` y la página sigue funcionando (por eso se compara con `'val'`).
- [ ] En una ventana privada la lista de números está vacía: cada navegador tiene **su** sesión.

---

## Práctica 2.5 · Inicio de sesión con roles

{{< practica num="2.5" tipo="Guiada" duracion="3 h" nivel="2" ra="RA5: g, h" entorno="iaw-lab · PHP 8.4" entrega="no" >}}

#### Objetivo

Un área privada con inicio de sesión, contraseñas con `password_hash`, roles (`admin`, `tresoreria`, `consulta`) y cierre de sesión. Los usuarios están, de momento, en un fichero PHP fuera del `DocumentRoot` (en la UD03 pasarán a la base de datos).

#### Desarrollo

{{< ilustra id="ud02-p-login" alt="Dos preguntas distintas. Autenticación: quién eres, se comprueba con usuario y contraseña. Autorización: qué puedes hacer, se comprueba con el rol en cada página." pie="Son dos comprobaciones: la primera se hace una vez y la segunda en cada página." >}}

{{% steps %}}

1. **Genera los hashes** desde la terminal (así la contraseña no queda en ningún fichero):

    ```bash
    php -r 'echo password_hash(readline("Contraseña: "), PASSWORD_DEFAULT), PHP_EOL;'
    ```

    Y crea `/var/www/socis/inc/usuaris.php`:

    ```php
    <?php
    return [
        'secretaria' => ['hash' => '$2y$12$...', 'rol' => 'admin'],
        'tresorer'   => ['hash' => '$2y$12$...', 'rol' => 'tresoreria'],
        'junta'      => ['hash' => '$2y$12$...', 'rol' => 'consulta'],
    ];
    ```

2. **Funciones de autenticación**, `/var/www/socis/inc/auth.php`:

    ```php
    <?php
    declare(strict_types=1);

    function iniciaSessio(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    function login(string $usuari, string $clau): bool
    {
        $usuaris = require __DIR__ . '/usuaris.php';
        $hashFals = '$2y$12$usuarioinexistenteusuarioinexistenteusuarioinexist';
        $u = $usuaris[$usuari] ?? null;
        // Se verifica siempre, exista o no, para tardar lo mismo
        $ok = password_verify($clau, $u['hash'] ?? $hashFals) && $u !== null;
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['usuari'] = $usuari;
            $_SESSION['rol'] = $u['rol'];
        }
        return $ok;
    }

    function exigeixRol(string ...$rols): void
    {
        iniciaSessio();
        if (!isset($_SESSION['usuari'])) {
            header('Location: login.php');
            exit;
        }
        if ($rols && !in_array($_SESSION['rol'], $rols, true)) {
            http_response_code(403);
            exit('No tienes permiso para ver esta página.');
        }
    }

    function logout(): void
    {
        iniciaSessio();
        $_SESSION = [];
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        session_destroy();
    }
    ```

3. **Páginas** en `public/p2_5/`:

    - `login.php`: formulario (con token CSRF) que llama a `login()`; si va bien, redirige a `index.php`; si no, muestra «Usuario o contraseña incorrectos» y cuenta los intentos en la sesión (a partir de 5, espera de 30 s).
    - `index.php`: `exigeixRol();` (cualquier usuario autenticado) y un menú.
    - `quotes.php`: `exigeixRol('admin', 'tresoreria');`
    - `usuaris.php`: `exigeixRol('admin');`
    - `logout.php`: `logout()` y redirección a `login.php`.

4. **Prueba los tres roles** y anota en una tabla qué página puede ver cada uno.

{{% /steps %}}

#### Comprobación

- [ ] Sin iniciar sesión, cualquier página privada redirige a `login.php`.
- [ ] `junta` recibe un `403` en `quotes.php` y `usuaris.php`.
- [ ] El identificador de sesión **cambia** al iniciar sesión (míralo en las herramientas del navegador antes y después).
- [ ] Tras cerrar sesión, el botón «atrás» del navegador no deja ver páginas privadas.

---

## Práctica 2.6 · Subida segura de fotos

{{< practica num="2.6" tipo="Autónoma" duracion="2 h" nivel="2" ra="RA5: f, h" entorno="iaw-lab · PHP 8.4" entrega="ud02/p2_6/ + README.md" >}}

#### Encargo

La secretaría quiere subir la foto de cada socio para el carné. Crea en el área privada (rol `admin`) un formulario de subida que:

1. Acepte solo **JPEG y PNG de hasta 2 MB**, comprobando el tipo real con `finfo_file()` y no la extensión ni `$_FILES['foto']['type']`.
2. Guarde el fichero en `/var/www/socis/dades/fotos/` (fuera del `DocumentRoot`) con un nombre generado por ti (`bin2hex(random_bytes(16)) . '.jpg'`).
3. Muestre las fotos a través de un script `foto.php?f=...` que compruebe la sesión, valide el nombre con una expresión regular y envíe el fichero con su `Content-Type`.
4. Ajuste `upload_max_filesize` y `post_max_size` **en el pool** `socis`.

En el informe explica qué pasaría si las fotos se guardaran en `public/uploads/` con el nombre original y alguien subiera `foto.php`.

---

## Práctica 2.7 · Ataca tu propia aplicación

{{< practica num="2.7" tipo="Reto" duracion="1 h" nivel="3" ra="RA5: h, i" entorno="iaw-lab · navegador · curl" entrega="ud02/p2_7.md" >}}

#### Encargo

Con dos navegadores distintos (o uno normal y uno privado) y dos usuarios, intenta romper el aislamiento de tu área privada de la práctica 2.5:

- Copia la cookie de sesión de un navegador al otro. ¿Qué pasa? ¿Qué impide que un atacante la obtenga en la red?
- Fuerza un identificador de sesión inventado antes de iniciar sesión (`SOCISSESSID=aaaa...`). Con `use_strict_mode` y `session_regenerate_id`, ¿se acepta?
- Crea una página `fitxa.php?usuari=junta` que muestre los datos de un usuario. Demuestra el fallo IDOR y corrígelo para que cada usuario solo vea su ficha salvo el rol `admin`.
- Comprueba que las sesiones de `socis` no se ven desde otra aplicación del servidor (pista: `session.save_path`).

Documenta cada prueba con la orden o la acción, el resultado y la medida que lo evita.

---

## Práctica 2.8 · Inscripción y área privada de FogueraAlacant

{{< practica num="2.8" tipo="Proyecto" duracion="3 h" nivel="3" ra="RA5: a, b, c, d, e, f, g, h, i" entorno="iaw-lab · PHP 8.4 · Git" entrega="ud02/app/ + README.md" >}}

#### Objetivo

Unir lo aprendido en una pequeña aplicación ordenada que será la base de la aplicación de socios de la UD03.

#### Requisitos

| Parte | Qué debe hacer |
|---|---|
| Estructura | `public/` (solo los puntos de entrada), `inc/` (funciones, autenticación, plantillas), `dades/` (ficheros escritos por la aplicación) |
| Plantilla común | `inc/capcalera.php` e `inc/peu.php` con el menú, que cambia según el rol |
| Inscripción pública | El formulario de la práctica 2.3, con mensaje de confirmación |
| Área privada | Inicio y cierre de sesión con roles, listado de inscripciones (solo `admin`) |
| Idioma | Castellano y valenciano con cookie, en todas las páginas |
| Seguridad | Escape de todas las salidas, CSRF en todos los `POST`, sesiones seguras, errores solo al registro |

#### Entrega

Código en `ud02/app/` con un `README.md` que explique la estructura, cómo se instala en `iaw-lab` y una tabla de **pruebas** (acción → resultado esperado → resultado obtenido) que cubra al menos: campos vacíos, XSS, petición sin token, acceso sin sesión, acceso con rol insuficiente y cierre de sesión.

> [!TIP]
> Haz un commit por cada parte que funcione («Plantilla común», «Inscripción con validación», «Login con roles»…). En la defensa, el historial de Git demuestra cómo has construido la aplicación.
