<!doctype html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <title>Dispečink IZS MSK</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
    <link rel="stylesheet" href="assets/css/style.css?v=ops-3d-1">
    <link rel="stylesheet" href="assets/css/safe_ui_extras.css?v=filters-bot-transport-1">
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <div class="brand">
            <strong>OPERAČNÍ STŘEDISKO IZS · MSK</strong>
            <span>Zdravotnické operační středisko · HZS · PČR · Moravskoslezský kraj</span>
        </div>

        <div class="sys-info">
            <div><label>Dispečer</label><strong id="playerInfo">nepřihlášen</strong></div>
            <div><label>Směna</label><strong id="shiftName">---</strong></div>
            <div><label>Čas</label><strong id="clock">--:--:--</strong></div>
            <div><label>Volné jednotky</label><strong id="freeUnits">0</strong></div>
            <div><label>Události</label><strong id="activeCases">0</strong></div>
            <div><label>Hovory</label><strong id="incomingCount">0</strong></div>
            <div><label>Online</label><strong id="onlinePlayers">0</strong></div>
        </div>

        <div class="controls safe-toolbar">
            <button class="btn green" data-start-shift>Začít směnu</button>
            <button class="btn orange" data-pause-shift>Přestávka</button>
            <button class="btn blue" data-resume-shift>Pokračovat</button>
            <button class="btn red" data-end-shift>Ukončit směnu</button>
            <button class="btn violet" data-change-center>Změnit středisko</button>
            <button class="btn cyan" data-detach-map>Odlepit mapu</button>
            <button class="btn cyan ghost" data-attach-map>Přilepit mapu</button>
            <button class="btn" data-open-help>❓ Nápověda</button>

            <label>Rychlost</label>
            <select data-speed-select>
                <option value="1">1×</option>
                <option value="2" selected>2×</option>
                <option value="4">4×</option>
                <option value="6">6×</option>
                <option value="8">8×</option>
                <option value="10">10×</option>
                <option value="16">16×</option>
            </select>

            <label>Provoz</label>
            <select data-call-load-select>
                <option value="low">nízký</option>
                <option value="normal">normální</option>
                <option value="high">zvýšený</option>
                <option value="peak">špička</option>
            </select>

            <span id="nextCallInfo">---</span>
        </div>
    </header>

    <main class="layout">
        <section class="left-panel">
            <section class="panel">
                <div class="panel-title">
                    <strong>Příchozí tísňová volání</strong>
                    <span>ruční vyhodnocení hovoru</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                        <tr>
                            <th>Čas</th>
                            <th>P</th>
                            <th>Text volajícího</th>
                            <th>Město</th>
                            <th>Akce</th>
                        </tr>
                        </thead>
                        <tbody id="incomingCallsBody">
                        <tr><td colspan="5" class="empty">Načítám...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel">
                <div class="panel-title">
                    <strong>Přehled výjezdů</strong>
                    <span class="incident-filterbar">
                        <button data-incident-filter="mine" class="active">Moje výjezdy</button>
                        <button data-incident-filter="shared">Společné IZS</button>
                        <button data-incident-filter="bots">Boti / kolegové</button>
                        <button data-incident-filter="all">Vše</button>
                    </span>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Čas</th>
                            <th>P</th>
                            <th>Indikace</th>
                            <th>Lokalita</th>
                            <th>Stav</th>
                            <th>Složky</th>
                            <th>Jednotky</th>
                            <th>Akce</th>
                        </tr>
                        </thead>
                        <tbody id="incidentsBody">
                        <tr><td colspan="9" class="empty">Načítám...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel">
                <div class="panel-title">
                    <strong>Provoz kolegů / botů</strong>
                    <span>živý provoz v kraji</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table small">
                        <thead>
                        <tr>
                            <th>Čas</th>
                            <th>Složka</th>
                            <th>Dispečer</th>
                            <th>Událost</th>
                            <th>Jednotka</th>
                            <th>Stav</th>
                        </tr>
                        </thead>
                        <tbody id="colleaguesBody">
                        <tr><td colspan="6" class="empty">Načítám...</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </section>

        <section class="right-panel">
            <section class="panel map-panel">
                <div class="panel-title">
                    <strong>Mapa oblasti MSK · 3D</strong>
                    <span>
                        <button class="safe-mini" data-detach-map>Odlepit</button>
                        <button class="safe-mini" data-attach-map>Přilepit</button>
                    </span>
                </div>
                <div id="map"></div>
            </section>

            <section class="bottom-grid">
                <section class="panel">
                    <div class="panel-title">
                        <strong>Jednotky</strong>
                        <span>stav a cíl</span>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table small">
                            <thead>
                            <tr>
                                <th>Volací znak</th>
                                <th>Složka</th>
                                <th>Typ</th>
                                <th>Stav</th>
                                <th>Cíl / stanice</th>
                            </tr>
                            </thead>
                            <tbody id="unitsBody">
                            <tr><td colspan="5" class="empty">Načítám...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="panel">
                    <div class="panel-title">
                        <strong>Skóre směny</strong>
                        <span>živý report</span>
                    </div>
                    <div id="shiftScoreBox" class="players-box">Zatím bez směny.</div>
                </section>

                <section class="panel">
                    <div class="panel-title">
                        <strong>Dispečeři online</strong>
                        <span>hráči a boti</span>
                    </div>
                    <div id="playersBox" class="players-box">Načítám...</div>
                </section>

                <section class="panel">
                    <div class="panel-title">
                        <strong>📻 Rádio / hovory</strong>
                        <span>textový provoz</span>
                    </div>
                    <div id="radioBox" class="event-log">Rádio je tiché.</div>
                </section>

                <section class="panel">
                    <div class="panel-title">
                        <strong>Operační log</strong>
                        <span>poslední události</span>
                    </div>
                    <div id="eventLog" class="event-log">Načítám...</div>
                </section>
            </section>
        </section>
    </main>
</div>

<div id="loginModal" class="modal-backdrop">
    <div class="modal-box login-box">
        <div class="modal-title emergency">
            <strong>Vstup do směny</strong>
        </div>
        <div class="modal-content-pad">
            <label>Jméno dispečera</label>
            <input id="loginName" placeholder="např. Erik">

            <label>Středisko</label>
            <select id="loginRole">
                <option value="ZZS">Dispečer ZZS</option>
                <option value="HZS">Dispečer HZS</option>
                <option value="PCR">Dispečer PČR</option>
            </select>

            <button id="loginButton" class="btn green full-width">Vstoupit do směny</button>
            <p class="hint">Hraješ jednu složku (ZZS / HZS / PČR), ostatní doplní kolegové a boti. Rádio i hovory jsou textové.</p>
        </div>
    </div>
</div>

<div id="centerSwitchModal" class="modal-backdrop">
    <div class="modal-box login-box">
        <div class="modal-title">
            <strong>Změnit středisko</strong>
            <button data-close-modal="centerSwitchModal">×</button>
        </div>
        <div class="modal-content-pad">
            <p class="hint">Středisko lze změnit až po ukončení směny, aby se nerozbily aktivní výjezdy.</p>

            <label>Jméno dispečera</label>
            <input id="switchName" placeholder="např. Erik">

            <label>Nové středisko</label>
            <select id="switchRole">
                <option value="ZZS">Dispečer ZZS</option>
                <option value="HZS">Dispečer HZS</option>
                <option value="PCR">Dispečer PČR</option>
            </select>

            <button class="btn violet full-width" data-confirm-center-switch>Změnit středisko</button>
        </div>
    </div>
</div>

<div id="helpModal" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-title">
            <strong>Jak hrát – tutoriál</strong>
            <button data-close-modal="helpModal">×</button>
        </div>
        <div class="modal-content-pad">
            <ol>
                <li><b>Přihlas se</b> jménem a vyber středisko (ZZS / HZS / PČR). Ovládáš jen jednotky své složky, ostatní řeší kolegové a boti.</li>
                <li><b>Začni směnu</b> tlačítkem „Začít směnu“. Příchozí tísňová volání se objeví vlevo nahoře a zazvoní.</li>
                <li><b>Vyhodnoť hovor</b> – klikni „Vyhodnotit“, doplň místo, naléhavost (P1 nejvyšší) a potřebné složky.</li>
                <li><b>Vyšli jednotku</b> – u výjezdu „Vybrat jednotku“, seznam je seřazený podle vzdálenosti. Jednotka se připraví, vyjede a jede po trase na mapě.</li>
                <li><b>Na místě</b> jednotka vyšetří pacienta a rozhodne o transportu. Když je transport nutný, klikni „Transport do nemocnice“.</li>
                <li><b>Ukonči událost</b> až po předání v nemocnici, nebo tlačítkem „Ukončit bez transportu“, když transport nutný není. Jednotka se pak vrací na základnu.</li>
                <li><b>Rychlost a provoz</b> měníš nahoře (1×–16×, nízký až špička). Simulace běží i bez otevřeného prohlížeče.</li>
                <li><b>Skóre</b> roste za ukončené události, transporty a rychlý dojezd. Na konci směny dostaneš report se známkou.</li>
            </ol>
            <button class="btn green full-width" data-close-modal="helpModal">Rozumím, hrát</button>
        </div>
    </div>
</div>

<div id="reportModal" class="modal-backdrop">
    <div class="modal-box">
        <div class="modal-title">
            <strong>Report směny</strong>
            <button data-close-modal="reportModal">×</button>
        </div>
        <div class="modal-content-pad" id="reportContent">—</div>
    </div>
</div>

<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="assets/js/i18n.js?v=cz-en-1"></script>
<script src="assets/js/app.js?v=filters-bot-transport-1"></script>
<script src="assets/js/safe_ui_extras.js?v=filters-bot-transport-1"></script>
<script src="assets/js/map3d.js?v=3d-1"></script>
</body>
</html>
