# Afspraken en agenda’s voor Sprint 1

Patiënten kunnen een controle of gebitsreiniging boeken. Assistenten kunnen dezelfde afspraaktypen inplannen voor een actieve patiënt. De boeking gebruikt de bestaande tabel `Afspraak` en de gekoppelde patiënt en medewerker. De pagina is aangesloten via de bestaande `auth`-groep van `routes/web.php`.

## Gherkin-acceptatiecriteria

### 1. Als patiënt wil ik een afspraaktype kunnen kiezen

**Scenario: Een afspraaktype kiezen**  
**Gegeven** dat ik als actieve patiënt ben ingelogd  
**Wanneer** ik de pagina Afspraak inplannen open  
**Dan** kan ik kiezen tussen Controle en Gebitsreiniging  
**En** kan ik voor het gekozen type de beschikbaarheid op een datum opvragen.

### 2. Als patiënt wil ik een beschikbaar tijdstip kunnen kiezen

**Scenario: Een vrij tijdstip kiezen**  
**Gegeven** dat ik een afspraaktype en een werkdag heb gekozen en er een behandelaar met vrije tijden is  
**Wanneer** ik de beschikbaarheid bekijk  
**Dan** kan ik bij die behandelaar een vrij toekomstig tijdstip kiezen.

**Scenario: Het tijdstip raakt tussentijds bezet**  
**Gegeven** dat ik een vrij tijdstip heb gekozen en het vóór mijn aanvraag is geboekt  
**Wanneer** ik mijn afspraak probeer in te plannen  
**Dan** krijg ik de melding dat het tijdstip niet meer beschikbaar is  
**En** blijft het bij de bestaande afspraak.

### 3. Als patiënt wil ik de beschikbaarheid van een tandarts kunnen bekijken

**Scenario: De vrije tijden van een tandarts bekijken**  
**Gegeven** dat ik als patiënt ben ingelogd en Controle heb gekozen  
**Wanneer** ik voor een datum de beschikbaarheid opvraag  
**Dan** zie ik de actieve tandartsen met hun vrije tijden of een melding als er op die datum geen vrije tijden zijn.

### 4. Als patiënt wil ik een gebitsreiniging kunnen boeken bij een mondhygiënist

**Scenario: Zelf een gebitsreiniging boeken**  
**Gegeven** dat ik als patiënt ben ingelogd en een vrij tijdstip bij een actieve mondhygiënist heb gekozen  
**Wanneer** ik de gebitsreiniging inplan  
**Dan** wordt de afspraak opgeslagen op mijn eigen patiëntrecord  
**En** zie ik een succesmelding met de datum en tijd.

### 5. Als assistent wil ik een afspraak kunnen inplannen voor een patiënt

**Scenario: Een controle namens een patiënt boeken**  
**Gegeven** dat ik als assistent ben ingelogd en het nummer van een actieve patiënt heb  
**Wanneer** ik dat patiëntnummer invoer en een controle op een vrij tijdstip bij een tandarts inplan  
**Dan** wordt de afspraak opgeslagen voor de patiënt met dat nummer  
**En** zie ik een succesmelding met de datum en tijd.

**Scenario: Ongeldige gegevens invoeren**  
**Gegeven** dat ik als assistent ben ingelogd  
**Wanneer** ik een afspraak probeer in te plannen met een ongeldig type, een ongeldige datum, een ontbrekende behandelaar, een ongeldige tijd of een ongeldig patiëntnummer  
**Dan** zie ik een foutmelding voor elk ongeldig veld  
**En** wordt er geen afspraak opgeslagen.

### Databaseverbinding

**Scenario: De databasenaam is leeg**

- **Gegeven** dat de databaseverbinding door een lege databasenaam niet werkt
- **Wanneer** ik de afspraakpagina open of het afspraakformulier verstuur
- **Dan** toont SmilePro de melding **Database niet gekoppeld** en de knop **Opnieuw proberen**.

## Uitgangspunten voor de agenda

- De praktijkagenda gebruikt de tijdzone Europe/Amsterdam. De praktijk is voor Release 1 open van maandag tot en met vrijdag van 09.00 tot 17.00 uur. De laatste starttijd is 16.30 uur.
- Zowel controles als gebitsreinigingen duren 30 minuten. Voor bestaande afspraken geldt bij de beschikbaarheidsberekening dezelfde duur, omdat de tabel alleen een starttijd bevat.
- Beschikbaarheid volgt uit openingstijden en bestaande afspraken. Individuele roosters, feestdagen, pauzes en afwezigheden hebben geen aparte registratie in deze flow.
- De patiënt ziet ook het effect van eigen bestaande afspraken op de vrije tijden. De assistent bekijkt eerst de tijden van de behandelaar. Bij opslaan controleert de module ook de agenda van de gekozen patiënt.

## Uitgevoerde tests

De gecombineerde PHPUnit-run gebruikte SQLite in het geheugen en een tijdelijke applicatiesleutel voor het testproces. **22 van 22 tests slaagden met 120 assertions.** Daarvan waren 14 tests voor de boekingsflow en 8 voor de bestaande mondhygiënistenagenda. De bestaande afhankelijkheden zijn voor deze run op PHP 8.4.0 geïnstalleerd met een tijdelijke omzeiling van Composers PHP-versiecontrole. Voor een gewone installatie is PHP 8.4.1 of hoger nodig.

| Uitgevoerd scenario | Verwacht | Werkelijk |
| --- | --- | --- |
| Afspraaktypen en tandartsagenda | Beide typen en vrije tijden zichtbaar. Inactieve tandarts en twee overlappende tijden afwezig. | Geslaagd |
| Patiënt boekt gebitsreiniging | Opslag voor de ingelogde patiënt, ook bij een meegestuurd ander patiëntnummer. Succesmelding zichtbaar. | Geslaagd |
| Assistent boekt controle | Opslag voor de opgegeven patiënt en een succesmelding. | Geslaagd |
| Assistent opent het zijmenu | Link naar de afspraakpagina is zichtbaar bij Patiënt zoeken en gemarkeerd op de afspraakpagina. | Geslaagd |
| Lege databasenaam | GET en POST tonen HTTP 503 en de melding Database niet gekoppeld. Het boekingsformulier is afwezig. | Beide tests geslaagd |
| Ongeldige invoer | Vijf Nederlandse veldmeldingen. Geen extra afspraak. | Geslaagd |
| Verkeerde behandelaarsrol | Gebitsreiniging bij een tandarts geweigerd. Geen extra afspraak. | Geslaagd |
| Tijdslot tussentijds bezet | Melding over het bezette tijdstip. De bestaande afspraak blijft bewaard. | Geslaagd |
| Weekend | Geen vrije tijden zichtbaar. Geforceerde boeking geweigerd. | Geslaagd |
| Inactieve patiënt | Boeking geweigerd met een patiëntmelding. | Geslaagd |
| Overlap in de agenda van de patiënt | Een tweede afspraak bij een andere behandelaar op hetzelfde tijdstip wordt geweigerd. | Geslaagd |
| Gast en onbevoegde rol | Gast doorgestuurd naar inloggen. Beheerder krijgt HTTP 403. | Beide tests geslaagd |
| Bestaande mondhygiënistenagenda | Details, toegangscontrole en foutafhandeling blijven volgens de bestaande tests werken. | 8 tests geslaagd |

De HTTP-tests gebruiken de routes zoals de applicatie ze laadt via `routes/web.php`. Gelijktijdige aanvragen op MySQL en een handmatige browserdemo zijn nog niet getest.

## Lokaal starten en demonstreren

Gebruik PHP 8.4.1 of hoger met PDO SQLite. Voer onderstaande instructies uit in PowerShell vanuit de projectmap. Gebruik voor de seeder een nieuwe, lege lokale database. Sla het aanmaken van bestanden over als ze al bestaan.

```powershell
composer install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite }
if (Select-String -Path .env -Pattern '^APP_KEY=\s*$' -Quiet) { php artisan key:generate --no-interaction }
php artisan migrate --seed --no-interaction
php artisan serve --no-interaction
```

Open op het lokale adres dat Artisan toont eerst `/inloggen` en na inloggen `/afspraken/inplannen`. De bestaande seeder levert beide demoaccounts met het wachtwoord `password`.

1. Log in als `jan.jansen@example.nl`. Kies **Controle** en een toekomstige werkdag om de agenda van Sara Veldman te bekijken. Kies daarna **Gebitsreiniging**, selecteer een vrij tijdstip bij Lina de Groot en plan de afspraak in.
2. Log in als `assistent@smilepro.nl`. Klik links op **Afspraak inplannen**. Kies **Controle**, een toekomstige werkdag en een vrij tijdstip. Vul patiëntnummer `P-10302` in en plan de afspraak in.
3. Voor het bezette tijdslot open je vóór het boeken hetzelfde vrije tijdstip in twee tabbladen. Boek eerst in het ene tabblad. Verstuur daarna het formulier met dezelfde tijd vanuit het andere tabblad en controleer de foutmelding.

De uitgevoerde testopdracht, bij een ingevulde lokale `APP_KEY`:

```powershell
php vendor/bin/phpunit --do-not-cache-result tests/Feature/AfspraakInplannenControllerTest.php tests/Feature/MondhygienistAfspraakControllerTest.php
```
