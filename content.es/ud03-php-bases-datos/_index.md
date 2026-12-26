---
title: "UD03. PHP y bases de datos"
weight: 30
---

# UD03 · PHP y bases de datos

Las inscripciones en un fichero JSON valen para empezar, pero la secretaría de FogueraAlacant necesita buscar socios, apuntar pagos y sacar listados sin que dos personas se pisen. En esta unidad conectas PHP con **MariaDB** mediante **PDO**: crear las tablas desde la aplicación, consultar y modificar datos con **consultas preparadas**, usar transacciones, protegerte de la **inyección SQL** y medir el **rendimiento**. El resultado es la aplicación `socis`.

{{< ra "RA6:a,b,c,d,e,f,g" >}}

| Página | Contenido |
|---|---|
| [Teoría](/ud03-php-bases-datos/ud03-teoria/) | SGBD en la web, extensiones de PHP, PDO y conexión, DDL desde PHP, consultas y modificaciones, transacciones, verificación, errores, seguridad y rendimiento (8 h) |
| [Ejemplos](/ud03-php-bases-datos/ud03-ejemplos/) | Catorce casos con PDO: modos de lectura, JOIN y agregados, paginación, ordenación segura, transacciones, IN, LIKE, CSV, EXPLAIN y N+1 |
| [Prácticas](/ud03-php-bases-datos/ud03-practicas/) | Listado de socios, instalador, CRUD, inyección SQL, pagos con transacciones, usuarios en la base de datos, pruebas de carga y la tarea del proyecto (16 h) |
| [Juego](/ud03-php-bases-datos/ud03-juego/) | Quiz, parejas y caza de errores para ganar la medalla |

**Duración:** 24 horas (8 h de teoría y 16 h de prácticas).

> [!NOTE]
> Esta unidad da por sabido el SQL de primero (`SELECT`, `JOIN`, `INSERT`, `UPDATE`, `DELETE`, claves). Si lo necesitas, repasa los [apuntes de Gestión de bases de datos](https://lorenalresusta.github.io/GBD/).
