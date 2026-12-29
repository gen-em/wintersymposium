/*
 * Programm auf der Startseite (AP-3 Schritt 3, E-40):
 * - Popups: Knöpfe mit data-dialog öffnen das <dialog> mit dieser id;
 *   ✕, Klick auf den Hintergrund und Escape schließen es.
 * - Zeitraster der Workshop-Blöcke: setzt Lage und Breite der Balken aus
 *   data-von/data-bis (Minuten). Die Sicherheitsregeln (CSP) verbieten
 *   style-Attribute im HTML; über das DOM gesetzte Stile sind erlaubt.
 *   Ohne Skript bleibt die Liste sichtbar.
 * - Infoplaketten (E-110): ein Name mit data-plakette zeigt das <dialog>
 *   daneben. Ab 760 px steht es am Namen, beim Überfahren, mit der Tastatur
 *   oder per Klick; darunter öffnet ein Tipp es modal am unteren Rand.
 */
(function () {
    "use strict";

    // Popups über die gemeinsame Öffnen-Logik (basis.js); ✕ schließt, Escape und Klick daneben auch
    document.addEventListener("click", function (ev) {
        var a = ev.target.closest("[data-dialog]");
        if (a) {
            if (ws.oeffnen(document.getElementById(a.getAttribute("data-dialog")))) { ev.preventDefault(); }
            return;
        }
        var zu = ev.target.closest("[data-schliessen]");
        if (zu) { zu.closest("dialog").close(); }
    });

    // Infoplaketten: höchstens eine ist offen
    var RAND = 8, AUF_NACH = 200, ZU_NACH = 250;
    var breit = window.matchMedia("(min-width: 760px)");
    var offen = null, uhr = 0;

    function plakette(knopf) { return knopf.parentElement.querySelector(".plakette"); }
    function amNamen() { return offen && !plakette(offen).matches(":modal"); }

    // Unter den Namen des Punkts, rechtsbündig zur Spalte; reicht der Platz nicht, darüber, und immer im Fenster
    function lage() {
        if (!amNamen()) { return; }
        var p = plakette(offen), namen = offen.parentElement.parentElement.querySelectorAll(".wer");
        var spalte = offen.closest(".pp-wer") || offen.closest(".popup-innen") || document.documentElement;
        var von = namen[0].getBoundingClientRect().top, bis = namen[namen.length - 1].getBoundingClientRect().bottom;
        var unten = window.innerHeight - bis;
        // Lange Kurzbio: höchstens so hoch wie der größere Platz, der Rest scrollt in der Plakette
        p.firstElementChild.style.maxHeight = Math.max(200, Math.max(von, unten) - 2 * RAND) + "px";
        var hoch = p.offsetHeight;
        var rechts = Math.min(spalte.getBoundingClientRect().right, document.documentElement.clientWidth - RAND);
        p.style.left = Math.max(RAND, Math.min(offen.getBoundingClientRect().left, rechts - p.offsetWidth)) + "px";
        p.style.top = Math.max(0, unten < hoch && von > unten ? von - hoch : Math.min(bis, window.innerHeight - hoch)) + "px";
    }
    function zu() {
        clearTimeout(uhr);
        if (offen) { plakette(offen).close(); }
    }
    function auf(knopf) {
        clearTimeout(uhr);
        if (offen === knopf) { return; }
        zu();
        var p = plakette(knopf);
        offen = knopf;
        knopf.setAttribute("aria-expanded", "true");
        // Am Namen ohne show(): das nähme der Seite den Fokus
        if (breit.matches) { p.setAttribute("open", ""); lage(); } else { p.firstElementChild.style.maxHeight = ""; ws.oeffnen(p); }
    }

    document.querySelectorAll("[data-plakette]").forEach(function (knopf) {
        var wer = knopf.parentElement;
        // „close“ kommt verzögert; inzwischen kann schon eine andere Plakette offen sein
        new MutationObserver(function () {
            if (plakette(knopf).hasAttribute("open")) { return; }
            knopf.setAttribute("aria-expanded", "false");
            if (offen === knopf) { offen = null; }
        }).observe(plakette(knopf), { attributes: true, attributeFilter: ["open"] });
        wer.addEventListener("pointerenter", function (ev) {
            if (ev.pointerType !== "mouse" || !breit.matches) { return; }
            clearTimeout(uhr);
            if (offen !== knopf) { uhr = setTimeout(function () { auf(knopf); }, AUF_NACH); }
        });
        wer.addEventListener("pointerleave", function (ev) {
            if (ev.pointerType !== "mouse" || !breit.matches) { return; }
            clearTimeout(uhr);
            if (offen === knopf && amNamen()) { uhr = setTimeout(zu, ZU_NACH); }
        });
        knopf.addEventListener("click", function () { auf(knopf); });
        knopf.addEventListener("focus", function () { if (breit.matches && knopf.matches(":focus-visible")) { auf(knopf); } });
        wer.addEventListener("focusout", function (ev) {
            if (offen === knopf && amNamen() && ev.relatedTarget && !wer.contains(ev.relatedTarget)) { zu(); }
        });
    });
    document.addEventListener("pointerdown", function (ev) {
        if (amNamen() && !offen.parentElement.contains(ev.target)) { zu(); }
    });
    // Escape schließt nur die Plakette, nicht auch das Popup darunter
    document.addEventListener("keydown", function (ev) {
        if (ev.key === "Escape" && amNamen()) { ev.preventDefault(); zu(); }
    });
    window.addEventListener("scroll", lage, true);
    window.addEventListener("resize", lage);

    document.querySelectorAll(".gantt-wrap").forEach(function (wrap) {
        var von = Number(wrap.getAttribute("data-von")), bis = Number(wrap.getAttribute("data-bis")), spanne = bis - von;
        if (!(spanne > 0)) { return; }
        wrap.querySelectorAll(".gb").forEach(function (b) {
            var a = Number(b.getAttribute("data-von")), e = Number(b.getAttribute("data-bis"));
            b.style.left = ((a - von) / spanne * 100) + "%";
            b.style.width = ((e - a) / spanne * 100) + "%";
        });
        var skala = wrap.querySelector(".skala");
        var schritt = spanne > 180 ? 30 : 15;
        for (var m = Math.ceil(von / schritt) * schritt; m <= bis; m += schritt) {
            var s = document.createElement("span");
            s.style.left = ((m - von) / spanne * 100) + "%";
            s.textContent = (m % 30 === 0) ? ws.hm(m) : "";
            // Rand-Beschriftungen bündig, damit nichts über den Rahmen ragt
            if (m === bis) { s.style.transform = "translateX(-100%)"; } else if (m === von) { s.style.transform = "none"; }
            skala.appendChild(s);
        }
        wrap.hidden = false;
        wrap.closest(".wsblock").classList.add("mit-raster");
    });
})();
