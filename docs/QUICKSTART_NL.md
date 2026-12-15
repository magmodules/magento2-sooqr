# Aan de Slag

Dit is de snelstartgids voor [Spotler Activate Search](https://www.magmodules.nl/magento2-spotler-activate-search.html). We krijgen uw zoekfeed gegenereerd en de frontend zoekfunctie werkend in ongeveer 10 minuten. Dit behandelt de essentiële zaken - uw account verbinden, uw eerste feed genereren en de zoek-overlay inschakelen.

## Vereisten

- Module geïnstalleerd en cache geleegd
- Een Spotler Activate Search account
- Uw Sooqr Account ID (formaat: SQ-123456-1)

## Stap 1: Module Inschakelen

Navigeer naar: **Winkels > Configuratie > Spotler > General**

Zet **Enable** op **Yes** en sla op.

## Stap 2: Account ID Invoeren

Nog steeds in **General > Credentials**:

1. Schakel naar de store view scope (linksboven dropdown)
2. Voer uw **Sooqr Account ID** in (bijv. SQ-123456-1)
3. Sla configuratie op

**Tip:** Vind uw Account ID in uw Spotler dashboard onder account instellingen.

## Stap 3: Feed Generatie Inschakelen

Navigeer naar: **Winkels > Configuratie > Spotler > Data**

In de **General** sectie:
- Zet **Enable** op **Yes**
- **Filename** kan standaard blijven of aanpassen
- Stel **Cron Frequency** in voor automatische updates

Sla configuratie op.

## Stap 4: Uw Eerste Feed Genereren

Voer het CLI commando uit:

```bash
bin/magento sooqr:feed:create
```

Of genereer vanuit admin:
- Ga naar **Marketing > Spotler > Data Feeds** (menu)
- Klik op **Generate Feeds** knop

Of klik op **Generate** naast een store view in de feeds tabel onder **Data > General**. De rij toont hoeveel producten zijn geschreven terwijl de feed op de achtergrond wordt gegenereerd.

De feed URL verschijnt in de configuratie onder **Data > General** - kopieer deze voor Spotler.

## Stap 5: Frontend Zoeken Inschakelen

Navigeer naar: **Winkels > Configuratie > Spotler > Search**

In **Frontend Implementation**:
- Zet **Enable Search** op **Yes**
- Kies uw **Sooqr Loader** voorkeur

Sla op en leeg de cache.

## Verifieer Dat Het Werkt

1. **Feed:** Controleer de feed log grid bij **Marketing > Spotler > Data Feeds** - zou succesvolle generatie moeten tonen
2. **Zoeken:** Bezoek uw frontend en gebruik het zoekvak - Spotler overlay zou moeten verschijnen
3. **Zelftest:** Klik op **Run Self-test** bovenaan een Spotler configuratie-sectie - controleert de PHP versie, de Magento versie, of de module is ingeschakeld en of cron draait

## Wat Nu

De basisopstelling is klaar. Voor optimale resultaten:

- Configureer attribuut mapping in **Data > Product Data**
- Stel producttype afhandeling in (configureerbaar, bundel, gegroepeerd)
- Voeg filters toe om niet-op-voorraad of verborgen producten uit te sluiten
- Schakel CMS pagina's export in als u wilt dat deze doorzoekbaar zijn

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-spotler-activate-search.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
