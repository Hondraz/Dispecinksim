// 3D mapa ve stylu 112 Operator: MapLibre GL + OpenFreeMap (bez API klíče),
// 3D budovy (fill-extrusion) a terén (AWS terrarium elevation tiles).
// Přepisuje initMap/renderMap z app.js, data i logika hry zůstávají.
let mapReady = false, mapMarkers = [], pendingState = null;

function initMap() {
    const el = document.getElementById('map');
    if (!el) return;
    if (typeof maplibregl === 'undefined') {
        el.innerHTML = '<div style="padding:20px;color:#e5eefb">3D mapa se nenačetla (chybí připojení k internetu).</div>';
        return;
    }
    map = new maplibregl.Map({
        container: 'map',
        style: 'https://tiles.openfreemap.org/styles/dark',
        center: [18.2625, 49.8209], // Ostrava / MSK
        zoom: 10.2,
        pitch: 55,
        bearing: -15,
        maxPitch: 75,
        attributionControl: { compact: true }
    });
    map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-right');
    map.addControl(new maplibregl.ScaleControl({ unit: 'metric' }));

    map.on('load', () => {
        // 3D terén
        try {
            map.addSource('terrain-dem', {
                type: 'raster-dem',
                tiles: ['https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png'],
                encoding: 'terrarium',
                tileSize: 256,
                maxzoom: 15
            });
            map.setTerrain({ source: 'terrain-dem', exaggeration: 1.3 });
            map.addLayer({
                id: 'hillshade', type: 'hillshade', source: 'terrain-dem',
                paint: { 'hillshade-exaggeration': 0.35 }
            });
        } catch (e) { console.warn('terrain', e); }

        // 3D budovy z OpenFreeMap vektorových dlaždic
        try {
            const layers = map.getStyle().layers || [];
            const labelLayer = layers.find(l => l.type === 'symbol')?.id;
            const buildingLayer = layers.find(l => l['source-layer'] === 'building' && l.source);
            if (buildingLayer && !map.getLayer('buildings-3d')) {
                map.addLayer({
                    id: 'buildings-3d',
                    type: 'fill-extrusion',
                    source: buildingLayer.source,
                    'source-layer': 'building',
                    minzoom: 13,
                    paint: {
                        'fill-extrusion-color': ['interpolate', ['linear'], ['coalesce', ['get', 'render_height'], 10],
                            0, '#2b3a52', 20, '#3d5478', 50, '#5b7ca8'],
                        'fill-extrusion-height': ['interpolate', ['linear'], ['zoom'],
                            13, 0, 15, ['coalesce', ['get', 'render_height'], 10]],
                        'fill-extrusion-base': ['coalesce', ['get', 'render_min_height'], 0],
                        'fill-extrusion-opacity': 0.9
                    }
                }, labelLayer);
            }
        } catch (e) { console.warn('buildings', e); }

        // Vrstvy hry: trasy, stanice, nemocnice
        map.addSource('routes', { type: 'geojson', data: emptyFC() });
        map.addLayer({
            id: 'routes-line', type: 'line', source: 'routes',
            layout: { 'line-cap': 'round', 'line-join': 'round' },
            paint: {
                'line-color': ['get', 'color'],
                'line-width': 4,
                'line-opacity': 0.85
            }
        });
        map.addSource('stations', { type: 'geojson', data: emptyFC() });
        map.addLayer({
            id: 'stations-circle', type: 'circle', source: 'stations',
            paint: {
                'circle-radius': 5,
                'circle-color': ['get', 'color'],
                'circle-stroke-color': '#0b1426',
                'circle-stroke-width': 1.5,
                'circle-opacity': 0.95
            }
        });
        map.addSource('hospitals', { type: 'geojson', data: emptyFC() });
        map.addLayer({
            id: 'hospitals-circle', type: 'circle', source: 'hospitals',
            paint: {
                'circle-radius': 7,
                'circle-color': '#22a356',
                'circle-stroke-color': '#eafff2',
                'circle-stroke-width': 2
            }
        });
        for (const layer of ['stations-circle', 'hospitals-circle']) {
            map.on('click', layer, e => {
                const f = e.features && e.features[0];
                if (f) new maplibregl.Popup().setLngLat(e.lngLat).setHTML(f.properties.popup).addTo(map);
            });
            map.on('mouseenter', layer, () => map.getCanvas().style.cursor = 'pointer');
            map.on('mouseleave', layer, () => map.getCanvas().style.cursor = '');
        }

        mapReady = true;
        if (pendingState) { renderMap(pendingState); pendingState = null; }
    });
}

function emptyFC() { return { type: 'FeatureCollection', features: [] }; }
function pointFeature(lng, lat, props) {
    return { type: 'Feature', geometry: { type: 'Point', coordinates: [lng, lat] }, properties: props };
}

function renderMap(d) {
    if (!map || typeof maplibregl === 'undefined') return;
    if (!mapReady) { pendingState = d; return; }

    // Trasy jednotek
    const routes = [];
    (d.units || []).forEach(u => {
        if (!showUnit(u) || !u.route_geometry || !u.movement_type || u.movement_type === 'NONE') return;
        try {
            const pts = JSON.parse(u.route_geometry);
            if (Array.isArray(pts) && pts.length > 1) {
                routes.push({
                    type: 'Feature',
                    geometry: { type: 'LineString', coordinates: pts.map(p => [Number(p[1]), Number(p[0])]) },
                    properties: { color: routeColor(u) }
                });
            }
        } catch (e) {}
    });
    map.getSource('routes')?.setData({ type: 'FeatureCollection', features: routes });

    map.getSource('stations')?.setData({
        type: 'FeatureCollection',
        features: (d.stations || []).map(s => pointFeature(Number(s.lng), Number(s.lat), {
            color: stationColor(s.typ),
            popup: `<b>${esc(s.nazev)}</b><br>${esc(s.mesto_nazev || '')}<br>${esc(s.typ)}`
        }))
    });
    map.getSource('hospitals')?.setData({
        type: 'FeatureCollection',
        features: (d.hospitals || []).map(h => pointFeature(Number(h.lng), Number(h.lat), {
            popup: `<b>🏥 ${esc(h.nazev)}</b>`
        }))
    });

    // Markery jednotek a případů (HTML, jako v 112 Operator)
    mapMarkers.forEach(m => m.remove());
    mapMarkers = [];
    (d.units || []).forEach(u => {
        if (!showUnit(u) || !u.lat || !u.lng) return;
        const el = document.createElement('div');
        el.className = 'unit-marker-3d';
        el.innerHTML = `<span>${ico(u.slozka || 'ZZS', u.typ_posadky)}</span><small>${esc(u.volaci_znak)}</small>`;
        el.style.borderColor = routeColor(u);
        const marker = new maplibregl.Marker({ element: el })
            .setLngLat([Number(u.lng), Number(u.lat)])
            .setPopup(new maplibregl.Popup({ offset: 18 }).setHTML(
                `<b>${esc(u.volaci_znak)}</b><br>${role(u.slozka || 'ZZS')} / ${esc(u.typ_jednotky || u.typ_posadky)}<br>${esc(statusNames[u.aktualni_status] || '')}<br>${esc(movement(u) || '')}`))
            .addTo(map);
        mapMarkers.push(marker);
    });
    (d.cases || []).forEach(c => {
        if (!c.lat || !c.lng) return;
        const el = document.createElement('div');
        el.className = 'case-marker-3d case-' + pclass(c.priorita);
        el.textContent = c.priorita || '!';
        el.title = c.adresa || '';
        el.addEventListener('click', () => { if (typeof openDetail === 'function') openDetail(c.id); });
        const marker = new maplibregl.Marker({ element: el })
            .setLngLat([Number(c.lng), Number(c.lat)])
            .setPopup(new maplibregl.Popup({ offset: 16 }).setHTML(
                `<b>${esc(c.manual_indikace || c.typ_nazev || 'Událost')}</b><br>${esc(c.adresa || '')}<br>${esc(caseStatus[c.stav] || c.stav)}`))
            .addTo(map);
        mapMarkers.push(marker);
    });
}

// Přelet kamery na případ (112 Operator styl) – volitelné z detailu.
function flyToCase(c) {
    if (map && mapReady && c && c.lat && c.lng) {
        map.flyTo({ center: [Number(c.lng), Number(c.lat)], zoom: 14.5, pitch: 60, duration: 1400 });
    }
}
