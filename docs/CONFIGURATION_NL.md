# Configuratie Gids

Hier vindt u alle instellingen voor [Spotler Activate Search](https://www.magmodules.nl/magento2-spotler-activate-search.html). De module heeft drie hoofdconfiguratie-secties: General (account setup), Data (feed configuratie) en Search (frontend integratie). Deze gids legt uit wat elke optie doet en wanneer u deze zou willen aanpassen.

**Locatie:** Winkels > Configuratie > Spotler

De header van elke Spotler sectie (General, Data, Search) heeft een **Run Self-test** knop. Deze controleert de PHP versie, de Magento versie, of de module is ingeschakeld en of cron draait. Elke instelling heeft een **Use system value** vinkje om terug te vallen op de standaardwaarde.

---

## General

**Locatie:** Spotler > General

Basis module-instellingen en Spotler account verbinding.

### General Settings

#### Enable

Hoofdschakelaar voor de gehele module. Wanneer uitgeschakeld, worden geen feeds gegenereerd en laadt de zoek-overlay niet.

#### Version

Toont de geïnstalleerde moduleversie met een **Check for latest versions** knop. Deze toont of er een nieuwere versie is, met de changelog daarvan. Handig voor support verzoeken.

### Credentials

#### Sooqr Account ID

Uw unieke Spotler account identifier. Formaat: `SQ-123456-1`

**Waar te vinden:** In uw Spotler dashboard onder account instellingen.

**Belangrijk:** Dit wordt geconfigureerd per store view, niet globaal. Schakel naar de specifieke store view in de scope selector voordat u invoert.

### Debug

#### Debug Mode

Logt gedetailleerde informatie over feed generatie. Wanneer uitgeschakeld, wordt geen debug log geschreven. Fouten worden altijd naar de error log geschreven, of Debug Mode nu aan of uit staat.

**Log locatie:** `var/log/sooqr-debug.log` (fouten: `var/log/sooqr-error.log`)

**Wanneer inschakelen:** Troubleshooting van feed generatie problemen of onderzoeken waarom producten ontbreken.

#### Debug Log en Error Log

De **Debug Log** en **Error Log** knoppen tonen de laatste 100 regels van `var/log/sooqr-debug.log` en `var/log/sooqr-error.log`, zodat u deze zonder servertoegang kunt bekijken.

---

## Data

**Locatie:** Spotler > Data

Bepaalt wat er in uw productfeed komt en hoe deze wordt gegenereerd.

### General

#### Enable

Schakelt feed generatie in of uit. Apart van de hoofd module enable - u kunt de module actief hebben maar feed generatie pauzeren.

#### Filename

De XML feed bestandsnaam. Standaard werkt prima voor de meeste winkels.

**Wanneer aanpassen:** Multi-merk setups waar u verschillende bestandsnamen per store view nodig hebt.

#### Cron Frequency

Hoe vaak de feed automatisch genereert via cron.

**Opties:** Elk uur, elke 2 uur, elke 6 uur, dagelijks, etc.

**Aanbeveling:** Dagelijks is meestal voldoende. Frequentere updates alleen nodig voor snel veranderende catalogi (flash sales, veilingen).

Feed generatie en het opschonen van oude feeds draaien in een eigen cron groep `sooqr`; de generatie draait op het schema dat u hier instelt.

#### Batch Size

Aantal producten verwerkt per batch tijdens generatie.

**Wanneer aanpassen:** Lager als u geheugenlimiten raakt tijdens generatie. Hoger voor snellere generatie op krachtige servers.

Kan per website of store view worden ingesteld; de waarde van een store view wordt gebruikt voor de feed van die store view.

#### Feeds Table

Toont gegenereerde feeds per store view met URLs. Kopieer deze URLs om te configureren in Spotler.

Elke store view waarvoor de feed is ingeschakeld heeft een **Generate** actie. De feed wordt op de achtergrond gegenereerd en de rij toont "x van y product(en) geschreven" zolang deze loopt. **Preview** en **All Feeds** staan ernaast. Een store view waarvan de feed is uitgeschakeld heeft geen Generate actie.

---

### Product Data

Mapt uw Magento attributen naar Spotler's verwachte velden.

#### Name

Productnaam attribuut. Standaard (Product Name) werkt voor de meeste winkels.

**Wanneer wijzigen:** Als u een marketing-specifiek naam attribuut hebt dat verschilt van de catalogusnaam.

#### SKU

Product identifier. Meestal standaard SKU laten staan.

#### Description

Productomschrijving voor zoekresultaten en indexering.

**Opties:** Gebruik `description` of `short_description` afhankelijk van wat u doorzoekbaar en getoond wilt hebben.

**Tip:** Korte omschrijvingen werken vaak beter in zoekresultaat previews.

HTML entities in namen en omschrijvingen worden geschreven als de tekens waar ze voor staan, en alinea's en lijstitems blijven van elkaar gescheiden.

#### Brand

Fabrikant of merk attribuut.

**Waarom het uitmaakt:** Schakelt merk faceting in Spotler zoekfunctie in. Klanten kunnen filteren op merk.

**Veelvoorkomende attribuutnamen:** `manufacturer`, `brand`, `merk`

#### Image Source

Waar productafbeeldingen vandaan te halen.

**Opties:** Base Image, Small Image, Thumbnail

**Aanbeveling:** Base Image voor beste kwaliteit. Spotler verkleint naar behoefte.

#### Extra Fields

Voeg aangepaste attributen toe aan uw feed. Gebruik dit om extra facets of doorzoekbare velden in Spotler in te schakelen.

**Hoe het werkt:** Selecteer een Magento attribuut. Dit wordt in de feed geschreven als `sqr:<attribuutcode>`, dus de attribuutcode is de veldnaam in Spotler. Spotler kan dit dan gebruiken voor filtering of zoek boosting.

**Voorbeeldgebruik:**
- Kleur attribuut voor kleurfiltering
- Materiaal voor materiaal facet
- Seizoen voor seizoensfiltering

#### Add Product Review Score

Includeert de gemiddelde beoordeling in de feed.

**Wanneer inschakelen:** Als u sterbeoordelingen wilt tonen in zoekresultaten of sorteren op beoordeling wilt toestaan.

**Let op:** Voegt verwerkingstijd toe aan feed generatie.

---

### Product Types

Configureer hoe configureerbare, bundel en gegroepeerde producten worden behandeld. Dit is cruciaal voor het krijgen van de juiste producten in uw zoekresultaten.

#### Configurable Products

**Use Configurable/Simple Products**

Bepaalt wat wordt geëxporteerd voor configureerbare producten.

| Optie | Wat het doet | Wanneer gebruiken |
|-------|--------------|-------------------|
| Only Linked Simple Products | Exporteert elke variant apart | Meest voorkomend - toont individuele varianten in zoekresultaten |
| Only Configurable Product | Exporteert alleen parent | Wanneer varianten niet belangrijk zijn voor zoeken |
| Both | Exporteert parent en alle simples | Zelden nodig |
| No | Laat de parent weg, net als "Only Linked Simple Products" | Wanneer de parent nooit moet verschijnen |

"No" en "Only Linked Simple Products" laten de configureerbare parent weg uit de feed, ook een parent zonder ingeschakelde children.

**Aanbeveling:** "Only Linked Simple Products" - klanten zoeken naar specifieke varianten (rood shirt, maat M).

Een configureerbaar product krijgt de prijs van zijn goedkoopste variant.

**Use Parent URL for Simples**

Of simple producten linken naar de configureerbare productpagina.

**Aanbeveling:** "Yes, with Auto-Link" - linkt direct naar de juiste variant op de productpagina.

Een variant die niet zelfstandig zichtbaar is en geen eigen pagina heeft, linkt naar de pagina van zijn parent.

**Use Parent Image for Simples**

Valt terug op parent afbeelding als simple geen afbeelding heeft.

**Aanbeveling:** "Only if Empty" - gebruikt simple's afbeelding wanneer beschikbaar, parent's als fallback.

**Use Parent Data for Simples**

Welke attributen over te nemen van de parent configureerbaar.

**Veelvoorkomende keuzes:** Name, Description (voor consistentie)
**Vermijd selecteren:** Color, Size, GTIN (deze moeten variant-specifiek zijn)

**Use Fallback only on Non Visible Simples**

Past alleen parent data logica toe op simples gemarkeerd als "Not Visible Individually."

**Aanbeveling:** Yes - zichtbare simples worden behandeld als standalone producten.

#### Bundle Products

Vergelijkbare opties als configureerbaar. Voor bundels wilt u meestal:
- **Use Bundle Products:** "Only Bundle Product"
- Bundel is het aankoopbare item, niet de componenten

**Standaard:** "Bundle and Linked Simple Products" (parent en simples).

#### Grouped Products

Vergelijkbare opties. Voor gegroepeerde producten, meestal:
- **Use Grouped Products:** "Only Grouped Product"
- De gegroepeerde pagina is waar klanten kopen

**Standaard:** "Grouped and Linked Simple Products" (parent en simples).

---

### Product Filter Options

Bepaal welke producten in de feed verschijnen.

#### Filter on Visibility

Alleen producten met specifieke zichtbaarheidsinstellingen opnemen.

**Wanneer inschakelen:** Excludeer "Not Visible Individually" producten die niet in zoekresultaten moeten verschijnen.

**Typische setup:** Include "Catalog", "Search", en "Catalog, Search"

#### Filter by Category

Include of exclude producten gebaseerd op categorietoewijzing.

**Use cases:**
- **Include:** Exporteer alleen producten uit "Doorzoekbare" categorieën
- **Exclude:** Sla producten in "Verborgen" of "B2B Only" categorieën over

**Let op:** Voor configureerbare producten moeten simple children ook in geïncludeerde categorieën zijn.

#### Exclude Out of Stock

Verwijdert niet-op-voorraad producten uit de feed.

**Wanneer inschakelen:** Als u niet wilt dat klanten niet-beschikbare producten vinden.

Bij winkels met Multi Source Inventory houdt de verkoopbare voorraad rekening met de reserveringen van openstaande bestellingen.

**Alternatief:** Houd ze in de feed maar configureer Spotler om "Niet op voorraad" badge te tonen.

---

### CMS Pages

Exporteer CMS pagina's om ze doorzoekbaar te maken.

#### Enable

Opties: No, All CMS Pages, Selected CMS Pages

**Wanneer inschakelen:** Als klanten informatieve pagina's moeten kunnen vinden via zoeken (FAQ, Over Ons, Contact).

#### Selection

Bij gebruik van "Selected CMS Pages," kies welke pagina's op te nemen.

**Typische exclusies:** Checkout pagina's, 404 pagina, privacy policy (tenzij u deze doorzoekbaar wilt).

---

## Search

**Locatie:** Spotler > Search

Bepaalt de frontend zoek-overlay integratie.

### Frontend Implementation

#### Enable Search

Activeert de Spotler zoek-overlay op uw frontend.

**Hoe het werkt:** Injecteert de Spotler JavaScript die zoekopdrachten onderschept en de Spotler resultaten overlay toont.

#### Sooqr Loader

Hoe het Spotler script laadt.

**Opties:**
- **Automatic** - Laadt via standaard methode
- **Custom** - U beheert het script laden zelf

**Aanbeveling:** Automatic tenzij u specifieke performance vereisten hebt.

#### Statistics

Stuur zoekanalytics naar Spotler.

**Aanbeveling:** Yes - helpt Spotler zoekrelevantie te verbeteren voor uw winkel.

### Advanced Settings

Alleen voor developers. Configureer als u aangepaste JavaScript handling nodig hebt.

#### Parent HTML node

Override de standaard zoek input selector.

**Wanneer gebruiken:** Aangepast thema met niet-standaard zoek input markup.

#### Frontend Version

Selecteer Spotler frontend versie. Meestal standaard laten tenzij Spotler support anders adviseert.

#### Custom JS

Voeg aangepaste JavaScript configuratie toe in JSON formaat.

**Use case:** Geavanceerde Spotler aanpassingen buiten standaard opties.

### Add to Cart/Wishlist/Compare

#### Add to Cart Controller

Schakelt direct toevoegen aan winkelwagen in vanuit zoekresultaten.

**Hoe het werkt:** Biedt een controller endpoint voor de Spotler overlay's "Toevoegen aan winkelwagen" knop.

**Aanbeveling:** Yes - verbetert conversie vanuit zoeken.

#### Use Ajax based Add to Cart

Toevoegen aan winkelwagen zonder pagina reload. Werkt op Luma en op Hyvä; voor Hyvä levert de module een eigen versie mee, dus een aparte compatibiliteitsmodule is niet nodig.

**Aanbeveling:** Yes voor betere UX.

#### Add to Wishlist Controller

Schakelt verlanglijst toevoegingen in vanuit zoekresultaten.

#### Add to Compare Controller

Schakelt vergelijk toevoegingen in vanuit zoekresultaten.

#### Require Form Key for Search Result Links

De links voor winkelwagen, verlanglijst en vergelijken in de zoekresultaten werken alleen met de form key van de sessie van de bezoeker. Het zoeksnippet zet die key op de link zodra een bezoeker hem gebruikt, dus voor de bezoeker verandert er niets; een link die vanaf een andere site wordt geopend doet niets.

Een geweigerde request komt in de error log, met de link en de pagina waar hij vandaan kwam. Werken de links van een eigen Spotler-template niet meer, dan zie je dat in die log; zet deze optie op No en de links werken zonder key, met een regel in de debug log.

Een update vanaf een eerdere versie zet deze optie op No bij een shop die de zoekfunctie al gebruikt, zodat er op de dag van de update niets verandert. Kijk in de debug log naar regels met "link used without a valid form key"; staan die er niet, zet hem dan op Yes.

**Aanbeveling:** Yes.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-spotler-activate-search.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
