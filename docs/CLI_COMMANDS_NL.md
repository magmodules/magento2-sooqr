# CLI Commando's

Command line tools voor het beheren van [Spotler Activate Search](https://www.magmodules.nl/magento2-spotler-activate-search.html) feeds. Gebruik deze voor handmatige feed generatie, testen of automatisering.

## Beschikbare Commando's

| Commando | Beschrijving |
|----------|--------------|
| `sooqr:feed:create` | Genereer de productfeed |

---

## sooqr:feed:create

Genereert de XML productfeed voor Spotler.

```bash
bin/magento sooqr:feed:create
```

**Output:**
```
Store ID 1: Feed generated in 12 second(s) on 2026-11-20 10:15:42 (full)
```

Eén regel per store view. Voor een store view waarvan de feed niet kon worden gegenereerd, wordt de foutmelding getoond.

### Opties

| Optie | Beschrijving |
|-------|--------------|
| `--store-id=X` | Genereer feed alleen voor specifieke store view |

### Genereren voor Specifieke Store

```bash
bin/magento sooqr:feed:create --store-id=1
```

Genereert alleen de feed voor store view ID 1. Handig voor multi-store setups waar u slechts één store hoeft bij te werken.

### Genereren voor Alle Stores

```bash
bin/magento sooqr:feed:create
```

Zonder de `--store-id` optie, genereert feeds voor alle ingeschakelde store views.

### Wanneer Gebruiken

- **Na bulk imports** - Direct feed bijwerken met nieuwe producten
- **Na grote prijswijzigingen** - Zorg dat Spotler huidige prijzen heeft
- **Configuratie testen** - Verifieer dat feed correct genereert
- **Troubleshooting** - Controleer op errors tijdens generatie

### Cron vs Handmatig

De module bevat automatische cron-gebaseerde generatie (geconfigureerd in Data > General > Cron Frequency). Gebruik het CLI commando voor:
- Directe updates buiten cron schema
- Testen na configuratiewijzigingen
- Integratie met deployment scripts

### Voorbeeld: Post-Deployment Script

```bash
#!/bin/bash
# Na deployment, regenereer feed
bin/magento sooqr:feed:create
```

### Exit Codes

| Code | Betekenis |
|------|-----------|
| 0 | Succes |
| 1 | Error tijdens generatie |

Wanneer de feed van één of meer store views niet kon worden gegenereerd, eindigt het commando met code 1, ook als de andere store views wel slaagden. Deployment scripts en schedulers kunnen hierop vertrouwen.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-spotler-activate-search.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
