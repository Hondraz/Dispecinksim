<!doctype html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Odlepená mapa IZS MSK</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="assets/css/map_view.css?v=safe-extras-1">
</head>
<body>
<div class="map-shell">
    <header class="map-topbar">
        <div>
            <strong>DISPEČERSKÁ MAPA MSK</strong>
            <span>samostatné okno pro druhý monitor</span>
        </div>

        <div class="map-actions">
            <label><input type="checkbox" data-layer="stations" checked> Stanice</label>
            <label><input type="checkbox" data-layer="hospitals" checked> Nemocnice</label>
            <label><input type="checkbox" data-layer="units" checked> Jednotky</label>
            <label><input type="checkbox" data-layer="cases" checked> Události</label>
            <label><input type="checkbox" data-layer="routes" checked> Trasy</label>
            <button data-fit-all>Celý kraj</button>
            <button data-attach-back>Přilepit mapu zpět</button>
        </div>
    </header>

    <main id="detachedMap"></main>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/map_view.js?v=safe-extras-1"></script>
</body>
</html>
