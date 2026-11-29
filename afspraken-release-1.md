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
