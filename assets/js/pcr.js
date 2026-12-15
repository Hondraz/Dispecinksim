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
tutorial:'<h2>Jak hrát</h2><ol><li>Příchozí hovor klikni a přijmi ho.</li><li>V detailu vyber volnou hlídku a vyšli ji. OOP hlídky jinak samy hlídkují po obvodu.</li><li>Když hlídka žádá lustraci, klikni Lustrace. U nehody s ujetím opiš SPZ z obrázku svědka.</li><li>Po kladné lustraci můžeš vyhlásit pátrání – cíl se pohybuje po mapě, svědci ho mohou zahlédnout.</li><li>Zásahovka je v kraji jen jedna, psovodi a kriminalisté jsou sdílení. Sanitku a hasiče vyžádáš tlačítkem, vyjedou z reálných základen.</li><li>V multiplayeru má každý svůj okres, události můžeš předávat kolegům. Směnu ukončíš kdykoliv, dostaneš report.</li></ol>'},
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
tutorial:'<h2>How to play</h2><ol><li>Click an incoming call and accept it.</li><li>Dispatch a free patrol from the detail. OOP patrols otherwise patrol their area.</li><li>When a patrol asks for a check, click Check. For hit-and-run, copy the plate from the witness image.</li><li>After a positive check you can declare a search – the target moves on the map and witnesses may spot it.</li><li>There is only one SWAT team in the region; dog handlers and detectives are shared. Request ambulance/fire by button, they depart from real bases.</li><li>In multiplayer everyone owns a district and incidents can be transferred. End the shift anytime for a report.</li></ol>'}};
let lang=localStorage.getItem('pcr-lang')||((navigator.language||'cs').startsWith('cs')||(navigator.language||'').startsWith('sk')?'cs':'en');
let csrf='',user=null,shiftId=null,state=null,stateAt=0,selIncident=null,map=null,mapReady=false,lastRadio=0,lastCall=0,sound=localStorage.getItem('pcr-sound')!=='0';
// Když hráč pracuje s ovládáním v detailu (otevřený seznam hlídek, psaní
// lustrace), poll detail nepřekresluje – jinak by se nabídka každé 3 s zavřela
// a výběr/fokus by se ztratil. Volby se navíc pamatují i mezi překresleními.
let detailHold=false,detailChoice={incident:null,dispatch:'',transfer:'',check:''};
let shiftBarSig='',unitFilterSig='';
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
  // Pulzování událostí přes halo vrstvu, bez DOM a bez překreslování markerů.
  const pulse=ts=>{if(map&&map.getLayer('incidents-halo')){
    const f=(ts%1400)/1400;
    map.setPaintProperty('incidents-halo','circle-radius',12+f*16);
    map.setPaintProperty('incidents-halo','circle-opacity',.35*(1-f));}
   requestAnimationFrame(pulse);};
  requestAnimationFrame(pulse);});}
function fmtTime(gm){const h=Math.floor(gm/60)%24,m=Math.floor(gm%60);return String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')}
async function poll(){if(!shiftId)return;const j=await api('state&shift_id='+shiftId,{},'GET');
 if(j.ok){const prevRadio=lastRadio,prevCall=lastCall;state=j;stateAt=performance.now();prepareRoutes();
  const radios=j.radio||[];if(radios.length){const mx=Math.max(...radios.map(r=>+r.id));
   if(prevRadio&&mx>prevRadio){const fresh=radios.filter(r=>+r.id>prevRadio);
    if(fresh.some(r=>r.kind==='call'))callRing();else radioBeep();}
   lastRadio=mx;}
  render();}
 setTimeout(poll,3000);}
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
  $('#speedSel').onchange=e=>api('set_speed',{shift_id:shiftId,speed:+e.target.value});}
 const inc=state.incidents||[];
 $('#incidents').innerHTML=inc.map(i=>`<div class="inc p${i.priority} ${selIncident==i.id?'sel':''}" onclick="selectIncident(${i.id})">
   <b>#${i.id} ${esc(i.title)}</b> <span class="badge ${i.status==='incoming'?'red':''}">${esc(i.status)}</span>
   <small>${esc(i.city)} · ${esc(i.district)} · P${i.priority}${i.search_active==1?' · 🔎':''}${i.media_state==='pending'?' · 🎤':''}</small></div>`).join('')||'—';
 const types=[...new Set((state.units||[]).map(u=>u.type))];
 const f=$('#unitFilter');const cur=f.value;
 // Filtr jednotek překresli jen při změně typů a ne při otevřené nabídce.
 const ufSig=types.join(',');
 if(ufSig!==unitFilterSig&&document.activeElement!==f){
  unitFilterSig=ufSig;
  f.innerHTML='<option value="">Vše / All</option>'+types.map(x=>`<option value="${x}" ${cur===x?'selected':''}>${unitNames[x]||x}</option>`).join('');}
 $('#units').innerHTML=(state.units||[]).filter(u=>!cur||u.type===cur).map(u=>
  `<div class="unit"><span><span class="dot" style="background:${unitColors[u.type]}"></span>${esc(u.callsign)}</span><small>${esc(u.status)}</small></div>`).join('');
 $('#radio').innerHTML=(state.radio||[]).map(r=>`<div><b>${fmtTime(+r.game_min)} ${esc(r.sender)}:</b> ${esc(r.message)}</div>`).join('');
 $('#chat').innerHTML=(state.chat||[]).map(c=>`<div><b>${esc(c.nick)}:</b> ${esc(c.message)}</div>`).join('');
 $('#players').innerHTML=(state.players||[]).map(p=>`<div class="unit"><span>${p.is_host==1?'👑 ':''}${esc(p.nick)} · ${esc(p.district)}</span>
   <span>${p.score} ${state.me.is_host==1&&p.is_host!=1?`<button class="small warn" onclick="kick(${p.user_id})">✕</button>`:''}</span></div>`).join('');
 renderDetail();renderMap();}
window.copyInvite=()=>{navigator.clipboard?.writeText(location.origin+location.pathname+'?invite='+state.shift.invite_code)};
window.kick=async id=>{await api('kick',{shift_id:shiftId,user_id:id});pollOnce()};
async function pollOnce(){const j=await api('state&shift_id='+shiftId,{},'GET');if(j.ok){state=j;stateAt=performance.now();prepareRoutes();render()}}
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
function renderDetail(){const i=(state?.incidents||[]).find(x=>x.id==selIncident);
 if(!i){detailHold=false;$('#detail').innerHTML='—';return}
 // Hráč má otevřený seznam / píše lustraci: detail nech být, poll ho
 // nepřekreslí, nabídka zůstane otevřená a výběr i fokus zachované.
 if(detailHold&&detailChoice.incident==i.id&&$('#dispatchSel'))return;
 if(detailChoice.incident!=i.id)detailChoice={incident:i.id,dispatch:'',transfer:'',check:''};
 const gm=currentGm();
 const target=(i.search_active==1&&i.target_lat)
  ?routeCoord(i._troute,+i.target_move_start,+i.target_move_end,gm,[+i.target_lng,+i.target_lat])
  :[+i.lng,+i.lat];
 // Volné jednotky seřazené od nejbližší, se vzdáleností vzdušnou čarou.
 const free=(state.units||[]).filter(u=>['patrol','idle','returning'].includes(u.status))
  .map(u=>({u,d:distKm(routeCoord(u._route,+u.move_start,+u.move_end,gm,[+u.lng,+u.lat]),target)}))
  .sort((a,b)=>a.d-b.d);
 const assigned=(state.units||[]).filter(u=>u.incident_id==i.id);
 $('#detail').innerHTML=`<b>#${i.id} ${esc(i.title)}</b> <span class="badge">P${i.priority}</span><span class="badge">${esc(i.status)}</span>
  <p>${esc(i.description)}</p><p>📍 ${esc(i.city)} · ${esc(i.district)}</p>
  ${i.witness?`<p>👁️ ${esc(i.witness)}</p>${carSvg(i)}`:''}
  ${assigned.length?`<p>🚓 ${assigned.map(u=>esc(u.callsign)).join(', ')}</p>`:''}
  ${i.status==='incoming'?`<button class="small good" onclick="act('accept',${i.id})">${t('accept')}</button>
   <button class="small warn" onclick="act('close_fake',${i.id})">${t('fake')}</button>`:''}
  <label>${t('dispatch')}</label><select id="dispatchSel">${free.map(({u,d})=>`<option value="${u.id}" ${String(u.id)===detailChoice.dispatch?'selected':''}>${fmtDist(d)} · ${esc(u.callsign)} (${unitNames[u.type]||u.type}, ${esc(u.district)})</option>`).join('')}</select>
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
window.doCheck=async id=>{detailHold=false;const j=await api('check',{shift_id:shiftId,incident_id:id,query:$('#checkQ').value});
 alert(j.label||j.result||j.error);pollOnce()};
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
 (state.units||[]).forEach(u=>{u._route=parseRoute(u.route_json)});
 (state.incidents||[]).forEach(i=>{i._troute=parseRoute(i.target_route_json)});}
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
  .filter(i=>i.search_active==1&&i.target_lat)
  .map(i=>pt(routeCoord(i._troute,+i.target_move_start,+i.target_move_end,gm,[+i.target_lng,+i.target_lat]),
   {id:+i.id,title:i.title,city:i.city,priority:+i.priority}))});}
// Plynulý pohyb po trase mezi polli (jen setData, žádné nové vrstvy).
(function animateMap(){requestAnimationFrame(animateMap);
 if(map&&mapReady&&state&&shiftId)renderMap();})();
$('#soundBtn').textContent=sound?'🔊':'🔇';applyLang();boot();
