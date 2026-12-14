<?php
// 000_install_schema.php – Instalace databáze hry Dispečink IZS MSK
// Verze: 0.2 opravená
// Open-source instalátor. Po spuštění na produkci nenechávej migrační soubory veřejně přístupné.

declare(strict_types=1);

require_once __DIR__ . '/../db.php';

header('Content-Type: text/html; charset=utf-8');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function t(string $name): string
{
    return table_name($name);
}

try {
    // Transakci zde nepoužíváme.
    // MySQL/MariaDB při CREATE TABLE provádí implicitní commit,
    // proto původně vznikala chyba: There is no active transaction.

    // =========================================================
    // 1) TABULKY
    // =========================================================

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('mesta') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nazev VARCHAR(120) NOT NULL UNIQUE,
            okres VARCHAR(80) NOT NULL,
            lat DECIMAL(10,8) NOT NULL,
            lng DECIMAL(11,8) NOT NULL,
            aktivni TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('stanice') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kod VARCHAR(30) NOT NULL UNIQUE,
            nazev VARCHAR(160) NOT NULL,
            mesto_id INT NULL,
            typ ENUM('ZZS','LZS','KOMBINOVANA') NOT NULL DEFAULT 'ZZS',
            lat DECIMAL(10,8) NOT NULL,
            lng DECIMAL(11,8) NOT NULL,
            aktivni TINYINT(1) NOT NULL DEFAULT 1,
            poznamka TEXT NULL,
            FOREIGN KEY (mesto_id) REFERENCES " . t('mesta') . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('nemocnice') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kod VARCHAR(30) NOT NULL UNIQUE,
            nazev VARCHAR(180) NOT NULL,
            mesto_id INT NULL,
            typ ENUM('FN','KRAJSKA','MESTSKA','OSTATNI') NOT NULL DEFAULT 'OSTATNI',
            urgent_prijem TINYINT(1) NOT NULL DEFAULT 1,
            trauma_centrum TINYINT(1) NOT NULL DEFAULT 0,
            lat DECIMAL(10,8) NOT NULL,
            lng DECIMAL(11,8) NOT NULL,
            aktivni TINYINT(1) NOT NULL DEFAULT 1,
            poznamka TEXT NULL,
            FOREIGN KEY (mesto_id) REFERENCES " . t('mesta') . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('smeny') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nazev VARCHAR(160) NOT NULL,
            typ_smeny ENUM('DENNI','NOCNI','VLASTNI') NOT NULL DEFAULT 'DENNI',
            cas_zacatku DATETIME NOT NULL,
            cas_konce DATETIME NULL,
            stav ENUM('AKTIVNI','PAUZA','UKONCENA') NOT NULL DEFAULT 'AKTIVNI',
            poznamka TEXT NULL,
            statistika_json LONGTEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('typy_pripadu') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            kod VARCHAR(40) NOT NULL UNIQUE,
            nazev VARCHAR(160) NOT NULL,
            kategorie VARCHAR(80) NOT NULL,
            priorita_default ENUM('P1','P2','P3','P4') NOT NULL DEFAULT 'P3',
            vyzaduje_lekare TINYINT(1) NOT NULL DEFAULT 0,
            transport_obvykle TINYINT(1) NOT NULL DEFAULT 1,
            popis TEXT NULL,
            aktivni TINYINT(1) NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('posadky') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            volaci_znak VARCHAR(60) NOT NULL UNIQUE,
            stanice_id INT NULL,
            typ_posadky ENUM('RZP','RLP','RV','LZZS') NOT NULL,
            aktualni_status TINYINT NOT NULL DEFAULT 1,
            pripad_id INT NULL,
            lat DECIMAL(10,8) NULL,
            lng DECIMAL(11,8) NULL,
            aktivni TINYINT(1) NOT NULL DEFAULT 1,
            poznamka TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (stanice_id) REFERENCES " . t('stanice') . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('pripady') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            smena_id INT NULL,
            typ_pripadu_id INT NULL,
            mesto_id INT NULL,
            nemocnice_id INT NULL,
            prirazena_posadka_id INT NULL,
            popis TEXT NOT NULL,
            adresa VARCHAR(200) NOT NULL,
            lat DECIMAL(10,8) NOT NULL,
            lng DECIMAL(11,8) NOT NULL,
            priorita ENUM('P1','P2','P3','P4') NOT NULL DEFAULT 'P3',
            stav ENUM(
                'NOVY',
                'CEKA_NA_POSADKU',
                'POSADKA_VYSLANA',
                'NA_CESTE',
                'ZASAH_NA_MISTE',
                'TRANSPORT',
                'V_NEMOCNICI',
                'UKONCENO',
                'ZRUSENO'
            ) NOT NULL DEFAULT 'NOVY',
            cas_vytvoreni DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            cas_prijeti DATETIME NULL,
            cas_vyslani DATETIME NULL,
            cas_na_miste DATETIME NULL,
            cas_transport DATETIME NULL,
            cas_ukonceni DATETIME NULL,
            poznamka TEXT NULL,
            FOREIGN KEY (smena_id) REFERENCES " . t('smeny') . "(id) ON DELETE SET NULL,
            FOREIGN KEY (typ_pripadu_id) REFERENCES " . t('typy_pripadu') . "(id) ON DELETE SET NULL,
            FOREIGN KEY (mesto_id) REFERENCES " . t('mesta') . "(id) ON DELETE SET NULL,
            FOREIGN KEY (nemocnice_id) REFERENCES " . t('nemocnice') . "(id) ON DELETE SET NULL,
            FOREIGN KEY (prirazena_posadka_id) REFERENCES " . t('posadky') . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('log_udalosti') . " (
            id INT AUTO_INCREMENT PRIMARY KEY,
            smena_id INT NULL,
            pripad_id INT NULL,
            posadka_id INT NULL,
            typ VARCHAR(60) NOT NULL,
            zprava TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (smena_id) REFERENCES " . t('smeny') . "(id) ON DELETE SET NULL,
            FOREIGN KEY (pripad_id) REFERENCES " . t('pripady') . "(id) ON DELETE SET NULL,
            FOREIGN KEY (posadka_id) REFERENCES " . t('posadky') . "(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS " . t('nastaveni_hry') . " (
            klic VARCHAR(80) PRIMARY KEY,
            hodnota TEXT NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // =========================================================
    // 2) POMOCNÉ FUNKCE
    // =========================================================

    function upsertCity(PDO $pdo, array $city): int
    {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('mesta') . " (nazev, okres, lat, lng)
            VALUES (:nazev, :okres, :lat, :lng)
            ON DUPLICATE KEY UPDATE
                okres = VALUES(okres),
                lat = VALUES(lat),
                lng = VALUES(lng),
                aktivni = 1
        ");
        $stmt->execute($city);

        $stmt = $pdo->prepare("SELECT id FROM " . t('mesta') . " WHERE nazev = ?");
        $stmt->execute([$city['nazev']]);

        return (int)$stmt->fetchColumn();
    }

    function upsertStation(PDO $pdo, array $station): int
    {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('stanice') . "
                (kod, nazev, mesto_id, typ, lat, lng, poznamka)
            VALUES
                (:kod, :nazev, :mesto_id, :typ, :lat, :lng, :poznamka)
            ON DUPLICATE KEY UPDATE
                nazev = VALUES(nazev),
                mesto_id = VALUES(mesto_id),
                typ = VALUES(typ),
                lat = VALUES(lat),
                lng = VALUES(lng),
                poznamka = VALUES(poznamka),
                aktivni = 1
        ");
        $stmt->execute($station);

        $stmt = $pdo->prepare("SELECT id FROM " . t('stanice') . " WHERE kod = ?");
        $stmt->execute([$station['kod']]);

        return (int)$stmt->fetchColumn();
    }

    function upsertHospital(PDO $pdo, array $hospital): int
    {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('nemocnice') . "
                (kod, nazev, mesto_id, typ, urgent_prijem, trauma_centrum, lat, lng, poznamka)
            VALUES
                (:kod, :nazev, :mesto_id, :typ, :urgent_prijem, :trauma_centrum, :lat, :lng, :poznamka)
            ON DUPLICATE KEY UPDATE
                nazev = VALUES(nazev),
                mesto_id = VALUES(mesto_id),
                typ = VALUES(typ),
                urgent_prijem = VALUES(urgent_prijem),
                trauma_centrum = VALUES(trauma_centrum),
                lat = VALUES(lat),
                lng = VALUES(lng),
                poznamka = VALUES(poznamka),
                aktivni = 1
        ");
        $stmt->execute($hospital);

        $stmt = $pdo->prepare("SELECT id FROM " . t('nemocnice') . " WHERE kod = ?");
        $stmt->execute([$hospital['kod']]);

        return (int)$stmt->fetchColumn();
    }

    function upsertCaseType(PDO $pdo, array $type): void
    {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('typy_pripadu') . "
                (kod, nazev, kategorie, priorita_default, vyzaduje_lekare, transport_obvykle, popis)
            VALUES
                (:kod, :nazev, :kategorie, :priorita_default, :vyzaduje_lekare, :transport_obvykle, :popis)
            ON DUPLICATE KEY UPDATE
                nazev = VALUES(nazev),
                kategorie = VALUES(kategorie),
                priorita_default = VALUES(priorita_default),
                vyzaduje_lekare = VALUES(vyzaduje_lekare),
                transport_obvykle = VALUES(transport_obvykle),
                popis = VALUES(popis),
                aktivni = 1
        ");
        $stmt->execute($type);
    }

    function upsertUnit(PDO $pdo, string $callSign, int $stationId, string $type, float $lat, float $lng, string $note = ''): void
    {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('posadky') . "
                (volaci_znak, stanice_id, typ_posadky, aktualni_status, lat, lng, poznamka)
            VALUES
                (:volaci_znak, :stanice_id, :typ_posadky, 1, :lat, :lng, :poznamka)
            ON DUPLICATE KEY UPDATE
                stanice_id = VALUES(stanice_id),
                typ_posadky = VALUES(typ_posadky),
                lat = VALUES(lat),
                lng = VALUES(lng),
                poznamka = VALUES(poznamka),
                aktivni = 1
        ");
        $stmt->execute([
            'volaci_znak' => $callSign,
            'stanice_id' => $stationId,
            'typ_posadky' => $type,
            'lat' => $lat,
            'lng' => $lng,
            'poznamka' => $note
        ]);
    }

    function setSetting(PDO $pdo, string $key, string $value): void
    {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('nastaveni_hry') . " (klic, hodnota)
            VALUES (:klic, :hodnota)
            ON DUPLICATE KEY UPDATE hodnota = VALUES(hodnota)
        ");
        $stmt->execute([
            'klic' => $key,
            'hodnota' => $value
        ]);
    }

    // =========================================================
    // 3) MĚSTA
    // =========================================================

    $cities = [
        ['nazev' => 'Ostrava', 'okres' => 'Ostrava-město', 'lat' => 49.8209226, 'lng' => 18.2625243],
        ['nazev' => 'Opava', 'okres' => 'Opava', 'lat' => 49.9386639, 'lng' => 17.9025700],
        ['nazev' => 'Hlučín', 'okres' => 'Opava', 'lat' => 49.8979420, 'lng' => 18.1919640],
        ['nazev' => 'Vítkov', 'okres' => 'Opava', 'lat' => 49.7744490, 'lng' => 17.7494150],
        ['nazev' => 'Bruntál', 'okres' => 'Bruntál', 'lat' => 49.9881760, 'lng' => 17.4646940],
        ['nazev' => 'Krnov', 'okres' => 'Bruntál', 'lat' => 50.0896710, 'lng' => 17.7038500],
        ['nazev' => 'Rýmařov', 'okres' => 'Bruntál', 'lat' => 49.9318340, 'lng' => 17.2714770],
        ['nazev' => 'Vrbno pod Pradědem', 'okres' => 'Bruntál', 'lat' => 50.1209530, 'lng' => 17.3831580],
        ['nazev' => 'Město Albrechtice', 'okres' => 'Bruntál', 'lat' => 50.1629390, 'lng' => 17.5748610],
        ['nazev' => 'Frýdek-Místek', 'okres' => 'Frýdek-Místek', 'lat' => 49.6819300, 'lng' => 18.3673220],
        ['nazev' => 'Frýdlant nad Ostravicí', 'okres' => 'Frýdek-Místek', 'lat' => 49.5928000, 'lng' => 18.3596700],
        ['nazev' => 'Třinec', 'okres' => 'Frýdek-Místek', 'lat' => 49.6776300, 'lng' => 18.6707800],
        ['nazev' => 'Jablunkov', 'okres' => 'Frýdek-Místek', 'lat' => 49.5767200, 'lng' => 18.7645800],
        ['nazev' => 'Karviná', 'okres' => 'Karviná', 'lat' => 49.8540050, 'lng' => 18.5416900],
        ['nazev' => 'Havířov', 'okres' => 'Karviná', 'lat' => 49.7798420, 'lng' => 18.4368810],
        ['nazev' => 'Český Těšín', 'okres' => 'Karviná', 'lat' => 49.7461310, 'lng' => 18.6261320],
        ['nazev' => 'Orlová', 'okres' => 'Karviná', 'lat' => 49.8452710, 'lng' => 18.4301130],
        ['nazev' => 'Bohumín', 'okres' => 'Karviná', 'lat' => 49.9040920, 'lng' => 18.3576660],
        ['nazev' => 'Nový Jičín', 'okres' => 'Nový Jičín', 'lat' => 49.5943750, 'lng' => 18.0102750],
        ['nazev' => 'Kopřivnice', 'okres' => 'Nový Jičín', 'lat' => 49.5994720, 'lng' => 18.1448020],
        ['nazev' => 'Frenštát pod Radhoštěm', 'okres' => 'Nový Jičín', 'lat' => 49.5483460, 'lng' => 18.2107850],
        ['nazev' => 'Bílovec', 'okres' => 'Nový Jičín', 'lat' => 49.7563900, 'lng' => 18.0158100],
        ['nazev' => 'Fulnek', 'okres' => 'Nový Jičín', 'lat' => 49.7127460, 'lng' => 17.9032030],
        ['nazev' => 'Odry', 'okres' => 'Nový Jičín', 'lat' => 49.6625530, 'lng' => 17.8308380],
        ['nazev' => 'Studénka', 'okres' => 'Nový Jičín', 'lat' => 49.7234400, 'lng' => 18.0785300],
        ['nazev' => 'Paskov', 'okres' => 'Frýdek-Místek', 'lat' => 49.7317900, 'lng' => 18.2903700],
    ];

    $cityIds = [];

    foreach ($cities as $city) {
        $cityIds[$city['nazev']] = upsertCity($pdo, $city);
    }

    // =========================================================
    // 4) STANICE – 30 STANOVIŠŤ
    // =========================================================

    $stations = [
        ['kod' => 'OVA-ZAB', 'nazev' => 'Výjezdová základna Ostrava-Zábřeh / LZS', 'mesto' => 'Ostrava', 'typ' => 'KOMBINOVANA', 'lat' => 49.7839000, 'lng' => 18.2281000],
        ['kod' => 'OVA-FIF', 'nazev' => 'Výjezdová základna Ostrava-Fifejdy', 'mesto' => 'Ostrava', 'typ' => 'ZZS', 'lat' => 49.8349000, 'lng' => 18.2769000],
        ['kod' => 'OVA-POR', 'nazev' => 'Výjezdová základna Ostrava-Poruba', 'mesto' => 'Ostrava', 'typ' => 'ZZS', 'lat' => 49.8256000, 'lng' => 18.1611000],
        ['kod' => 'OVA-JIH', 'nazev' => 'Výjezdová základna Ostrava-Jih', 'mesto' => 'Ostrava', 'typ' => 'ZZS', 'lat' => 49.7832000, 'lng' => 18.2467000],
        ['kod' => 'OVA-SLE', 'nazev' => 'Výjezdová základna Slezská Ostrava', 'mesto' => 'Ostrava', 'typ' => 'ZZS', 'lat' => 49.8354000, 'lng' => 18.3006000],

        ['kod' => 'OPA', 'nazev' => 'Výjezdová základna Opava', 'mesto' => 'Opava', 'typ' => 'ZZS', 'lat' => 49.9387000, 'lng' => 17.9026000],
        ['kod' => 'HLU', 'nazev' => 'Výjezdová základna Hlučín', 'mesto' => 'Hlučín', 'typ' => 'ZZS', 'lat' => 49.8979000, 'lng' => 18.1920000],
        ['kod' => 'VIT', 'nazev' => 'Výjezdová základna Vítkov', 'mesto' => 'Vítkov', 'typ' => 'ZZS', 'lat' => 49.7744000, 'lng' => 17.7494000],

        ['kod' => 'BRU', 'nazev' => 'Výjezdová základna Bruntál', 'mesto' => 'Bruntál', 'typ' => 'ZZS', 'lat' => 49.9882000, 'lng' => 17.4647000],
        ['kod' => 'KRN', 'nazev' => 'Výjezdová základna Krnov', 'mesto' => 'Krnov', 'typ' => 'ZZS', 'lat' => 50.0897000, 'lng' => 17.7039000],
        ['kod' => 'RYM', 'nazev' => 'Výjezdová základna Rýmařov', 'mesto' => 'Rýmařov', 'typ' => 'ZZS', 'lat' => 49.9318000, 'lng' => 17.2715000],
        ['kod' => 'VRB', 'nazev' => 'Výjezdová základna Vrbno pod Pradědem', 'mesto' => 'Vrbno pod Pradědem', 'typ' => 'ZZS', 'lat' => 50.1210000, 'lng' => 17.3832000],
        ['kod' => 'MAL', 'nazev' => 'Výjezdová základna Město Albrechtice', 'mesto' => 'Město Albrechtice', 'typ' => 'ZZS', 'lat' => 50.1629000, 'lng' => 17.5749000],

        ['kod' => 'FM', 'nazev' => 'Výjezdová základna Frýdek-Místek', 'mesto' => 'Frýdek-Místek', 'typ' => 'ZZS', 'lat' => 49.6819000, 'lng' => 18.3673000],
        ['kod' => 'FNO', 'nazev' => 'Výjezdová základna Frýdlant nad Ostravicí', 'mesto' => 'Frýdlant nad Ostravicí', 'typ' => 'ZZS', 'lat' => 49.5928000, 'lng' => 18.3597000],
        ['kod' => 'TRI', 'nazev' => 'Výjezdová základna Třinec', 'mesto' => 'Třinec', 'typ' => 'ZZS', 'lat' => 49.6776000, 'lng' => 18.6708000],
        ['kod' => 'JAB', 'nazev' => 'Výjezdová základna Jablunkov', 'mesto' => 'Jablunkov', 'typ' => 'ZZS', 'lat' => 49.5767000, 'lng' => 18.7646000],

        ['kod' => 'KAR', 'nazev' => 'Výjezdová základna Karviná', 'mesto' => 'Karviná', 'typ' => 'ZZS', 'lat' => 49.8540000, 'lng' => 18.5417000],
        ['kod' => 'HAV', 'nazev' => 'Výjezdová základna Havířov', 'mesto' => 'Havířov', 'typ' => 'ZZS', 'lat' => 49.7798000, 'lng' => 18.4369000],
        ['kod' => 'CTE', 'nazev' => 'Výjezdová základna Český Těšín', 'mesto' => 'Český Těšín', 'typ' => 'ZZS', 'lat' => 49.7461000, 'lng' => 18.6261000],
        ['kod' => 'ORL', 'nazev' => 'Výjezdová základna Orlová', 'mesto' => 'Orlová', 'typ' => 'ZZS', 'lat' => 49.8453000, 'lng' => 18.4301000],
        ['kod' => 'BOH', 'nazev' => 'Výjezdová základna Bohumín', 'mesto' => 'Bohumín', 'typ' => 'ZZS', 'lat' => 49.9041000, 'lng' => 18.3577000],

        ['kod' => 'NJ', 'nazev' => 'Výjezdová základna Nový Jičín', 'mesto' => 'Nový Jičín', 'typ' => 'ZZS', 'lat' => 49.5944000, 'lng' => 18.0103000],
        ['kod' => 'KOP', 'nazev' => 'Výjezdová základna Kopřivnice', 'mesto' => 'Kopřivnice', 'typ' => 'ZZS', 'lat' => 49.5995000, 'lng' => 18.1448000],
        ['kod' => 'FRE', 'nazev' => 'Výjezdová základna Frenštát pod Radhoštěm', 'mesto' => 'Frenštát pod Radhoštěm', 'typ' => 'ZZS', 'lat' => 49.5483000, 'lng' => 18.2108000],
        ['kod' => 'BIL', 'nazev' => 'Výjezdová základna Bílovec', 'mesto' => 'Bílovec', 'typ' => 'ZZS', 'lat' => 49.7564000, 'lng' => 18.0158000],
        ['kod' => 'FUL', 'nazev' => 'Výjezdová základna Fulnek', 'mesto' => 'Fulnek', 'typ' => 'ZZS', 'lat' => 49.7127000, 'lng' => 17.9032000],
        ['kod' => 'ODR', 'nazev' => 'Výjezdová základna Odry', 'mesto' => 'Odry', 'typ' => 'ZZS', 'lat' => 49.6626000, 'lng' => 17.8308000],
        ['kod' => 'STU', 'nazev' => 'Výjezdová základna Studénka', 'mesto' => 'Studénka', 'typ' => 'ZZS', 'lat' => 49.7234000, 'lng' => 18.0785000],
        ['kod' => 'PAS', 'nazev' => 'Výjezdová základna Paskov', 'mesto' => 'Paskov', 'typ' => 'ZZS', 'lat' => 49.7318000, 'lng' => 18.2904000],
    ];

    $stationData = [];

    foreach ($stations as $station) {
        $station['mesto_id'] = $cityIds[$station['mesto']];
        $station['poznamka'] = 'Herní realistický model pro simulátor směny.';
        unset($station['mesto']);

        $stationId = upsertStation($pdo, $station);

        $stationData[$station['kod']] = [
            'id' => $stationId,
            'lat' => (float)$station['lat'],
            'lng' => (float)$station['lng']
        ];
    }

    // =========================================================
    // 5) NEMOCNICE
    // =========================================================

    $hospitals = [
        ['kod' => 'FNO', 'nazev' => 'Fakultní nemocnice Ostrava', 'mesto' => 'Ostrava', 'typ' => 'FN', 'urgent_prijem' => 1, 'trauma_centrum' => 1, 'lat' => 49.8263000, 'lng' => 18.1610000],
        ['kod' => 'MN-O', 'nazev' => 'Městská nemocnice Ostrava', 'mesto' => 'Ostrava', 'typ' => 'MESTSKA', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.8350000, 'lng' => 18.2769000],
        ['kod' => 'SNO', 'nazev' => 'Slezská nemocnice v Opavě', 'mesto' => 'Opava', 'typ' => 'KRAJSKA', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.9446000, 'lng' => 17.9028000],
        ['kod' => 'BRU-N', 'nazev' => 'Nemocnice Bruntál', 'mesto' => 'Bruntál', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.9911000, 'lng' => 17.4656000],
        ['kod' => 'KRN-N', 'nazev' => 'Sdružené zdravotnické zařízení Krnov', 'mesto' => 'Krnov', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 50.0864000, 'lng' => 17.6989000],
        ['kod' => 'FM-N', 'nazev' => 'Nemocnice ve Frýdku-Místku', 'mesto' => 'Frýdek-Místek', 'typ' => 'KRAJSKA', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.6909000, 'lng' => 18.3547000],
        ['kod' => 'TRI-N', 'nazev' => 'Nemocnice Třinec', 'mesto' => 'Třinec', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.6778000, 'lng' => 18.6701000],
        ['kod' => 'KAR-N', 'nazev' => 'Karvinská hornická nemocnice', 'mesto' => 'Karviná', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.8596000, 'lng' => 18.5440000],
        ['kod' => 'HAV-N', 'nazev' => 'Nemocnice Havířov', 'mesto' => 'Havířov', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.7843000, 'lng' => 18.4383000],
        ['kod' => 'NJ-N', 'nazev' => 'Nemocnice AGEL Nový Jičín', 'mesto' => 'Nový Jičín', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.5919000, 'lng' => 18.0086000],
        ['kod' => 'BIL-N', 'nazev' => 'Nemocnice Bílovec', 'mesto' => 'Bílovec', 'typ' => 'OSTATNI', 'urgent_prijem' => 1, 'trauma_centrum' => 0, 'lat' => 49.7580000, 'lng' => 18.0180000],
    ];

    foreach ($hospitals as $hospital) {
        $hospital['mesto_id'] = $cityIds[$hospital['mesto']];
        $hospital['poznamka'] = 'Transportní cíl pro herní simulaci.';
        unset($hospital['mesto']);

        upsertHospital($pdo, $hospital);
    }

    // =========================================================
    // 6) TYPY PŘÍPADŮ
    // =========================================================

    $caseTypes = [
        ['kod' => 'KPR', 'nazev' => 'Náhlá zástava oběhu', 'kategorie' => 'Interní', 'priorita_default' => 'P1', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Bezvědomí, nedýchá normálně, zahájena resuscitace.'],
        ['kod' => 'BOL_HRUD', 'nazev' => 'Bolest na hrudi', 'kategorie' => 'Interní', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Podezření na akutní koronární syndrom.'],
        ['kod' => 'DUSNOST', 'nazev' => 'Dušnost', 'kategorie' => 'Interní', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Výrazné dýchací obtíže.'],
        ['kod' => 'CMP', 'nazev' => 'Podezření na CMP', 'kategorie' => 'Neurologie', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 0, 'transport_obvykle' => 1, 'popis' => 'Porucha řeči, hybnosti nebo vědomí.'],
        ['kod' => 'DN', 'nazev' => 'Dopravní nehoda', 'kategorie' => 'Trauma', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Dopravní nehoda se zraněním osoby.'],
        ['kod' => 'URAZ', 'nazev' => 'Úraz', 'kategorie' => 'Trauma', 'priorita_default' => 'P3', 'vyzaduje_lekare' => 0, 'transport_obvykle' => 1, 'popis' => 'Úraz končetiny, pád, řezné poranění.'],
        ['kod' => 'PAD_VYSKA', 'nazev' => 'Pád z výšky', 'kategorie' => 'Trauma', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Podezření na závažné poranění.'],
        ['kod' => 'BEZVEDOMI', 'nazev' => 'Bezvědomí', 'kategorie' => 'Interní', 'priorita_default' => 'P1', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Pacient nereaguje, dýchání nejasné nebo zachované.'],
        ['kod' => 'KOLAPS', 'nazev' => 'Kolapsový stav', 'kategorie' => 'Interní', 'priorita_default' => 'P3', 'vyzaduje_lekare' => 0, 'transport_obvykle' => 1, 'popis' => 'Krátkodobá porucha vědomí, slabost.'],
        ['kod' => 'INTOX', 'nazev' => 'Intoxikace', 'kategorie' => 'Toxikologie', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Alkohol, léky, chemikálie nebo neznámá látka.'],
        ['kod' => 'PSY', 'nazev' => 'Psychická krize', 'kategorie' => 'Psychiatrie', 'priorita_default' => 'P3', 'vyzaduje_lekare' => 0, 'transport_obvykle' => 1, 'popis' => 'Agrese, suicidální myšlenky, panická ataka.'],
        ['kod' => 'POROD', 'nazev' => 'Porod / komplikace v těhotenství', 'kategorie' => 'Gynekologie', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Probíhající porod nebo komplikace.'],
        ['kod' => 'DITETE', 'nazev' => 'Dítě v ohrožení', 'kategorie' => 'Pediatrie', 'priorita_default' => 'P2', 'vyzaduje_lekare' => 1, 'transport_obvykle' => 1, 'popis' => 'Závažný stav u dítěte.'],
        ['kod' => 'TEPLOTA', 'nazev' => 'Horečka / zhoršení stavu', 'kategorie' => 'Interní', 'priorita_default' => 'P4', 'vyzaduje_lekare' => 0, 'transport_obvykle' => 0, 'popis' => 'Méně urgentní stav, vhodné pro nižší prioritu.'],
    ];

    foreach ($caseTypes as $caseType) {
        upsertCaseType($pdo, $caseType);
    }

    // =========================================================
    // 7) POSÁDKY – 60 VOZIDEL / SKUPIN
    // =========================================================

    $unitPlan = [
        'OVA-ZAB' => ['RZP' => 1, 'RV' => 1, 'LZZS' => 1],
        'OVA-FIF' => ['RZP' => 2, 'RLP' => 1],
        'OVA-POR' => ['RZP' => 3, 'RV' => 1],
        'OVA-JIH' => ['RZP' => 2, 'RLP' => 1],
        'OVA-SLE' => ['RZP' => 1],

        'OPA' => ['RZP' => 2, 'RLP' => 1, 'RV' => 1],
        'HLU' => ['RZP' => 1, 'RV' => 1],
        'VIT' => ['RZP' => 1],

        'BRU' => ['RZP' => 1, 'RLP' => 1, 'RV' => 1],
        'KRN' => ['RZP' => 1, 'RLP' => 1, 'RV' => 1],
        'RYM' => ['RZP' => 1],
        'VRB' => ['RZP' => 1],
        'MAL' => ['RZP' => 1],

        'FM' => ['RZP' => 2, 'RLP' => 1, 'RV' => 1],
        'FNO' => ['RZP' => 1],
        'TRI' => ['RZP' => 1, 'RLP' => 1],
        'JAB' => ['RZP' => 1],

        'KAR' => ['RZP' => 2, 'RLP' => 1],
        'HAV' => ['RZP' => 2, 'RLP' => 1],
        'CTE' => ['RZP' => 2],
        'ORL' => ['RZP' => 1],
        'BOH' => ['RZP' => 1],

        'NJ' => ['RZP' => 1, 'RLP' => 1],
        'KOP' => ['RZP' => 1],
        'FRE' => ['RZP' => 1, 'RLP' => 1, 'RV' => 1],
        'BIL' => ['RZP' => 1],
        'FUL' => ['RZP' => 1, 'RV' => 1],
        'ODR' => ['RZP' => 1],
        'STU' => ['RZP' => 1],
        'PAS' => ['RZP' => 1],
    ];

    foreach ($unitPlan as $stationCode => $types) {
        $station = $stationData[$stationCode];

        foreach ($types as $type => $count) {
            for ($i = 1; $i <= $count; $i++) {
                if ($type === 'LZZS') {
                    $callSign = 'KRYŠTOF 05';
                } else {
                    $callSign = 'MSK-' . $stationCode . '-' . $type . '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
                }

                upsertUnit(
                    $pdo,
                    $callSign,
                    $station['id'],
                    $type,
                    $station['lat'],
                    $station['lng'],
                    'Fiktivní volací znak pro herní simulaci.'
                );
            }
        }
    }

    // =========================================================
    // 8) AKTIVNÍ SMĚNA
    // =========================================================

    $stmt = $pdo->query("SELECT COUNT(*) FROM " . t('smeny') . " WHERE stav = 'AKTIVNI'");
    $activeShiftCount = (int)$stmt->fetchColumn();

    if ($activeShiftCount === 0) {
        $stmt = $pdo->prepare("
            INSERT INTO " . t('smeny') . "
                (nazev, typ_smeny, cas_zacatku, stav, poznamka, statistika_json)
            VALUES
                (:nazev, :typ_smeny, NOW(), 'AKTIVNI', :poznamka, :statistika_json)
        ");

        $stmt->execute([
            'nazev' => 'Denní směna ZZS MSK',
            'typ_smeny' => 'DENNI',
            'poznamka' => 'Automaticky vytvořená úvodní směna.',
            'statistika_json' => json_encode([
                'prijate_pripady' => 0,
                'ukoncene_pripady' => 0,
                'prumer_dojezd_min' => null
            ], JSON_UNESCAPED_UNICODE)
        ]);

        $shiftId = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare("
            INSERT INTO " . t('log_udalosti') . "
                (smena_id, typ, zprava)
            VALUES
                (:smena_id, 'SYSTEM', :zprava)
        ");

        $stmt->execute([
            'smena_id' => $shiftId,
            'zprava' => 'Byla založena první aktivní směna dispečinku.'
        ]);
    }

    // =========================================================
    // 9) NASTAVENÍ HRY
    // =========================================================

    setSetting($pdo, 'nazev_hry', 'Dispečink MSK');
    setSetting($pdo, 'kraj', 'Moravskoslezský kraj');
    setSetting($pdo, 'rezim_hry', 'směnový dispečerský simulátor');
    setSetting($pdo, 'ekonomika', 'vypnuto');
    setSetting($pdo, 'model_dat', 'Herní realistický model inspirovaný veřejnými podklady.');
    setSetting($pdo, 'pocet_stanic_model', '30');
    setSetting($pdo, 'pocet_posadek_model', '60');
    setSetting($pdo, 'map_center_lat', '49.8209226');
    setSetting($pdo, 'map_center_lng', '18.2625243');
    setSetting($pdo, 'map_zoom', '9');

    // =========================================================
    // 10) SOUHRN
    // =========================================================

    $summary = [];

    foreach (['mesta', 'stanice', 'nemocnice', 'posadky', 'typy_pripadu', 'smeny'] as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM " . t($table));
        $summary[$table] = (int)$stmt->fetchColumn();
    }

    ?>
    <!doctype html>
    <html lang="cs">
    <head>
        <meta charset="utf-8">
        <title>Instalace Dispečink MSK</title>
        <style>
            body {
                margin: 0;
                padding: 40px;
                background: #07111f;
                color: #e9f2ff;
                font-family: Arial, sans-serif;
            }

            .box {
                max-width: 900px;
                margin: auto;
                background: #0e1b2d;
                border: 1px solid #244263;
                border-radius: 14px;
                padding: 28px;
                box-shadow: 0 10px 30px rgba(0,0,0,.35);
            }

            h1 {
                margin-top: 0;
                color: #7ee787;
            }

            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }

            td, th {
                border-bottom: 1px solid #244263;
                padding: 10px;
                text-align: left;
            }

            .warn {
                margin-top: 20px;
                padding: 14px;
                border-radius: 10px;
                background: #3a2507;
                color: #ffd28a;
            }

            .ok {
                color: #7ee787;
                font-weight: bold;
            }

            code {
                background: #111827;
                padding: 3px 6px;
                border-radius: 5px;
            }
        </style>
    </head>
    <body>
    <div class="box">
        <h1>Instalace dokončena</h1>

        <p class="ok">Databázový základ hry Dispečink MSK byl úspěšně vytvořen.</p>

        <table>
            <tr>
                <th>Tabulka</th>
                <th>Počet záznamů</th>
            </tr>

            <?php foreach ($summary as $table => $count): ?>
                <tr>
                    <td><?= e(DB_PREFIX . $table) ?></td>
                    <td><?= e((string)$count) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="warn">
            <strong>Důležité:</strong><br>
            Po kontrole instalace smaž nebo přejmenuj soubor <code>install.php</code>,
            aby ho nemohl spouštět nikdo cizí.
        </div>

        <p>Další krok bude vytvořit <code>index.php</code>, mapu, panel posádek a API pro směnu.</p>
    </div>
    </body>
    </html>
    <?php

} catch (Throwable $e) {
    http_response_code(500);

    echo '<!doctype html>';
    echo '<html lang="cs">';
    echo '<head>';
    echo '<meta charset="utf-8">';
    echo '<title>Chyba instalace</title>';
    echo '</head>';
    echo '<body>';
    echo '<h1>Chyba instalace</h1>';
    echo '<pre>' . e($e->getMessage()) . '</pre>';
    echo '</body>';
    echo '</html>';
}