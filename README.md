# Dispečink IZS MSK – Pre-release 0.1

První veřejná pre-release verze webové simulační hry dispečinku IZS pro Moravskoslezský kraj.

Tato verze obsahuje základní funkční jádro hry, multiplayer směny, bot dispečery, mapu, výjezdy jednotek a otevřenou strukturu projektu připravenou pro další vývoj.

## Hlavní funkce

- příchozí tísňová volání
- ruční vyhodnocení události
- vysílání jednotek ZZS / HZS / PČR
- přehled výjezdů s filtry
- bot dispečeři a provoz kolegů
- živý pohyb jednotek na mapě
- mapa přes Leaflet / OpenStreetMap
- možnost odlepit mapu do samostatného okna pro druhý monitor
- směny, přestávka, pokračování a ukončení směny
- zrychlení simulace
- rozhodnutí o transportu do nemocnice až po příjezdu jednotky na místo
- základní data pro stanice, jednotky, nemocnice a provoz v MSK

## Open-source úpravy

Tato release verze je očištěná pro veřejné použití:

- odstraněn produkční `db.php`
- přidán bezpečný `db.example.php`
- přidán `README.md`
- přidána MIT licence
- přidán `SECURITY.md`
- přidán `.gitignore`
- migrační soubory přesunuty do složky `migrations/`
- odstraněny testovací a opravné produkční soubory z web rootu

## Instalace

1. Zkopírujte `db.example.php` jako `db.php`.
2. Doplňte vlastní databázové údaje.
3. Spusťte migrační skripty ve složce `migrations/` podle číselného pořadí.
4. Otevřete `index.php` v prohlížeči.

## Upozornění

Toto je pre-release verze. Projekt je stále ve vývoji a některé funkce mohou být experimentální nebo vyžadovat další ladění.

Před nasazením do veřejného prostředí doporučuji zkontrolovat konfiguraci databáze, oprávnění souborů a odstranit nebo zabezpečit složku `migrations/`.

## Bezpečnost

Do veřejného repozitáře nepatří:

- `db.php`
- reálné databázové heslo
- export databáze
- produkční logy
- osobní data hráčů

Pokud byl někdy původní `db.php` nahrán mimo server, změňte heslo databázového uživatele.

## Licence

MIT License
