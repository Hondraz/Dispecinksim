(function () {
    "use strict";

    let detachedWindow = null;

    document.addEventListener("DOMContentLoaded", function () {
        bindSafeExtras();
        applyDetachedState();

        setInterval(applyDetachedState, 2500);

        window.addEventListener("focus", applyDetachedState);
        window.addEventListener("storage", function (event) {
            if (event.key === "izs_map_detached") {
                applyDetachedState();
            }
        });
    });

    function playerToken() {
        return localStorage.getItem("izs_player_token") || "";
    }

    async function apiGet(url) {
        const token = playerToken();
        const sep = url.indexOf("?") >= 0 ? "&" : "?";
        const finalUrl = token ? url + sep + "player_token=" + encodeURIComponent(token) : url;
        const response = await fetch(finalUrl, { cache: "no-store" });
        return response.json();
    }

    async function apiPost(url, data) {
        data = data || {};
        const token = playerToken();

        if (token && !data.player_token) {
            data.player_token = token;
        }

        const response = await fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify(data)
        });

        const text = await response.text();
        let json;

        try {
            json = JSON.parse(text);
        } catch (e) {
            throw new Error("API nevrátilo JSON. HTTP " + response.status + ": " + text.slice(0, 300));
        }

        return json;
    }

    function bindSafeExtras() {
        document.addEventListener("click", async function (event) {
            const close = event.target.closest("[data-close-modal]");
            if (close) {
                const modal = document.getElementById(close.dataset.closeModal);
                if (modal) {
                    modal.classList.remove("show");
                    modal.style.display = "none";
                }
                return;
            }

            if (event.target.closest("[data-change-center]")) {
                event.preventDefault();
                await openCenterSwitch();
                return;
            }

            if (event.target.closest("[data-confirm-center-switch]")) {
                event.preventDefault();
                await confirmCenterSwitch();
                return;
            }

            if (event.target.closest("[data-detach-map]")) {
                event.preventDefault();
                detachMap();
                return;
            }

            if (event.target.closest("[data-attach-map]")) {
                event.preventDefault();
                attachMap();
            }
        });
    }

    async function openCenterSwitch() {
        let state = null;

        try {
            state = await apiGet("api/get_state.php");
        } catch (e) {}

        if (state && state.shift && ["AKTIVNI", "PAUZA"].includes(String(state.shift.stav))) {
            alert("Nejdřív ukonči směnu. Středisko můžeš změnit až mimo aktivní směnu.");
            return;
        }

        const modal = document.getElementById("centerSwitchModal");
        if (!modal) return;

        const name = localStorage.getItem("izs_player_name") || "";
        const role = localStorage.getItem("izs_player_role") || "ZZS";

        const nameInput = document.getElementById("switchName");
        const roleInput = document.getElementById("switchRole");

        if (nameInput) nameInput.value = name;
        if (roleInput) roleInput.value = role;

        modal.style.display = "flex";
    }

    async function confirmCenterSwitch() {
        const name = (document.getElementById("switchName")?.value || "").trim();
        const role = document.getElementById("switchRole")?.value || "ZZS";

        if (!name) {
            alert("Zadej jméno dispečera.");
            return;
        }

        let result;

        try {
            result = await apiPost("api/change_role.php", {
                jmeno: name,
                role: role
            });
        } catch (e) {
            alert("API chyba při změně střediska:\n" + e.message);
            return;
        }

        if (!result || !result.success) {
            alert((result && result.message) || "Středisko se nepodařilo změnit.");
            return;
        }

        localStorage.setItem("izs_player_name", name);
        localStorage.setItem("izs_player_role", role);

        if (result.token) {
            localStorage.setItem("izs_player_token", result.token);
        }

        const modal = document.getElementById("centerSwitchModal");
        if (modal) modal.style.display = "none";

        alert("Středisko změněno na " + (role === "PCR" ? "PČR" : role) + ".");
        location.reload();
    }

    function detachMap() {
        localStorage.setItem("izs_map_detached", "1");

        const token = playerToken();
        const url = token
            ? "map_view.php?player_token=" + encodeURIComponent(token)
            : "map_view.php";

        detachedWindow = window.open(
            url,
            "izsDetachedMap",
            "width=1320,height=880,left=80,top=60,resizable=yes,scrollbars=no"
        );

        if (!detachedWindow) {
            alert("Prohlížeč zablokoval nové okno. Povol vyskakovací okna nebo otevři map_view.php ručně.");
        }

        applyDetachedState();
    }

    function attachMap() {
        localStorage.setItem("izs_map_detached", "0");

        try {
            if (detachedWindow && !detachedWindow.closed) {
                detachedWindow.close();
            }
        } catch (e) {}

        applyDetachedState();
        requestResize();
    }

    function applyDetachedState() {
        const detached = localStorage.getItem("izs_map_detached") === "1";
        document.body.classList.toggle("safe-map-detached", detached);

        const mapEl = document.getElementById("map");
        if (!mapEl) return;

        const panel = mapEl.closest(".map-panel") || mapEl.parentElement;
        if (!panel) return;

        let placeholder = document.getElementById("safeMapPlaceholder");

        if (detached) {
            mapEl.style.display = "none";

            if (!placeholder) {
                placeholder = document.createElement("div");
                placeholder.id = "safeMapPlaceholder";
                placeholder.className = "safe-map-placeholder";
                placeholder.innerHTML = `
                    <div class="safe-map-card">
                        <h2>Mapa je odlepená</h2>
                        <p>Hlavní okno je rozšířené pro tabulky výjezdů.</p>
                        <div class="safe-map-card-actions">
                            <button class="btn cyan" data-detach-map>Znovu otevřít mapu</button>
                            <button class="btn violet" data-attach-map>Přilepit mapu zpět</button>
                        </div>
                    </div>
                `;
                panel.appendChild(placeholder);
            }
        } else {
            mapEl.style.display = "";

            if (placeholder) {
                placeholder.remove();
            }

            requestResize();
        }
    }

    function requestResize() {
        setTimeout(function () {
            window.dispatchEvent(new Event("resize"));
        }, 120);

        setTimeout(function () {
            window.dispatchEvent(new Event("resize"));
        }, 450);
    }
})();
