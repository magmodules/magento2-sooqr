# Probleemoplossing

Problemen met [Spotler Activate Search](https://www.magmodules.nl/magento2-spotler-activate-search.html)? Deze pagina behandelt de meest voorkomende problemen en hoe ze op te lossen. Begin met de snelle diagnostiek om te bepalen of het een feed probleem of frontend probleem is.

## Snelle Diagnostiek

Voer deze controles eerst uit:

1. **Module ingeschakeld?**
   Check: Winkels > Configuratie > Spotler > General > Enable = Yes

2. **Feed generatie ingeschakeld?**
   Check: Spotler > Data > General > Enable = Yes

3. **Account ID geconfigureerd?**
   Check: Spotler > General > Credentials > Sooqr Account ID (per store view)

4. **Feed succesvol gegenereerd?**
   Check: Marketing > Spotler > Data Feeds - zoek naar recente succesvolle generatie

5. **Zoeken ingeschakeld op frontend?**
   Check: Spotler > Search > Frontend Implementation > Enable Search = Yes

6. **Zelftest geslaagd?**
   Klik op **Run Self-test** bovenaan een Spotler configuratie-sectie - controleert de PHP versie, de Magento versie, of de module is ingeschakeld en of cron draait

7. **Caches legen:**
   ```bash
   bin/magento cache:flush
   ```

---

## Feed Problemen

### Probleem: Feed generatie faalt

**Symptomen:**
- Foutmelding in de admin, of fouten in de error log
- CLI commando geeft error terug
- Leeg of incompleet feed bestand

**Oplossing:**
1. Schakel debug mode in: Spotler > General > Debug > Debug Mode = Yes
2. Voer feed generatie uit: `bin/magento sooqr:feed:create`
3. Controleer logs: klik op **Debug Log** en **Error Log** in Spotler > General > Debug (laatste 100 regels), of op de server:
   ```bash
   tail -200 var/log/sooqr-debug.log
   tail -200 var/log/sooqr-error.log
   ```

Fouten worden altijd naar de error log geschreven, ook met Debug Mode uit. Het CLI commando eindigt met een exit code anders dan 0 wanneer een feed niet kon worden gegenereerd.

**Veelvoorkomende oorzaken:**
- Geheugenlimiet overschreden (verlaag batch size)
- Database timeout (controleer langzame queries)
- Ongeldige productdata (specifiek product veroorzaakt error)

**Preventie:**
Voer feed generatie uit tijdens daluren voor grote catalogi.

---

### Probleem: Producten ontbreken in feed

**Symptomen:**
- Minder producten in Spotler dan verwacht
- Specifieke producten verschijnen niet in zoekresultaten

**Oplossing:**
1. Controleer product zichtbaarheid: Moet "Catalog", "Search", of "Catalog, Search" zijn
2. Controleer product status: Moet Enabled zijn
3. Controleer voorraadstatus: Als "Exclude Out of Stock" is ingeschakeld
4. Controleer categorie filters: Product moet in geïncludeerde categorieën zijn

**Voor configureerbare producten:**
- Simple producten moeten ook aan filtercriteria voldoen
- Controleer of "Only Linked Simple Products" is geselecteerd
- Met "No" of "Only Linked Simple Products" wordt de configureerbare parent zelf uit de feed gelaten - dit is verwacht gedrag

**Debug specifiek product:**
Schakel debug mode in en controleer logs (**Debug Log** knop) voor waarom product werd overgeslagen.

---

### Probleem: Feed URL werkt niet

**Symptomen:**
- 404 bij toegang tot feed URL
- Spotler kan feed niet ophalen

**Oplossing:**
1. Verifieer dat feed was gegenereerd: Controleer de Data Feeds grid
2. Controleer of bestandsnaam in configuratie overeenkomt
3. Verifieer dat webserver XML bestanden kan serveren vanuit `pub/media/sooqr/`
4. Controleer bestandspermissies op gegenereerde feed

**Test lokaal:**
```bash
curl -I https://uwwinkel.com/media/sooqr/feed.xml
```

---

### Probleem: Verkeerde product URLs in feed

**Symptomen:**
- Producten linken naar verkeerde pagina
- Simple producten linken niet naar parent

**Oplossing:**
Controleer Product Types configuratie:
- **Use Parent URL for Simples** zou "Yes" of "Yes, with Auto-Link" moeten zijn
- Verifieer dat URL rewrites zijn ingeschakeld in Magento

**Let op:** Met **Add Store Code to Urls** ingeschakeld bevatten productlinks de store code. Een variant die niet zelfstandig zichtbaar is en geen eigen pagina heeft, linkt naar de pagina van zijn parent.

---

### Probleem: Afbeeldingen ontbreken in feed

**Symptomen:**
- Producten tonen zonder afbeeldingen in Spotler
- Placeholder afbeeldingen verschijnen

**Oplossing:**
1. Controleer Image Source instelling in Product Data
2. Verifieer dat producten afbeeldingen toegewezen hebben
3. Voor simples: Controleer "Use Parent Image for Simples" instelling
4. Zorg dat image cache is gegenereerd: `bin/magento catalog:images:resize`

---

## Frontend/Zoek Problemen

### Probleem: Zoek overlay verschijnt niet

**Symptomen:**
- Typen in zoekvak toont native Magento resultaten
- Geen Spotler overlay

**Oplossing:**
1. Verifieer Enable Search = Yes
2. Controleer of Account ID is geconfigureerd voor de store view
3. Leeg full page cache
4. Controleer browser console op JavaScript errors

**Controleer script laden:**
Bekijk paginabron, zoek naar "sooqr" - het loader script zou aanwezig moeten zijn.

**Veelvoorkomende oorzaken:**
- Account ID ontbreekt of verkeerd formaat
- JavaScript conflict met andere extensies
- CSP blokkeert het Spotler script

---

### Probleem: Zoeken toont geen resultaten

**Symptomen:**
- Spotler overlay verschijnt maar is leeg
- "Geen resultaten gevonden" voor alles

**Oplossing:**
1. Verifieer dat feed succesvol was opgehaald door Spotler
2. Controleer Spotler dashboard - is de index gebouwd?
3. Regenereer feed en wacht tot Spotler opnieuw indexeert

**Let op:** Na eerste feed generatie heeft Spotler tijd nodig om te indexeren. Kan tot een uur duren.

---

### Probleem: Toevoegen aan winkelwagen vanuit zoeken werkt niet

**Symptomen:**
- Klikken op "Toevoegen aan winkelwagen" in zoekresultaten doet niets
- Foutmeldingen bij toevoegen

**Oplossing:**
1. Verifieer Add to Cart Controller = Yes in Search configuratie
2. Controleer op JavaScript errors in browser console
3. Voor Ajax: Verifieer "Use Ajax based Add to Cart" = Yes

**Veelvoorkomende oorzaak:** Form key problemen. Leeg cache en probeer opnieuw.

---

### Probleem: Zoekstatistieken worden niet bijgehouden

**Symptomen:**
- Geen zoekdata in Spotler analytics
- Klik tracking werkt niet

**Oplossing:**
1. Verifieer Statistics = Yes in Search configuratie
2. Controleer browser console op geblokkeerde requests
3. Verifieer dat CSP Spotler tracking niet blokkeert

---

## Prestatie Problemen

### Probleem: Feed generatie is erg langzaam

**Symptomen:**
- Generatie duurt uren
- Timeouts tijdens generatie

**Oplossing:**
1. Verlaag batch size in configuratie
2. Voer uit tijdens daluren
3. Controleer op langzame database queries
4. Schakel debug mode uit indien ingeschakeld

**Voor zeer grote catalogi:**
- Overweeg filteren om productaantal te reduceren
- Plan via cron in plaats van handmatige generatie

---

### Probleem: Frontend zoeken is langzaam

**Symptomen:**
- Lange vertraging voordat resultaten verschijnen
- Overlay laadt langzaam

**Oplossing:**
Dit is meestal een Spotler-kant probleem, niet de extensie. Controleer:
1. Netwerk latentie naar Spotler CDN
2. Index grootte in Spotler dashboard
3. Neem contact op met Spotler support voor server-side problemen

---

## Debug Mode

### Debug Mode Inschakelen

Navigeer naar: Spotler > General > Debug > Debug Mode = Yes

### Log Locatie

`var/log/sooqr-debug.log` (debug, alleen met Debug Mode aan)

`var/log/sooqr-error.log` (fouten, altijd geschreven)

### Logs Bekijken

In de admin: klik op **Debug Log** of **Error Log** in Spotler > General > Debug om de laatste 100 regels te zien.

Op de server:

```bash
# Recente entries
tail -100 var/log/sooqr-debug.log

# Volg in real-time tijdens generatie
tail -f var/log/sooqr-debug.log
```

### Waar Op Te Letten

- Redenen waarom product werd overgeslagen
- Foutmeldingen (in de error log)
- Kindproducten die uit de feed zijn gelaten en de parent-instelling die dat veroorzaakte

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-spotler-activate-search.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
