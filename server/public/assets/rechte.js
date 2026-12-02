/*
 * Team-Konten: Feld „Darf diese Veranstaltungen bearbeiten“ (feld_va_rechte, Variante C,
 * Admin 2026-12-02), beim Anlegen und im Dialog „Veranstaltungen …“.
 * - Reihen zugeklappt, rechts der Stand („ganze Reihe“, „1 von 2 gewählt“); der Knopf klappt auf.
 * - Haken an einer Reihe hakt ihre Veranstaltungen gesperrt mit an („über die Reihe“);
 *   ohne den Haken kommt die vorherige Einzelauswahl zurück.
 * - Ein Haken wählt „Nur ausgewählte“, „Alle“ nimmt alle Haken heraus.
 * - Mit data-rolle-feld blendet die Wahl „BetreiberIn“ das Feld aus (sehen immer alle).
 * - Absenden ohne Wahl: Hinweis am Feld statt Absenden (der Server prüft genauso).
 * Ohne JavaScript ist alles aufgeklappt und funktioniert als einfache Liste.
 */
(function () {
    "use strict";
    var FEHLER = "Bitte „Alle“ oder mindestens eine Reihe oder Veranstaltung wählen.";

    function anzahlText(n) {
        if (n === 0) { return "keine laufende"; }
        return n === 1 ? "1 Veranstaltung" : n + " Veranstaltungen";
    }

    function fehlerZeigen(fs, zeigen) {
        var p = fs.querySelector(".feldfehler");
        if (!p && zeigen) {
            p = document.createElement("p");
            p.className = "feldfehler";
            p.id = "f-" + fs.id;
            p.textContent = FEHLER;
            fs.appendChild(p);
            fs.setAttribute("aria-describedby", p.id);
        }
        if (p) { p.hidden = !zeigen; }
    }

    function stand(fs) {
        var alle = fs.querySelector("input[name=umfang][value=alle]");
        fs.classList.toggle("alle", !!(alle && alle.checked));
        fs.querySelectorAll(".va-rechte-gruppe").forEach(function (g) {
            var reihe = g.querySelector("input[name='reihe[]']");
            var an = !!(reihe && reihe.checked);
            var boxen = g.querySelectorAll("input[name='va[]']");
            boxen.forEach(function (c) {
                if (an) {
                    if (!c.disabled) { c.setAttribute("data-vorher", c.checked ? "1" : "0"); }
                    c.checked = true;
                    c.disabled = true;
                } else if (c.disabled) {
                    c.disabled = false;
                    c.checked = c.getAttribute("data-vorher") === "1";
                    c.removeAttribute("data-vorher");
                }
                var ueber = c.closest("label").querySelector(".va-rechte-ueber");
                if (ueber) { ueber.hidden = !an; }
            });
            var s = g.querySelector(".va-rechte-stand");
            if (!s) { return; }
            var n = 0;
            boxen.forEach(function (c) { if (c.checked) { n += 1; } });
            var gesamt = parseInt(g.getAttribute("data-anzahl"), 10) || 0;
            s.textContent = an ? "ganze Reihe" : (n > 0 ? n + " von " + gesamt + " gewählt" : anzahlText(gesamt));
            s.classList.toggle("an", an || n > 0);
            g.classList.toggle("gewaehlt", an || n > 0);
        });
    }

    function rolle(fs) {
        var sel = document.getElementById(fs.getAttribute("data-rolle-feld"));
        if (!sel) { return; }
        var betreiber = sel.value === "betreiber";
        fs.hidden = betreiber;
        var hinweis = document.getElementById(fs.id + "-betreiber");
        if (hinweis) { hinweis.hidden = !betreiber; }
    }

    document.querySelectorAll("fieldset.va-rechte").forEach(function (fs) {
        fs.querySelectorAll(".va-rechte-auf").forEach(function (b) {
            var innen = document.getElementById(b.getAttribute("aria-controls"));
            b.hidden = false;
            b.setAttribute("aria-expanded", "false");
            if (innen) { innen.hidden = true; }
        });
        stand(fs);
        if (fs.hasAttribute("data-rolle-feld")) {
            var sel = document.getElementById(fs.getAttribute("data-rolle-feld"));
            if (sel) { sel.addEventListener("change", function () { rolle(fs); }); }
            rolle(fs);
        }
    });

    document.addEventListener("click", function (ev) {
        var b = ev.target.closest(".va-rechte-auf");
        if (!b) { return; }
        var innen = document.getElementById(b.getAttribute("aria-controls"));
        var auf = b.getAttribute("aria-expanded") !== "true";
        b.setAttribute("aria-expanded", auf ? "true" : "false");
        if (innen) { innen.hidden = !auf; }
    });

    document.addEventListener("change", function (ev) {
        var fs = ev.target.closest("fieldset.va-rechte");
        if (!fs) { return; }
        var t = ev.target;
        if (t.type === "checkbox" && t.checked) {
            var auswahl = fs.querySelector("input[name=umfang][value=auswahl]");
            if (auswahl) { auswahl.checked = true; }
        }
        if (t.type === "radio" && t.value === "alle") {
            fs.querySelectorAll("input[type=checkbox]").forEach(function (c) {
                c.checked = false;
                c.disabled = false;
                c.removeAttribute("data-vorher");
            });
        }
        fehlerZeigen(fs, false);
        stand(fs);
    });

    document.addEventListener("submit", function (ev) {
        var fs = ev.target.querySelector("fieldset.va-rechte");
        if (!fs || fs.hidden) { return; }
        var alle = fs.querySelector("input[name=umfang][value=alle]");
        var gewaehlt = fs.querySelectorAll("input[type=checkbox]:checked").length > 0;
        if ((alle && alle.checked) || gewaehlt) { return; }
        ev.preventDefault();
        fehlerZeigen(fs, true);
        fs.scrollIntoView({ block: "nearest" });
    }, true);
})();
