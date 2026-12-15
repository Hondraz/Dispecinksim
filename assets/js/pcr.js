const I={
cs:{title:'Dispečink PČR MSK',subtitle:'Operační středisko Policie ČR · Moravskoslezský kraj',help:'Nápověda',logout:'Odhlásit',
intro:'Jsi operační důstojník Policie ČR pro Moravskoslezský kraj. Přijímej hovory, vysílej hlídky, lustruj osoby a vozidla, vyhlašuj pátrání a spolupracuj s kolegy podle okresů.',
login:'Přihlášení',register:'Registrace',nickOrEmail:'Nick nebo e-mail',password:'Heslo',verifyInfo:'Poslali jsme ti ověřovací kód na e-mail. Zadej ho:',code:'Kód',verify:'Ověřit',resend:'Poslat kód znovu',
leaderboard:'Žebříček',continueShift:'Pokračovat v rozehrané směně',newShift:'Nová směna',district:'Tvůj okres',season:'Roční období',
spring:'Jaro',summer:'Léto',autumn:'Podzim',winter:'Zima',weatherMode:'Počasí',dynamic:'Dynamické',fixed:'Pevné',weather:'Počasí (pevné)',
clear:'Jasno',rain:'Déšť',storm:'Bouřka',snow:'Sníh',ice:'Náledí',fog:'Mlha',startHour:'Začátek směny (hodina)',startShift:'Začít směnu',
joinShift:'Připojit se ke směně kolegy',inviteCode:'Invite kód',join:'Připojit',calls:'Hovory a události',units:'Jednotky',
detail:'Detail události',radio:'Rádio',chat:'Chat operačních',players:'Operační',accept:'Přijmout hovor',fake:'Falešný hovor',
dispatch:'Vyslat',check:'Lustrace',search:'Vyhlásit pátrání',transfer:'Předat kolegovi',media:'Vyjádření médiím',mediaNo:'Odmítnout média',
endShift:'Ukončit směnu',leave:'Odejít ze směny',score:'Skóre',resolved:'Vyřešeno',invite:'Invite',speed:'Rychlost',
checkQueue:'Žádosti o lustraci',searchActive:'Pátrání aktivní',searchHidden:'cíl je skrytý, čeká se na zahlédnutí svědkem nebo hlídkou',
searchSeen:'poslední zahlédnutí je žlutý otazník na mapě',dispatchSearch:'Vyslat na pátrání',
needBackup:'Potřebuji posily',needSwat:'Potřeba zásahovka',needDog:'Potřeba psovod',needDetectives:'Potřeba kriminalisté',needRiot:'Potřeba pořádková',
searchArea:'Prohledávat okolí',returnBase:'Vrátit na základnu',backupQueue:'Žádosti o posily',sendBackup:'Poslat nejbližší hlídku',myDistrict:'tvůj okres',registryReport:'Výpis z registrů',negative:'negativní',noMatch:'bez záznamu / neshoduje se s událostí',supportQueue:'Žádosti o jednotku z tvého okresu',asksUnit:'žádá',fromYourDistrict:'z tvého okresu na událost',allow:'Povolit',reject:'Zamítnout',startDow:'Den v týdnu',ecallData:'Data z vozidla (eCall)',panicData:'Data tísňového tlačítka',airbags:'Airbagy',deployed:'vystřeleny',notDeployed:'nevystřeleny',occupants:'Osob ve vozidle',heading:'Směr jízdy',carType:'Typ auta',carColor:'Barva auta',severity:'Závažnost nárazu',exactLocation:'Přesná poloha',recommended:'Doporučené jednotky',accuracy:'Přesnost polohy',battery:'Baterie mobilu',
tutorial:'<h2>Jak hrát</h2><ol><li>Příchozí hovor klikni a přijmi ho.</li><li>V detailu vyber volnou hlídku a vyšli ji. OOP hlídky jinak samy hlídkují po obvodu.</li><li>Když hlídka žádá lustraci, klikni Lustrace. U nehody s ujetím opiš SPZ z obrázku svědka.</li><li>Po kladné lustraci můžeš vyhlásit pátrání – cíl je skrytý, dokud ho svědek nebo hlídka nezahlédne, pak se ukáže na mapě. Žádosti o lustraci najdeš v okně bokem. Okresy bez hráče řídí NPC dispečeři, posily a specialisty si vyžádáš tlačítky v detailu.</li><li>Zásahovka je v kraji jen jedna, psovodi a kriminalisté jsou sdílení. Sanitku a hasiče vyžádáš tlačítkem, vyjedou z reálných základen.</li><li>V multiplayeru má každý svůj okres, události můžeš předávat kolegům. Směnu ukončíš kdykoliv, dostaneš report.</li></ol>'},
en:{title:'Police Dispatch MSK',subtitle:'Police of the Czech Republic operations centre · Moravian-Silesian Region',help:'Help',logout:'Log out',
intro:'You are a police operations officer for the Moravian-Silesian Region. Take calls, dispatch patrols, run person/vehicle checks, declare searches and cooperate with colleagues by district.',
login:'Log in',register:'Register',nickOrEmail:'Nick or e-mail',password:'Password',verifyInfo:'We sent a verification code to your e-mail. Enter it:',code:'Code',verify:'Verify',resend:'Resend code',
leaderboard:'Leaderboard',continueShift:'Continue a shift in progress',newShift:'New shift',district:'Your district',season:'Season',
spring:'Spring',summer:'Summer',autumn:'Autumn',winter:'Winter',weatherMode:'Weather',dynamic:'Dynamic',fixed:'Fixed',weather:'Weather (fixed)',
clear:'Clear',rain:'Rain',storm:'Storm',snow:'Snow',ice:'Ice',fog:'Fog',startHour:'Shift start (hour)',startShift:'Start shift',
joinShift:'Join a colleague\u2019s shift',inviteCode:'Invite code',join:'Join',calls:'Calls and incidents',units:'Units',
detail:'Incident detail',radio:'Radio',chat:'Operators chat',players:'Operators',accept:'Accept call',fake:'Fake call',
dispatch:'Dispatch',check:'Check (lustration)',search:'Declare search',transfer:'Transfer to colleague',media:'Media statement',mediaNo:'Refuse media',
endShift:'End shift',leave:'Leave shift',score:'Score',resolved:'Resolved',invite:'Invite',speed:'Speed',
checkQueue:'Check requests',searchActive:'Search active',searchHidden:'target is hidden, waiting for a witness or patrol sighting',
searchSeen:'last sighting is the yellow question mark on the map',dispatchSearch:'Dispatch to search',
needBackup:'Need backup',needSwat:'Need SWAT',needDog:'Need dog handler',needDetectives:'Need detectives',needRiot:'Need riot unit',
searchArea:'Search the area',returnBase:'Return to base',backupQueue:'Backup requests',sendBackup:'Send nearest patrol',myDistrict:'your district',registryReport:'Registry report',negative:'negative',noMatch:'no record / does not match the incident',supportQueue:'Requests for a unit from your district',asksUnit:'requests',fromYourDistrict:'from your district for incident',allow:'Allow',reject:'Reject',startDow:'Day of week',ecallData:'Vehicle data (eCall)',panicData:'Panic button data',airbags:'Airbags',deployed:'deployed',notDeployed:'not deployed',occupants:'Occupants',heading:'Heading',carType:'Car type',carColor:'Car colour',severity:'Impact severity',exactLocation:'Exact location',recommended:'Recommended units',accuracy:'Location accuracy',battery:'Phone battery',
tutorial:'<h2>How to play</h2><ol><li>Click an incoming call and accept it.</li><li>Dispatch a free patrol from the detail. OOP patrols otherwise patrol their area.</li><li>When a patrol asks for a check, click Check. For hit-and-run, copy the plate from the witness image.</li><li>After a positive check you can declare a search – the target stays hidden until a witness or patrol spots it, then it appears on the map. Check requests appear in the side window. Districts without a player are run by NPC dispatchers; request backup and specialists with the buttons in the detail.</li><li>There is only one SWAT team in the region; dog handlers and detectives are shared. Request ambulance/fire by button, they depart from real bases.</li><li>In multiplayer everyone owns a district and incidents can be transferred. End the shift anytime for a report.</li></ol>'}};
let lang=localStorage.getItem('pcr-lang')||((navigator.language||'cs').startsWith('cs')||(navigator.language||'').startsWith('sk')?'cs':'en');
let csrf='',user=null,shiftId=null,state=null,stateAt=0,selIncident=null,map=null,mapReady=false,lastRadio=0,lastCall=0,sound=localStorage.getItem('pcr-sound')!=='0';
// Když hráč pracuje s ovládáním v detailu (otevřený seznam hlídek, psaní
// lustrace), poll detail nepřekresluje – jinak by se nabídka každé 3 s zavřela
// a výběr/fokus by se ztratil. Volby se navíc pamatují i mezi překresleními.
let detailHold=false,detailChoice={incident:null,dispatch:'',transfer:'',check:''};
let shiftBarSig='',unitFilterSig='',listSigs={},routeCache={},checkHold=false,checkValues={},lastCheckIds='',lastBackupIds='',lastSupportIds='',districtOpen={};
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
function t(k){return I[lang][k]||k}
function applyLang(){document.documentElement.lang=lang;$$('[data-i]').forEach(e=>e.textContent=t(e.dataset.i));$('#langBtn').textContent=lang==='cs'?'EN':'CZ';localStorage.setItem('pcr-lang',lang)}
async function api(action,data={},method='POST'){
 const r=await fetch('api/pcr.php?action='+action,{method,headers:{'Content-Type':'application/json'},body:method==='POST'?JSON.stringify({...data,csrf}):undefined});
 const j=await r.json().catch(()=>({ok:false,error:'bad_response'})); if(j.csrf)csrf=j.csrf; return j;}
// zvuky WebAudio
let AC=null;function beep(f=880,d=.09,type='sine',g=.05){if(!sound)return;try{AC=AC||new(window.AudioContext||window.webkitAudioContext)();
 const o=AC.createOscillator(),gn=AC.createGain();o.type=type;o.frequency.value=f;gn.gain.value=g;o.connect(gn).connect(AC.destination);
 o.start();gn.gain.exponentialRampToValueAtTime(.0001,AC.currentTime+d);o.stop(AC.currentTime+d);}catch(e){}}
function radioBeep(){beep(1240,.07,'square',.03);setTimeout(()=>beep(1240,.07,'square',.03),110)}
function callRing(){[0,220,440].forEach(x=>setTimeout(()=>beep(660,.16,'sine',.06),x))}
$('#soundBtn').onclick=()=>{sound=!sound;localStorage.setItem('pcr-sound',sound?'1':'0');$('#soundBtn').textContent=sound?'🔊':'🔇';if(sound)radioBeep()};
$('#langBtn').onclick=()=>{lang=lang==='cs'?'en':'cs';detailHold=false;applyLang();render()};
$('#helpBtn').onclick=()=>showModal(t('tutorial'));
$('#modalClose').onclick=()=>$('#modal').classList.add('hidden');
function showModal(html){$('#modalBody').innerHTML=html;$('#modal').classList.remove('hidden')}
$$('.tabs button').forEach(b=>b.onclick=()=>{$$('.tabs button').forEach(x=>x.classList.toggle('active',x===b));
 $('#loginForm').classList.toggle('hidden',b.dataset.tab!=='login');$('#registerForm').classList.toggle('hidden',b.dataset.tab!=='register');$('#verifyForm').classList.add('hidden')});
function formData(f){return Object.fromEntries(new FormData(f).entries())}
$('#loginForm').onsubmit=async e=>{e.preventDefault();const j=await api('login',formData(e.target));
 if(j.ok)boot();else $('#authMsg').textContent='❌ '+j.error};
$('#registerForm').onsubmit=async e=>{e.preventDefault();const d=formData(e.target);const j=await api('register',d);
 if(j.ok)boot();else $('#authMsg').textContent='❌ '+j.error};
$('#verifyForm').onsubmit=async e=>{e.preventDefault();const j=await api('verify',formData(e.target));
 if(j.ok)boot();else $('#authMsg').textContent='❌ '+j.error};
$('#resendBtn').onclick=async()=>{await api('resend',{email:$('#verifyForm').email.value});$('#authMsg').textContent='📧'};
$('#logoutBtn').onclick=async()=>{await api('logout');location.reload()};
async function leaderboard(el){const j=await api('leaderboard',{},'GET');
 el.innerHTML='<table>'+(j.rows||[]).map((r,i)=>`<tr><td>${i+1}.</td><td>${esc(r.nick)}</td><td>${r.total_score}</td><td>${r.incidents_resolved} ✓</td></tr>`).join('')+'</table>'}
async function boot(){const j=await api('me',{},'GET');user=j.user;
 const districts=j.districts||[];['#districtSel','#districtSel2'].forEach(s=>$(s).innerHTML=districts.map(d=>`<option>${esc(d)}</option>`).join(''));
 if(!user){$('#authView').classList.remove('hidden');$('#lobbyView').classList.add('hidden');leaderboard($('#leaderboard'));return}
 $('#authView').classList.add('hidden');$('#logoutBtn').classList.remove('hidden');
 const invite=new URLSearchParams(location.search).get('invite');
 if(invite){$('#joinForm').invite_code.value=invite}
 showLobby();}
async function showLobby(){shiftId=null;$('#gameView').classList.add('hidden');$('#lobbyView').classList.remove('hidden');
 $('#welcome').textContent='👮 '+user.nick;
 const p=await api('profile',{},'GET');
 $('#profileBox').innerHTML=`<span class="badge">${t('score')}: ${p.user.total_score}</span><span class="badge">${t('resolved')}: ${p.user.incidents_resolved}</span>`+
  (p.badges||[]).map(b=>`<span class="badge green">🏅 ${esc(b)}</span>`).join('');
 const j=await api('my_shifts',{},'GET');
 $('#myShifts').innerHTML=(j.shifts||[]).map(s=>`<div class="inc" onclick="enterShift(${s.id})"><b>#${s.id}</b> ${esc(s.district)} · ${t('invite')} ${esc(s.invite_code)} · ${t('score')} ${s.score}</div>`).join('')||'—';
 leaderboard($('#leaderboard2'));}
$('#createForm').onsubmit=async e=>{e.preventDefault();const j=await api('create_shift',formData(e.target));
 if(j.ok){showModal(`<h2>${t('invite')}: ${esc(j.invite_code)}</h2><p>${location.origin}${location.pathname}?invite=${esc(j.invite_code)}</p>`);enterShift(j.shift_id)}
 else $('#lobbyMsg').textContent='❌ '+j.error};
$('#joinForm').onsubmit=async e=>{e.preventDefault();const j=await api('join_shift',formData(e.target));
 if(j.ok)enterShift(j.shift_id);else $('#lobbyMsg').textContent='❌ '+j.error};
window.enterShift=id=>{shiftId=id;$('#lobbyView').classList.add('hidden');$('#gameView').classList.remove('hidden');
 initMap();poll();if(!localStorage.getItem('pcr-tutorial')){localStorage.setItem('pcr-tutorial','1');showModal(t('tutorial'))}};
const unitColors={oop:'#38bdf8',dopravka:'#facc15',poradkova:'#a78bfa',zasahovka:'#ef4444',psovod:'#34d399',kriminaliste:'#f472b6',zzs:'#fde047',hzs:'#fb923c'};
const unitNames={oop:'OOP hlídka',dopravka:'Dopravka',poradkova:'Pořádková',zasahovka:'Zásahovka',psovod:'Psovod',kriminaliste:'Kriminalisté',zzs:'ZZS',hzs:'HZS'};
const prioColors=['','#ef4444','#f97316','#eab308','#38bdf8'];
function initMap(){if(map||typeof maplibregl==='undefined')return;
 map=new maplibregl.Map({container:'map',style:'https://tiles.openfreemap.org/styles/dark',center:[18.05,49.83],zoom:8.6,pitch:0,bearing:0,maxPitch:60,maxBounds:[[16.7,49.2],[19.2,50.4]]});
 map.addControl(new maplibregl.NavigationControl({visualizePitch:true}),'top-right');
 map.on('load',()=>{
  const layers=map.getStyle().layers||[];const label=layers.find(l=>l.type==='symbol')?.id;
  try{map.addSource('terrain-dem',{type:'raster-dem',tiles:['https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png'],encoding:'terrarium',tileSize:256,maxzoom:15});
   map.addLayer({id:'hillshade',type:'hillshade',source:'terrain-dem',paint:{'hillshade-exaggeration':.25}},label);}catch(e){}
  try{const bl=layers.find(l=>l['source-layer']==='building'&&l.source);
   if(bl)map.addLayer({id:'buildings-3d',type:'fill-extrusion',source:bl.source,'source-layer':'building',minzoom:13,
    paint:{'fill-extrusion-color':'#33507c','fill-extrusion-height':['coalesce',['get','render_height'],10],'fill-extrusion-opacity':.9}},label);}catch(e){}
  // Jednotky a události jako GeoJSON vrstvy (GPU), ne DOM markery:
  // při pollu se jen aktualizují data, nic se nemaže ani znovu nevytváří,
  // takže značky při zoomu neblikají ani neposkakují.
  const empty={type:'FeatureCollection',features:[]};
  map.addSource('routes',{type:'geojson',data:empty});
  map.addSource('units',{type:'geojson',data:empty});
  map.addSource('incidents',{type:'geojson',data:empty});
  map.addSource('targets',{type:'geojson',data:empty});
  const unitColor=['match',['get','type'],...Object.entries(unitColors).flat(),'#ffffff'];
  const prioColor=['match',['get','priority'],1,prioColors[1],2,prioColors[2],3,prioColors[3],4,prioColors[4],'#666666'];
  map.addLayer({id:'routes-patrol',type:'line',source:'routes',
    filter:['==',['get','kind'],'patrol'],
    layout:{'line-cap':'round','line-join':'round'},
    paint:{'line-color':'#ffd400','line-width':1.5,'line-opacity':0.22}});
  map.addLayer({id:'routes-active',type:'line',source:'routes',
    filter:['==',['get','kind'],'active'],
    layout:{'line-cap':'round','line-join':'round'},
    paint:{'line-color':'#ffd400','line-width':3.5,'line-opacity':0.9}});
  map.addLayer({id:'incidents-halo',type:'circle',source:'incidents',paint:{
   'circle-radius':16,'circle-color':prioColor,'circle-opacity':.3,'circle-stroke-width':0}});
  map.addLayer({id:'units-circle',type:'circle',source:'units',paint:{
   'circle-radius':['interpolate',['linear'],['zoom'],8,5,12,8,15,10],
   'circle-color':unitColor,'circle-stroke-color':'#ffffff','circle-stroke-width':2}});
  map.addLayer({id:'units-label',type:'symbol',source:'units',layout:{
   'text-field':['get','short'],'text-font':['Noto Sans Regular'],'text-size':10,
   'text-anchor':'left','text-offset':[0.9,0],'text-allow-overlap':true,'text-optional':true},
   paint:{'text-color':'#dbeafe','text-halo-color':'rgba(8,15,30,.9)','text-halo-width':1.5}});
  map.addLayer({id:'incidents-circle',type:'circle',source:'incidents',paint:{
   'circle-radius':11,'circle-color':prioColor,'circle-stroke-color':'#ffffff','circle-stroke-width':2}});
  map.addLayer({id:'incidents-label',type:'symbol',source:'incidents',layout:{
   'text-field':['to-string',['get','priority']],'text-font':['Noto Sans Regular'],'text-size':12,
   'text-anchor':'center','text-allow-overlap':true,'text-ignore-placement':true},
   paint:{'text-color':'#ffffff'}});
  map.addLayer({id:'targets-circle',type:'circle',source:'targets',paint:{
   'circle-radius':11,'circle-color':'#111827','circle-stroke-color':'#facc15','circle-stroke-width':2}});
  map.addLayer({id:'targets-label',type:'symbol',source:'targets',layout:{
   'text-field':'?','text-font':['Noto Sans Regular'],'text-size':12,
   'text-anchor':'center','text-allow-overlap':true,'text-ignore-placement':true},
   paint:{'text-color':'#facc15'}});
  const popup=new maplibregl.Popup({offset:14,closeButton:true});
  map.on('click','units-circle',e=>{const p=e.features[0].properties;
   popup.setLngLat(e.features[0].geometry.coordinates)
    .setHTML(`<b>${esc(p.callsign)}</b><br>${esc(unitNames[p.type]||p.type)}<br>${esc(p.status)}`).addTo(map);});
  const pickIncident=e=>{const f=e.features[0],p=f.properties;
   popup.setLngLat(f.geometry.coordinates)
    .setHTML(`<b>#${p.id} ${esc(p.title)}</b><br>${esc(p.city)}`).addTo(map);
   selectIncident(+p.id);};
  map.on('click','incidents-circle',pickIncident);
  map.on('click','targets-circle',pickIncident);
  ['units-circle','incidents-circle','targets-circle'].forEach(l=>{
   map.on('mouseenter',l,()=>map.getCanvas().style.cursor='pointer');
   map.on('mouseleave',l,()=>map.getCanvas().style.cursor='');});
  mapReady=true;renderMap();
  // Pulzování událostí jednou za sekundu, žádné překreslování po snímcích.
  let pulseOn=false;
  setInterval(()=>{if(map&&map.getLayer('incidents-halo')){pulseOn=!pulseOn;
    map.setPaintProperty('incidents-halo','circle-radius',pulseOn?24:14);
    map.setPaintProperty('incidents-halo','circle-opacity',pulseOn?.12:.3);}},1000);});}
function fmtTime(gm){const h=Math.floor(gm/60)%24,m=Math.floor(gm%60);return String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')}
function routeSigs(){const o={};Object.entries(routeCache).forEach(([id,v])=>o[id]=v.sig);return o;}
async function fetchState(){return api('state',{shift_id:shiftId,route_sigs:routeSigs()});}
async function poll(){if(!shiftId)return;const j=await fetchState();
 if(j.ok){const prevRadio=lastRadio,prevCall=lastCall;state=j;stateAt=performance.now();prepareRoutes();
  const radios=j.radio||[];if(radios.length){const mx=Math.max(...radios.map(r=>+r.id));
   if(prevRadio&&mx>prevRadio){const fresh=radios.filter(r=>+r.id>prevRadio);
    if(fresh.some(r=>r.kind==='call'))callRing();else radioBeep();}
   lastRadio=mx;}
  render();}
 // Puntíky jednotek stačí aktualizovat jednou za sekundu.
 setTimeout(poll,1000);}
function render(){if(!state)return;const s=state.shift;
 $('#headInfo').innerHTML=`<span>🕐 <b>${fmtTime(+s.game_min)}</b></span><span>${esc(s.season)} · ${esc(s.weather)}</span>
  <span>${t('score')} <b>${s.score}</b></span><span>${t('resolved')} <b>${s.resolved}</b></span><span>${t('invite')} <b>${esc(s.invite_code)}</b></span>`;
 // Lištu směny překresli jen při změně a nikdy, když v ní má hráč fokus
 // (otevřený výběr rychlosti by se při pollu zavřel).
 const sbSig=[state.me.district,s.speed,state.me.is_host,lang].join('|');
 if(sbSig!==shiftBarSig&&!$('#shiftBar').contains(document.activeElement)){
  shiftBarSig=sbSig;
  $('#shiftBar').innerHTML=`<span>👮 ${esc(state.me.district)}</span><label>${t('speed')} <select id="speedSel">${[1,2,4,8,16].map(v=>`<option ${+s.speed===v?'selected':''}>${v}</option>`).join('')}</select></label>
  <button class="small" onclick="copyInvite()">🔗 ${t('invite')}</button>
  <button class="small warn" onclick="endShift()">${state.me.is_host==1?t('endShift'):t('leave')}</button>`;
  $('#speedSel').onchange=e=>api('set_speed',{shift_id:shiftId,speed:+e.target.value});
}
 const inc=state.incidents||[];
 // Události roztříděné podle okresu: tvůj okres nahoře a otevřený,
 // okresy kolegů pod ním, NPC okresy sbalené – přehled, co máš vyslat ty.
 const incSig=inc.map(i=>[i.id,i.status,i.district,i.search_active,i.media_state,selIncident].join(':')).join('|')
  +'#'+(state.players||[]).map(p=>p.district+':'+p.is_npc+':'+p.nick).join('|')
  +'#'+JSON.stringify(districtOpen)+'#'+lang;
 if(incSig!==listSigs.inc){listSigs.inc=incSig;
  const byDistrict={};inc.forEach(i=>{(byDistrict[i.district]=byDistrict[i.district]||[]).push(i)});
  const playerOf={};(state.players||[]).forEach(p=>playerOf[p.district]=p);
  const order=Object.keys(byDistrict).sort((a,b)=>{
   const rank=d=>d===state.me.district?0:(playerOf[d]&&playerOf[d].is_npc!=1?1:2);
   return rank(a)-rank(b)||a.localeCompare(b,'cs');});
  const incHtml=i=>`<div class="inc p${i.priority} ${selIncident==i.id?'sel':''}" onclick="selectIncident(${i.id})">
   <b>#${i.id} ${esc(lang==='en'&&i.title_en?i.title_en:i.title)}</b> <span class="badge ${i.status==='incoming'?'red':''}">${esc(i.status)}</span>
   <small>${esc(i.city)} · P${i.priority}${i.search_active==1?' · 🔎':''}${i.media_state==='pending'?' · 🎤':''}${i.backup_requested==1?' · 🆘':''}</small></div>`;
  $('#incidents').innerHTML=order.map(d=>{
   const list=byDistrict[d],pl=playerOf[d],isMine=d===state.me.district;
   const open=districtOpen[d]!==undefined?districtOpen[d]:(isMine||(pl&&pl.is_npc!=1));
   const incoming=list.filter(i=>i.status==='incoming').length;
   return `<div class="district-group ${isMine?'mine':''}">
    <button class="district-head" onclick="toggleDistrict('${esc(d)}',${open?0:1})">
     <span>${open?'▾':'▸'} ${esc(d)}${isMine?' · '+t('myDistrict'):''}</span>
     <small>${pl?esc(pl.nick):''} · ${list.length}${incoming?' · 📞 '+incoming:''}</small></button>
    ${open?list.map(incHtml).join(''):''}</div>`;}).join('')||'—';}
 const types=[...new Set((state.units||[]).map(u=>u.type))];
 const f=$('#unitFilter');const cur=f.value;
 // Filtr jednotek překresli jen při změně typů a ne při otevřené nabídce.
 const ufSig=types.join(',');
 if(ufSig!==unitFilterSig&&document.activeElement!==f){
  unitFilterSig=ufSig;
  f.innerHTML='<option value="">Vše / All</option>'+types.map(x=>`<option value="${x}" ${cur===x?'selected':''}>${unitNames[x]||x}</option>`).join('');}
 const unitsSig=cur+'|'+(state.units||[]).map(u=>u.id+':'+u.status).join('|');
 if(unitsSig!==listSigs.units){listSigs.units=unitsSig;
 $('#units').innerHTML=(state.units||[]).filter(u=>!cur||u.type===cur).map(u=>
  `<div class="unit"><span><span class="dot" style="background:${unitColors[u.type]}"></span>${esc(u.callsign)}</span><small>${esc(statusLabel(u.status))}${u.pend_status?' · ⏳':''}${u.status==='escort'&&u.escort_to?' → '+esc(u.escort_to):''}</small></div>`).join('');}
 const radioSig=(state.radio||[]).length+':'+((state.radio||[]).at(-1)?.id||0);
 if(radioSig!==listSigs.radio){listSigs.radio=radioSig;
 $('#radio').innerHTML=(state.radio||[]).map(r=>`<div><b>${fmtTime(+r.game_min)} ${esc(r.sender)}:</b> ${esc(r.message)}</div>`).join('');}
 const chatSig=(state.chat||[]).length+':'+((state.chat||[]).at(-1)?.id||0);
 if(chatSig!==listSigs.chat){listSigs.chat=chatSig;
 $('#chat').innerHTML=(state.chat||[]).map(c=>`<div><b>${esc(c.nick)}:</b> ${esc(c.message)}</div>`).join('');}
 const playersSig=(state.players||[]).map(p=>[p.user_id,p.score,p.is_npc].join(':')).join('|');
 if(playersSig!==listSigs.players){listSigs.players=playersSig;
 $('#players').innerHTML=(state.players||[]).map(p=>`<div class="unit"><span>${p.is_host==1?'👑 ':''}${p.is_npc==1?'🤖 ':''}${esc(p.nick)} · ${esc(p.district)}</span>
   <span>${p.score} ${state.me.is_host==1&&p.is_host!=1&&p.is_npc!=1?`<button class="small warn" onclick="kick(${p.user_id})">✕</button>`:''}</span></div>`).join('');}
 renderSupportQueue();renderBackupQueue();renderCheckQueue();renderDetail();renderMap();}
const statusNames={patrol:'hlídkuje',idle:'volná',enroute:'jede',onscene:'na místě',returning:'návrat',searching:'prohledává okolí',escort:'eskorta / převoz',checkpoint:'alkoholová kontrola'};
function statusLabel(s){return lang==='cs'?(statusNames[s]||s):s}
// Žádosti NPC / kolegů o jednotku z tvého okresu: bez tvého potvrzení
// jednotka nevyjede. Výrazně v bočním okně nad posilami a lustracemi.
function renderSupportQueue(){
 const reqs=state.support_requests||[];
 const ids=reqs.map(r=>r.id).join(',');
 if(ids!==lastSupportIds){if(lastSupportIds&&reqs.some(r=>!lastSupportIds.split(',').includes(String(r.id))))callRing();lastSupportIds=ids;}
 $('#supportPanel').classList.toggle('hidden',!reqs.length);
 const sig=reqs.map(r=>r.id).join('|')+lang;
 if(sig===listSigs.support)return; listSigs.support=sig;
 const kindNames={cs:{oop:'hlídku',dopravka:'dopravku',poradkova:'pořádkovou jednotku',zasahovka:'zásahovku',psovod:'psovoda',kriminaliste:'kriminalisty',posily:'posily'},
  en:{oop:'a patrol',dopravka:'traffic police',poradkova:'public-order unit',zasahovka:'SWAT',psovod:'a dog handler',kriminaliste:'detectives',posily:'backup'}};
 $('#supportQueue').innerHTML=reqs.map(r=>`<div class="supportreq">
  <b>🤝 ${esc(r.from_nick)} ${t('asksUnit')} ${esc(kindNames[lang][r.kind]||r.kind)} ${t('fromYourDistrict')} #${r.incident_id}</b>
  <small>${esc(r.callsign)} · ${esc(lang==='en'&&r.title_en?r.title_en:r.title)} · ${esc(r.city)} · P${r.priority}</small>
  <button class="small good" onclick="decideSupport(${r.id},1)">✅ ${t('allow')}</button>
  <button class="small warn" onclick="decideSupport(${r.id},0)">✕ ${t('reject')}</button></div>`).join('');}
window.decideSupport=async(id,approve)=>{const j=await api('support_decide',{shift_id:shiftId,request_id:id,approve});
 if(j.message)alert(j.message);else if(!j.ok)alert(j.error);pollOnce();};
// Žádosti hlídek o posily výrazně v bočním okně nad lustracemi, ať se
// neztratí v rádiu. Jedno kliknutí pošle nejbližší volnou hlídku.
function renderBackupQueue(){
 const reqs=(state.incidents||[]).filter(i=>i.backup_requested==1&&i.district===state.me.district);
 const ids=reqs.map(i=>i.id).join(',');
 if(ids!==lastBackupIds){if(lastBackupIds&&reqs.some(i=>!lastBackupIds.split(',').includes(String(i.id))))callRing();lastBackupIds=ids;}
 $('#backupPanel').classList.toggle('hidden',!reqs.length);
 const sig=reqs.map(i=>i.id+':'+(i.backup_requested_by||'')).join('|')+lang;
 if(sig===listSigs.backup)return; listSigs.backup=sig;
 $('#backupQueue').innerHTML=reqs.map(i=>`<div class="backupreq">
  <b>🆘 #${i.id} ${esc(lang==='en'&&i.title_en?i.title_en:i.title)}</b><small>${esc(i.backup_requested_by||'')} · ${esc(i.city)} · P${i.priority}</small>
  <button class="small good" onclick="sendBackup(${i.id})">${t('sendBackup')}</button></div>`).join('');}
window.sendBackup=async id=>{const j=await api('backup_send',{shift_id:shiftId,incident_id:id});
 if(j.message&&j.busy)alert(j.message);else if(!j.ok)alert(j.error);pollOnce();};
// Malé okno bokem s frontou žádostí o lustraci, ať se neztrácejí v rádiu.
function renderCheckQueue(){
 const reqs=(state.incidents||[]).filter(i=>i.check_requested==1&&i.checked!=1);
 const ids=reqs.map(i=>i.id).join(',');
 if(ids!==lastCheckIds){if(lastCheckIds&&reqs.some(i=>!lastCheckIds.split(',').includes(String(i.id))))radioBeep();lastCheckIds=ids;}
 $('#checkPanel').classList.toggle('hidden',!reqs.length);
 if(checkHold&&$('#checkQueue').contains(document.activeElement))return;
 const sig=reqs.map(i=>i.id+':'+(checkValues[i.id]??'')).join('|');
 if(sig===listSigs.checks)return; listSigs.checks=sig;
 $('#checkQueue').innerHTML=reqs.map(i=>`<div class="checkreq">
  <b>#${i.id} ${esc(lang==='en'&&i.title_en?i.title_en:i.title)}</b><small>${esc(i.check_requested_by||'')} · ${esc(i.city)}</small>
  <div class="row"><input id="checkQ${i.id}" value="${esc(checkValues[i.id]??i.plate??i.person??'')}" placeholder="SPZ / jméno">
  <button class="small good" onclick="doCheck(${i.id},'checkQ${i.id}')">${t('check')}</button></div></div>`).join('');
 reqs.forEach(i=>{const el=$('#checkQ'+i.id);if(!el)return;
  el.addEventListener('focus',()=>checkHold=true);
  el.addEventListener('input',()=>{checkValues[i.id]=el.value;listSigs.checks='';});
  el.addEventListener('blur',()=>setTimeout(()=>{if(!$('#checkQueue').contains(document.activeElement))checkHold=false;},0));
  el.addEventListener('keydown',e=>{if(e.key==='Enter')doCheck(i.id,'checkQ'+i.id);});});}
window.toggleDistrict=(d,open)=>{districtOpen[d]=!!open;listSigs.inc='';render();};
window.copyInvite=()=>{navigator.clipboard?.writeText(location.origin+location.pathname+'?invite='+state.shift.invite_code)};
window.kick=async id=>{await api('kick',{shift_id:shiftId,user_id:id});pollOnce()};
async function pollOnce(){const j=await fetchState();if(j.ok){state=j;stateAt=performance.now();prepareRoutes();render()}}
window.endShift=async()=>{if(!confirm(t('endShift')+'?'))return;const j=await api('end_shift',{shift_id:shiftId});
 if(j.report)showModal(`<h2>🏁 ${t('score')}: ${j.report.score} · ${j.report.grade}</h2><p>${t('resolved')}: ${j.report.resolved}</p>`+
  j.report.players.map(p=>`<div>${esc(p.district)}: ${p.score} (${p.resolved} ✓)</div>`).join(''));
 shiftId=null;const m=await api('me',{},'GET');user=m.user;showLobby();};
window.selectIncident=id=>{selIncident=id;detailHold=false;render();
 const i=(state.incidents||[]).find(x=>x.id==id);
 if(i&&map)map.flyTo({center:[+i.lng,+i.lat],zoom:11.5,pitch:35,duration:900});};
function carSvg(i){const colors={'modré':'#2563eb','červené':'#dc2626','černé':'#111827','stříbrné':'#9ca3af','bílé':'#f8fafc'};
 const c=colors[i.car_color]||'#2563eb';
 return `<div class="carbox"><svg width="260" height="110" viewBox="0 0 260 110">
 <path d="M20 75 L45 45 L85 38 L105 20 L170 20 L195 38 L235 48 L242 75 Z" fill="${c}" stroke="#e5eefb"/>
 <rect x="112" y="26" width="48" height="16" fill="#bae6fd"/><circle cx="65" cy="78" r="15" fill="#111"/><circle cx="200" cy="78" r="15" fill="#111"/>
 <rect x="92" y="82" width="76" height="20" rx="3" fill="#fff"/><text x="130" y="97" text-anchor="middle" font-size="15" font-weight="bold" fill="#111">${esc(i.plate||'')}</text></svg>
 <div>${esc(i.car_color||'')} ${esc(i.car_model||'')}</div></div>`}
// Vzdálenost vzdušnou čarou v km mezi dvěma body [lng,lat].
function distKm(a,b){const R=6371,dLat=(b[1]-a[1])*Math.PI/180,dLng=(b[0]-a[0])*Math.PI/180;
 const h=Math.sin(dLat/2)**2+Math.cos(a[1]*Math.PI/180)*Math.cos(b[1]*Math.PI/180)*Math.sin(dLng/2)**2;
 return 2*R*Math.asin(Math.min(1,Math.sqrt(h)));}
function fmtDist(km){if(km<1)return Math.round(km*1000)+' m';
 return km.toLocaleString(lang==='cs'?'cs-CZ':'en-GB',{minimumFractionDigits:1,maximumFractionDigits:1})+' km';}
// Přehledný výpis eCall dat z auta / tísňového tlačítka v detailu.
function detailDataHtml(i){
 let d=null; try{d=JSON.parse(i.detail_json||'null')}catch(e){}
 if(!d)return '';
 const row=(k,v)=>`<tr><td>${esc(k)}</td><td><b>${esc(v)}</b></td></tr>`;
 if(d.kind==='ecall'){
  const dirs=lang==='cs'?['sever','severovýchod','východ','jihovýchod','jih','jihozápad','západ','severozápad']
                        :['north','north-east','east','south-east','south','south-west','west','north-west'];
  const dir=dirs[Math.round((+d.heading||0)/45)%8];
  return `<div class="ecall-box"><b>🚗 ${t('ecallData')}</b><table class="registry">
   ${row(t('severity'),d.severity)}${row(t('airbags'),d.airbags?t('deployed'):t('notDeployed'))}
   ${row(t('occupants'),d.occupants)}${row(t('exactLocation'),d.lat+', '+d.lng)}
   ${row(t('heading'),d.heading+'° ('+dir+')')}${row(t('carType'),d.car_type)}
   ${row(t('carColor'),d.car_color)}${row('SPZ',i.plate||'—')}
   ${row(t('recommended'),(d.recommended||[]).join(', '))}</table></div>`;}
 if(d.kind==='panic'){
  return `<div class="ecall-box"><b>📱 ${t('panicData')}</b><table class="registry">
   ${row(t('exactLocation'),d.lat+', '+d.lng)}${row(t('accuracy'),'±'+d.accuracy_m+' m')}
   ${row(t('battery'),d.battery_pct+' %')}</table></div>`;}
 return '';}
function renderDetail(){const i=(state?.incidents||[]).find(x=>x.id==selIncident);
 if(!i){detailHold=false;$('#detail').innerHTML='—';return}
 // Hráč má otevřený seznam / píše lustraci: detail nech být, poll ho
 // nepřekreslí, nabídka zůstane otevřená a výběr i fokus zachované.
 if(detailHold&&detailChoice.incident==i.id&&$('#dispatchSel'))return;
 if(detailChoice.incident!=i.id)detailChoice={incident:i.id,dispatch:'',transfer:'',check:''};
 const gm=currentGm();
 const target=(i.search_active==1&&i.last_seen_lat!=null)
  ?[+i.last_seen_lng,+i.last_seen_lat]
  :[+i.lng,+i.lat];
 // Volné jednotky + hlídky u téhle události (na místě/prohledávající jdou
 // vždy znovu vyslat), seřazené od nejbližší se vzdáleností vzdušnou čarou.
 const checkpointIncIds=new Set((state.incidents||[]).filter(x=>['alcohol_check','road_check'].includes(x.type)).map(x=>x.id));
 const free=(state.units||[]).filter(u=>(['patrol','idle','returning','checkpoint'].includes(u.status)
   &&(!u.pend_status||u.pend_status==='patrol'))
   ||(['searching','onscene'].includes(u.status)&&u.incident_id==i.id)
   ||(u.status==='onscene'&&checkpointIncIds.has(u.incident_id)))
  .map(u=>({u,d:distKm(routeCoord(u._route,+u.move_start,+u.move_end,gm,[+u.lng,+u.lat]),target)}))
  .sort((a,b)=>a.d-b.d);
 const assigned=(state.units||[]).filter(u=>u.incident_id==i.id);
 $('#detail').innerHTML=`<b>#${i.id} ${esc(lang==='en'&&i.title_en?i.title_en:i.title)}</b> <span class="badge">P${i.priority}</span><span class="badge">${esc(i.status)}</span>
  <p>${esc(lang==='en'&&i.description_en?i.description_en:i.description)}</p><p>📍 ${esc(i.city)} · ${esc(i.district)}</p>
  ${detailDataHtml(i)}
  ${i.witness?`<p>👁️ ${esc(i.witness)}</p>${carSvg(i)}`:''}
  ${i.search_active==1?`<div class="search-banner">🔎 <b>${t('searchActive')}</b> – ${i.target_known==1?t('searchSeen'):t('searchHidden')}</div>`:''}
  ${assigned.length?assigned.map(u=>`<div class="assigned-unit"><span>🚓 ${esc(u.callsign)} <small>(${esc(statusLabel(u.status))})</small></span>
   <span>${!['enroute','escort'].includes(u.status)?`<button class="small" onclick="unitSearch(${i.id},${u.id})">${t('searchArea')}</button>
   <button class="small" onclick="unitReturn(${u.id})">${t('returnBase')}</button>`:''}</span></div>`).join(''):''}
  <div class="support-btns">
   <button class="small good" onclick="npcSupport(${i.id},'posily')">🆘 ${t('needBackup')}</button>
   <button class="small warn" onclick="npcSupport(${i.id},'zasahovka')">⚡ ${t('needSwat')}</button>
   <button class="small" onclick="npcSupport(${i.id},'psovod')">🐕 ${t('needDog')}</button>
   <button class="small" onclick="npcSupport(${i.id},'kriminaliste')">🕵️ ${t('needDetectives')}</button>
   <button class="small" onclick="npcSupport(${i.id},'poradkova')">🛡️ ${t('needRiot')}</button>
  </div>
  ${i.status==='incoming'?`<button class="small good" onclick="act('accept',${i.id})">${t('accept')}</button>
   <button class="small warn" onclick="act('close_fake',${i.id})">${t('fake')}</button>`:''}
  <label>${i.search_active==1?t('dispatchSearch'):t('dispatch')}</label><select id="dispatchSel">${free.map(({u,d})=>`<option value="${u.id}" ${String(u.id)===detailChoice.dispatch?'selected':''}>${fmtDist(d)} · ${esc(u.callsign)} (${unitNames[u.type]||u.type}, ${esc(u.district)})</option>`).join('')}</select>
  <button class="small" onclick="dispatchUnit(${i.id})">${t('dispatch')}</button>
  <div style="margin-top:8px"><button class="small" onclick="support(${i.id},'ZZS')">🚑 ZZS</button>
  <button class="small" onclick="support(${i.id},'HZS')">🚒 HZS</button></div>
  <label>${t('check')} (SPZ / jméno)</label><input id="checkQ" value="${esc(detailChoice.check)}" placeholder="${i.plate&&i.type!=='hitrun'?esc(i.plate):(i.person?esc(i.person):'1AB 2345')}">
  <button class="small" onclick="doCheck(${i.id})">${t('check')}</button>
  ${i.checked==1&&!i.search_active?`<button class="small warn" onclick="act('search_declare',${i.id})">🔎 ${t('search')}</button>`:''}
  ${i.media_state==='pending'?`<div style="margin-top:8px">🎤 <button class="small good" onclick="media(${i.id},1)">${t('media')}</button>
   <button class="small" onclick="media(${i.id},0)">${t('mediaNo')}</button></div>`:''}
  <label>${t('transfer')}</label><select id="transferSel">${(state.players||[]).filter(p=>p.user_id!=state.me.user_id)
    .map(p=>`<option value="${p.user_id}" ${String(p.user_id)===detailChoice.transfer?'selected':''}>${esc(p.nick)} · ${esc(p.district)}</option>`).join('')}</select>
  <button class="small" onclick="transfer(${i.id})">${t('transfer')}</button>`;
 // Dokud hráč s ovládáním pracuje (otevřená nabídka, psaní), detail se
 // při pollu nepřekresluje. Volby si pamatujeme i pro další překreslení.
 [$('#dispatchSel'),$('#transferSel'),$('#checkQ')].filter(Boolean).forEach(el=>{
  const remember=()=>{if(el.id==='dispatchSel')detailChoice.dispatch=el.value;
   else if(el.id==='transferSel')detailChoice.transfer=el.value;
   else detailChoice.check=el.value;};
  el.addEventListener('focus',()=>{detailHold=true;remember();});
  el.addEventListener('pointerdown',()=>{detailHold=true;});
  el.addEventListener('input',remember);
  el.addEventListener('change',remember);
  el.addEventListener('keydown',e=>{if(e.key==='Escape')detailHold=false;});
  el.addEventListener('blur',()=>{remember();
   // Uvolni až po dokončení kliku na tlačítko, ať se detail nepřekreslí
   // pod rukou; další poll už ho aktualizuje normálně.
   setTimeout(()=>{if(!$('#detail').contains(document.activeElement))detailHold=false;},0);});
 });}
window.act=async(a,id)=>{detailHold=false;const j=await api(a,{shift_id:shiftId,incident_id:id});if(!j.ok)alert(j.message||j.error);pollOnce()};
window.dispatchUnit=async id=>{detailHold=false;const j=await api('dispatch',{shift_id:shiftId,incident_id:id,unit_id:+$('#dispatchSel').value});
 if(!j.ok)alert(j.error);pollOnce()};
window.support=async(id,kind)=>{detailHold=false;const j=await api('support',{shift_id:shiftId,incident_id:id,kind});if(!j.ok)alert(j.error);pollOnce()};
const registryNames={cs:{ROB:'ROB – registr obyvatel',PATROS:'PATROS – hledané osoby',DRIVERS:'Registr řidičů',CIS:'CIS – cizinecký informační systém',PATRMV:'PATRMV – hledaná vozidla',VEHICLES:'Registr vozidel'},
 en:{ROB:'ROB – population register',PATROS:'PATROS – wanted persons',DRIVERS:'Driver register',CIS:'CIS – foreign nationals system',PATRMV:'PATRMV – wanted vehicles',VEHICLES:'Vehicle register'}};
const registryDetails={cs:{negative:'negativní',wanted_person:'OSOBA V PÁTRÁNÍ',stolen:'VOZIDLO V PÁTRÁNÍ – kradené',driving_ban:'ZÁKAZ ŘÍZENÍ',fine:'POKUTA – dopravní přestupek',drunk_driver:'OPILÝ ŘIDIČ – zadržen'},
 en:{negative:'negative',wanted_person:'WANTED PERSON',stolen:'WANTED VEHICLE – stolen',driving_ban:'DRIVING BAN',fine:'FINE – traffic offence',drunk_driver:'DRUNK DRIVER – detained'}};
function showRegistryReport(id,j){
 const rows=(j.registries||[]).map(r=>`<tr class="${r.status==='hit'?'reg-hit':'reg-neg'}">
  <td>${r.status==='hit'?'🔴':'🟢'} ${esc(registryNames[lang][r.code]||r.code)}</td>
  <td><b>${esc(registryDetails[lang][r.detail]||r.detail)}</b></td></tr>`).join('');
 showModal(`<h2>🪪 ${t('registryReport')} #${id}</h2>
  <p class="reg-subject">${j.subject==='vehicle'?'🚗':'👤'} <b>${esc(j.subject_label||'')}</b>${j.result==='no_match'?' · '+t('noMatch'):''}</p>
  <table class="registry">${rows}</table>`);}
window.doCheck=async(id,inputId)=>{detailHold=false;checkHold=false;
 const el=document.getElementById(inputId||'checkQ');
 const j=await api('check',{shift_id:shiftId,incident_id:id,query:el?el.value:''});
 if(j.result&&j.result!=='no_match')delete checkValues[id];
 if(j.registries)showRegistryReport(id,j);else alert(j.label||j.result||j.error);
 pollOnce()};
window.npcSupport=async(id,kind)=>{detailHold=false;
 const j=await api('npc_support',{shift_id:shiftId,incident_id:id,kind});
 if(j.message)alert(j.message);else if(!j.ok)alert(j.error);pollOnce()};
window.unitSearch=async(id,unitId)=>{detailHold=false;
 const j=await api('unit_search',{shift_id:shiftId,incident_id:id,unit_id:unitId});
 if(!j.ok)alert(j.error);pollOnce()};
window.unitReturn=async unitId=>{detailHold=false;
 const j=await api('unit_return',{shift_id:shiftId,unit_id:unitId});
 if(!j.ok)alert(j.error);pollOnce()};
window.media=async(id,v)=>{detailHold=false;await api('media',{shift_id:shiftId,incident_id:id,statement:v});pollOnce()};
window.transfer=async id=>{detailHold=false;await api('transfer',{shift_id:shiftId,incident_id:id,to_user_id:+$('#transferSel').value});pollOnce()};
$('#chatForm').onsubmit=async e=>{e.preventDefault();await api('chat',{shift_id:shiftId,message:e.target.message.value});e.target.reset();pollOnce()};
// Značky jsou GeoJSON vrstvy vytvořené jednou v initMap. Při pollu i při
// plynulé animaci se mění jen data přes setData – vrstvy ani DOM markery se
// nikdy nevytvářejí znovu, takže značky přesně drží zeměpisnou polohu při
// zoomu i posunu mapy, bez driftu a blikání.
function parseRoute(json){try{const pts=JSON.parse(json||'null');
 if(!Array.isArray(pts)||pts.length<2)return null;
 const cum=[0];let total=0;
 for(let i=1;i<pts.length;i++){const a=pts[i-1],b=pts[i];
  const dx=(b[0]-a[0])*71.7,dy=(b[1]-a[1])*111.2; // km, šířka MSK
  total+=Math.hypot(dx,dy);cum.push(total);}
 return total>0?{pts,cum,total}:null;}catch(e){return null}}
function prepareRoutes(){if(!state)return;
 (state.units||[]).forEach(u=>{
  if(u.route_json!==undefined){const r=parseRoute(u.route_json);
   if(r)routeCache[u.id]={sig:String(u.move_start),route:r};else delete routeCache[u.id];}
  u._route=(routeCache[u.id]&&routeCache[u.id].sig===String(u.move_start))?routeCache[u.id].route:null;});}
// Aktuální herní čas dopočítaný mezi polli (1 reálná s = speed/3 herních min).
function currentGm(){if(!state)return 0;
 const extra=Math.min(6,(performance.now()-stateAt)/1000)*(+state.shift.speed)/3;
 return +state.shift.game_min+extra;}
function routeCoord(route,start,end,gm,fallback){
 if(!route||!(end>start))return fallback;
 const f=Math.max(0,Math.min(1,(gm-start)/(end-start)));
 const target=f*route.total;let i=1;
 while(i<route.cum.length-1&&route.cum[i]<target)i++;
 const seg=route.cum[i]-route.cum[i-1]||1e-9;
 const g=Math.max(0,Math.min(1,(target-route.cum[i-1])/seg));
 const a=route.pts[i-1],b=route.pts[i];
 return [a[0]+(b[0]-a[0])*g,a[1]+(b[1]-a[1])*g];}
// Zbývající úsek trasy od aktuální polohy k cíli (žlutá čára na mapě).
function remainingRoute(route,start,end,gm){
 if(!route||!(end>start)||gm>=end)return null;
 const f=Math.max(0,Math.min(1,(gm-start)/(end-start)));
 const target=f*route.total;let i=1;
 while(i<route.cum.length-1&&route.cum[i]<target)i++;
 const seg=route.cum[i]-route.cum[i-1]||1e-9;
 const g=Math.max(0,Math.min(1,(target-route.cum[i-1])/seg));
 const a=route.pts[i-1],b=route.pts[i];
 const cur=[a[0]+(b[0]-a[0])*g,a[1]+(b[1]-a[1])*g];
 return [cur].concat(route.pts.slice(i));}
function renderMap(){if(!map||!mapReady||!state)return;
 const gm=currentGm();
 const pt=(coord,properties)=>({type:'Feature',geometry:{type:'Point',coordinates:coord},properties});
 map.getSource('routes').setData({type:'FeatureCollection',features:(state.units||[])
  .map(u=>{const coords=remainingRoute(u._route,+u.move_start,+u.move_end,gm);
   return coords&&coords.length>=2?{type:'Feature',geometry:{type:'LineString',coordinates:coords},
    properties:{id:+u.id,kind:u.status==='patrol'?'patrol':'active'}}:null;})
  .filter(Boolean)});
 map.getSource('units').setData({type:'FeatureCollection',features:(state.units||[]).map(u=>
  pt(routeCoord(u._route,+u.move_start,+u.move_end,gm,[+u.lng,+u.lat]),
   {id:+u.id,type:u.type,callsign:u.callsign,status:u.status,
    short:u.callsign.split(' ').slice(0,2).join(' ')}))});
 map.getSource('incidents').setData({type:'FeatureCollection',features:(state.incidents||[]).map(i=>
  pt([+i.lng,+i.lat],{id:+i.id,title:i.title,city:i.city,priority:+i.priority}))});
 map.getSource('targets').setData({type:'FeatureCollection',features:(state.incidents||[])
  .filter(i=>i.search_active==1&&i.last_seen_lat!=null)
  .map(i=>pt([+i.last_seen_lng,+i.last_seen_lat],
   {id:+i.id,title:i.title,city:i.city,priority:+i.priority}))});}
// Žádná animace po snímcích: puntíky jednotek se posunou krokem při
// pollu jednou za sekundu, server i prohlížeč mají klid.
$('#soundBtn').textContent=sound?'🔊':'🔇';applyLang();boot();
