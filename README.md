# 🚓 Dispečink PČR MSK — Police Dispatch Simulator

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)](docker-compose.yml)

**▶️ Play: https://dispecink.hondrazlab.fun**

A full web-based police dispatch game in the style of *112 Operator*, set in the Moravian-Silesian Region (MSK), Czech Republic. You are the Police of the Czech Republic operations officer: take text calls, dispatch OOP patrols, traffic police, public-order units, the region's single SWAT team, dog handlers and detectives, run person/vehicle checks, declare searches for hit-and-run drivers and wanted persons, call ambulance/fire support from real bases, deal with media and finish long shifts with a report. This is not a demo — register, play solo or invite colleagues, each operator owns a district.

![Dispatch dashboard](https://image.thum.io/get/width/1400/crop/900/noanimate/https://dispecink.hondrazlab.fun)

## ✨ Features

- 👮 Police only — ambulance (ZZS) and fire (HZS) are support buttons departing from real MSK bases/stations
- 🚓 Realistic forces: OOP patrols randomly patrol their area and can stumble on incidents, traffic + public-order per district, **one SWAT team for the whole region**, limited shared dog handlers and detectives
- 📞 Incidents: traffic accidents incl. hit-and-run, burglary, noise, fights, wanted persons, violence, car theft, mass events, armed offender, missing persons, rare (~1:100) fake/prank calls with no point loss
- 🔎 Checks (lustration) of plates and persons; witness car image (SVG) with a plate to read, declared searches with a moving target and witness sightings
- 👤 Accounts: nick + password (no e-mail verification code), own shift instance, resume after login, profile stats, badges, leaderboard
- 👥 Multiplayer: invite code/link, districts Ostrava, Opava, Karviná, Frýdek-Místek, Nový Jičín, Bruntál, incident transfer, shared special units, shared radio + operators chat, shared and personal score, host can kick/end
- 🌦️ Season and weather chosen at shift start (dynamic or fixed), day/night; weather/season affect incident mix
- 🎤 Media calls on major incidents with a police spokesperson statement/refusal
- 🗺️ 3D map (MapLibre GL + OpenFreeMap, 3D buildings and terrain), units as coloured dots with call signs, pulsing incidents
- 🔊 Radio beep and incoming-call ring (WebAudio, mutable), text radio/calls, tutorial, **CZ/EN switcher**
- 🏁 Long shifts, end anytime, shift report with grade

## 🚀 Self-host (Docker)

```bash
git clone https://github.com/Hondraz/Dispecinksim.git
cd Dispecinksim
docker compose up -d
# open http://localhost:8080
```

One container only: the image bundles MariaDB, game data lives in the `/config` volume (`dispecink_data`), migrations run automatically on first start. To use your own external MariaDB/MySQL instead, set `DB_HOST` (and `DB_NAME`/`DB_USER`/`DB_PASS`) in `.env` — see `.env.example`. On Unraid, install **Dispecinksim** from the Hondraz template repository and just set the port and appdata path.

## 🛠️ Manual install

PHP 8.3 + MariaDB/MySQL: copy `db.example.php` to `db.php`, fill in database credentials, run migrations `migrations/000` → `070` in order, set SMTP environment variables, then serve the folder with any PHP web server.

## 📄 License

MIT — see [LICENSE](LICENSE). Take it, run your own instance, modify it.

---

# 🚓 Dispečink PČR MSK — simulátor operačního střediska Policie ČR

**▶️ Hraj: https://dispecink.hondrazlab.fun**

Plná webová hra dispečinku Policie ČR na styl *112 Operator* pro Moravskoslezský kraj. Jsi operační důstojník PČR: přijímáš textové hovory, vysíláš hlídky OOP, dopravku, pořádkovou, jedinou zásahovku v kraji, psovody a kriminalisty, lustruješ osoby a vozidla, vyhlašuješ pátrání po ujíždějících řidičích a hledaných osobách, voláš podporu ZZS/HZS z reálných základen, řešíš média a dlouhé směny končíš reportem. Není to demo — zaregistruj se, hraj sólo nebo pozvi kolegy, každý operační má svůj okres.

## ✨ Funkce

- 👮 Jen policie — ZZS a HZS jsou tlačítka podpory, vyjíždí z reálných základen/stanic MSK
- 🚓 Realistické síly: hlídky OOP náhodně hlídkují a mohou samy narazit na událost, dopravka a pořádková podle okresů, **zásahovka jen 1 pro celý kraj**, omezení sdílení psovodi a kriminalisté
- 📞 Události: nehody i s ujetím, vloupání, rušení klidu, rvačky, hledané osoby, násilí, krádeže aut, hromadné akce, ozbrojený pachatel, pohřešované osoby, vzácné (~1:100) falešné hovory bez ztráty bodů
- 🔎 Lustrace SPZ a osob; obrázek vozidla svědka (SVG) s SPZ k přečtení, vyhlášené pátrání s pohybujícím se cílem a hlášeními svědků
- 👤 Účty: nick + heslo (bez ověřovacího kódu z e-mailu), vlastní instance směny, pokračování po přihlášení, statistiky, odznaky, žebříček
- 👥 Multiplayer: invite kód/odkaz, okresy Ostrava, Opava, Karviná, Frýdek-Místek, Nový Jičín, Bruntál, předávání událostí, sdílené speciální jednotky, společné rádio i chat, společné i osobní skóre, hostitel může vyhodit/ukončit
- 🌦️ Roční období a počasí při začátku směny (dynamické nebo pevné), den/noc; počasí a sezóna ovlivňují události
- 🎤 Média u velkých událostí, mluvčí, vyjádření/odmítnutí
- 🗺️ 3D mapa (MapLibre GL + OpenFreeMap, 3D budovy a terén), jednotky jako barevné tečky s volacím znakem, pulzující události
- 🔊 Pípnutí rádia a zvonění hovoru (WebAudio, vypínatelné), textové rádio a hovory, tutoriál, **přepínač CZ/EN**
- 🏁 Dlouhé směny, konec kdykoliv, report se známkou

## 🚀 Vlastní nasazení (Docker)

```bash
git clone https://github.com/Hondraz/Dispecinksim.git
cd Dispecinksim
docker compose up -d
# otevři http://localhost:8080
```

Jeden kontejner: image obsahuje MariaDB, data hry žijí ve volume `/config` (`dispecink_data`), migrace proběhnou automaticky při prvním startu. Vlastní externí MariaDB/MySQL použiješ nastavením `DB_HOST` (a `DB_NAME`/`DB_USER`/`DB_PASS`) v `.env` — viz `.env.example`. Na Unraidu nainstaluj **Dispecinksim** z Hondrazova repozitáře šablon a nastav jen port a cestu appdata.

## 📄 Licence

MIT — viz [LICENSE](LICENSE). Vezmi si to, rozjeď vlastní instanci a upravuj.
