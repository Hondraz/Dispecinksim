// CZ/EN language switcher. Default: browser language (cs/sk -> CZ, otherwise EN).
(function () {
  var DICT = {
    "OPERAČNÍ STŘEDISKO IZS · MSK": "EMERGENCY OPERATIONS CENTRE · MSK",
    "Zdravotnické operační středisko · HZS · PČR · Moravskoslezský kraj": "Medical operations centre · Fire (HZS) · Police (PČR) · Moravian-Silesian Region",
    "Dispečer": "Dispatcher", "Směna": "Shift", "Čas": "Time", "Volné jednotky": "Free units",
    "Události": "Incidents", "Hovory": "Calls", "nepřihlášen": "not logged in",
    "Začít směnu": "Start shift", "Přestávka": "Break", "Pokračovat": "Resume",
    "Ukončit směnu": "End shift", "Změnit středisko": "Change centre",
    "Odlepit mapu": "Detach map", "Přilepit mapu": "Attach map", "Odlepit": "Detach", "Přilepit": "Attach",
    "❓ Nápověda": "❓ Help", "Rychlost": "Speed", "Provoz": "Traffic",
    "nízký": "low", "normální": "normal", "zvýšený": "high", "špička": "peak",
    "Příchozí tísňová volání": "Incoming emergency calls", "ruční vyhodnocení hovoru": "manual call evaluation",
    "Text volajícího": "Caller text", "Město": "City", "Akce": "Action",
    "Přehled výjezdů": "Incident overview", "Moje výjezdy": "My incidents",
    "Společné IZS": "Joint IZS", "Boti / kolegové": "Bots / colleagues", "Vše": "All",
    "Indikace": "Indication", "Lokalita": "Location", "Stav": "Status", "Složky": "Services", "Jednotky": "Units",
    "Provoz kolegů / botů": "Colleague / bot activity", "živý provoz v kraji": "live activity in the region",
    "Složka": "Service", "Událost": "Incident", "Jednotka": "Unit",
    "Mapa oblasti MSK · 3D": "MSK area map · 3D", "stav a cíl": "status and target",
    "Volací znak": "Call sign", "Typ": "Type", "Cíl / stanice": "Target / station",
    "Skóre směny": "Shift score", "živý report": "live report", "Zatím bez směny.": "No shift yet.",
    "Dispečeři online": "Dispatchers online", "hráči a boti": "players and bots",
    "📻 Rádio / hovory": "📻 Radio / calls", "textový provoz": "text traffic", "Rádio je tiché.": "Radio is silent.",
    "Operační log": "Operations log", "poslední události": "latest events", "Načítám...": "Loading...",
    "Vstup do směny": "Join shift", "Jméno dispečera": "Dispatcher name", "Středisko": "Centre",
    "Dispečer ZZS": "EMS dispatcher (ZZS)", "Dispečer HZS": "Fire dispatcher (HZS)", "Dispečer PČR": "Police dispatcher (PČR)",
    "Vstoupit do směny": "Join shift",
    "Hraješ jednu složku (ZZS / HZS / PČR), ostatní doplní kolegové a boti. Rádio i hovory jsou textové.":
      "You play one service (EMS / Fire / Police), colleagues and bots cover the rest. Radio and calls are text-based.",
    "Nové středisko": "New centre",
    "Středisko lze změnit až po ukončení směny, aby se nerozbily aktivní výjezdy.":
      "You can change centre only after ending your shift, so active incidents are not broken.",
    "Jak hrát – tutoriál": "How to play – tutorial", "Rozumím, hrát": "Got it, play",
    "Report směny": "Shift report",
    "Žádný příchozí hovor.": "No incoming call.",
    "Zatím žádný provoz kolegů / botů.": "No colleague / bot activity yet.",
    "Žádný výjezd pro zvolený filtr.": "No incident for the selected filter.",
    "Bez směny": "No shift", "Směna není aktivní": "Shift is not active",
    "Nový hovor": "New call", "☎ NOVÝ HOVOR": "☎ NEW CALL",
    "Příjem tísňových volání aktivní": "Emergency call intake active",
    "Příjem volání pozastaven": "Call intake paused",
    "Volná": "Free", "Příprava": "Preparing", "Na cestě": "En route", "Na místě": "On scene",
    "Návrat": "Returning", "Neznámý": "Unknown", "Čeká na jednotky": "Waiting for units",
    "Ukončeno": "Finished", "Zrušeno": "Cancelled", "žádná": "none",
    "Ukončit bez transportu": "Finish without transport", "Ukončit": "Finish",
    "Vyhodnocení transportu": "Transport evaluation",
    "Rozhodnutí jednotky na místě:": "Unit decision on scene:",
    "Transport nutný.": "Transport required.", "Transport není nutný.": "Transport not required.",
    "Transport doporučen": "Transport recommended",
    "Doporučená nemocnice:": "Recommended hospital:",
    "Jednotka rozhodla: transport není nutný.": "Unit decided: transport not required.",
    "Jednotka rozhodla: transport nutný. Doporučená nemocnice:": "Unit decided: transport required. Recommended hospital:",
    "Jednotka zatím nerozhodla.": "Unit has not decided yet.",
    "Pacient bude předán do nemocnice.": "Patient will be handed over at the hospital.",
    "nejbližší vhodná nemocnice": "nearest suitable hospital",
    "Na místě není ZZS posádka.": "No EMS crew on scene.",
    "Nepodařilo se vyhodnotit transport.": "Transport evaluation failed.",
    "Jednotky vyslány": "Units dispatched", "Chyba vyslání": "Dispatch error",
    "Log je prázdný.": "Log is empty.", "Zatím žádná data.": "No data yet.",
    "Zadej jméno.": "Enter your name.", "Zadej jméno dispečera.": "Enter dispatcher name.",
    "Přihlášení selhalo.": "Login failed.",
    "Ukončit směnu a resetovat aktivní události?": "End shift and reset active incidents?",
    "Ukončit událost?": "Finish incident?",
    "Nejdřív ukonči směnu. Středisko můžeš změnit až mimo aktivní směnu.":
      "End your shift first. You can change centre only outside an active shift.",
    "Středisko se nepodařilo změnit.": "Failed to change centre.",
    "Středisko změněno na": "Centre changed to",
    "API chyba při změně střediska:": "API error while changing centre:",
    "Prohlížeč zablokoval nové okno. Povol vyskakovací okna nebo otevři map_view.php ručně.":
      "Browser blocked the new window. Allow pop-ups or open map_view.php manually.",
    "3D mapa se nenačetla (chybí připojení k internetu).": "3D map failed to load (no internet connection).",
    "Výběr jednotek": "Unit selection", "Tísňový hovor – ruční vyhodnocení": "Emergency call – manual evaluation",
    "Detail události": "Incident detail",
    "Místo": "Location", "Naléhavost": "Urgency", "Poznámka": "Note",
    "Signální přístup": "Lights & sirens", "Uložit vyhodnocení": "Save evaluation",
    "Vozidlo": "Vehicle", "Vzdušnou čarou": "As the crow flies",
    "Nemáš volnou jednotku pro roli": "You have no free unit for role",
    "Aktivní události:": "Active incidents:",
    "bodů": "points", "známka": "grade", "Ukončeno": "Finished", "transportů": "transports",
    "Průměrný dojezd": "Average response",
    "Transport:": "Transport:", "rozhodne jednotka až po příjezdu na místo.": "the unit decides after arriving on scene.",
    "probíhá vyšetření pacienta a rozhodnutí o transportu.": "patient assessment and transport decision in progress.",
    "Priorita:": "Priority:", "Stav:": "Status:", "Složka:": "Service:", "Typ:": "Type:",
    "běžný": "normal", "výjezd za": "departure in",
    "Vyhodnotit": "Evaluate", "Vybrat jednotku": "Select unit",
    "Transport do nemocnice": "Transport to hospital",
    "Přihlas se": "Log in", "Začni směnu": "Start your shift", "Vyhodnoť hovor": "Evaluate the call",
    "Vyšli jednotku": "Dispatch a unit", "Na místě": "On scene",
    "Ukonči událost": "Finish the incident", "Rychlost a provoz": "Speed and traffic", "Skóre": "Score"
  };
  var KEYS = Object.keys(DICT).sort(function (a, b) { return b.length - a.length; });

  function detect() {
    var saved = null;
    try { saved = localStorage.getItem("dispecink_lang"); } catch (e) {}
    if (saved === "cs" || saved === "en") return saved;
    var nav = (navigator.language || "en").toLowerCase();
    return (nav.indexOf("cs") === 0 || nav.indexOf("sk") === 0) ? "cs" : "en";
  }
  var lang = detect();

  function translateText(s) {
    if (lang !== "en" || !s) return s;
    var out = s;
    for (var i = 0; i < KEYS.length; i++) {
      if (out.indexOf(KEYS[i]) !== -1) out = out.split(KEYS[i]).join(DICT[KEYS[i]]);
    }
    return out;
  }

  function translateNode(root) {
    if (lang !== "en") return;
    var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    var nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    nodes.forEach(function (n) {
      if (n.parentNode && (n.parentNode.tagName === "SCRIPT" || n.parentNode.tagName === "STYLE")) return;
      var t = translateText(n.nodeValue);
      if (t !== n.nodeValue) n.nodeValue = t;
    });
    root.querySelectorAll && root.querySelectorAll("[placeholder],[title]").forEach(function (el) {
      ["placeholder", "title"].forEach(function (a) {
        if (el.getAttribute(a)) el.setAttribute(a, translateText(el.getAttribute(a)));
      });
    });
  }

  function apply() {
    document.documentElement.lang = lang === "en" ? "en" : "cs";
    document.title = lang === "en" ? "IZS Dispatch MSK" : "Dispečink IZS MSK";
    if (lang === "en") translateNode(document.body);
    document.querySelectorAll("[data-lang-btn]").forEach(function (b) {
      b.classList.toggle("active", b.getAttribute("data-lang-btn") === lang);
      b.style.opacity = b.getAttribute("data-lang-btn") === lang ? "1" : "0.55";
      b.style.fontWeight = b.getAttribute("data-lang-btn") === lang ? "700" : "400";
    });
  }

  function setLang(l) {
    try { localStorage.setItem("dispecink_lang", l); } catch (e) {}
    if (l !== lang) { location.reload(); return; }
    lang = l; apply();
  }

  function init() {
    var bar = document.querySelector(".controls") || document.querySelector(".topbar") || document.body;
    var wrap = document.createElement("span");
    wrap.className = "lang-switch";
    wrap.innerHTML = '<button type="button" class="btn" data-lang-btn="cs">CZ</button>' +
                     '<button type="button" class="btn" data-lang-btn="en">EN</button>';
    bar.appendChild(wrap);
    wrap.addEventListener("click", function (e) {
      var b = e.target.closest("[data-lang-btn]");
      if (b) setLang(b.getAttribute("data-lang-btn"));
    });
    apply();
    if (lang === "en") {
      var obs = new MutationObserver(function (muts) {
        obs.disconnect();
        muts.forEach(function (m) {
          m.addedNodes.forEach(function (n) {
            if (n.nodeType === 1) translateNode(n);
            else if (n.nodeType === 3) n.nodeValue = translateText(n.nodeValue);
          });
          if (m.type === "characterData") m.target.nodeValue = translateText(m.target.nodeValue);
        });
        obs.observe(document.body, { childList: true, subtree: true, characterData: true });
      });
      obs.observe(document.body, { childList: true, subtree: true, characterData: true });
      var origAlert = window.alert, origConfirm = window.confirm;
      window.alert = function (m) { return origAlert(translateText(String(m))); };
      window.confirm = function (m) { return origConfirm(translateText(String(m))); };
    }
  }

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
