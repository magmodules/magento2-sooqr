# Best Practices

Dit zijn de aanbevolen manieren om [Spotler Activate Search](https://www.magmodules.nl/magento2-spotler-activate-search.html) te configureren op basis van wat we goed hebben zien werken. Zoeken is cruciaal voor conversie, dus dit goed krijgen is belangrijk. We hebben veelvoorkomende scenario's en te vermijden fouten toegevoegd.

## Algemene Richtlijnen

### Do's

✅ Exporteer simple producten (varianten) voor configureerbare producten - klanten zoeken naar specifieke varianten

✅ Gebruik "Auto-Link" voor parent URLs - linkt direct naar de juiste variant

✅ Map uw merk attribuut - schakelt merkfiltering in zoekfunctie in

✅ Schakel Ajax toevoegen aan winkelwagen in - betere UX vanuit zoekresultaten

✅ Stel cron in voor automatische dagelijkse feed updates

✅ Test zoeken na initiële setup om te verifiëren dat producten correct verschijnen

### Don'ts

❌ Exporteer niet zowel configureerbare parents EN alle simples - creëert duplicaten

❌ Includeer niet-op-voorraad producten niet zonder duidelijke strategie voor het tonen ervan

❌ Selecteer geen variant-specifieke attributen (kleur, maat) in "Use Parent Data" - verliest variant specificiteit

❌ Vergeet niet de feed te regenereren na significante cataloguswijzigingen

❌ Schakel debug mode niet permanent in op productie

---

## Veelvoorkomende Scenario's

### Scenario 1: Standaard Fashion Winkel

**Use case:** Kledingwinkel met configureerbare producten (maat/kleur variaties)

**Configuratie:**

Data > Product Types > Configurable Products:
- Use Configurable/Simple Products: **Only Linked Simple Products**
- Use Parent URL for Simples: **Yes, with Auto-Link**
- Use Parent Image for Simples: **Only if Empty**
- Use Parent Data for Simples: **Name, Description** (NIET color, size)
- Use Fallback only on Non Visible Simples: **Yes**

Data > Product Data:
- Brand: **manufacturer** (of uw merk attribuut)
- Extra Fields: Voeg `color` en `size` toe voor faceting

**Resultaat:** Elke kleur/maat variant verschijnt als apart zoekresultaat. Klikken linkt naar de correcte variant op de productpagina. Klanten kunnen filteren op kleur, maat en merk.

---

### Scenario 2: Elektronica Winkel met Bundels

**Use case:** Computerwinkel die bundelpakketten verkoopt (PC + monitor + toetsenbord)

**Configuratie:**

Data > Product Types > Bundle Products:
- Use Bundle Products: **Only Bundle Product**

Data > Product Types > Configurable Products:
- Use Configurable/Simple Products: **Only Linked Simple Products** (voor producten met opties)

**Resultaat:** Bundels verschijnen als enkele doorzoekbare items. Individuele componenten (als ook apart verkocht) verschijnen op zichzelf.

---

### Scenario 3: B2B Winkel met Categorie Beperkingen

**Use case:** Groothandel waar sommige categorieën alleen-B2B zijn

**Configuratie:**

Data > Product Filter Options > Filter by Category:
- Enable: **Yes**
- Type of filter: **Exclude**
- Category: Selecteer uw alleen-B2B categorieën

**Resultaat:** B2B producten verschijnen niet in publieke zoekresultaten. Publieke klanten vinden alleen B2C producten.

---

### Scenario 4: Meertalige Winkel

**Use case:** Winkel met meerdere talen/store views

**Configuratie:**
- Configureer Account ID per store view (verschillende Spotler account per taal)
- Of gebruik zelfde account met taalparameter in Spotler

Data > General:
- Schakel feed in per store view
- Pas bestandsnaam aan per store view indien nodig (bijv. `feed_en.xml`, `feed_nl.xml`)

**Resultaat:** Aparte feeds per taal, elk met correcte vertalingen en URLs.

---

### Scenario 5: CMS Pagina's Opnemen

**Use case:** Wilt dat klanten FAQ, verzendinfo en over ons pagina's vinden via zoeken

**Configuratie:**

Data > CMS Pages:
- Enable: **Selected CMS Pages**
- Selection: FAQ, Verzending Informatie, Over Ons, Contact

**Excludeer:** Checkout success, 404, privacy policy, algemene voorwaarden

**Resultaat:** Informatieve pagina's verschijnen in zoekresultaten naast producten.

---

## Prestatie Tips

### Feed Generatie

**Grote catalogi (50k+ producten):**
- Verlaag de batch size als u geheugenlimiten raakt (deze kan per website of store view worden ingesteld)
- Voer generatie uit tijdens daluren
- Monitor uitvoeringstijd in de Data Feeds grid (Marketing > Spotler > Data Feeds)

**Feed versheid:**
- Dagelijkse cron is voldoende voor de meeste winkels
- Frequenter alleen als prijzen/voorraad constant veranderen
- Handmatige regeneratie na bulk imports

### Frontend Performance

**Zoek overlay laden:**
- Gebruik "Automatic" loader tenzij u specifieke behoeften hebt
- Het Spotler script is geoptimaliseerd en CDN-gehost

**Toevoegen aan winkelwagen:**
- Schakel Ajax toevoegen aan winkelwagen in voor betere UX
- Vermijdt volledige pagina reload bij toevoegen vanuit zoeken

---

## Veelvoorkomende Fouten

### Fout: Zowel parent als simple producten exporteren

**Waarom het fout is:** Creëert dubbele resultaten in zoeken. Klant ziet "Blauw T-Shirt" (configureerbaar) EN "Blauw T-Shirt - Maat M" (simple).

**Correcte aanpak:** Kies één strategie:
- **Alleen simple producten** (aanbevolen) - toont specifieke varianten
- **Alleen parent** - toont één resultaat per product

---

### Fout: Alle attributen selecteren voor "Use Parent Data"

**Waarom het fout is:** Als u Color en Size selecteert, erven alle simples de parent's (lege of generieke) waarden. Verliest de variant-specifieke data.

**Correcte aanpak:** Selecteer alleen attributen die overgeërfd moeten worden (Name, Description, Brand). Houd variant attributen (Color, Size, GTIN) op de simple.

---

### Fout: Niet-op-voorraad niet goed filteren

**Waarom het uitmaakt:** Klanten vinden producten, klikken door, zien "niet op voorraad" - frustrerend.

**Opties:**
1. Excludeer niet-op-voorraad volledig uit feed
2. Houd in feed, configureer Spotler om "Niet op voorraad" badge te tonen
3. Houd in feed, sorteer op-voorraad producten hoger

---

### Fout: Verkeerde categorie filter logica

**Veelvoorkomende fout:** Include filter, maar simple producten zijn niet in de geïncludeerde categorieën (alleen parent is).

**Correcte aanpak:** Voor configureerbare producten, zorg dat simple children ook zijn toegewezen aan de categorieën die u includeert. Of gebruik exclude logica in plaats daarvan.

---

### Fout: Vergeten te regenereren na cataloguswijzigingen

**Waarom het uitmaakt:** Feed toont oude/ontbrekende producten. Nieuwe producten verschijnen niet in zoekresultaten.

**Correcte aanpak:**
- Cron handelt dagelijkse updates automatisch af
- Voer `bin/magento sooqr:feed:create` uit na bulk imports
- Controleer de Data Feeds grid om te verifiëren dat generatie is voltooid

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-spotler-activate-search.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
