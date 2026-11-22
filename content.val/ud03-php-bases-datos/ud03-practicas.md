---
title: "UD03 · Pràctiques"
weight: 2
bookToc: true
---

# UD03 · Pràctiques

{{< ra "RA6:a,b,c,d,e,f,g" >}}

| Pràctica | Tipus | Nivell | Hores | CA principals |
|---|---|---|--:|---|
| [3.1 Connexió i llistat de socis](#pràctica-31--connexió-i-llistat-de-socis) | Guiada | ●○○ | 2 | RA6: a, b, c, e |
| [3.2 Un instal·lador en PHP](#pràctica-32--un-installador-en-php) | Guiada | ●●○ | 2 | RA6: c, d |
| [3.3 Altes, baixes i modificacions](#pràctica-33--altes-baixes-i-modificacions) | Guiada | ●●○ | 3 | RA6: e |
| [3.4 Injecció SQL: atac i defensa](#pràctica-34--injecció-sql-atac-i-defensa) | Guiada | ●●○ | 2 | RA6: f |
| [3.5 Cobrament de quotes amb transaccions](#pràctica-35--cobrament-de-quotes-amb-transaccions) | Guiada | ●●○ | 2 | RA6: e, g |
| [3.6 Usuaris de l'aplicació en la base de dades](#pràctica-36--usuaris-de-laplicació-en-la-base-de-dades) | Autònoma | ●●○ | 2 | RA6: e, f |
| [3.7 Cent mil socis](#pràctica-37--cent-mil-socis) | Repte | ●●● | 1 | RA6: g |
| [3.8 L'aplicació socis](#pràctica-38--laplicació-socis) | Projecte | ●●● | 2 | RA6: a – g |
| **Total** | | | **16 h** | |

Es treballa sobre l'estructura de la pràctica 2.8 en `/var/www/socis` (pool `socis`), amb la base de dades `foguera` i l'usuari `foguera_app` de la pràctica 1.3.

---

## Pràctica 3.1 · Connexió i llistat de socis

{{< practica num="3.1" tipo="Guiada" duracion="2 h" nivel="1" ra="RA6: a, b, c, e" entorno="iaw-lab · PHP 8.4 · PDO · MariaDB 11.8" entrega="no" >}}

#### Objectiu

Centralitzar la connexió en una funció i mostrar el llistat de socis amb cerca i paginació.

#### Desenvolupament

{{% steps %}}

1. **Comprova la integració** en la CLI i en PHP-FPM:

    ```bash
    php -r 'print_r(PDO::getAvailableDrivers());'
    echo '<?php print_r(PDO::getAvailableDrivers());' > /var/www/socis/public/drivers.php
    curl -sk https://socis.foguera.test/drivers.php && rm /var/www/socis/public/drivers.php
    ```

2. **Funció de connexió** en `/var/www/socis/inc/bd.php`, tal com està en la secció 3 de la teoria. Comprova que `config.php` (UD01) té el DSN amb `charset=utf8mb4`.

3. **Llistat** `public/socis.php` (rol `admin` o `consulta`):

    ```php
    <?php
    declare(strict_types=1);
    require __DIR__ . '/../inc/auth.php';
    require __DIR__ . '/../inc/bd.php';
    exigeixRol('admin', 'consulta', 'tresoreria');

    const PER_PAGINA = 20;
    $busca  = trim($_GET['q'] ?? '');
    $pagina = max(1, (int) ($_GET['p'] ?? 1));

    $where = $busca !== '' ? 'WHERE cognoms LIKE :q1 OR nom LIKE :q2' : '';
    $params = $busca !== '' ? ['q1' => "%$busca%", 'q2' => "%$busca%"] : [];

    $st = bd()->prepare("SELECT COUNT(*) FROM socis $where");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $st = bd()->prepare("SELECT id, nom, cognoms, categoria, alta FROM socis $where
                         ORDER BY cognoms, nom LIMIT :lim OFFSET :off");
    foreach ($params as $k => $v) { $st->bindValue($k, $v); }
    $st->bindValue('lim', PER_PAGINA, PDO::PARAM_INT);
    $st->bindValue('off', ($pagina - 1) * PER_PAGINA, PDO::PARAM_INT);
    $st->execute();
    $socis = $st->fetchAll();

    function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
    ?>
    <!DOCTYPE html>
    <html lang="es"><head><meta charset="utf-8"><title>Socis</title></head><body>
    <h1>Socis (<?= $total ?>)</h1>
    <form><input name="q" value="<?= e($busca) ?>" placeholder="Buscar"> <button>Buscar</button></form>
    <table border="1">
      <tr><th>Apellidos</th><th>Nombre</th><th>Categoría</th><th>Alta</th></tr>
      <?php foreach ($socis as $s): ?>
      <tr><td><?= e($s['cognoms']) ?></td><td><?= e($s['nom']) ?></td>
          <td><?= e($s['categoria']) ?></td><td><?= date('d/m/Y', strtotime($s['alta'])) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <?php if ($pagina > 1): ?><a href="?q=<?= urlencode($busca) ?>&p=<?= $pagina - 1 ?>">« Anterior</a><?php endif; ?>
    <?php if ($pagina * PER_PAGINA < $total): ?><a href="?q=<?= urlencode($busca) ?>&p=<?= $pagina + 1 ?>">Siguiente »</a><?php endif; ?>
    </body></html>
    ```

    Amb `ATTR_EMULATE_PREPARES` desactivat, cada marcador amb nom s'utilitza **una sola vegada**: per això hi ha `:q1` i `:q2` amb el mateix valor. Fixa't també que la part variable de la sentència (`$where`) l'escriu el programa, mai l'usuari; el que escriu l'usuari va sempre com a paràmetre.

{{% /steps %}}

#### Comprovació

- [ ] El llistat mostra els 5 socis de l'esquema i la cerca «Pastor» en torna dos.
- [ ] Buscar `%` o `'` no produïx errors.
- [ ] Amb MariaDB aturat (`sudo systemctl stop mariadb`) la pàgina mostra un error genèric i el detall va al registre del pool. Torna a arrancar-lo.

---

## Pràctica 3.2 · Un instal·lador en PHP

{{< practica num="3.2" tipo="Guiada" duracion="2 h" nivel="2" ra="RA6: c, d" entorno="iaw-lab · PHP 8.4 CLI · MariaDB" entrega="no" >}}

#### Objectiu

Escriure un script que **cree la base de dades i les taules** amb un usuari d'administració, per a poder reinstal·lar l'aplicació en una altra màquina amb una orde.

#### Desenvolupament

{{% steps %}}

1. **Usuari d'administració** de l'aplicació, només per a instal·lar:

    ```bash
    sudo mariadb -e "CREATE USER 'foguera_admin'@'localhost' IDENTIFIED BY 'OTRA_CLAVE_LARGA';
      GRANT ALL PRIVILEGES ON foguera_prova.* TO 'foguera_admin'@'localhost';"
    ```

    Treballarem sobre `foguera_prova` per a no espatlar la base de dades bona.

2. **Script** `/var/www/socis/bin/installa.php`, que s'executa des del terminal (no és en `public/`):

    ```php
    <?php
    declare(strict_types=1);
    if (PHP_SAPI !== 'cli') { exit("Solo desde la línea de órdenes\n"); }

    $bd = $argv[1] ?? 'foguera_prova';
    if (!preg_match('/^[a-z_]{1,32}$/', $bd)) { exit("Nombre de base de datos no válido\n"); }
    $clau = getenv('FOGUERA_ADMIN_PASS') ?: exit("Define FOGUERA_ADMIN_PASS\n");

    $pdo = new PDO('mysql:unix_socket=/run/mysqld/mysqld.sock;charset=utf8mb4', 'foguera_admin', $clau,
                   [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$bd` CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci");
    $pdo->exec("USE `$bd`");

    $sql = file_get_contents(__DIR__ . '/../sql/esquema.sql');
    // Quitamos la creación de la base de datos del esquema y ejecutamos el resto sentencia a sentencia
    $sql = preg_replace('/^(CREATE DATABASE|USE)\b.*?;\s*$/ims', '', $sql);
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $sentencia) {
        $pdo->exec($sentencia);
    }
    $n = $pdo->query('SELECT COUNT(*) FROM socis')->fetchColumn();
    echo "Base de datos $bd instalada con $n socis.\n";
    ```

3. **Executa** l'instal·lador (copia abans l'`esquema.sql` a `/var/www/socis/sql/`):

    ```bash
    read -s FOGUERA_ADMIN_PASS && export FOGUERA_ADMIN_PASS
    php /var/www/socis/bin/installa.php foguera_prova
    php /var/www/socis/bin/installa.php "prova; DROP DATABASE foguera"     # debe rechazarse
    ```

4. **Torna a executar-lo**: falla perquè les taules ja existixen. Modifica'l perquè, amb l'opció `--reinstalla`, esborre la base de dades abans de crear-la, **demanant confirmació** (`readline()`).

{{% /steps %}}

#### Comprovació

- [ ] `sudo mariadb foguera_prova -e 'SHOW TABLES'` mostra les quatre taules.
- [ ] El nom de base de dades amb `;` es rebutja abans d'arribar a MariaDB: els noms de bases i taules no es poden parametritzar, per això es validen amb una expressió regular.
- [ ] L'instal·lador no es pot executar des del navegador.

#### Neteja

```bash
sudo mariadb -e "DROP DATABASE foguera_prova;"
unset FOGUERA_ADMIN_PASS
```

---

## Pràctica 3.3 · Altes, baixes i modificacions

{{< practica num="3.3" tipo="Guiada" duracion="3 h" nivel="2" ra="RA6: e" entorno="iaw-lab · PHP 8.4 · PDO" entrega="no" >}}

#### Objectiu

Completar el manteniment de socis (CRUD): veure la fitxa, donar d'alta, modificar i donar de baixa, reutilitzant la validació del formulari de la UD02.

#### Desenvolupament

{{% steps %}}

1. **Una funció de validació** en `inc/socis.php`, que reba `$_POST` i torne `[$dades, $errors]` (adapta la de la pràctica 2.3).

2. **Fitxa i modificació** en `public/soci.php?id=N`:

    ```php
    <?php
    declare(strict_types=1);
    require __DIR__ . '/../inc/auth.php';
    require __DIR__ . '/../inc/bd.php';
    require __DIR__ . '/../inc/socis.php';
    exigeixRol('admin');

    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
    $st = bd()->prepare('SELECT * FROM socis WHERE id = ?');
    $st->execute([$id]);
    $soci = $st->fetch() ?: null;
    if ($id && !$soci) { http_response_code(404); exit('Socio no encontrado.'); }

    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        comprovaCsrf();
        [$dades, $errors] = validaSoci($_POST);
        if (!$errors) {
            try {
                if ($soci) {
                    $st = bd()->prepare('UPDATE socis SET nom=?, cognoms=?, email=?, telefon=?, data_naix=?, categoria=? WHERE id=?');
                    $st->execute([...array_values($dades), $id]);
                } else {
                    $st = bd()->prepare('INSERT INTO socis (nom, cognoms, email, telefon, data_naix, categoria) VALUES (?,?,?,?,?,?)');
                    $st->execute(array_values($dades));
                    $id = (int) bd()->lastInsertId();
                }
                header("Location: soci.php?id=$id&ok=1", true, 303);
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }
                $errors['email'] = 'Ya hay un socio con ese correo.';
            }
        }
        $soci = array_merge($soci ?? [], $dades);
    }
    // ... formulario con los valores de $soci y los $errors
    ```

    `validaSoci()` ha de tornar les claus **en el mateix ordre** que les columnes de la sentència. Escriu tu el formulari (pista: el de la pràctica 2.3).

3. **Baixa lògica**: en lloc d'esborrar, `UPDATE socis SET baixa = CURRENT_DATE WHERE id = ?`, des d'un formulari `POST` amb confirmació. Els socis de baixa ixen en gris en el llistat i un filtre permet amagar-los.

4. **Esborrament real** només per al rol `admin` i només si el soci **no té quotes pagades**. Què passa amb les seues quotes pendents? (Mira la clau forana en `esquema.sql`).

{{% /steps %}}

#### Comprovació

- [ ] Alta amb un correu repetit → missatge al costat del camp, sense pantalla d'error.
- [ ] Modificar i recarregar la pàgina no duplica canvis.
- [ ] `soci.php?id=9999` torna 404 i `soci.php?id=abc` no trenca res.
- [ ] L'esborrament elimina també les seues quotes pendents (`ON DELETE CASCADE`).

---

## Pràctica 3.4 · Injecció SQL: atac i defensa

{{< practica num="3.4" tipo="Guiada" duracion="2 h" nivel="2" ra="RA6: f" entorno="iaw-lab · PHP 8.4 · curl" entrega="no" >}}

#### Objectiu

Veure amb els teus ulls el que permet una injecció SQL en una pàgina mal escrita i comprovar que les consultes preparades i el mínim privilegi la neutralitzen.

> [!CAUTION]
> Esta pàgina és **vulnerable a propòsit**. Crea-la només en `iaw-lab`, limitada a la xarxa del laboratori, i **esborra-la en acabar**. Provar estes tècniques contra sistemes aliens és delicte.

#### Desenvolupament

{{% steps %}}

1. **Pàgina vulnerable** `public/p3_4/cerca-mal.php`:

    ```php
    <?php
    require __DIR__ . '/../../inc/bd.php';
    $q = $_GET['q'] ?? '';
    $sql = "SELECT nom, cognoms FROM socis WHERE cognoms = '$q'";
    echo "<pre>$sql</pre>";
    foreach (bd()->query($sql) as $f) {
        echo htmlspecialchars($f['nom'] . ' ' . $f['cognoms']), '<br>';
    }
    ```

2. **Ataca** (des del navegador o amb `curl -G --data-urlencode`):

    | Valor de `q` | Què aconseguix |
    |---|---|
    | `Pastor Ivorra` | Ús normal: un soci |
    | `' OR '1'='1` | Tots els socis |
    | `' UNION SELECT login, hash FROM usuaris -- ` | Els usuaris i els seus resums (si has fet la pràctica 3.6) |
    | `' UNION SELECT user, host FROM mysql.user -- ` | Falla: `foguera_app` no té permisos sobre `mysql` |
    | `'; DROP TABLE actes; -- ` | Falla: PDO no executa diverses sentències així i l'usuari no té `DROP` |

    ```bash
    curl -sk -G https://socis.foguera.test/p3_4/cerca-mal.php --data-urlencode "q=' OR '1'='1"
    ```

3. **Corregix-la** en `cerca-be.php` amb `prepare()` i `execute([$q])`, i repetix tots els atacs.

4. **Mira el registre** de consultes de MariaDB per a veure què li arriba al gestor en cada cas:

    ```bash
    sudo mariadb -e "SET GLOBAL general_log_file='/var/log/mysql/general.log'; SET GLOBAL general_log=ON;"
    sudo tail -f /var/log/mysql/general.log
    ```

    Amb la versió preparada veuràs `Prepare` i `Execute` per separat, i el valor tractat sempre com a text.

{{% /steps %}}

#### Comprovació

- [ ] Has reproduït els atacs de la taula i entens per què fallen els dos últims.
- [ ] Amb `cerca-be.php` cap atac no torna més que el soci el cognom del qual coincidisca literalment (cap).

#### Neteja

```bash
rm -r /var/www/socis/public/p3_4
sudo mariadb -e "SET GLOBAL general_log=OFF;"
```

---

## Pràctica 3.5 · Cobrament de quotes amb transaccions

{{< practica num="3.5" tipo="Guiada" duracion="2 h" nivel="2" ra="RA6: e, g" entorno="iaw-lab · PHP 8.4 · PDO" entrega="no" >}}

#### Objectiu

Una pantalla de tresoreria que mostra les quotes pendents d'un soci i permet cobrar-ne diverses alhora de manera **atòmica**, sense consultes repetides.

#### Desenvolupament

{{% steps %}}

1. **Resum de quotes** amb una sola consulta (sense N+1) en `public/quotes.php` (rols `admin` i `tresoreria`):

    ```sql
    SELECT s.id, s.cognoms, s.nom,
           COUNT(q.id)                                   AS terminis,
           SUM(q.pagada IS NULL)                         AS pendents,
           COALESCE(SUM(CASE WHEN q.pagada IS NULL THEN q.import END), 0) AS deute
    FROM socis s
    LEFT JOIN quotes q ON q.soci_id = s.id AND q.exercici = :exercici
    WHERE s.baixa IS NULL
    GROUP BY s.id, s.cognoms, s.nom
    ORDER BY deute DESC, s.cognoms;
    ```

2. **Pantalla de cobrament** `public/cobra.php?soci=N`: llista de quotes pendents amb una casella cadascuna (`name="quota[]"`). En enviar, aplica la **transacció** de la secció 6 de la teoria, comprovant que cada quota pertany a eixe soci.

3. **Prova l'error**: amb les ferramentes del navegador, canvia el valor d'una casella per l'`id` d'una quota d'**un altre** soci i envia. No s'ha de registrar **cap** pagament.

4. **Mesura** quantes consultes fa la pàgina de resum amb el `general_log` de la pràctica anterior. Escriu una versió amb N+1 (una consulta de socis i una altra de quotes per cada soci) i compara amb `ab -n 200 -c 10`.

{{% /steps %}}

#### Comprovació

- [ ] El deute total coincidix amb `SELECT SUM(import) FROM quotes WHERE pagada IS NULL`.
- [ ] Un formulari manipulat no canvia res (tot o res).
- [ ] Anotes els *requests per second* de les dues versions del resum.

---

## Pràctica 3.6 · Usuaris de l'aplicació en la base de dades

{{< practica num="3.6" tipo="Autónoma" duracion="2 h" nivel="2" ra="RA6: e, f" entorno="iaw-lab · PHP 8.4 · PDO" entrega="ud03/p3_6.md + codi" >}}

#### Encàrrec

Passa els usuaris d'`inc/usuaris.php` (pràctica 2.5) a la taula `usuaris` de l'esquema:

1. Script de terminal `bin/nou-usuari.php` que demane login, rol i contrasenya (sense eco) i inserisca l'usuari amb `password_hash`.
2. `login()` consulta la taula amb una consulta preparada, comprova `actiu` i, si `password_needs_rehash()` ho indica, actualitza el resum.
3. Pàgina `usuaris.php` (només `admin`) per a activar i desactivar usuaris i canviar-ne el rol. Un administrador no es pot desactivar a si mateix.
4. Registra en una taula `accessos` (crea-la amb l'usuari d'administració) cada inici de sessió correcte o fallit amb data, login i IP, i mostra els últims 50 a `admin`.

En l'informe, explica quins privilegis necessita `foguera_app` sobre la nova taula i concedix-los-hi.

---

## Pràctica 3.7 · Cent mil socis

{{< practica num="3.7" tipo="Reto" duracion="1 h" nivel="3" ra="RA6: g" entorno="iaw-lab · MariaDB · ab" entrega="ud03/p3_7.md" >}}

#### Encàrrec

1. Genera **100 000 socis** ficticis en una còpia de la base de dades (pista: un script PHP amb una sentència preparada i una transacció cada 1000 insercions; mesura quant tarda amb transacció i sense).
2. Mesura amb `ab -n 500 -c 20` la cerca per cognoms **sense** l'índex `idx_cognoms` i **amb** ell. Utilitza `EXPLAIN` en els dos casos.
3. Comprova que `LIKE '%Pastor%'` no aprofita l'índex i `LIKE 'Pastor%'` sí. Proposa com buscar per qualsevol part del cognom (pista: índex `FULLTEXT`).
4. Activa el *slow query log* amb `long_query_time = 0.2` i localitza la consulta més lenta de la teua aplicació.

Lliura una taula amb les mesures i les teues conclusions.

---

## Pràctica 3.8 · L'aplicació socis

{{< practica num="3.8" tipo="Proyecto" duracion="2 h" nivel="3" ra="RA6: a, b, c, d, e, f, g" entorno="iaw-lab · PHP 8.4 · MariaDB · Git" entrega="ud03/app-socis/ + README.md" >}}

#### Objectiu

Lliurar l'aplicació de socis completa i preparada per a instal·lar-la en un altre servidor.

#### Requisits

| Part | Què ha de fer |
|---|---|
| Instal·lació | `bin/installa.php` crea la base de dades i les taules; `config.ejemplo.php` en Git, `config.php` no |
| Socis | Llistat amb cerca i paginació, fitxa, alta, modificació, baixa lògica |
| Quotes | Resum de deute per soci i cobrament de diverses quotes en una transacció |
| Usuaris | En la taula `usuaris`, amb rols i registre d'accessos |
| Actes | Llistat i alta d'actes del calendari (la taula `actes` s'utilitzarà en la UD06) |
| Seguretat | Totes les consultes amb paràmetres, mínim privilegi, CSRF, escapament d'eixides, errors només al registre |
| Rendiment | Índexs justificats; cap pàgina amb N+1 |

#### Lliurament

Codi en `ud03/app-socis/` i `README.md` amb: requisits (versions de PHP i extensions, MariaDB), instal·lació pas a pas, usuaris de MariaDB i els seus privilegis, taula de proves funcionals i de seguretat (inclosa la injecció SQL) i les mesures de rendiment.
