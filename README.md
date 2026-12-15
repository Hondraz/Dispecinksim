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
- 📞 Incidents: a large catalogue (80+ types) — traffic accidents incl. hit-and-run, burglary, noise, fights, wanted persons, violence, car theft, mass events, armed offender, missing persons, drug operations, ammunition finds, barricades, missing children, robberies, gas leaks, illegal street racing, copper theft, drunk cyclists, tram/train crashes, fake banknotes, cemetery vandalism, lost wallet/documents, vehicle eCall with airbag/occupant/heading data, mobile panic button with exact location and many more; rare (~1:100) fake/prank calls with no point loss
- 🍺 Alcohol checkpoints: on Friday/Saturday evenings and nights traffic police set up checkpoints, driver checks appear in the side window, drunk drivers are detained and escorted automatically; the unit can be recalled to an accident anytime
- 🤝 Unit consent: NPC dispatchers (and colleagues) send one nearest suitable unit — a unit from a human player's district only leaves after that player's confirmation in the side window
- 🔎 Checks (lustration) of plates and persons as a registry report (ROB/PATROS/driver register/CIS for persons, PATRMV/vehicle register for cars — green negative, red hit); witness car image (SVG) with a plate to read, declared searches with a hidden static target revealed by witness/patrol sightings, side window with check requests
- 🆘 Patrols can request backup at bigger incidents — the request lights up in a side window, one click sends the nearest free patrol; detained persons are escorted to the nearest OOP automatically
- 🗂️ Incidents grouped by district (your district first, NPC districts collapsed)
- 👤 Accounts: nick + password (no e-mail verification code), own shift instance, resume after login, profile stats, badges, leaderboard
- 👥 Multiplayer: invite code/link, districts Ostrava, Opava, Karviná, Frýdek-Místek, Nový Jičín, Bruntál, NPC dispatchers run districts without a player (backup/SWAT/dog/detectives/riot request buttons), incident transfer, shared special units, shared radio + operators chat, shared and personal score, host can kick/end
- 🌦️ Season and weather chosen at shift start (dynamic or fixed), day/night; weather/season affect incident mix and travel time
- 🎤 Media calls on major incidents with a police spokesperson statement/refusal
- 🗺️ 3D map (MapLibre GL + OpenFreeMap, 3D buildings and terrain), units as coloured dots with call signs, pulsing incidents
- 🔊 Radio beep and incoming-call ring (WebAudio, mutable), text radio/calls, tutorial, **CZ/EN switcher**
- 🏁 Long shifts, end anytime, shift report with grade

## 🚓 Forces by population

All 43 real district departments (OOP) of the Police of the Czech Republic in the Moravian-Silesian Region (per policie.gov.cz; police stations are not OOP and are not included), with patrol counts scaled by city population — 72 OOP patrols in total:

| City | Population (approx.) | OOP departments | Patrols |
|---|---:|---:|---:|
| Ostrava | 283,000 | 10 (Hrabůvka, Mariánské Hory, Ostrava-střed, Poruba 1, Poruba 2, Přívoz, Slezská Ostrava, Vítkovice, Zábřeh, Vratimov) | 10 × 2 = 20 |
| Havířov | 69,000 | 2 (Havířov 1, Havířov 3) | 2 × 2 = 4 |
| Opava | 55,000 | 1 | 4 |
| Frýdek-Místek | 53,000 | 1 | 4 |
| Karviná | 51,000 | 2 (Karviná 1, Karviná 7) | 2 × 2 = 4 |
| Třinec | 34,000 | 1 | 3 |
| Orlová | 28,000 | 1 | 2 |
| Nový Jičín, Krnov, Český Těšín | ~23,000 each | 1 each | 2 each |
| Kopřivnice | 21,000 | 1 | 2 |
| Bohumín | 20,000 | 1 | 2 |
| Bruntál | 16,000 | 1 | 2 |
| Hlučín, Frenštát p. R., Frýdlant n. O., Studénka, Příbor, Bílovec, Rýmařov, Odry, Petřvald, Vítkov, Fulnek, Jablunkov, Vrbno p. P., Těrlicko, Brušperk, Kravaře, Město Albrechtice, Velké Heraltice, Nošovice | 1,000–14,000 | 1 each | 1 each |

Plus per district: traffic police + public-order unit (6 districts), **one SWAT team for the whole region**, 3 dog handlers and 4 detective teams (shared). Station data with population and patrol counts: [`data/pcr_msk_stanice.csv`](data/pcr_msk_stanice.csv).

Units always drive **on roads** (OSRM routing, cached in the database) — never in a straight line. If a route cannot be fetched, the unit waits in place and retries, and the radio says so. Speeds: patrol 32 km/h, OOP response 55, traffic 65, public-order 55, SWAT 85, dog handlers/detectives 60, ambulance 70, fire 60; bad weather slows arrivals. Game time runs at 20× by default (1 game minute = 3 real seconds), adjustable in the UI.

## 🚀 Self-host (Docker)

```bash
git clone https://github.com/Hondraz/Dispecinksim.git
cd Dispecinksim
docker compose up -d
# open http://localhost:8080
```

One container only: the image bundles MariaDB, game data lives in the `/config` volume (`dispecink_data`), migrations run automatically on first start. To use your own external MariaDB/MySQL instead, set `DB_HOST` (and `DB_NAME`/`DB_USER`/`DB_PASS`) in `.env` — see `.env.example`. On Unraid, install **Dispecinksim** from the Hondraz template repository and just set the port and appdata path.

## 🛠️ Manual install

PHP 8.3 + MariaDB/MySQL: copy `db.example.php` to `db.php`, fill in database credentials, run migrations `migrations/000` → `080` in order, set SMTP environment variables, then serve the folder with any PHP web server.

## 📄 License

MIT — see [LICENSE](LICENSE). Take it, run your own instance, modify it.

---

# 🚓 Dispečink PČR MSK — simulátor operačního střediska Policie ČR

**▶️ Hraj: https://dispecink.hondrazlab.fun**

Plná webová hra dispečinku Policie ČR na styl *112 Operator* pro Moravskoslezský kraj. Jsi operační důstojník PČR: přijímáš textové hovory, vysíláš hlídky OOP, dopravku, pořádkovou, jedinou zásahovku v kraji, psovody a kriminalisty, lustruješ osoby a vozidla, vyhlašuješ pátrání po ujíždějících řidičích a hledaných osobách, voláš podporu ZZS/HZS z reálných základen, řešíš média a dlouhé směny končíš reportem. Není to demo — zaregistruj se, hraj sólo nebo pozvi kolegy, každý operační má svůj okres.

## ✨ Funkce

- 👮 Jen policie — ZZS a HZS jsou tlačítka podpory, vyjíždí z reálných základen/stanic MSK
- 🚓 Realistické síly: hlídky OOP náhodně hlídkují a mohou samy narazit na událost, dopravka a pořádková podle okresů, **zásahovka jen 1 pro celý kraj**, omezení sdílení psovodi a kriminalisté
- 📞 Události: velký katalog (80+ typů) — nehody i s ujetím, vloupání, rušení klidu, rvačky, hledané osoby, násilí, krádeže aut, hromadné akce, ozbrojený pachatel, pohřešované osoby, drogové akce, nález munice, barikády, pohřešované děti, přepadení, únik plynu, nelegální závody, krádež mědi, opilí cyklisté, nehody s tramvají/vlakem, falešné bankovky, vandalismus na hřbitově, nalezená peněženka a doklady, eCall z auta s daty o airbazích/posádce/směru, tísňové tlačítko v mobilu s přesnou polohou a mnoho dalších; vzácné (~1:100) falešné hovory bez ztráty bodů
- 🍺 Alkoholové kontroly: v pátek a sobotu večer a v noci si dopravka sama postaví kontrolu, lustrace řidičů chodí do bočního okna, opilý řidič je zadržen a automaticky odvezen; jednotku lze kdykoliv odvolat na nehodu
- 🤝 Potvrzení jednotky: NPC dispečeři (i kolegové) posílají jednu nejbližší vhodnou jednotku — jednotka z okresu lidského hráče vyjede až po jeho potvrzení v bočním okně
- 🔎 Lustrace SPZ a osob jako výpis z registrů (u osoby ROB/PATROS/registr řidičů/CIS, u auta PATRMV/registr vozidel — zeleně negativní, červeně nález); obrázek vozidla svědka (SVG) s SPZ k přečtení, vyhlášené pátrání se skrytým statickým cílem, který odhalí zahlédnutí svědkem/hlídkou, okno bokem s žádostmi o lustraci
- 🆘 Hlídka si u větší události může vyžádat posily — žádost svítí v bočním okně, jedním kliknutím pošleš nejbližší volnou hlídku; zadrženou osobu hlídka sama odveze na nejbližší OOP
- 🗂️ Události roztříděné podle okresu (tvůj okres nahoře, NPC okresy sbalené)
- 👤 Účty: nick + heslo (bez ověřovacího kódu z e-mailu), vlastní instance směny, pokračování po přihlášení, statistiky, odznaky, žebříček
- 👥 Multiplayer: invite kód/odkaz, okresy Ostrava, Opava, Karviná, Frýdek-Místek, Nový Jičín, Bruntál, NPC dispečeři řídí okresy bez hráče (tlačítka posily/zásahovka/psovod/kriminalisté/pořádková), předávání událostí, sdílené speciální jednotky, společné rádio i chat, společné i osobní skóre, hostitel může vyhodit/ukončit
- 🌦️ Roční období a počasí při začátku směny (dynamické nebo pevné), den/noc; počasí a sezóna ovlivňují události i dojezdy
- 🎤 Média u velkých událostí, mluvčí, vyjádření/odmítnutí
- 🗺️ 3D mapa (MapLibre GL + OpenFreeMap, 3D budovy a terén), jednotky jako barevné tečky s volacím znakem, pulzující události
- 🔊 Pípnutí rádia a zvonění hovoru (WebAudio, vypínatelné), textové rádio a hovory, tutoriál, **přepínač CZ/EN**
- 🏁 Dlouhé směny, konec kdykoliv, report se známkou

## 🚓 Síly podle počtu obyvatel

Všech 43 reálných obvodních oddělení (OOP) Policie ČR v Moravskoslezském kraji (dle policie.gov.cz; policejní stanice nejsou OOP a nejsou zahrnuty), počty hlídek podle počtu obyvatel měst — celkem 72 hlídek OOP:

| Město | Obyvatel (cca) | OOP | Hlídek |
|---|---:|---:|---:|
| Ostrava | 283 000 | 10 (Hrabůvka, Mariánské Hory, Ostrava-střed, Poruba 1, Poruba 2, Přívoz, Slezská Ostrava, Vítkovice, Zábřeh, Vratimov) | 10 × 2 = 20 |
| Havířov | 69 000 | 2 (Havířov 1, Havířov 3) | 2 × 2 = 4 |
| Opava | 55 000 | 1 | 4 |
| Frýdek-Místek | 53 000 | 1 | 4 |
| Karviná | 51 000 | 2 (Karviná 1, Karviná 7) | 2 × 2 = 4 |
| Třinec | 34 000 | 1 | 3 |
| Orlová | 28 000 | 1 | 2 |
| Nový Jičín, Krnov, Český Těšín | po ~23 000 | po 1 | po 2 |
| Kopřivnice | 21 000 | 1 | 2 |
| Bohumín | 20 000 | 1 | 2 |
| Bruntál | 16 000 | 1 | 2 |
| Hlučín, Frenštát p. R., Frýdlant n. O., Studénka, Příbor, Bílovec, Rýmařov, Odry, Petřvald, Vítkov, Fulnek, Jablunkov, Vrbno p. P., Těrlicko, Brušperk, Kravaře, Město Albrechtice, Velké Heraltice, Nošovice | 1 000–14 000 | po 1 | po 1 |

K tomu podle okresů dopravka + pořádková (6 okresů), **zásahovka jen 1 pro celý kraj**, 3 psovodi a 4 týmy kriminalistů (sdílení). Data stanic s obyvateli a počty hlídek: [`data/pcr_msk_stanice.csv`](data/pcr_msk_stanice.csv).

Jednotky jezdí vždy **po cestách** (OSRM routing, cache v databázi) — nikdy přímkou. Když trasu získat nejde, jednotka čeká na místě, zkouší to znovu a rádio to řekne. Rychlosti: hlídkování 32 km/h, výjezd OOP 55, dopravka 65, pořádková 55, zásahovka 85, psovodi/kriminalisté 60, ZZS 70, HZS 60; špatné počasí dojezd prodlužuje. Herní čas běží výchoze 20× (1 herní minuta = 3 reálné sekundy), v UI lze zrychlit.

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
