# Filmsamling

## Om projektet

En webbaserad applikation för att administrera en personlig fysisk filmsamling. Projektet har utvecklats och använts kontinuerligt under cirka 2,5 år.

Projektet började som ett sätt att organisera min växande filmsamling och hålla reda på vilka filmer jag hade sett. Det har successivt utvecklats till en databasdriven applikation med sökning, dynamisk filtrering, API-integration och statistikvisualisering.

## Funktionalitet

- Översikt över filmsamlingen med filmomslag och visningsstatus.
- Sökning efter filmtitel, skådespelare och regissör.
- Filtrering efter genre, format, språk, distributör och utgivningsår.
- Sortering efter titel och utgivningsår.
- Registrering av sedda och osedda filmer.
- Automatisk hämtning av filmmetadata via TMDB API.
- Navigering mellan filmer genom regissörer och skådespelare.
- Statistik över filmsamlingen med diagram och topplistor.
- Stöd för flera fysiska format: DVD, Blu-ray, 4K Blu-ray och VHS.

## Tekniker

| Teknik | Användningsområde |
|---|---|
| PHP | Backend och applikationslogik |
| SQLite | Relationell databas |
| SQL | Databashantering, filtrering och aggregering |
| JavaScript | Klientlogik och API-integration |
| HTML & CSS | Webbgränssnitt |
| TMDB API | Hämtning av filmmetadata och filmomslag |
| Chart.js | Statistikvisualisering |

## Skärmbilder

### Filmsamling

![Filmsamling](screenshots/collection.png)

Applikationens huvudsida med sökfunktion, filtrering, sortering och färgkodade filmomslag som visar om en film är sedd eller osedd.

### Filmdetaljer

![Filmdetaljer](screenshots/movie-details.png)

Detaljerad information om en film med handling, genrer, format, regissörer, skådespelare och visningsstatus.

## Databasdesign

Applikationen använder en relationell SQLite-databas med kopplingstabeller för att hantera många-till-många-relationer mellan filmer, genrer, format och filmpersoner.

Databasstrukturen möjliggör bland annat att en person kan medverka i flera filmer och ha olika roller, exempelvis som både regissör och skådespelare, utan att personens grunduppgifter dupliceras.

![ER-diagram](er-diagram.png)

I detta repository ingår en demonstrationsdatabas med 50 filmer.

## Installation

### Förutsättningar

- PHP med stöd för SQLite3.
- En webbläsare.
- Internetanslutning för filmomslag och externa resurser.
- En TMDB API-nyckel för import av nya filmer.

### Starta applikationen

1. Klona eller ladda ner detta repository.
2. Navigera till projektmappen i terminalen.
3. Starta PHP:s inbyggda utvecklingsserver:

   `php -S localhost:8000`

4. Öppna `http://localhost:8000` i webbläsaren.

För att kunna lägga till nya filmer behöver du skapa en egen API-nyckel hos TMDB och ersätta platshållaren i `script.js`.

Den befintliga demonstrationssamlingen kan användas utan en API-nyckel.

## Framtida utveckling

- Containerisering med Docker.
- Driftsättning på en egen NAS för kontinuerlig tillgänglighet.
- Automatiserad säkerhetskopiering av databasen.
- Hantering av API-nycklar på serversidan.
- Automatiserade tester och CI/CD.

## Projektstatus

Applikationen är funktionell och används kontinuerligt för att administrera min personliga filmsamling. Detta repository innehåller en demonstrationsversion av projektet.

## Externa resurser

Filmmetadata och filmomslag hämtas från [The Movie Database (TMDB)](https://www.themoviedb.org/).

This product uses the TMDB API but is not endorsed or certified by TMDB.
