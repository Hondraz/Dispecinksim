# 🚑 Dispečink IZS MSK — Emergency Dispatch Simulator

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)](docker-compose.yml)
[![Demo](https://img.shields.io/badge/Demo-live-brightgreen)](https://dispecink.hondrazlab.fun)

**▶️ Play the live demo: https://dispecink.hondrazlab.fun**

A web-based emergency dispatch simulation game in the style of *112 Operator*, set in the Moravian-Silesian Region (MSK), Czech Republic. You work as a dispatcher at the regional operations centre — answer text-based emergency calls, evaluate them, dispatch ambulance (ZZS), fire (HZS) and police (PČR) units on a 3D map, decide on hospital transport and finish your shift with a score report.

![Dispatch dashboard](docs/screenshots/dashboard-en.png)
![Call evaluation](docs/screenshots/call-evaluation-en.png)

## ✨ Features

- 📞 Incoming text emergency calls with manual evaluation (location, urgency P1–P4, indication, lights & sirens)
- 🗺️ 3D map (MapLibre GL + OpenFreeMap, 3D buildings and terrain) with live unit movement and routes
- 🚑🚒🚓 Real MSK stations and units: 86 stations, 153 units, 11 hospitals
- 👥 Multiplayer shifts — each player runs one service (EMS / Fire / Police), bots cover the rest
- 📻 Text radio traffic, operations log, colleague/bot activity feed
- 🏥 On-scene transport decision and hospital handover
- 🏆 Shift score, live report and final grade
- ⏩ Simulation speed 1×–16×, call traffic from low to peak, server-side tick (runs without an open browser)
- 🌍 **CZ/EN language switcher**, default follows your browser language
- 🖥️ Detachable map window for a second monitor
- ❓ Built-in tutorial

## 🚀 Quick start (Docker)

```bash
git clone https://github.com/Hondraz/Dispecinksim.git
cd Dispecinksim
docker compose up -d --build
# wait for the install to finish in: docker compose logs -f web
# open http://localhost:8080
```

Change ports/passwords via `.env` (`WEB_PORT`, `DB_PASS`, `DB_ROOT_PASS`). Defaults are for local testing only.

## 🛠️ Manual install

PHP 8.3 + MariaDB/MySQL: copy `db.example.php` to `db.php`, fill in your database credentials, run migrations `migrations/000` → `060` in order, then serve the folder with any PHP web server.

## 📄 License

MIT — see [LICENSE](LICENSE).

---

# 🚑 Dispečink IZS MSK — simulátor operačního střediska

**▶️ Hraj online demo: https://dispecink.hondrazlab.fun**

Webová simulační hra dispečinku IZS na styl *112 Operator* pro Moravskoslezský kraj. Jsi dispečer operačního střediska — přijímáš textová tísňová volání, vyhodnocuješ je, vysíláš jednotky ZZS, HZS a PČR na 3D mapě, rozhoduješ o transportu do nemocnice a na konci směny dostaneš report se skóre.

## ✨ Funkce

- 📞 Příchozí textová tísňová volání s ručním vyhodnocením (místo, naléhavost P1–P4, indikace, signální přístup)
- 🗺️ 3D mapa (MapLibre GL + OpenFreeMap, 3D budovy a terén) s živým pohybem jednotek a trasami
- 🚑🚒🚓 Reálné stanice a jednotky MSK: 86 stanic, 153 jednotek, 11 nemocnic
- 👥 Multiplayer směny — každý hráč jedna složka (ZZS / HZS / PČR), zbytek doplní boti
- 📻 Textové rádio, operační log, provoz kolegů a botů
- 🏥 Rozhodnutí o transportu na místě a předání v nemocnici
- 🏆 Skóre směny, živý report a závěrečná známka
- ⏩ Rychlost simulace 1×–16×, provoz od nízkého po špičku, serverový tick (běží i bez prohlížeče)
- 🌍 **Přepínač CZ/EN**, výchozí jazyk podle prohlížeče
- 🖥️ Odlepená mapa pro druhý monitor
- ❓ Vestavěný tutoriál

## 🚀 Rychlý start (Docker)

```bash
git clone https://github.com/Hondraz/Dispecinksim.git
cd Dispecinksim
docker compose up -d --build
# počkej na dokončení instalace v: docker compose logs -f web
# otevři http://localhost:8080
```

Porty a hesla měň přes `.env` (`WEB_PORT`, `DB_PASS`, `DB_ROOT_PASS`). Výchozí hodnoty jsou jen pro lokální test.

## 📄 Licence

MIT — viz [LICENSE](LICENSE).
