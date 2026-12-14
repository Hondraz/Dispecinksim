let map,stationLayer,hospitalLayer,unitLayer,caseLayer,routeLayer;
let state={stations:[],hospitals:[],units:[],cases:[],players:[],bots:[],logs:[],settings:{},stats:{},shift:null};
let player=null, token=localStorage.getItem('izs_player_token')||'', seenCalls=new Set(), audio=false, incidentFilter=localStorage.getItem('izs_incident_filter')||'mine', transportDecisionPending=new Set();
const statusNames={1:'Volná',2:'Příprava',3:'Na cestě',4:'Na místě',5:'Transport',6:'V nemocnici',7:'Návrat',8:'Mimo provoz'};
const caseStatus={NOVY:'Nový hovor',CEKA_NA_POSADKU:'Čeká na jednotky',POSADKA_VYSLANA:'Jednotky vyslány',NA_CESTE:'Na cestě',ZASAH_NA_MISTE:'Na místě',TRANSPORT:'Transport',V_NEMOCNICI:'V nemocnici',UKONCENO:'Ukončeno',ZRUSENO:'Zrušeno'};

document.addEventListener('DOMContentLoaded',()=>{initMap();ensureModals();initActions();initLogin();clock();loadStored();loadState(true);runTick();setInterval(clock,1000);setInterval(playerPing,8000);setInterval(async()=>{try{await runTick()}catch(e){console.error(e)}try{await botTick()}catch(e){console.error(e)}try{await botCallTick()}catch(e){console.error(e)}try{await loadState(false)}catch(e){console.error(e)}},3000)});
function initMap(){if(!document.getElementById('map'))return;map=L.map('map',{zoomControl:true}).setView([49.8209226,18.2625243],9);L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap'}).addTo(map);routeLayer=L.layerGroup().addTo(map);stationLayer=L.layerGroup().addTo(map);hospitalLayer=L.layerGroup().addTo(map);unitLayer=L.layerGroup().addTo(map);caseLayer=L.layerGroup().addTo(map)}
function initLogin(){document.getElementById('loginButton')?.addEventListener('click',login);document.getElementById('loginName').value=localStorage.getItem('izs_player_name')||'';document.getElementById('loginRole').value=localStorage.getItem('izs_player_role')||'ZZS';if(token)hide('loginModal');else show('loginModal')}
function loadStored(){let n=localStorage.getItem('izs_player_name'),r=localStorage.getItem('izs_player_role');if(token&&n&&r){player={jmeno:n,role:r,token};renderPlayer()}}
async function login(){let n=document.getElementById('loginName').value.trim(),r=document.getElementById('loginRole').value;if(!n){alert('Zadej jméno.');return}let res=await post('api/player_login.php',{jmeno:n,role:r,token});if(!res.success){alert(res.message||'Přihlášení selhalo.');return}player=res.player;token=res.token;localStorage.setItem('izs_player_token',token);localStorage.setItem('izs_player_name',player.jmeno);localStorage.setItem('izs_player_role',player.role);hide('loginModal');renderPlayer();loadState(true)}
function renderPlayer(){setText('playerInfo',player?`${player.jmeno} / ${role(player.role)}`:'nepřihlášen')}
async function playerPing(){if(token)try{await post('api/player_ping.php',{token})}catch(e){}}
function clock(){setText('clock',new Date().toLocaleTimeString('cs-CZ'))}
async function get(url){let sep=url.includes('?')?'&':'?';let u=token?`${url}${sep}player_token=${encodeURIComponent(token)}`:url;let r=await fetch(u,{cache:'no-store'});return r.json()}
async function post(url,data={}){if(token&&!data.player_token)data.player_token=token;let r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});return r.json()}
async function loadState(){try{let d=await get('api/get_state.php');if(!d.success){console.error(d);return}state=d;renderTop(d);renderCalls(d);renderIncidents(d);renderUnits(d);renderPlayers(d);renderColleagues(d);renderLog(d);renderScore(d);renderRadio(d);renderMap(d);detectCalls(d);autoTransportDecision(d);updateIncidentFilterButtons()}catch(e){console.error(e)}}
async function runTick(){try{let d=await get('api/tick.php');if(d.created){flash();ring()}}catch(e){console.error('tick',e)}}
async function botTick(){try{await get('api/bot_tick.php')}catch(e){console.error('bot',e)}}
async function botCallTick(){try{await get('api/bot_call_tick.php')}catch(e){console.error('bot_call',e)}}
function renderTop(d){renderPlayer();setText('shiftName',d.shift?d.shift.nazev:'Bez směny');setText('freeUnits',d.stats?.free_units||0);setText('activeCases',d.stats?.active_cases||0);setText('incomingCount',d.stats?.incoming_calls||0);setText('onlinePlayers',d.stats?.online_players||0);let paused=String(d.settings?.simulation_paused||'0')==='1';setText('nextCallInfo',!d.shift?'Směna není aktivní':paused||d.shift.stav==='PAUZA'?'Příjem volání pozastaven':'Příjem tísňových volání aktivní');let s=document.querySelector('[data-speed-select]');if(s&&d.settings?.movement_time_factor)s.value=d.settings.movement_time_factor;let l=document.querySelector('[data-call-load-select]');if(l&&d.settings?.call_load)l.value=d.settings.call_load}
function renderCalls(d){let b=document.getElementById('incomingCallsBody'),calls=d.cases.filter(c=>c.stav==='NOVY');if(!b)return;if(!calls.length){b.innerHTML='<tr><td colspan="5">Žádný příchozí hovor.</td></tr>';return}b.innerHTML=calls.map(c=>`<tr class="incoming-row"><td>${ftime(c.cas_vytvoreni)}</td><td><span class="priority ${pclass(c.priorita)}">${esc(c.priorita)}</span></td><td title="${esc(c.caller_text||c.popis||'')}">${esc(c.caller_text||c.popis||'')}</td><td>${esc(c.mesto_nazev||'')}</td><td><button class="ok" data-open-call="${c.id}">Vyhodnotit</button></td></tr>`).join('')}
function renderIncidents(d){
let b=document.getElementById('incidentsBody');
let all=(d.cases||[]).filter(c=>c.stav!=='NOVY');
let inc=filterIncidents(all);
if(!b)return;
if(!inc.length){b.innerHTML='<tr><td colspan="9" class="empty">Žádný výjezd pro zvolený filtr.</td></tr>';return}
b.innerHTML=inc.map(c=>{
    let us=getUnits(c,d.units);
    let ut=us.length?us.map(u=>`${u.volaci_znak} / ${u.slozka||'ZZS'}`).join(', '):'—';
    return `<tr class="incident-${pclass(c.priorita)}" data-case-detail="${c.id}">
        <td>${c.id}</td>
        <td>${ftime(c.cas_vytvoreni)}</td>
        <td><span class="priority ${pclass(c.priorita)}">${esc(c.priorita)}</span></td>
        <td>${esc(c.manual_indikace||c.typ_nazev||'Událost')}${transportBadge(c)}</td>
        <td title="${esc(c.adresa||'')}">${esc(c.adresa||'')}</td>
        <td>${esc(caseStatus[c.stav]||c.stav)}</td>
        <td>${tags(c)}</td>
        <td title="${esc(ut)}">${esc(ut)}</td>
        <td>${actions(c,us)}</td>
    </tr>`;
}).join('');
}
function filterIncidents(rows){
    return rows.filter(c=>{
        let mine=canControl(c);
        let comps=[Number(c.vyzaduje_zzs)===1,Number(c.vyzaduje_hzs)===1,Number(c.vyzaduje_pcr)===1].filter(Boolean).length;
        let hasBot=(c.components||[]).some(x=>x.bot_jmeno||x.obsluhuje_bot_id);
        if(incidentFilter==='mine') return mine;
        if(incidentFilter==='shared') return mine&&comps>1;
        if(incidentFilter==='bots') return !mine||hasBot;
        if(incidentFilter==='all') return true;
        return mine;
    });
}
function updateIncidentFilterButtons(){
    document.querySelectorAll('[data-incident-filter]').forEach(btn=>{
        btn.classList.toggle('active', btn.dataset.incidentFilter===incidentFilter);
    });
}
function transportBadge(c){
    let d=String(c.transport_decision||'');
    if(d==='NUTNY') return `<div class="transport-badge need">Transport doporučen${c.nemocnice_nazev?' → '+esc(c.nemocnice_nazev):''}</div>`;
    if(d==='NENI_NUTNY') return `<div class="transport-badge none">Bez transportu</div>`;
    if(c.stav==='ZASAH_NA_MISTE'&&Number(c.vyzaduje_zzs)===1) return `<div class="transport-badge wait">Jednotka vyhodnocuje transport…</div>`;
    return '';
}
function actions(c,us){
let h='';
if(canControl(c))h+=`<button class="action-btn primary" data-open-unit-modal="${c.id}">Vybrat jednotku</button>`;
let scene=us.some(u=>Number(u.aktualni_status)===4&&(u.slozka||'ZZS')==='ZZS');
let hosp=us.some(u=>Number(u.aktualni_status)===6);
let decision=String(c.transport_decision||'');
if(scene&&player?.role==='ZZS'){
    if(!decision||decision==='NEURCENO'){
        h+=`<button class="action-btn soft" data-decide-transport="${c.id}">Vyhodnocení transportu</button>`;
    } else if(decision==='NUTNY'){
        h+=`<button class="action-btn transport" data-case-transport="${c.id}">Transport do nemocnice</button>`;
    } else if(decision==='NENI_NUTNY'){
        h+=`<button class="action-btn red" data-finish-case="${c.id}">Ukončit bez transportu</button>`;
    }
}
if(hosp)h+=`<button class="action-btn red" data-finish-case="${c.id}">Ukončit</button>`;
h+=`<button class="action-btn detail" data-case-detail-button="${c.id}">Detail</button>`;
return h;
}
function canControl(c){if(!player)return false;return player.role==='ZZS'&&Number(c.vyzaduje_zzs)===1||player.role==='HZS'&&Number(c.vyzaduje_hzs)===1||player.role==='PCR'&&Number(c.vyzaduje_pcr)===1}
function tags(c){let comps=c.components||[];let arr=comps.length?comps.map(x=>[x.slozka,x.stav,x.hrac_jmeno||x.bot_jmeno||'']):[['ZZS',c.vyzaduje_zzs?'CEKA':'', ''],['HZS',c.vyzaduje_hzs?'CEKA':'',''],['PCR',c.vyzaduje_pcr?'CEKA':'','']].filter(x=>x[1]);return `<span class="tags">${arr.map(x=>`<span class="${x[1]==='VYSLANO'||x[1]==='UKONCENO'?'done':'wait'}" title="${esc(x[2])}">${role(x[0])}</span>`).join('')}</span>`}
function renderUnits(d){let b=document.getElementById('unitsBody');if(!b)return;let units=[...(d.units||[])].sort((a,b)=>((a.slozka||'ZZS')===(player?.role||'')?0:1)-((b.slozka||'ZZS')===(player?.role||'')?0:1)||String(a.volaci_znak).localeCompare(String(b.volaci_znak)));b.innerHTML=units.map(u=>{let st=Number(u.aktualni_status),cls=st===1?'free':st===2?'wait':st===8?'off':'busy';return `<tr><td>${ico(u.slozka||'ZZS',u.typ_posadky)} ${esc(u.volaci_znak)}</td><td>${role(u.slozka||'ZZS')}</td><td>${esc(u.typ_jednotky||u.typ_posadky)}</td><td><span class="status ${cls}">${esc(statusNames[st]||'')}</span></td><td>${movement(u)||esc(u.stanice_kod||u.stanice_nazev||'')}</td></tr>`}).join('')}
function renderPlayers(d){let box=document.getElementById('playersBox');if(!box)return;let p=(d.players||[]).map(x=>`<span class="player ${Number(x.online)===1?'online':''}">${esc(x.jmeno)} / ${role(x.role)}</span>`).join('')||'Nikdo online';let bot=(d.bots||[]).map(x=>`<span class="player">${esc(x.jmeno)} / BOT ${role(x.role)}</span>`).join('');box.innerHTML=p+'<hr>'+bot}
function renderLog(d){let e=document.getElementById('eventLog');if(!e)return;e.innerHTML=(d.logs||[]).map(l=>`<div class="logline"><time>${esc(l.created_at)}</time> <b>${esc(l.hrac_jmeno||l.bot_jmeno||l.role||'')}</b> ${esc(l.zprava)}</div>`).join('')||'Log je prázdný.'}

function renderColleagues(d){
let b=document.getElementById('colleaguesBody')||document.getElementById('colleagueEventsBody');
if(!b)return;
let rows=(d.cases||[]).filter(c=>{
    let mine=false;
    if(player){
        mine=(player.role==='ZZS'&&Number(c.vyzaduje_zzs)===1)||
             (player.role==='HZS'&&Number(c.vyzaduje_hzs)===1)||
             (player.role==='PCR'&&Number(c.vyzaduje_pcr)===1);
    }
    return c.stav!=='NOVY'&&!mine;
});
if(!rows.length){
    b.innerHTML='<tr><td colspan="6" class="empty">Zatím žádný provoz kolegů / botů.</td></tr>';
    return;
}
b.innerHTML=rows.slice(0,30).map(c=>{
    let comps=c.components||[];
    let who=(comps.find(x=>x.bot_jmeno||x.hrac_jmeno)||{});
    let units=getUnits(c,d.units||state.units||[]);
    let unitText=units.length?units.map(u=>u.volaci_znak).join(', '):'—';
    let slozka=c.primarni_slozka||((Number(c.vyzaduje_hzs)===1)?'HZS':(Number(c.vyzaduje_pcr)===1?'PCR':'ZZS'));
    let stav=units.length?(statusNames[units[0].aktualni_status]||''):(caseStatus[c.stav]||c.stav);
    return `<tr>
        <td>${ftime(c.cas_vytvoreni)}</td>
        <td>${role(slozka)}</td>
        <td>${esc(who.hrac_jmeno||who.bot_jmeno||c.zpracovava_hrac_jmeno||'BOT')}</td>
        <td title="${esc(c.adresa||'')}">${esc(c.manual_indikace||c.typ_nazev||'Událost')}</td>
        <td title="${esc(unitText)}">${esc(unitText)}</td>
        <td>${esc(stav)}</td>
    </tr>`;
}).join('');
}
function renderStats(d){let box=document.getElementById('shiftStatsBox');if(!box)return;let cases=d.cases||[],bot=(d.logs||[]).filter(l=>l.bot_id).length,human=(d.logs||[]).filter(l=>l.hrac_id).length,izs=cases.filter(c=>Number(c.vyzaduje_hzs)===1||Number(c.vyzaduje_pcr)===1).length;box.innerHTML=`Aktivní události: <b>${cases.filter(c=>c.stav!=='NOVY').length}</b><br>Společné IZS: <b>${izs}</b><br>Akce hráčů: <b>${human}</b><br>Akce botů: <b>${bot}</b>`}

function renderMap(d){if(!map)return;routeLayer.clearLayers();stationLayer.clearLayers();hospitalLayer.clearLayers();unitLayer.clearLayers();caseLayer.clearLayers();d.units.forEach(u=>{if(!showUnit(u))return;if(u.route_geometry&&u.movement_type&&u.movement_type!=='NONE'){try{let pts=JSON.parse(u.route_geometry);if(Array.isArray(pts)&&pts.length>1)L.polyline(pts,{color:routeColor(u),weight:4,opacity:.72,dashArray:u.typ_posadky==='LZZS'?'8,8':null}).addTo(routeLayer)}catch(e){}}});d.stations.forEach(s=>{let m=L.circleMarker([Number(s.lat),Number(s.lng)],{radius:5,color:stationColor(s.typ),fillColor:stationColor(s.typ),fillOpacity:.9,weight:1});m.bindPopup(`<b>${esc(s.nazev)}</b><br>${esc(s.mesto_nazev||'')}<br>${esc(s.typ)}`);stationLayer.addLayer(m)});d.hospitals.forEach(h=>{let m=L.circleMarker([Number(h.lat),Number(h.lng)],{radius:6,color:'#008f3a',fillColor:'#22a356',fillOpacity:.95,weight:1});m.bindPopup(`<b>${esc(h.nazev)}</b>`);hospitalLayer.addLayer(m)});d.units.forEach(u=>{if(!showUnit(u)||!u.lat||!u.lng)return;let m=L.marker([Number(u.lat),Number(u.lng)],{icon:vehicleIcon(u)});m.bindPopup(`<b>${esc(u.volaci_znak)}</b><br>${role(u.slozka||'ZZS')} / ${esc(u.typ_jednotky||u.typ_posadky)}<br>${esc(statusNames[u.aktualni_status]||'')}<br>${esc(movement(u)||'')}`);unitLayer.addLayer(m)});d.cases.forEach(c=>{let m=L.marker([Number(c.lat),Number(c.lng)],{icon:divIcon('case-'+pclass(c.priorita),c.priorita)});m.bindPopup(`<b>${esc(c.manual_indikace||c.typ_nazev||'Událost')}</b><br>${esc(c.adresa||'')}<br>${tags(c)}`);caseLayer.addLayer(m)})}
function ensureModals(){['unitModal','caseModal','callModal'].forEach(id=>{if(!document.getElementById(id)){document.body.insertAdjacentHTML('beforeend',`<div id="${id}" class="modal"><div class="box large"><h2>${id==='unitModal'?'Výběr jednotek':id==='callModal'?'Tísňový hovor – ruční vyhodnocení':'Detail události'} <button style="float:right" data-close-modal="${id}">×</button></h2><div id="${id}Content"></div></div></div>`)}})}
function openCall(c){let x=document.getElementById('callModalContent');x.innerHTML=`<div class="calltext">${esc(c.caller_text||c.popis||'')}</div><label>Místo</label><input id="evalPlace" value="${esc(c.adresa||'')}"><label>Naléhavost</label><select id="evalPriority"><option>P1</option><option>P2</option><option selected>P3</option><option>P4</option></select><label>Indikace</label><input id="evalIndication" value="${esc(c.typ_nazev||'')}"><label>Poznámka</label><textarea id="evalNote"></textarea><label><input type="checkbox" id="evalSignal"> Signální přístup</label><p><label><input type="checkbox" id="evalZZS" checked> ZZS</label><label><input type="checkbox" id="evalHZS" ${Number(c.vyzaduje_hzs)===1?'checked':''}> HZS</label><label><input type="checkbox" id="evalPCR" ${Number(c.vyzaduje_pcr)===1?'checked':''}> PČR</label></p><button class="ok" data-evaluate-call="${c.id}">Uložit vyhodnocení</button>`;document.getElementById('evalPriority').value=c.priorita||'P3';show('callModal')}
function openUnits(id){let c=state.cases.find(x=>Number(x.id)===Number(id)),x=document.getElementById('unitModalContent');if(!c||!player)return;let units=state.units.filter(u=>Number(u.aktualni_status)===1&&(u.slozka||'ZZS')===player.role).sort((a,b)=>dist(a,c)-dist(b,c));if(!units.length){x.innerHTML=`<p>Nemáš volnou jednotku pro roli ${role(player.role)}.</p>`;show('unitModal');return}x.innerHTML=`<p><b>Místo:</b> ${esc(c.adresa||'')}<br><b>Indikace:</b> ${esc(c.manual_indikace||c.typ_nazev||'')}</p><table class="unit-choice"><thead><tr><th>Vozidlo</th><th>Složka</th><th>Typ</th><th>Vzdušnou čarou</th><th>Akce</th></tr></thead><tbody>${units.map(u=>`<tr><td>${ico(u.slozka||'ZZS',u.typ_posadky)} ${esc(u.volaci_znak)}</td><td>${role(u.slozka||'ZZS')}</td><td>${esc(u.typ_jednotky||u.typ_posadky)}</td><td>${dist(u,c).toFixed(1).replace('.',',')} km</td><td><button data-send-unit="${u.id}" data-case-id="${c.id}">Vyslat</button></td></tr>`).join('')}</tbody></table>`;show('unitModal')}
function openDetail(id){
let c=state.cases.find(x=>Number(x.id)===Number(id)),x=document.getElementById('caseModalContent');
if(!c)return;
post('api/lock_case.php',{case_id:id});
let us=getUnits(c,state.units);
let transportInfo=detailTransport(c,us);
x.innerHTML=`<p><b>Volající:</b> ${esc(c.caller_text||c.popis||'')}</p>
${transportInfo}
<table class="detail-table">
<tr><th>ID</th><td>${c.id}</td></tr>
<tr><th>Indikace</th><td>${esc(c.manual_indikace||c.typ_nazev||'')}</td></tr>
<tr><th>Priorita</th><td>${esc(c.priorita||'')}</td></tr>
<tr><th>Stav</th><td>${esc(caseStatus[c.stav]||c.stav)}</td></tr>
<tr><th>Místo</th><td>${esc(c.adresa||'')}</td></tr>
<tr><th>Složky</th><td>${tags(c)}</td></tr>
<tr><th>Poznámka</th><td>${esc(c.manual_poznamka||'—')}</td></tr>
<tr><th>Jednotky</th><td>${us.length?us.map(u=>`${ico(u.slozka||'ZZS',u.typ_posadky)} ${esc(u.volaci_znak)} / ${esc(statusNames[u.aktualni_status]||'')}`).join('<br>'):'žádná'}</td></tr>
</table>
<div class="detail-actions">${actions(c,us)}</div>
<h3>Vyžádat složku</h3>
<div class="detail-actions">
<button class="action-btn detail" data-request-service="${c.id}" data-service="ZZS">ZZS</button>
<button class="action-btn detail" data-request-service="${c.id}" data-service="HZS">HZS</button>
<button class="action-btn detail" data-request-service="${c.id}" data-service="PCR">PČR</button>
</div>`;
show('caseModal');
}
function detailTransport(c,us){
let scene=us.some(u=>Number(u.aktualni_status)===4&&(u.slozka||'ZZS')==='ZZS');
let d=String(c.transport_decision||'');
if(d==='NUTNY')return `<div class="transport-decision need"><b>Rozhodnutí jednotky na místě:</b> Transport nutný.<br><b>Doporučená nemocnice:</b> ${esc(c.nemocnice_nazev||'nejbližší vhodná nemocnice')}<br><span>${esc(c.transport_note||'Pacient bude předán do nemocnice.')}</span></div>`;
if(d==='NENI_NUTNY')return `<div class="transport-decision none"><b>Rozhodnutí jednotky na místě:</b> Transport není nutný.<br><span>${esc(c.transport_note||'Pacient ošetřen na místě / ponechán na místě.')}</span></div>`;
if(scene&&Number(c.vyzaduje_zzs)===1)return `<div class="transport-decision wait"><b>Rozhodnutí jednotky na místě:</b> probíhá vyšetření pacienta a rozhodnutí o transportu.</div>`;
return `<div class="transport-decision muted"><b>Transport:</b> rozhodne jednotka až po příjezdu na místo.</div>`;
}
function initActions(){document.addEventListener('click',async e=>{unlockAudio();if(e.target.dataset.closeModal){hide(e.target.dataset.closeModal);return}if(e.target.dataset.openCall){openCall(state.cases.find(c=>Number(c.id)===Number(e.target.dataset.openCall)));return}if(e.target.dataset.evaluateCall){let res=await post('api/evaluate_call.php',{case_id:e.target.dataset.evaluateCall,misto:val('evalPlace'),nalehavost:val('evalPriority'),indikace:val('evalIndication'),poznamka:val('evalNote'),signalni_pristup:chk('evalSignal'),vyzaduje_zzs:chk('evalZZS'),vyzaduje_hzs:chk('evalHZS'),vyzaduje_pcr:chk('evalPCR')});if(!res.success)alert(res.message||'Chyba');else hide('callModal');loadState(true);return}if(e.target.dataset.openUnitModal){openUnits(e.target.dataset.openUnitModal);return}if(e.target.dataset.sendUnit){let res=await post('api/assign_unit.php',{case_id:e.target.dataset.caseId,unit_id:e.target.dataset.sendUnit});if(!res.success)alert(res.message||'Chyba vyslání');else hide('unitModal');loadState(true);return}if(e.target.dataset.incidentFilter){incidentFilter=e.target.dataset.incidentFilter;localStorage.setItem('izs_incident_filter',incidentFilter);renderIncidents(state);updateIncidentFilterButtons();return}if(e.target.dataset.decideTransport){await decideTransport(e.target.dataset.decideTransport,true);return}if(e.target.dataset.caseTransport){await transport(e.target.dataset.caseTransport);return}if(e.target.dataset.finishCase){if(confirm('Ukončit událost?')){let r=await post('api/finish_case.php',{case_id:e.target.dataset.finishCase});if(!r.success)alert(r.message||'Chyba');loadState(true)}return}if(e.target.dataset.caseDetailButton){openDetail(e.target.dataset.caseDetailButton);return}if(e.target.dataset.requestService){let r=await post('api/request_service.php',{case_id:e.target.dataset.requestService,slozka:e.target.dataset.service});if(!r.success)alert(r.message||'Chyba');loadState(true);return}let row=e.target.closest('[data-case-detail]');if(row&&!e.target.closest('button')){openDetail(row.dataset.caseDetail);return}if(e.target.dataset.startShift!==undefined){let r=await post('api/start_shift.php',{});if(!r.success)alert(r.message||'Chyba');loadState(true);return}if(e.target.dataset.pauseShift!==undefined){let r=await post('api/pause_shift.php',{});if(!r.success)alert(r.message||'Chyba');loadState(true);return}if(e.target.dataset.resumeShift!==undefined){let r=await post('api/resume_shift.php',{});if(!r.success)alert(r.message||'Chyba');loadState(true);return}if(e.target.dataset.endShift!==undefined){if(confirm('Ukončit směnu a resetovat aktivní události?')){let r=await post('api/end_shift.php',{});if(!r.success)alert(r.message||'Chyba');else if(r.report){document.getElementById('reportContent').innerHTML=reportHtml(r.report);show('reportModal')}loadState(true)}}});document.addEventListener('change',async e=>{if(e.target.matches('[data-speed-select]')){await post('api/set_speed.php',{speed:e.target.value});loadState(true)}if(e.target.matches('[data-call-load-select]')){await post('api/set_call_load.php',{load:e.target.value});loadState(true)}})}
async function transport(id){
let c=state.cases.find(x=>Number(x.id)===Number(id));
if(!c)return;
if(String(c.transport_decision||'')!=='NUTNY'){
    let r=await decideTransport(id,true);
    if(!r||String(r.decision||'')!=='NUTNY')return;
    c=state.cases.find(x=>Number(x.id)===Number(id))||c;
}
let us=getUnits(c,state.units).filter(u=>Number(u.aktualni_status)===4&&(u.slozka||'ZZS')==='ZZS');
if(!us.length){alert('Na místě není ZZS posádka.');return}
for(let u of us){
    let res=await post('api/update_unit_status.php',{unit_id:u.id,status:5});
    if(!res.success)alert(res.message||'Chyba transportu');
}
loadState(true);
}
async function decideTransport(id,showResult=false){
if(transportDecisionPending.has(String(id)))return null;
transportDecisionPending.add(String(id));
try{
    let r=await post('api/decide_transport.php',{case_id:id});
    if(!r.success){if(showResult)alert(r.message||'Jednotka zatím nerozhodla.');return null}
    if(showResult){
        if(r.decision==='NUTNY')alert('Jednotka rozhodla: transport nutný. Doporučená nemocnice: '+(r.hospital?.nazev||'nejbližší vhodná nemocnice'));
        else if(r.decision==='NENI_NUTNY')alert('Jednotka rozhodla: transport není nutný.');
    }
    await loadState(true);
    return r;
}catch(e){console.error(e);if(showResult)alert('Nepodařilo se vyhodnotit transport.');return null}
finally{transportDecisionPending.delete(String(id))}
}
function autoTransportDecision(d){
(d.cases||[]).forEach(c=>{
    if(c.stav!=='ZASAH_NA_MISTE')return;
    if(Number(c.vyzaduje_zzs)!==1)return;
    if(c.transport_decision&&c.transport_decision!=='NEURCENO')return;
    let us=getUnits(c,d.units||[]);
    let scene=us.some(u=>Number(u.aktualni_status)===4&&(u.slozka||'ZZS')==='ZZS');
    if(scene)decideTransport(c.id,false);
});
}
function detectCalls(d){d.cases.filter(c=>c.stav==='NOVY').forEach(c=>{let id=String(c.id);if(!seenCalls.has(id)){seenCalls.add(id);flash();ring();openCall(c)}});let active=new Set(d.cases.filter(c=>c.stav==='NOVY').map(c=>String(c.id)));seenCalls.forEach(id=>{if(!active.has(id))seenCalls.delete(id)})}
function show(id){document.getElementById(id)?.classList.add('show')}function hide(id){document.getElementById(id)?.classList.remove('show')}function val(id){return document.getElementById(id)?.value||''}function chk(id){return document.getElementById(id)?.checked?1:0}function setText(id,v){let e=document.getElementById(id);if(e)e.textContent=v}function pclass(p){return String(p||'P3').toLowerCase()}function role(r){return r==='PCR'?'PČR':r}function ftime(v){if(!v)return'--:--';let p=String(v).split(' ');return p.length===2?p[1].substring(0,5):String(v).substring(0,5)}function getUnits(c,units){return Array.isArray(c.assigned_units)&&c.assigned_units.length?c.assigned_units:units.filter(u=>Number(u.pripad_id)===Number(c.id)||Number(c.prirazena_posadka_id)===Number(u.id))}function movement(u){if(u.movement_type&&u.movement_type!=='NONE'){return Number(u.aktualni_status)===2?'výjezd za '+countdown(u.planned_departure_at)+' → '+(u.target_label||''):'ETA '+countdown(u.route_ends_at)+' → '+(u.target_label||'')}return''}function countdown(v){if(!v)return'--';let t=new Date(String(v).replace(' ','T')).getTime();if(Number.isNaN(t))return'--';let s=Math.max(0,Math.round((t-Date.now())/1000));return Math.floor(s/60)+':'+String(s%60).padStart(2,'0')}function dist(u,c){return distanceKm(Number(u.lat),Number(u.lng),Number(c.lat),Number(c.lng))}function distanceKm(a,b,c,d){let R=6371,la=deg(c-a),lo=deg(d-b),x=Math.sin(la/2)**2+Math.cos(deg(a))*Math.cos(deg(c))*Math.sin(lo/2)**2;return R*2*Math.atan2(Math.sqrt(x),Math.sqrt(1-x))}function deg(v){return v*Math.PI/180}function esc(v){return String(v??'').replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;').replaceAll("'",'&#039;')}function showUnit(u){let s=Number(u.aktualni_status);return s===3||s===4||s===5||s===6||s===7}function routeColor(u){return(u.slozka||'ZZS')==='HZS'?'#d12b1f':(u.slozka||'ZZS')==='PCR'?'#1d5fd1':u.typ_posadky==='LZZS'?'#06f':'#7f3ff2'}function stationColor(t){return t==='HZS'?'#d12b1f':t==='PCR'?'#1d5fd1':t==='KOMBINOVANA'?'#7f3ff2':'#1f65c2'}function ico(r,t){return r==='HZS'?'🚒':r==='PCR'?'🚓':t==='LZZS'?'🚁':t==='RV'?'🚗':'🚑'}function vehicleIcon(u){let r=u.slozka||'ZZS',bg=r==='HZS'?'#e22b1f':r==='PCR'?'#d7e7ff':u.typ_posadky==='LZZS'?'#d7ecff':'#ffd400',bd=r==='HZS'?'#700':r==='PCR'?'#05b':'#111';let vrz=Number(u.vrz||u.case_signalni_pristup||u.signalni_pristup||0)===1;return L.divIcon({className:'',html:`<div class="${vrz?'vrz-vehicle':''}" style="width:30px;height:30px;border-radius:4px;background:${bg};border:2px solid ${bd};display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 2px 5px #0007">${ico(r,u.typ_posadky)}</div>`,iconSize:[30,30],iconAnchor:[15,15]})}function divIcon(c,t){return L.divIcon({className:'',html:`<div class="map-marker ${c}"><span>${esc(t)}</span></div>`,iconSize:[34,34],iconAnchor:[17,17]})}function flash(){let o=document.title;document.title='☎ NOVÝ HOVOR';setTimeout(()=>document.title=o,3000)}function unlockAudio(){if(audio)return;audio=true;try{let C=window.AudioContext||window.webkitAudioContext,ctx=new C(),osc=ctx.createOscillator(),g=ctx.createGain();g.gain.setValueAtTime(.00001,ctx.currentTime);osc.connect(g);g.connect(ctx.destination);osc.start();osc.stop(ctx.currentTime+.01)}catch(e){}}function ring(){try{let C=window.AudioContext||window.webkitAudioContext,ctx=new C();[880,660,880].forEach((f,i)=>{let o=ctx.createOscillator(),g=ctx.createGain(),s=ctx.currentTime+i*.22,e=s+.16;o.frequency.value=f;g.gain.setValueAtTime(.06,s);g.gain.exponentialRampToValueAtTime(.0001,e);o.connect(g);g.connect(ctx.destination);o.start(s);o.stop(e)})}catch(e){}}

try{window.loadState=loadState;window.openCall=openCall;window.openUnits=openUnits;}catch(e){}

try{window.loadState=loadState;window.openCall=openCall;window.openUnits=openUnits;window.decideTransport=decideTransport;}catch(e){}

// --- Skóre, report směny a nápověda ---
function fmtDur(s){if(s===null||s===undefined)return'—';s=Number(s);return Math.floor(s/60)+':'+String(s%60).padStart(2,'0')}
function reportHtml(r){
  if(!r)return'Zatím žádná data.';
  return `<p><b>Skóre: ${r.score} bodů</b> · známka <b>${esc(r.grade)}</b></p>
  <table class="detail-table">
  <tr><th>Událostí celkem</th><td>${r.total_cases}</td></tr>
  <tr><th>Ukončených</th><td>${r.finished_cases}</td></tr>
  <tr><th>Nedokončených</th><td>${r.active_cases}</td></tr>
  <tr><th>Transportů do nemocnice</th><td>${r.transports}</td></tr>
  <tr><th>Bez transportu</th><td>${r.no_transport}</td></tr>
  <tr><th>Priorita P1/P2/P3/P4</th><td>${r.by_priority.P1}/${r.by_priority.P2}/${r.by_priority.P3}/${r.by_priority.P4}</td></tr>
  <tr><th>Průměrné vyslání</th><td>${fmtDur(r.avg_dispatch_s)}</td></tr>
  <tr><th>Průměrný dojezd</th><td>${fmtDur(r.avg_response_s)}</td></tr>
  </table>`;
}
function renderScore(d){
  let box=document.getElementById('shiftScoreBox');if(!box)return;
  if(!d.report){box.innerHTML='Zatím bez směny.';return}
  let r=d.report;
  box.innerHTML=`<b>${r.score} bodů</b> · známka <b>${esc(r.grade)}</b><br>Ukončeno ${r.finished_cases}/${r.total_cases} · transportů ${r.transports}<br>Průměrný dojezd ${fmtDur(r.avg_response_s)}`;
}
document.addEventListener('click',e=>{
  if(e.target.closest('[data-open-help]')){show('helpModal');localStorage.setItem('izs_help_seen','1');return}
});
document.addEventListener('DOMContentLoaded',()=>{
  if(!localStorage.getItem('izs_help_seen')){show('helpModal');localStorage.setItem('izs_help_seen','1')}
});

// Textové rádio: provoz jednotek a hovorů z operačního logu.
function renderRadio(d){
  let box=document.getElementById('radioBox');if(!box)return;
  let types=['CALL','CALL_ACCEPTED','CALL_EVALUATED','UNIT_ASSIGNED','BOT_DISPATCH','UNIT_DEPARTED','UNIT_ON_SCENE','TRANSPORT','TRANSPORT_DECISION','UNIT_AT_HOSPITAL','UNIT_AVAILABLE','CASE_FINISHED'];
  let rows=(d.logs||[]).filter(l=>types.includes(l.typ)).slice(0,40);
  box.innerHTML=rows.map(l=>{
    let cls=l.typ==='CALL'?'radio-call':'radio-unit';
    let who=l.hrac_jmeno||l.bot_jmeno||l.role||'OPERAČNÍ';
    return `<div class="radio-line ${cls}"><time>${esc(String(l.created_at||'').substring(11,19))}</time> 📻 <b>${esc(who)}:</b> ${esc(l.zprava)}</div>`;
  }).join('')||'Rádio je tiché.';
}
