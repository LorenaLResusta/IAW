---
title: "Lenguajes de partida"
weight: 5
bookToc: true
---

# Lenguajes de partida: HTML, programación y SQL

En **Implantación de aplicaciones web** vas a leer y escribir código **PHP**, y a veces HTML, SQL, JavaScript y JSON. Si vienes de 1.º de ASIR, es probable que no hayas programado nunca en un lenguaje de servidor: no pasa nada. Esta página reúne lo mínimo para empezar la UD02 sin perderte. Lo que ya sabes (**Bash**, **SQL** de *Gestión de bases de datos* y **marcas** de *Lenguajes de marcas*) te sirve de puente.

> [!TIP]
> Para probar los ejemplos de PHP no hace falta montar un servidor: con PHP instalado, `php prueba.php` ejecuta el fichero en la terminal.

## 1. Programar es dar órdenes con cuatro piezas

Todos los lenguajes se construyen con las mismas piezas. Ya las has usado en Bash; solo cambia la escritura.

| Pieza | Bash | PHP |
|---|---|---|
| **Variable** (una caja con nombre) | `nombre="Ana"` | `$nombre = "Ana";` |
| **Condición** | `if [ "$edad" -ge 18 ]; then … fi` | `if ($edad >= 18) { … }` |
| **Bucle** | `for f in *.txt; do … done` | `foreach ($lista as $f) { … }` |
| **Función** | `saluda() { echo "Hola $1"; }` | `function saluda($n) { return "Hola $n"; }` |

```php
<?php
$socios = ["Ana", "Luis", "Marta"];     // un array: una lista de valores
foreach ($socios as $s) {
    echo "Hola, $s\n";                  // echo escribe en la salida
}
```

Dos diferencias que despistan al principio: en PHP **toda variable empieza por `$`** y **toda sentencia termina en `;`**.

**Comprueba:** ¿qué escribe el programa anterior? ¿Cuántas veces se repite el bucle?

## 2. HTML en cinco minutos

HTML describe el **contenido** de una página con etiquetas que se abren y se cierran. El navegador lo dibuja; PHP lo **genera** en el servidor.

```html
<!DOCTYPE html>
<html lang="es">
  <head><meta charset="utf-8"><title>Inscripción</title></head>
  <body>
    <h1>Inscripción a la foguera</h1>
    <form method="post" action="inscribir.php">
      <label>Nombre <input type="text" name="nombre" required></label>
      <button type="submit">Enviar</button>
    </form>
  </body>
</html>
```

Lo importante para este módulo es el **formulario**: cada `name` de un campo es la clave con la que PHP recibirá el dato (`$_POST['nombre']`). Dar estilo (CSS) o comportamiento en el navegador (JavaScript) es cosa del cliente; nosotros nos ocupamos del servidor.

**Comprueba:** ¿con qué nombre recibirá PHP lo que escriba el usuario en el campo anterior?

## 3. SQL que necesitas

Del módulo de *Gestión de bases de datos* te hacen falta solo cuatro sentencias:

```sql
SELECT nombre, cuota FROM socio WHERE cuota > 20 ORDER BY nombre;
INSERT INTO socio (nombre, cuota) VALUES ('Ana', 25);
UPDATE socio SET cuota = 30 WHERE nombre = 'Ana';
DELETE FROM socio WHERE nombre = 'Ana';
```

Si te cuesta, repasa los apuntes de [Gestión de bases de datos](https://lorenalresusta.github.io/GBD/) (están en la misma red). En la UD03 verás cómo PHP envía estas sentencias a MariaDB, y por qué **nunca** se pega un dato del usuario dentro del texto SQL.

## 4. JSON y JavaScript: solo lo justo

**JSON** es texto con una forma fija que entienden todos los lenguajes. Lo usan las APIs y muchos ficheros de configuración (como `composer.json`):

```json
{ "nombre": "Ana", "socio": true, "cuotas": [25, 25, 30] }
```

**JavaScript** se ejecuta en el *navegador* del usuario (no en tu servidor): sirve para validar un formulario o actualizar parte de la página sin recargarla. Como el usuario puede desactivarlo o saltárselo, **no sustituye** a las comprobaciones del servidor.

## 5. Cómo se juntan: qué ocurre al pedir una página

1. El navegador envía una petición (con los datos del formulario).
2. Apache entrega el fichero `.php` al intérprete **PHP-FPM**.
3. PHP ejecuta el código, consulta MariaDB si hace falta y **escribe HTML**.
4. El navegador recibe solo HTML: el código PHP nunca sale del servidor.

> [!IMPORTANT]
> Si abres en el navegador un `.php` como si fuera un fichero local verás el código o una página en blanco: **siempre se accede a través del servidor** (`http://localhost/…`).

## ¿Qué te falta?

- **Variables, bucles y funciones**: practica con los ejemplos del apartado 1 y sigue con la UD02, apartados 3 a 5.
- **HTML y formularios**: [UD01](/ud01-servidores-web/ud01-teoria/) y UD02, apartado 7.
- **SQL**: el apartado 3 y la [UD03](/ud03-php-bases-datos/ud03-teoria/).
