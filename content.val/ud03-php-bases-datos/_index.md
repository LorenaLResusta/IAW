---
title: "UD03. PHP i bases de dades"
weight: 30
---

# UD03 · PHP i bases de dades

Les inscripcions en un fitxer JSON servixen per a començar, però la secretaria de FogueraAlacant necessita buscar socis, anotar pagaments i traure llistats sense que dues persones es trepitgen. En esta unitat connectes PHP amb **MariaDB** mitjançant **PDO**: crear les taules des de l'aplicació, consultar i modificar dades amb **consultes preparades**, utilitzar transaccions, protegir-te de la **injecció SQL** i mesurar el **rendiment**. El resultat és l'aplicació `socis`.

{{< ra "RA6:a,b,c,d,e,f,g" >}}

| Pàgina | Contingut |
|---|---|
| [Teoria](/ud03-php-bases-datos/ud03-teoria/) | SGBD en la web, extensions de PHP, PDO i connexió, DDL des de PHP, consultes i modificacions, transaccions, verificació, errors, seguretat i rendiment (8 h) |
| [Exemples](/ud03-php-bases-datos/ud03-ejemplos/) | Catorze casos amb PDO: modes de lectura, JOIN i agregats, paginació, ordenació segura, transaccions, IN, LIKE, CSV, EXPLAIN i N+1 |
| [Pràctiques](/ud03-php-bases-datos/ud03-practicas/) | Llistat de socis, instal·lador, CRUD, injecció SQL, pagaments amb transaccions, usuaris en la base de dades, proves de càrrega i la tasca del projecte (16 h) |

**Durada:** 24 hores (8 h de teoria i 16 h de pràctiques).

> [!NOTE]
> Esta unitat dona per sabut l'SQL de primer (`SELECT`, `JOIN`, `INSERT`, `UPDATE`, `DELETE`, claus). Si ho necessites, repassa els [apunts de Gestió de bases de dades](https://lorenalresusta.github.io/GBD/).
