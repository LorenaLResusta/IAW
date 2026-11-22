---
title: "Prácticas y evaluación"
weight: 50
bookToc: true
---

# Cómo son las prácticas y la evaluación

## Tipos de práctica

| Tipo | Qué es | ¿Se entrega? |
|---|---|---|
| **Guiada** | Procedimiento paso a paso para aprender una herramienta | No: se revisa en clase con la lista de comprobación |
| **Autónoma** | Un encargo sin pasos; tienes que decidir cómo hacerlo | Sí |
| **Reto** | Un problema abierto o más avanzado | Opcional, sube nota |
| **Proyecto** | La tarea de FogueraAlacant de cada unidad | Sí, siempre |

Todas las prácticas tienen la misma estructura: **ficha** (duración, dificultad, RA/CE, software y entrega) → **objetivo** → **desarrollo** → **comprobación** → **limpieza** (si procede) → problemas habituales → ampliación.

## Qué se entrega

En tu repositorio `iaw-<alumno>`, carpeta de la unidad:

- `README.md` con el **informe**: qué has hecho y por qué, órdenes ejecutadas, ficheros de configuración modificados (solo las líneas que cambian) y **cómo se comprueba** que funciona.
- El código: `*.php`, `*.sql`, `compose.yaml`, scripts `*.sh`, ficheros `.conf`.
- Capturas en `img/`, con la barra de direcciones visible (que se vea el dominio y el candado).
- Nunca: `.env`, contraseñas, claves privadas ni volcados con datos personales.

## Rúbrica común de las prácticas entregables

| Criterio | 0 – 4 | 5 – 6 | 7 – 8 | 9 – 10 |
|---|---|---|---|---|
| **Funciona** (40 %) | No funciona o no se puede comprobar | Funciona con ayuda o parcialmente | Funciona y se comprueba | Funciona, se comprueba y se han probado casos de error |
| **Seguridad** (25 %) | Contraseñas en claro, entradas sin validar o servicios expuestos | Medidas básicas (HTTPS, permisos) | Validación de entradas, mínimo privilegio, consultas preparadas | Además, revisado con herramientas (cabeceras, escáner, registros) |
| **Calidad del código y la configuración** (15 %) | Desordenado, copiado sin entender | Funciona pero difícil de mantener | Ordenado, con nombres claros | Reutilizable, comentado donde hace falta, en Git con commits con sentido |
| **Informe** (20 %) | Incompleto | Describe lo hecho | Justifica las decisiones | Claro, conciso, con comprobaciones y conclusiones útiles |

## Evaluación

- Cada **RA** se califica con las prácticas entregables, la tarea del proyecto y una **prueba práctica** individual que reproduce, en tiempo limitado, una parte de lo trabajado.
- Peso orientativo dentro de cada RA: **prácticas y proyecto 60 %**, **prueba práctica 40 %**.
- La nota del módulo es la media ponderada de los RA (ver [RA y criterios](/guia/ra-ce/)), siempre que todos estén superados.
- En la **defensa oral** de las entregas tienes que poder explicar cualquier línea de código o de configuración que hayas entregado.

> [!WARNING]
> Las prácticas son individuales. Puedes consultar documentación, foros y asistentes de IA, pero tienes que poder **explicar y repetir** todo lo que entregas. Un código que funciona y que no sabes explicar cuenta como no entregado.
