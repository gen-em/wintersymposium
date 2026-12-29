/*
 * Programm-Pflege im Team-Bereich (AP-3 Schritt 3, E-39):
 * - Ziehen am Griff zwischen zwei Punkte (Admin 2026-10-29), mit Maus,
 *   Finger oder Stift: eine weiße Linie zeigt, ob vor oder nach der Zeile
 *   unter dem Zeiger eingefügt wird. Neuer Beginn = Ende des Punkts darüber
 *   (als erster Punkt in einem Workshop-Block: dessen Beginn; ganz oben:
 *   Beginn des ersten Punkts minus Dauer). Mitte eines Blocks:
 *   Workshop, Station, Vortrag oder Fallbesprechung zuordnen (Rückmeldung 2026-10-30);
 *   in einen Vortragsblock nur Vorträge und Fallbesprechungen (E-94). Die Dauer
 *   bleibt; nachfolgende Punkte rücken auf dem Server nach hinten, bis eine
 *   Lücke reicht. Gespeichert wird über das versteckte Formular „verschieben“.
 * - Felder je Typ ein- und ausblenden (data-fuer), Kürzel-Vorschlag beim Typwechsel.
 * - „Weitere Angaben“ zeigen zugeklappt, was darin gesetzt ist (AP-31).
 * - Termine: „Termin hinzufügen“ und „Duplizieren“ legen den nächsten Termin im
 *   Anschluss an (gleiche Dauer und Plätze). „Entfernen“ streicht einen
 *   gespeicherten Termin durch, gelöscht wird er beim Speichern (AP-31).
 * Ohne Skript bleibt alles über das Formular bedienbar.
 */
(function () {
    "use strict";

    var min = ws.minuten, hm = ws.hm;

    // ---- Ziehen im Plan ----
    // Rückmeldung 2026-10-30: weiße Einfügelinie zwischen zwei Punkten; Mitte eines Blocks =
    // Workshop/Station zuordnen. Rückmeldung 2026-10-30 (2): Zeiger-Ereignisse statt HTML-Ziehen,
    // damit es auch mit dem Finger geht; ohne Feld „ans Ende“ (Linie unter dem letzten Punkt).
    var liste = document.getElementById("pg-liste");
    var form = document.getElementById("verschieben-form");
    var zform = document.getElementById("zuordnen-form");
    var gezogen = null, geist = null, versatz = 0, rollen = 0, rollTimer = null;
    var ziel = null, wo = "", letzt = null;
    function aufraeumen() { liste.querySelectorAll(".ziel-vor, .ziel-nach, .ziel-in").forEach(function (z) { z.classList.remove("ziel-vor", "ziel-nach", "ziel-in"); }); }
    function kopfVonLi(li) { return li ? li.querySelector(":scope > .pg-zeile") : null; }
    // Rückmeldung 2026-10-30 (2): auch Vorträge und Fallbesprechungen in Blöcke
    function zuordenbar() { var t = gezogen && gezogen.getAttribute("data-typ"); return ["vortrag", "fall", "workshop", "station"].indexOf(t) !== -1; }
    function istBlock(zeile) { return zeile.classList.contains("block") || zeile.classList.contains("vblock"); }
    /** Passt der gezogene Punkt in diesen Block? */
    function passtIn(block) { return zuordenbar() && (block.classList.contains("block") || ["vortrag", "fall"].indexOf(gezogen.getAttribute("data-typ")) !== -1); }
    function imBlock(zeile) { var ol = zeile.closest("ol"); return ol && ol.classList.contains("pg-kinder") ? kopfVonLi(ol.closest("li")) : null; }
    function dauer() { return gezogen.getAttribute("data-beginn") && gezogen.getAttribute("data-ende") ? min(gezogen.getAttribute("data-ende")) - min(gezogen.getAttribute("data-beginn")) : 30; }
    /** Beginn für das Einfügen vor bzw. nach der Zeile. */
    function beginnFuer(zeile, vor) {
        if (!vor) {
            return zeile.getAttribute("data-ende");
        }
        var li = zeile.closest("li");
        var davor = li ? li.previousElementSibling : null;
        while (davor && kopfVonLi(davor) === gezogen) { davor = davor.previousElementSibling; }
        if (davor) {
            var k = kopfVonLi(davor);
            if (k && k.getAttribute("data-ende")) { return k.getAttribute("data-ende"); }
        }
        var block = imBlock(zeile);
        if (block) { return block.getAttribute("data-beginn"); }
        return hm(min(zeile.getAttribute("data-beginn")) - dauer());
    }
    /** Zone unter dem Zeiger: vor, nach oder in (nur was in den Block passt). */
    function zone(zeile, y) {
        // Vortragsblock noch ohne Vorträge hat keine Uhrzeit: nur hinein
        if (!zeile.getAttribute("data-beginn")) { return "in"; }
        var r = zeile.getBoundingClientRect();
        var anteil = (y - r.top) / r.height;
        if (istBlock(zeile) && passtIn(zeile) && anteil > 0.25 && anteil < 0.75) { return "in"; }
        return anteil < 0.5 ? "vor" : "nach";
    }
    /** Die Linie hängt am Listeneintrag: „nach“ einem Block steht sie unter dem ganzen Block. */
    function markieren() {
        aufraeumen();
        if (!ziel) { return; }
        if (wo === "in") { ziel.classList.add("ziel-in"); return; }
        var li = ziel.closest("li");
        if (li) { li.classList.add(wo === "vor" ? "ziel-vor" : "ziel-nach"); }
    }
    function zielAn(x, y) {
        var el = document.elementFromPoint(x, y);
        var z = el && liste.contains(el) ? el.closest(".pg-zeile") : null;
        if (!z || z === gezogen || (!z.getAttribute("data-beginn") && !(istBlock(z) && passtIn(z)))) {
            return;
        }
        ziel = z;
        wo = zone(z, y);
        markieren();
    }
    function rollenSetzen(y) {
        var h = window.innerHeight, rand = 56;
        rollen = y < rand ? -Math.ceil((rand - y) / 4) : (y > h - rand ? Math.ceil((y - h + rand) / 4) : 0);
        if (rollen && !rollTimer) {
            rollTimer = window.setInterval(function () {
                if (!rollen) { window.clearInterval(rollTimer); rollTimer = null; return; }
                window.scrollBy(0, rollen);
                if (letzt) { zielAn(letzt.x, letzt.y); }
            }, 16);
        }
    }
    function beenden() {
        if (geist) { geist.remove(); geist = null; }
        if (gezogen) { gezogen.classList.remove("wird-gezogen"); }
        document.documentElement.classList.remove("pg-zieht");
        rollen = 0;
        aufraeumen();
        gezogen = null; ziel = null; wo = ""; letzt = null;
    }
    function absenden() {
        var z = ziel, w = wo, g = gezogen;
        if (!z || !g) { return; }
        if (w === "in") {
            zform.elements.id.value = g.getAttribute("data-punkt");
            zform.elements.block.value = z.getAttribute("data-punkt");
            zform.submit();
            return;
        }
        var block = "";
        if (zuordenbar()) {
            var b = imBlock(z);
            // „nach“ einem Block = hinter den ganzen Block, nicht hinein
            block = b && passtIn(b) ? b.getAttribute("data-punkt") : "0";
        }
        form.elements.art.value = g.getAttribute("data-art");
        form.elements.id.value = g.getAttribute("data-id");
        form.elements.beginn.value = beginnFuer(z, w === "vor");
        form.elements.block.value = block;
        if (form.elements.beginn.value) { form.submit(); }
    }
    if (liste && form) {
        liste.addEventListener("pointerdown", function (ev) {
            var griff = ev.target.closest(".griff");
            if (!griff || (ev.pointerType === "mouse" && ev.button !== 0)) { return; }
            ev.preventDefault();
            gezogen = griff.closest(".pg-zeile");
            try { griff.setPointerCapture(ev.pointerId); } catch (e) { /* ausgelöste Ereignisse ohne echten Zeiger */ }
            var r = gezogen.getBoundingClientRect();
            versatz = ev.clientY - r.top;
            geist = gezogen.cloneNode(true);
            geist.classList.add("pg-geist");
            geist.setAttribute("aria-hidden", "true");
            geist.style.width = r.width + "px";
            geist.style.left = r.left + "px";
            geist.style.top = r.top + "px";
            document.body.appendChild(geist);
            gezogen.classList.add("wird-gezogen");
            document.documentElement.classList.add("pg-zieht");
        });
        liste.addEventListener("pointermove", function (ev) {
            if (!gezogen) { return; }
            ev.preventDefault();
            letzt = { x: ev.clientX, y: ev.clientY };
            geist.style.top = (ev.clientY - versatz) + "px";
            zielAn(ev.clientX, ev.clientY);
            rollenSetzen(ev.clientY);
        });
        liste.addEventListener("pointerup", function (ev) {
            if (!gezogen) { return; }
            if (letzt) { zielAn(ev.clientX, ev.clientY); }
            var los = !!letzt;
            if (los) { absenden(); }
            beenden();
        });
        liste.addEventListener("pointercancel", beenden);
        document.addEventListener("keydown", function (ev) { if (ev.key === "Escape" && gezogen) { beenden(); } });
        // Altes HTML-Ziehen des Griffs unterbinden (Bilder/Text)
        liste.addEventListener("dragstart", function (ev) { if (ev.target.closest && ev.target.closest(".griff")) { ev.preventDefault(); } });
    }

    // ---- Formular: Felder je Typ, Kürzel-Vorschlag ----
    var pf = document.getElementById("pg-formular");
    if (pf) {
        var typ = pf.elements.typ;
        var kuerzel = pf.elements.kuerzel;
        var vorschlaege = JSON.parse(pf.getAttribute("data-vorschlaege") || "{}");
        var vorher = typ.value;
        var art = document.getElementById("pg-art");
        var mehrText = document.getElementById("pg-mehr-text");
        /** Zeile unter „Weitere Angaben“: was gesetzt ist, nur Felder dieser Art. */
        var mehrZeigen = function () {
            var da = function (feld) { return !feld.closest("[data-fuer]") || !feld.closest("[data-fuer]").hidden; };
            var block = pf.elements.block_id;
            var teile = [typ.options[typ.selectedIndex].text];
            if (da(kuerzel) && kuerzel.value.trim()) { teile.push("Kürzel " + kuerzel.value.trim()); }
            if (da(block)) { teile.push(block.value ? block.options[block.selectedIndex].text : "Block " + block.options[0].text); }
            if (da(pf.elements.bring) && pf.elements.bring.value.trim()) { teile.push("Mitbringen: " + pf.elements.bring.value.trim()); }
            if (da(pf.elements.notiz) && pf.elements.notiz.value.trim()) { teile.push("mit Notiz"); }
            mehrText.textContent = teile.join(" · ");
        };
        var anzeigen = function () {
            pf.querySelectorAll("[data-fuer]").forEach(function (el) {
                el.hidden = el.getAttribute("data-fuer").split(" ").indexOf(typ.value) === -1;
            });
            art.textContent = typ.options[typ.selectedIndex].text;
            pf.elements.block_id.options[0].text = ["vortrag", "fall"].indexOf(typ.value) !== -1 ? "keiner (Hauptprogramm)" : "automatisch nach Uhrzeit";
            mehrZeigen();
        };
        typ.addEventListener("change", function () {
            if (kuerzel.value === "" || kuerzel.value === (vorschlaege[vorher] || "")) { kuerzel.value = vorschlaege[typ.value] || ""; }
            vorher = typ.value;
            anzeigen();
        });
        pf.addEventListener("input", mehrZeigen);
        pf.addEventListener("change", mehrZeigen);
        anzeigen();

        // ---- Termine ----
        var tbody = document.getElementById("pg-termine");
        var neu = document.getElementById("pg-termin-neu");
        var zaehler = 0;
        // Die leere Zeile am Ende ist nur ohne JavaScript nötig; hier dient sie als Vorlage
        var vorlage = tbody.querySelector("tr.vorlage");
        vorlage.remove();
        vorlage.classList.remove("vorlage");
        var feldIn = function (zeile, name) { return zeile.querySelector("[name=\"" + name + "[]\"]"); };
        // Leitung je Termin: Zusammenfassung im Aufklapper („wie Workshop“ oder die Namen)
        var dozText = function (zeile) {
            var s = zeile.querySelector(".t-doz summary");
            if (!s) { return; }
            var namen = [];
            zeile.querySelectorAll(".t-doz input:checked").forEach(function (c) { namen.push(c.parentNode.textContent.trim()); });
            s.textContent = namen.length ? namen.join(", ") : "wie Workshop";
        };
        var knopfWeg = function () {
            var k = document.createElement("button");
            k.type = "button";
            k.className = "klein-link";
            k.setAttribute("data-entfernen", "");
            k.textContent = "Entfernen";
            return k;
        };
        /** Gespeicherter Termin: durchgestrichen, solange sein Häkchen t_weg gesetzt ist. */
        var wegZeigen = function (zeile) {
            var weg = zeile.querySelector("[name^=\"t_weg[\"]").checked;
            zeile.classList.toggle("weg", weg);
            zeile.querySelectorAll("input[type=time], input[type=number]").forEach(function (i) { i.readOnly = weg; });
            zeile.querySelector("[data-duplizieren]").hidden = weg;
            zeile.querySelector("[data-entfernen]").textContent = weg ? "Rückgängig" : "Entfernen";
        };
        var neueZeile = function () {
            var z = vorlage.cloneNode(true);
            zaehler += 1;
            feldIn(z, "t_key").value = "n" + zaehler;
            z.querySelectorAll(".t-doz input").forEach(function (i) { i.name = "t_doz[n" + zaehler + "][]"; });
            z.querySelector("[data-duplizieren]").hidden = false;
            z.querySelector(".t-aktion").appendChild(knopfWeg());
            tbody.appendChild(z);
            return z;
        };
        /** Neuer Termin direkt im Anschluss an die Zeile quelle: gleiche Dauer, Plätze und Leitung; ohne Uhrzeit dort bleibt sie leer. */
        var anschluss = function (quelle) {
            var z = neueZeile();
            var b = feldIn(quelle, "t_beginn").value, e = feldIn(quelle, "t_ende").value;
            if (b && e && min(e) > min(b) && 2 * min(e) - min(b) < 1440) {
                feldIn(z, "t_beginn").value = e;
                feldIn(z, "t_ende").value = hm(2 * min(e) - min(b));
            }
            feldIn(z, "t_plaetze").value = feldIn(quelle, "t_plaetze").value;
            var gewaehlt = [];
            quelle.querySelectorAll(".t-doz input:checked").forEach(function (c) { gewaehlt.push(c.value); });
            z.querySelectorAll(".t-doz input").forEach(function (c) { c.checked = gewaehlt.indexOf(c.value) !== -1; });
            dozText(z);
            return z;
        };
        tbody.querySelectorAll("tr").forEach(function (zeile) {
            zeile.querySelector("[data-duplizieren]").hidden = false;
            var haken = zeile.querySelector(".mini-haken");
            if (haken) {
                haken.hidden = true;
                haken.parentNode.appendChild(knopfWeg());
                wegZeigen(zeile);
            } else if (feldIn(zeile, "t_id").value === "0") {
                zeile.querySelector(".t-aktion").appendChild(knopfWeg());
            }
        });
        if (!tbody.querySelector("tr")) { neueZeile(); }
        neu.hidden = false;
        neu.addEventListener("click", function () {
            // Anschluss an den spätesten Termin, der bleibt
            var letzte = null;
            tbody.querySelectorAll("tr:not(.weg)").forEach(function (z) {
                if (!letzte || feldIn(z, "t_ende").value >= feldIn(letzte, "t_ende").value) { letzte = z; }
            });
            feldIn(letzte ? anschluss(letzte) : neueZeile(), "t_beginn").focus();
        });
        tbody.addEventListener("change", function (ev) { if (ev.target.closest(".t-doz")) { dozText(ev.target.closest("tr")); } });
        tbody.addEventListener("click", function (ev) {
            var zeile = ev.target.closest("tr");
            if (ev.target.closest("[data-duplizieren]")) {
                feldIn(anschluss(zeile), "t_beginn").focus();
            } else if (ev.target.closest("[data-entfernen]")) {
                var weg = zeile.querySelector("[name^=\"t_weg[\"]");
                if (weg) {
                    weg.checked = !weg.checked;
                    wegZeigen(zeile);
                } else {
                    zeile.remove();
                    neu.focus();
                }
            }
        });
    }
})();
