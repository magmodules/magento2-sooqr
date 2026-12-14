# Feed Log Grid

De Feed Log grid in [Spotler Activate Search](https://www.magmodules.nl/magento2-spotler-activate-search.html) toont de geschiedenis van alle feed generaties. Gebruik het om feed gezondheid te monitoren, feeds te downloaden en problemen op te lossen.

**Locatie:** Marketing > Spotler > Data Feeds (in admin menu)

## Grid Overzicht

De grid toont één rij per feed generatie poging.

### Kolommen

| Kolom | Beschrijving |
|-------|--------------|
| ID | Unieke generatie ID |
| Store View | Voor welke store view de feed was gegenereerd |
| Result | Succesmelding of foutomschrijving |
| Products | Of producten waren opgenomen (Yes/No) |
| CMS Pages | Of CMS pagina's waren opgenomen (Yes/No) |
| Categories | Of categorieën waren opgenomen (Yes/No) |
| Execution Time | Hoe lang de generatie duurde, in seconden |
| Type | Feed type (Full, of Preview bij een voorbeeldrun) |
| Executed By | Hoe de generatie was getriggerd (Manual, Command Line, Cron) |
| Started At | Wanneer generatie begon |
| Finished At | Wanneer generatie was voltooid |

### Filteren

Gebruik de filters bovenaan elke kolom om resultaten te beperken:
- **Store View** - Filter op specifieke store
- **Executed By** - Filter op trigger bron (Manual, Command Line, Cron)
- **Date Range** - Filter op generatiedatum

## Acties

### Generate Feeds Knop

Klik **Generate Feeds** bovenaan de grid om handmatig een nieuwe feed generatie te triggeren voor alle ingeschakelde store views.

De store views worden na elkaar op de achtergrond verwerkt. De grid toont bij welke store view hij is en hoeveel producten van die run zijn geschreven. Wanneer alles klaar is, herlaadt de grid met één resultaatmelding per store view.

### Rij Acties

Elke rij heeft een **Actions** dropdown met **Download**, waarmee u het XML feed bestand van die run downloadt. Deze actie is zichtbaar zolang het bestand bestaat; oude bestanden worden automatisch opgeruimd. Rijen verwijdert u met de massa actie hieronder.

### Massa Acties

Selecteer meerdere rijen met checkboxen, gebruik dan **Actions** dropdown:

| Actie | Beschrijving |
|-------|--------------|
| Delete Feeds | Verwijder geselecteerde log entries en hun feed bestanden |

Alleen de geselecteerde rijen worden verwijderd, ook wanneer u "Select All" gebruikt en rijen uitsluit of een filter actief hebt.

## Hoe Items in de Grid Komen

Feed entries worden aangemaakt wanneer:

1. **Cron draait** - Automatische geplande generatie (gebaseerd op Cron Frequency instelling)
2. **CLI commando** - Uitvoeren van `bin/magento sooqr:feed:create`
3. **Admin generatie** - Klikken op "Generate Feeds" knop in de grid, of op **Generate** in de feeds tabel onder Data > General

Elke geslaagde generatie maakt een nieuwe entry. Een generatie die faalt maakt geen entry: de fout staat in de admin melding of de uitvoer van het commando, en in de error log (**Debug** > **Error Log**).

## Resultaten Interpreteren

### Succesvolle Generatie

```
Result: Feed generated in 12 second(s) on 2026-11-20 10:15:42 (full)
Products: Yes
CMS Pages: Yes (indien ingeschakeld)
Categories: Yes (indien ingeschakeld)
```

### Gefaalde Generatie

Een gefaalde generatie verschijnt niet in de grid. Kijk in de error log (**Debug** > **Error Log**) of in de uitvoer van het commando. Veelvoorkomende foutmeldingen:
- Memory exhausted - Verlaag batch size
- Database connection error - Controleer database status
- Permission denied - Controleer bestandspermissies op media folder

## De Feed Log Gebruiken

### Dagelijkse Gezondheidscheck

1. Filter op de datum van vandaag
2. Verifieer dat cron feeds succesvol heeft gegenereerd
3. Controleer of de uitvoertijd in lijn ligt met eerdere runs

### Na Configuratiewijzigingen

1. Genereer handmatig feed
2. Controleer Result kolom voor succes
3. Download en inspecteer feed indien nodig

### Troubleshooting Ontbrekende Producten

1. Vind de laatste succesvolle generatie
2. Download de feed
3. Zoek naar ontbrekende product SKU in de XML
4. Indien ontbrekend, controleer productfilters en zichtbaarheid

## Feed Bestandslocatie

Gegenereerde feeds worden opgeslagen op:
```
pub/media/sooqr/[bestandsnaam].xml
```

De bestandsnaam is configureerbaar in Data > General > Filename.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-spotler-activate-search.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
