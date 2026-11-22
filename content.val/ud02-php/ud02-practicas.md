---
title: "UD02 · Pràctiques"
weight: 2
bookToc: true
---

# UD02 · Pràctiques

{{< ra "RA5:a,b,c,d,e,f,g,h,i" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [2.1 Primers scripts: PHP dins d'HTML](#pràctica-21--primers-scripts-php-dins-dhtml) | Guiada | ●○○ | 2 | RA5: a, b, c |
| [2.2 Quotes amb estructures i funcions](#pràctica-22--quotes-amb-estructures-i-funcions) | Guiada | ●○○ | 3 | RA5: c, d, e |
| [2.3 Formulari d'inscripció](#pràctica-23--formulari-dinscripció) | Guiada | ●●○ | 3 | RA5: f |
| [2.4 Galetes i sessions](#pràctica-24--galetes-i-sessions) | Guiada | ●●○ | 3 | RA5: g |
| [2.5 Inici de sessió amb rols](#pràctica-25--inici-de-sessió-amb-rols) | Guiada | ●●○ | 3 | RA5: g, h |
| [2.6 Pujada segura de fotos](#pràctica-26--pujada-segura-de-fotos) | Autònoma | ●●○ | 2 | RA5: f, h |
| [2.7 Ataca la teua pròpia aplicació](#pràctica-27--ataca-la-teua-pròpia-aplicació) | Repte | ●●● | 1 | RA5: h, i |
| [2.8 Inscripció i àrea privada de FogueraAlacant](#pràctica-28--inscripció-i-àrea-privada-de-fogueraalacant) | Projecte | ●●● | 3 | RA5: a – i |
| **Total** | | | **20 h** | |

Totes les pràctiques de la unitat es fan en el lloc `socis.foguera.test` (pool `socis` de la UD01), en una carpeta per pràctica dins de `public/` (`public/p2_1/`, `public/p2_2/`…). Les funcions i la configuració comunes van en `/var/www/socis/inc/`, **fora** del `DocumentRoot`.

---

## Pràctica 2.1 · Primers scripts: PHP dins d'HTML

{{< practica num="2.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA5: a, b, c" entorno="iaw-lab · PHP 8.4 · VS Code Remote-SSH" entrega="no" >}}

#### Objectiu

Escriure les primeres pàgines PHP, veure què arriba realment al navegador i aprendre a llegir els errors.

#### Desenvolupament

{{% steps %}}

1. **Connecta l'editor** a `iaw-lab` per SSH i obri `/var/www/socis`. Crea `public/p2_1/index.php`:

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

2. Obri'l en `https://socis.foguera.test/p2_1/` i mira el **codi font** de la pàgina: només hi ha HTML. Compara-ho amb `curl -s https://socis.foguera.test/p2_1/`.

3. **Provoca errors** i aprén a llegir-los. Lleva un `;`, escriu malament una variable (`$acte['titul']`) i crida `date()` sense arguments. Per a cadascun, mira el navegador i el registre:

    ```bash
    tail -f /var/log/php-socis.log
    php -l /var/www/socis/public/p2_1/index.php
    ```

4. Afig una columna **«Falten»** amb els dies que queden per a cada acte (pista: `DateTimeImmutable` i `->diff()`).

{{% /steps %}}

#### Comprovació

- [ ] La taula mostra els tres actes amb la data en format espanyol i els dies que falten.
- [ ] Saps localitzar en el registre el fitxer i la línia d'un error.

---

## Pràctica 2.2 · Quotes amb estructures i funcions

{{< practica num="2.2" tipo="Guiada" duracion="3 h" nivel="1" ra="RA5: c, d, e" entorno="iaw-lab · PHP 8.4" entrega="no" >}}

#### Objectiu

Calcular les quotes dels socis amb funcions reutilitzables guardades en una biblioteca comuna.

#### Desenvolupament

{{% steps %}}

1. **Biblioteca de funcions** en `/var/www/socis/inc/quotes.php`:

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

2. **Pàgina que la utilitza**, `public/p2_2/index.php`: una família amb diversos membres, descompte del 10 % a partir del tercer.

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

3. **Prova els límits**: crida `quotaAnual('socio')` i `quotaAnual('adult', '10')` (amb `strict_types`). Explica cada error.

4. **Afig una funció** `resumPerCategoria(array $socis): array` que torne quants socis hi ha de cada categoria i el total que aporten, i mostra-ho en una altra taula (pista: `foreach` acumulant en un array associatiu).

{{% /steps %}}

#### Comprovació

- [ ] La família paga 300 + 300 + 90 + 135 = **825,00 €**.
- [ ] Les funcions són en `inc/`, fora del `DocumentRoot`, i `https://socis.foguera.test/../inc/quotes.php` no es pot demanar.

---

## Pràctica 2.3 · Formulari d'inscripció

{{< practica num="2.3" tipo="Guiada" duracion="3 h" nivel="2" ra="RA5: f" entorno="iaw-lab · PHP 8.4" entrega="no" >}}

#### Objectiu

Un formulari que valida en el servidor, torna a mostrar les dades amb els errors al costat de cada camp, està protegit contra CSRF i seguix el patró Post/Redirect/Get. Les inscripcions es guarden, de moment, en un fitxer JSON fora del `DocumentRoot`.

#### Desenvolupament

{{% steps %}}

1. Crea `/var/www/socis/dades/`, escrivible només per l'usuari `socis`:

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

3. Crea `gracies.php` amb un missatge de confirmació.

4. **Prova com un atacant** (des d'`iaw-lab`):

    ```bash
    # Sin token: debe responder 400
    curl -sk -o /dev/null -w '%{http_code}\n' -X POST -d 'nom=Eva&cognoms=Gil&data_naix=2000-01-01&categoria=adult' \
      https://socis.foguera.test/p2_3/
    ```

    I des del navegador escriu com a nom `<b>Hola</b><script>alert(1)</script>` deixant un altre camp malament: el formulari l'ha de tornar a mostrar **com a text**.

{{% /steps %}}

#### Comprovació

- [ ] Els errors apareixen al costat del seu camp i les dades escrites no es perden.
- [ ] En recarregar la pàgina d'agraïment no es duplica la inscripció (PRG).
- [ ] Una petició sense testimoni es rebutja; el codi HTML del nom no s'executa.
- [ ] `dades/inscripcions.jsonl` no es pot descarregar per URL.

---

## Pràctica 2.4 · Galetes i sessions

{{< practica num="2.4" tipo="Guiada" duracion="3 h" nivel="2" ra="RA5: g" entorno="iaw-lab · PHP 8.4 · ferramentes del navegador" entrega="no" >}}

#### Objectiu

Mantindre informació entre pàgines: l'idioma preferit en una **galeta** i una llista de números de loteria reservats en la **sessió**.

#### Desenvolupament

{{% steps %}}

1. **Configura les sessions del pool** `socis` (`/etc/php/8.4/fpm/pool.d/socis.conf`) perquè no compartisquen carpeta amb altres aplicacions i les galetes siguen segures:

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

2. **Galeta d'idioma**, `public/p2_4/idioma.php`: dos enllaços `?l=es` i `?l=val`. Si arriba `l` i és vàlid, es guarda en una galeta d'un any i es redirigix a `index.php`. En `index.php` la salutació ix en l'idioma de la galeta (`Hola` / `Bon dia`).

3. **Reserva de loteria en la sessió**, `public/p2_4/index.php`:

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

4. Crea `buidar.php`, que buida `$_SESSION['loteria']` i torna.

5. **Observa**: en les ferramentes del navegador (*Emmagatzematge → Galetes*) mira `idioma` i `SOCISSESSID` amb els seus atributs. En el servidor:

    ```bash
    sudo ls -l /var/lib/php/sessions-socis/
    sudo cat /var/lib/php/sessions-socis/sess_*
    ```

{{% /steps %}}

#### Comprovació

- [ ] L'idioma es manté en tancar i obrir el navegador; la loteria no (la galeta de sessió caduca en tancar).
- [ ] Canvies a mà el valor de la galeta `idioma` a `<script>` i la pàgina continua funcionant (per això es compara amb `'val'`).
- [ ] En una finestra privada la llista de números està buida: cada navegador té **la seua** sessió.

---

## Pràctica 2.5 · Inici de sessió amb rols

{{< practica num="2.5" tipo="Guiada" duracion="3 h" nivel="2" ra="RA5: g, h" entorno="iaw-lab · PHP 8.4" entrega="no" >}}

#### Objectiu

Una àrea privada amb inici de sessió, contrasenyes amb `password_hash`, rols (`admin`, `tresoreria`, `consulta`) i tancament de sessió. Els usuaris són, de moment, en un fitxer PHP fora del `DocumentRoot` (en la UD03 passaran a la base de dades).

#### Desenvolupament

{{% steps %}}

1. **Genera els resums** des del terminal (així la contrasenya no queda en cap fitxer):

    ```bash
    php -r 'echo password_hash(readline("Contraseña: "), PASSWORD_DEFAULT), PHP_EOL;'
    ```

    I crea `/var/www/socis/inc/usuaris.php`:

    ```php
    <?php
    return [
        'secretaria' => ['hash' => '$2y$12$...', 'rol' => 'admin'],
        'tresorer'   => ['hash' => '$2y$12$...', 'rol' => 'tresoreria'],
        'junta'      => ['hash' => '$2y$12$...', 'rol' => 'consulta'],
    ];
    ```

2. **Funcions d'autenticació**, `/var/www/socis/inc/auth.php`:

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

3. **Pàgines** en `public/p2_5/`:

    - `login.php`: formulari (amb testimoni CSRF) que crida `login()`; si va bé, redirigix a `index.php`; si no, mostra «Usuari o contrasenya incorrectes» i compta els intents en la sessió (a partir de 5, espera de 30 s).
    - `index.php`: `exigeixRol();` (qualsevol usuari autenticat) i un menú.
    - `quotes.php`: `exigeixRol('admin', 'tresoreria');`
    - `usuaris.php`: `exigeixRol('admin');`
    - `logout.php`: `logout()` i redirecció a `login.php`.

4. **Prova els tres rols** i anota en una taula quina pàgina pot veure cadascun.

{{% /steps %}}

#### Comprovació

- [ ] Sense iniciar sessió, qualsevol pàgina privada redirigix a `login.php`.
- [ ] `junta` rep un `403` en `quotes.php` i `usuaris.php`.
- [ ] L'identificador de sessió **canvia** en iniciar sessió (mira'l en les ferramentes del navegador abans i després).
- [ ] Després de tancar la sessió, el botó «arrere» del navegador no deixa veure pàgines privades.

---

## Pràctica 2.6 · Pujada segura de fotos

{{< practica num="2.6" tipo="Autónoma" duracion="2 h" nivel="2" ra="RA5: f, h" entorno="iaw-lab · PHP 8.4" entrega="ud02/p2_6/ + README.md" >}}

#### Encàrrec

La secretaria vol pujar la foto de cada soci per al carnet. Crea en l'àrea privada (rol `admin`) un formulari de pujada que:

1. Accepte només **JPEG i PNG de fins a 2 MB**, comprovant el tipus real amb `finfo_file()` i no l'extensió ni `$_FILES['foto']['type']`.
2. Guarde el fitxer en `/var/www/socis/dades/fotos/` (fora del `DocumentRoot`) amb un nom generat per tu (`bin2hex(random_bytes(16)) . '.jpg'`).
3. Mostre les fotos a través d'un script `foto.php?f=...` que comprove la sessió, valide el nom amb una expressió regular i envie el fitxer amb el seu `Content-Type`.
4. Ajuste `upload_max_filesize` i `post_max_size` **en el pool** `socis`.

En l'informe explica què passaria si les fotos es guardaren en `public/uploads/` amb el nom original i algú pujara `foto.php`.

---

## Pràctica 2.7 · Ataca la teua pròpia aplicació

{{< practica num="2.7" tipo="Reto" duracion="1 h" nivel="3" ra="RA5: h, i" entorno="iaw-lab · navegador · curl" entrega="ud02/p2_7.md" >}}

#### Encàrrec

Amb dos navegadors distints (o un normal i un privat) i dos usuaris, intenta trencar l'aïllament de la teua àrea privada de la pràctica 2.5:

- Copia la galeta de sessió d'un navegador a l'altre. Què passa? Què impedix que un atacant l'obtinga en la xarxa?
- Força un identificador de sessió inventat abans d'iniciar sessió (`SOCISSESSID=aaaa...`). Amb `use_strict_mode` i `session_regenerate_id`, s'accepta?
- Crea una pàgina `fitxa.php?usuari=junta` que mostre les dades d'un usuari. Demostra l'error IDOR i corregix-lo perquè cada usuari només veja la seua fitxa excepte el rol `admin`.
- Comprova que les sessions de `socis` no es veuen des d'una altra aplicació del servidor (pista: `session.save_path`).

Documenta cada prova amb l'orde o l'acció, el resultat i la mesura que ho evita.

---

## Pràctica 2.8 · Inscripció i àrea privada de FogueraAlacant

{{< practica num="2.8" tipo="Proyecto" duracion="3 h" nivel="3" ra="RA5: a, b, c, d, e, f, g, h, i" entorno="iaw-lab · PHP 8.4 · Git" entrega="ud02/app/ + README.md" >}}

#### Objectiu

Unir el que has aprés en una xicoteta aplicació ordenada que serà la base de l'aplicació de socis de la UD03.

#### Requisits

| Part | Què ha de fer |
|---|---|
| Estructura | `public/` (només els punts d'entrada), `inc/` (funcions, autenticació, plantilles), `dades/` (fitxers escrits per l'aplicació) |
| Plantilla comuna | `inc/capcalera.php` i `inc/peu.php` amb el menú, que canvia segons el rol |
| Inscripció pública | El formulari de la pràctica 2.3, amb missatge de confirmació |
| Àrea privada | Inici i tancament de sessió amb rols, llistat d'inscripcions (només `admin`) |
| Idioma | Castellà i valencià amb galeta, en totes les pàgines |
| Seguretat | Escapament de totes les eixides, CSRF en tots els `POST`, sessions segures, errors només al registre |

#### Lliurament

Codi en `ud02/app/` amb un `README.md` que explique l'estructura, com s'instal·la en `iaw-lab` i una taula de **proves** (acció → resultat esperat → resultat obtingut) que cobrisca almenys: camps buits, XSS, petició sense testimoni, accés sense sessió, accés amb rol insuficient i tancament de sessió.

> [!TIP]
> Fes un commit per cada part que funcione («Plantilla comuna», «Inscripció amb validació», «Login amb rols»…). En la defensa, l'historial de Git demostra com has construït l'aplicació.
