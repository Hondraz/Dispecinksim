let map;
let layers = {};
let lastData = null;
let layerVisibility = {
    stations: true,
    hospitals: true,
    units: true,
    cases: true,
    routes: true
};

document.addEventListener("DOMContentLoaded", () => {
    initMap();
    bindActions();
    loadState();

    setInterval(loadState, 2500);
});

function initMap() {
    map = L.map("detachedMap", { zoomControl: true }).setView([49.8209226, 18.2625243], 9);

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap"
    }).addTo(map);

    layers.routes = L.layerGroup().addTo(map);
    layers.stations = L.layerGroup().addTo(map);
    layers.hospitals = L.layerGroup().addTo(map);
    layers.units = L.layerGroup().addTo(map);
    layers.cases = L.layerGroup().addTo(map);

    setTimeout(() => map.invalidateSize(), 300);
}

function bindActions() {
    document.querySelectorAll("[data-layer]").forEach(input => {
        input.addEventListener("change", () => {
            layerVisibility[input.dataset.layer] = input.checked;
            renderMap(lastData);
        });
    });

    document.querySelector("[data-fit-all]")?.addEventListener("click", fitAll);

    document.querySelector("[data-attach-back]")?.addEventListener("click", () => {
        localStorage.setItem("izs_map_detached", "0");

        try {
            if (window.opener && !window.opener.closed) {
                window.opener.focus();
            }
        } catch (e) {}

        window.close();
    });

    localStorage.setItem("izs_map_detached", "1");
}

async function loadState() {
    try {
        const token = getToken();
        const url = token
            ? `api/get_state.php?player_token=${encodeURIComponent(token)}`
            : "api/get_state.php";

        const response = await fetch(url, { cache: "no-store" });
        const data = await response.json();

        if (!data.success) return;

        lastData = data;
        renderMap(data);
    } catch (error) {
        console.error("Chyba mapy:", error);
    }
}

function getToken() {
    const params = new URLSearchParams(location.search);
    return params.get("player_token") || localStorage.getItem("izs_player_token") || "";
}

function renderMap(data) {
    if (!map || !data) return;

    Object.values(layers).forEach(layer => layer.clearLayers());

    const signalCases = new Set();

    (data.cases || []).forEach(item => {
        const signal =
            Number(item.signalni_pristup || 0) === 1 ||
            Number(item.signalni_jizda || 0) === 1 ||
            String(item.signal || "0") === "1";

        if (signal) signalCases.add(Number(item.id));
    });

    if (layerVisibility.routes) {
        (data.units || []).forEach(unit => {
            if (!shouldShowVehicleMarker(unit)) return;

            if (unit.route_geometry && unit.movement_type && unit.movement_type !== "NONE") {
                try {
                    const points = JSON.parse(unit.route_geometry);
                    if (Array.isArray(points) && points.length > 1) {
                        L.polyline(points, {
                            color: routeColor(unit),
                            weight: 4,
                            opacity: 0.72,
                            dashArray: unit.typ_posadky === "LZZS" ? "8,8" : null
                        }).addTo(layers.routes);
                    }
                } catch (error) {}
            }
        });
    }

    if (layerVisibility.stations) {
        (data.stations || []).forEach(station => {
            if (!station.lat || !station.lng) return;

            L.circleMarker([Number(station.lat), Number(station.lng)], {
                radius: station.typ === "HZS" || station.typ === "PCR" ? 5 : 4,
                color: stationColor(station.typ),
                fillColor: stationColor(station.typ),
                fillOpacity: 0.92,
                weight: 1
            })
            .bindPopup(`<strong>${esc(station.nazev)}</strong><br>${esc(station.mesto_nazev || "")}<br>Typ: ${esc(station.typ)}`)
            .addTo(layers.stations);
        });
    }

    if (layerVisibility.hospitals) {
        (data.hospitals || []).forEach(hospital => {
            if (!hospital.lat || !hospital.lng) return;

            L.circleMarker([Number(hospital.lat), Number(hospital.lng)], {
                radius: 7,
                color: "#008f3a",
                fillColor: "#22a356",
                fillOpacity: 0.95,
                weight: 1
            })
            .bindPopup(`<strong>${esc(hospital.nazev)}</strong><br>${esc(hospital.mesto_nazev || "")}<br>Stav: ${esc(hospital.stav_prijmu || "běžný")}`)
            .addTo(layers.hospitals);
        });
    }

    if (layerVisibility.units) {
        (data.units || []).forEach(unit => {
            if (!shouldShowVehicleMarker(unit)) return;
            if (!unit.lat || !unit.lng) return;

            L.marker([Number(unit.lat), Number(unit.lng)], {
                icon: vehicleIcon(unit, signalCases)
            })
            .bindPopup(`<strong>${esc(unit.volaci_znak)}</strong><br>Složka: ${esc(unit.slozka || "ZZS")}<br>Typ: ${esc(unit.typ_jednotky || unit.typ_posadky)}<br>Stav: ${esc(statusName(unit.aktualni_status))}<br>${esc(movementText(unit) || unit.target_label || "")}`)
            .addTo(layers.units);
        });
    }

    if (layerVisibility.cases) {
        (data.cases || []).forEach(item => {
            if (!item.lat || !item.lng) return;

            const markerClass = "case-" + String(item.priorita || "P3").toLowerCase();

            L.marker([Number(item.lat), Number(item.lng)], {
                icon: divIcon(markerClass, item.priorita || "P?")
            })
            .bindPopup(`<strong>${esc(item.manual_indikace || item.typ_nazev || "Událost")}</strong><br>Priorita: ${esc(item.priorita || "")}<br>Stav: ${esc(item.stav || "")}<br>${esc(item.adresa || "")}`)
            .addTo(layers.cases);
        });
    }
}

function fitAll() {
    if (!lastData) return;

    const points = [];

    ["stations", "hospitals", "units", "cases"].forEach(type => {
        (lastData[type] || []).forEach(item => {
            if (item.lat && item.lng) points.push([Number(item.lat), Number(item.lng)]);
        });
    });

    if (points.length) {
        map.fitBounds(points, { padding: [35, 35] });
    }
}

function shouldShowVehicleMarker(unit) {
    const status = Number(unit.aktualni_status);
    return [3, 4, 5, 6, 7].includes(status);
}

function vehicleIcon(unit, signalCases) {
    const role = unit.slozka || "ZZS";
    const type = unit.typ_jednotky || unit.typ_posadky || "";
    const status = Number(unit.aktualni_status || 0);
    const caseId = Number(unit.pripad_id || 0);
    const isSignal = caseId && signalCases.has(caseId) && [3, 5, 7].includes(status);

    let symbol = "🚑";
    if (role === "HZS") symbol = "🚒";
    else if (role === "PCR") symbol = "🚓";
    else if (type === "LZZS") symbol = "🚁";
    else if (type === "RV") symbol = "🚗";

    let bg = "#ffd400";
    let border = "#111";

    if (role === "HZS") {
        bg = "#e22b1f";
        border = "#7a0000";
    } else if (role === "PCR") {
        bg = "#d7e7ff";
        border = "#0057b8";
    } else if (type === "LZZS") {
        bg = "#d7ecff";
        border = "#0057b8";
    } else if (type === "RV") {
        bg = "#fff1a6";
    }

    const blinkClass = isSignal ? "vrz-blink vrz-ring" : "";

    return L.divIcon({
        className: blinkClass,
        html: `<div style="width:30px;height:30px;border-radius:4px;background:${bg};border:2px solid ${border};display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 2px 5px rgba(0,0,0,.45);">${symbol}</div>`,
        iconSize: [30, 30],
        iconAnchor: [15, 15]
    });
}

function divIcon(cssClass, text) {
    return L.divIcon({
        className: "",
        html: `<div class="map-marker ${cssClass}">${esc(text)}</div>`,
        iconSize: [26, 26],
        iconAnchor: [13, 13]
    });
}

function routeColor(unit) {
    const role = unit.slozka || "ZZS";
    if (role === "HZS") return "#d12b1f";
    if (role === "PCR") return "#1d5fd1";
    if (unit.typ_posadky === "LZZS") return "#0066ff";
    return "#7f3ff2";
}

function stationColor(type) {
    if (type === "HZS") return "#d12b1f";
    if (type === "PCR") return "#1d5fd1";
    if (type === "KOMBINOVANA") return "#7f3ff2";
    return "#1f65c2";
}

function movementText(unit) {
    const status = Number(unit.aktualni_status);

    if (unit.movement_type && unit.movement_type !== "NONE") {
        const target = unit.target_label || "";
        if (status === 2) return "výjezd za " + countdown(unit.planned_departure_at) + " → " + target;
        return "ETA " + countdown(unit.route_ends_at) + " → " + target;
    }

    return "";
}

function countdown(value) {
    if (!value) return "--";
    const timestamp = new Date(String(value).replace(" ", "T")).getTime();
    if (Number.isNaN(timestamp)) return "--";

    const seconds = Math.max(0, Math.round((timestamp - Date.now()) / 1000));
    const minutes = Math.floor(seconds / 60);
    const restSeconds = seconds % 60;

    return minutes + ":" + String(restSeconds).padStart(2, "0");
}

function statusName(status) {
    const names = {
        1: "Volná",
        2: "Příprava",
        3: "Na cestě",
        4: "Na místě",
        5: "Transport",
        6: "V nemocnici",
        7: "Návrat",
        8: "Mimo provoz"
    };

    return names[Number(status)] || "Neznámý";
}

function esc(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}
