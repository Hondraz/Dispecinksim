# Security Policy

## Citlivé soubory

Do veřejného repozitáře nikdy nepatří:

- `db.php`
- reálné databázové heslo
- produkční logy
- export databáze
- soubory s osobními údaji hráčů

Použij `db.example.php` jako šablonu a skutečný `db.php` drž pouze na serveru.

## Pokud uniklo heslo

Pokud byl někdy zveřejněn původní `db.php`, okamžitě změň heslo databázového uživatele a zneplatni staré přístupy.
