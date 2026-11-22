---
title: "Pràctiques i avaluació"
weight: 50
bookToc: true
---

# Com són les pràctiques i l'avaluació

## Tipus de pràctica

| Tipus | Què és | Es lliura? |
|---|---|---|
| **Guiada** | Procediment pas a pas per a aprendre una ferramenta | No: es revisa a classe amb la llista de comprovació |
| **Autònoma** | Un encàrrec sense passos; has de decidir com fer-lo | Sí |
| **Repte** | Un problema obert o més avançat | Opcional, puja nota |
| **Projecte** | La tasca de FogueraAlacant de cada unitat | Sí, sempre |

Totes les pràctiques tenen la mateixa estructura: **fitxa** (durada, dificultat, RA/CA, programari i lliurament) → **objectiu** → **desenvolupament** → **comprovació** → **neteja** (si cal) → problemes habituals → ampliació.

## Què es lliura

En el teu repositori `iaw-<alumne>`, carpeta de la unitat:

- `README.md` amb l'**informe**: què has fet i per què, ordres executades, fitxers de configuració modificats (només les línies que canvien) i **com es comprova** que funciona.
- El codi: `*.php`, `*.sql`, `compose.yaml`, scripts `*.sh`, fitxers `.conf`.
- Captures en `img/`, amb la barra d'adreces visible (que es veja el domini i el cadenat).
- Mai: `.env`, contrasenyes, claus privades ni bolcats amb dades personals.

## Rúbrica comuna de les pràctiques lliurables

| Criteri | 0 – 4 | 5 – 6 | 7 – 8 | 9 – 10 |
|---|---|---|---|---|
| **Funciona** (40 %) | No funciona o no es pot comprovar | Funciona amb ajuda o parcialment | Funciona i es comprova | Funciona, es comprova i s'han provat casos d'error |
| **Seguretat** (25 %) | Contrasenyes en clar, entrades sense validar o serveis exposats | Mesures bàsiques (HTTPS, permisos) | Validació d'entrades, mínim privilegi, consultes preparades | A més, revisat amb ferramentes (capçaleres, escàner, registres) |
| **Qualitat del codi i la configuració** (15 %) | Desordenat, copiat sense entendre'l | Funciona però és difícil de mantindre | Ordenat, amb noms clars | Reutilitzable, comentat on cal, en Git amb commits amb sentit |
| **Informe** (20 %) | Incomplet | Descriu el que s'ha fet | Justifica les decisions | Clar, concís, amb comprovacions i conclusions útils |

## Avaluació

- Cada **RA** es qualifica amb les pràctiques lliurables, la tasca del projecte i una **prova pràctica** individual que reproduïx, en temps limitat, una part del que s'ha treballat.
- Pes orientatiu dins de cada RA: **pràctiques i projecte 60 %**, **prova pràctica 40 %**.
- La nota del mòdul és la mitjana ponderada dels RA (vegeu [RA i criteris](/guia/ra-ce/)), sempre que tots estiguen superats.
- En la **defensa oral** dels lliuraments has de poder explicar qualsevol línia de codi o de configuració que hages lliurat.

> [!WARNING]
> Les pràctiques són individuals. Pots consultar documentació, fòrums i assistents d'IA, però has de poder **explicar i repetir** tot el que lliures. Un codi que funciona i que no saps explicar compta com a no lliurat.
