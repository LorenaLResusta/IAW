---
title: "Projecte: FogueraAlacant"
weight: 40
bookToc: true
---

# Projecte transversal: FogueraAlacant

**FogueraAlacant** és la comissió fictícia d'una foguera d'un barri d'Alacant. Té uns 250 socis i sòcies, un casal, una junta directiva que canvia cada pocs anys i, fins ara, tot en paper, fulls de càlcul solts i un grup de missatgeria. La nova junta t'ha encarregat muntar la seua infraestructura web. Tu eres la persona que l'administra.

## El que necessita la comissió

| Necessitat | Qui la utilitza | Solució | Unitat |
|---|---|---|---|
| Un servidor propi, segur i amb HTTPS | Totes les aplicacions | Apache + PHP-FPM + MariaDB en `iaw-lab` | UD01 |
| Un formulari d'inscripció i una àrea privada senzilla | Socis i secretaria | Pàgines PHP amb formularis i sessions | UD02 |
| Gestionar socis, quotes i pagaments | Secretaria i tresoreria | Aplicació `socis` en PHP + MariaDB | UD03 |
| Una web pública amb notícies, calendari i galeria | Públic i premsa | WordPress en `foguera.test` | UD04 |
| Que la junta publique sense trencar res i que hi haja còpies | Junta directiva | Rols, plugins, còpies i actualitzacions | UD05 |
| Que la web tinga la imatge de la foguera i una agenda d'actes | Públic | Tema fill i plugin `foguera-actes` | UD06 |
| Compartir actes, pressupostos i fotos, i editar documents alhora | Junta i comissions | Nextcloud + Collabora en `nuvol.foguera.test` | UD07 |

## El que fas en cada unitat

```mermaid
flowchart TB
    U1["UD01 · Servidor iaw-lab amb hosts virtuals,<br/>PHP-FPM, MariaDB i HTTPS"] --> U2["UD02 · Formulari d'inscripció<br/>i àrea privada amb sessions"]
    U2 --> U3["UD03 · Aplicació socis:<br/>socis, quotes i pagaments"]
    U1 --> U4["UD04 · WordPress publicat<br/>en https://foguera.test"]
    U4 --> U5["UD05 · Rols de la junta, plugins,<br/>còpies automàtiques i RSS"]
    U5 --> U6["UD06 · Tema fill foguera-child<br/>i plugin foguera-actes"]
    U3 --> U6
    U1 --> U7["UD07 · Intranet Nextcloud amb Collabora<br/>i pràctica final"]
```

## Recursos del projecte

L'esquema de la base de dades de l'aplicació de socis, amb dades d'exemple:

{{< descarga "recursos/foguera/esquema.sql" >}}

Els fitxers de Docker Compose de la web i de la intranet, i el model de fitxer `.env`:

{{< descarga "recursos/foguera/compose-wordpress.yaml" >}}

{{< descarga "recursos/foguera/compose-nextcloud.yaml" >}}

{{< descarga "recursos/foguera/env.ejemplo" "bash" >}}

> [!IMPORTANT]
> Les dades de socis són **dades personals** (nom, telèfon, data de naixement, també de menors). Encara que siguen fictícies, tracta-les com si foren reals: res de dades en el repositori, contrasenyes fortes, HTTPS sempre i accés només per a qui el necessita. És el que exigix el RGPD i el que s'avalua en els criteris de seguretat.
