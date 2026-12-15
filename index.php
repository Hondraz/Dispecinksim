<?php declare(strict_types=1); ?><!doctype html>
<html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dispečink PČR MSK</title><link rel="icon" href="assets/icon.svg">
<link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
<link rel="stylesheet" href="assets/css/pcr.css?v=7"></head><body>
<header>
 <div class="brand">🚓 <b data-i="title">Dispečink PČR MSK</b><span data-i="subtitle">Operační středisko Policie ČR · Moravskoslezský kraj</span></div>
 <div class="headinfo" id="headInfo"></div>
 <div class="headbtns"><button id="langBtn">EN</button><button id="soundBtn">🔊</button>
 <button id="helpBtn" data-i="help">Nápověda</button><button id="logoutBtn" class="hidden" data-i="logout">Odhlásit</button></div>
</header>
<section id="authView" class="center"><div class="card">
 <h1 data-i="title">Dispečink PČR MSK</h1>
 <p data-i="intro">Jsi operační důstojník Policie ČR pro Moravskoslezský kraj. Přijímej hovory, vysílej hlídky, lustruj osoby a vozidla, vyhlašuj pátrání a spolupracuj s kolegy podle okresů.</p>
 <div class="tabs"><button data-tab="login" class="active" data-i="login">Přihlášení</button><button data-tab="register" data-i="register">Registrace</button></div>
 <form id="loginForm"><label data-i="nickOrEmail">Nick nebo e-mail</label><input name="login" required>
  <label data-i="password">Heslo</label><input name="password" type="password" required>
  <button class="primary" data-i="login">Přihlášení</button></form>
 <form id="registerForm" class="hidden"><label>Nick</label><input name="nick" required minlength="3">
  <label>E-mail</label><input name="email" type="email" required>
  <label data-i="password">Heslo</label><input name="password" type="password" required minlength="8">
  <button class="primary" data-i="register">Registrace</button></form>
 <form id="verifyForm" class="hidden"><p data-i="verifyInfo">Poslali jsme ti ověřovací kód na e-mail. Zadej ho:</p>
  <label>E-mail</label><input name="email" type="email" required>
  <label data-i="code">Kód</label><input name="code" inputmode="numeric" required>
  <button class="primary" data-i="verify">Ověřit</button>
  <button type="button" id="resendBtn" data-i="resend">Poslat kód znovu</button></form>
 <p id="authMsg" class="msg"></p><h3 data-i="leaderboard">Žebříček</h3><div id="leaderboard"></div>
</div></section>
<section id="lobbyView" class="center hidden"><div class="card wide">
 <h2 id="welcome"></h2><div id="profileBox"></div>
 <h3 data-i="continueShift">Pokračovat v rozehrané směně</h3><div id="myShifts"></div>
 <h3 data-i="newShift">Nová směna</h3>
 <form id="createForm" class="grid">
  <label><span data-i="district">Tvůj okres</span><select name="district" id="districtSel"></select></label>
  <label><span data-i="season">Roční období</span><select name="season">
   <option value="spring" data-i="spring">Jaro</option><option value="summer" data-i="summer">Léto</option>
   <option value="autumn" selected data-i="autumn">Podzim</option><option value="winter" data-i="winter">Zima</option></select></label>
  <label><span data-i="weatherMode">Počasí</span><select name="weather_mode">
   <option value="dynamic" data-i="dynamic">Dynamické</option><option value="fixed" data-i="fixed">Pevné</option></select></label>
  <label><span data-i="weather">Počasí (pevné)</span><select name="weather">
   <option value="clear" data-i="clear">Jasno</option><option value="rain" data-i="rain">Déšť</option>
   <option value="storm" data-i="storm">Bouřka</option><option value="snow" data-i="snow">Sníh</option>
   <option value="ice" data-i="ice">Náledí</option><option value="fog" data-i="fog">Mlha</option></select></label>
  <label><span data-i="startHour">Začátek směny (hodina)</span><input name="start_hour" type="number" min="0" max="23" value="8"></label>
  <label><span data-i="startDow">Den v týdnu</span><select name="start_dow">
   <option value="1">Pondělí / Monday</option><option value="2">Úterý / Tuesday</option>
   <option value="3">Středa / Wednesday</option><option value="4">Čtvrtek / Thursday</option>
   <option value="5" selected>Pátek / Friday</option><option value="6">Sobota / Saturday</option>
   <option value="7">Neděle / Sunday</option></select></label>
  <button class="primary" data-i="startShift">Začít směnu</button></form>
 <h3 data-i="joinShift">Připojit se ke směně kolegy</h3>
 <form id="joinForm" class="grid"><label><span data-i="inviteCode">Invite kód</span><input name="invite_code" required></label>
  <label><span data-i="district">Tvůj okres</span><select name="district" id="districtSel2"></select></label>
  <button class="primary" data-i="join">Připojit</button></form>
 <p id="lobbyMsg" class="msg"></p><h3 data-i="leaderboard">Žebříček</h3><div id="leaderboard2"></div>
</div></section>
<main id="gameView" class="hidden">
 <aside id="left">
  <div class="panel"><h3>📞 <span data-i="calls">Hovory a události</span></h3><div id="incidents"></div></div>
  <div class="panel support-panel hidden" id="supportPanel"><h3>🤝 <span data-i="supportQueue">Žádosti o jednotku z tvého okresu</span></h3><div id="supportQueue"></div></div>
  <div class="panel backup-panel hidden" id="backupPanel"><h3>🆘 <span data-i="backupQueue">Žádosti o posily</span></h3><div id="backupQueue"></div></div>
  <div class="panel check-panel hidden" id="checkPanel"><h3>🪪 <span data-i="checkQueue">Žádosti o lustraci</span></h3><div id="checkQueue"></div></div>
  <div class="panel"><h3>🚓 <span data-i="units">Jednotky</span></h3>
   <select id="unitFilter"><option value="">Vše / All</option></select><div id="units"></div></div>
 </aside>
 <section id="mapWrap"><div id="map"></div><div id="shiftBar"></div></section>
 <aside id="right">
  <div class="panel detail-panel"><h3 data-i="detail">Detail události</h3><div id="detail"></div></div>
  <div class="panel radio-panel"><h3>📻 <span data-i="radio">Rádio</span></h3><div id="radio" class="feed"></div></div>
  <div class="panel chat-panel"><h3>💬 <span data-i="chat">Chat operačních</span></h3><div id="chat" class="feed"></div>
   <form id="chatForm"><input name="message" maxlength="500" placeholder="…"><button>➤</button></form></div>
  <div class="panel players-panel"><h3>👥 <span data-i="players">Operační</span></h3><div id="players"></div></div>
 </aside>
</main>
<div id="modal" class="hidden"><div class="card"><div id="modalBody"></div><button id="modalClose" class="primary">OK</button></div></div>
<script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
<script src="assets/js/pcr.js?v=10"></script>
</body></html>
