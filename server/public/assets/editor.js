/*
 * Ein Editor für alle Textfelder (Rückmeldung 2026-10-30 (2), E-54: „Nur ein
 * Editor überall“ – der Editor der Mailings). Macht aus jedem
 * <textarea data-editor="block|inline"> ein Schreibfeld mit Werkzeugleiste;
 * das Textfeld bleibt (versteckt) die Quelle fürs Absenden. Ohne Skript bleibt
 * das Textfeld; der Server bereinigt in jedem Fall.
 *
 * Attribute am Textfeld:
 *   data-editor="block"   Absätze, Überschrift, Listen, Links (Standard)
 *   data-editor="inline"  eine Zeile: fett, kursiv, Link (Untertitel, Überschriften …)
 *   data-editor="titel"   Titel der Startseite (AP-18, E-70 (3), (4)): eine Zeile, nur
 *                         „Betonen“ (markiertes Wort, gespeichert als em) und „Trennstelle“
 *                         (weiches Trennzeichen; im Feld ein grüner Strich, im Textfeld
 *                         als <span class="trennstelle">, der Server macht daraus &shy;)
 *   data-werkzeug="…"     Knöpfe, durch Leerzeichen getrennt, aus:
 *                         fett kursiv titel liste nliste link bild knopf html betonen trennstelle
 *   data-bild-url="…"     Hochladen für „Bild“ (Antwort JSON {url, breite, hoehe})
 *   data-platzhalter='{"{vorname}": "Vorname", …}'  Knöpfe für Platzhalter
 *   data-knopf-ziel="{link}"  Vorgabe-Ziel für „Knopf“
 * Die Knöpfe zeigen an, was an der Schreibmarke gilt (fett an/aus usw.), und
 * schalten es um.
 */
(function () {
    "use strict";
    // Name je Befehl (Tooltip und für Screenreader); das Symbol setzt site.css über data-befehl
    var KNOPF = {
        fett: "Fett (Strg+B)",
        kursiv: "Kursiv (Strg+I)",
        titel: "Zwischenüberschrift",
        liste: "Aufzählung",
        nliste: "Nummerierte Liste",
        link: "Link einfügen",
        bild: "Bild hochladen und einfügen",
        knopf: "Knopf (Link als Schaltfläche) einfügen",
        html: "HTML-Quelltext bearbeiten",
        betonen: "Markiertes Wort betonen (Strg+I)",
        trennstelle: "Trennstelle an der Schreibmarke setzen oder entfernen"
    };
    var STANDARD = { block: "fett kursiv titel liste nliste link", inline: "fett kursiv link", titel: "betonen trennstelle" };
    var TRENN = "<span class=\"trennstelle\" contenteditable=\"false\" title=\"Trennstelle\"></span>"; // beim Laden
    var nr = 0;

    function esc(t) {
        return String(t).replace(/[&<>"]/g, function (c) { return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" }[c]; });
    }

    function bauen(ta) {
        if (ta.getAttribute("data-editor-fertig")) { return; }
        ta.setAttribute("data-editor-fertig", "1");
        nr += 1;
        var art = ["inline", "titel"].indexOf(ta.getAttribute("data-editor")) !== -1 ? ta.getAttribute("data-editor") : "block";
        var zeile = art !== "block";
        var werkzeug = (ta.getAttribute("data-werkzeug") || STANDARD[art]).split(/\s+/);
        var bildUrl = ta.getAttribute("data-bild-url");
        var platzhalter = {};
        try { platzhalter = JSON.parse(ta.getAttribute("data-platzhalter") || "{}"); } catch (e) { platzhalter = {}; }
        var form = ta.form;
        var csrfFeld = form ? form.querySelector("input[name=csrf]") : null;
        var label = ta.id ? document.querySelector("label[for='" + ta.id + "']") : null;

        // Werkzeugleiste
        var leiste = document.createElement("div");
        leiste.className = "werkzeug";
        leiste.setAttribute("role", "toolbar");
        leiste.setAttribute("aria-label", "Formatierung" + (label ? ": " + label.textContent.trim() : ""));
        var html = "";
        werkzeug.forEach(function (w) {
            if (w === "|") { return; }
            if (!KNOPF[w] || (w === "bild" && !bildUrl)) { return; }
            var toggle = ["fett", "kursiv", "titel", "liste", "nliste", "html", "betonen", "trennstelle"].indexOf(w) !== -1;
            html += '<button type="button" data-befehl="' + w + '" title="' + KNOPF[w] + '" aria-label="' + KNOPF[w] + '"' + (toggle ? ' aria-pressed="false"' : "") + "></button>";
        });
        var phs = Object.keys(platzhalter);
        if (phs.length) {
            phs.forEach(function (p) { html += '<button type="button" data-platzhalter="' + esc(p) + '" title="Platzhalter: ' + esc(platzhalter[p]) + '">' + esc(p) + "</button>"; });
        }
        leiste.innerHTML = html;

        // Schreibfeld
        var ed = document.createElement("div");
        ed.className = "schreibfeld" + (zeile ? " schreibfeld-zeile" : "") + (art === "titel" ? " schreibfeld-titel" : "");
        ed.contentEditable = "true";
        ed.setAttribute("role", "textbox");
        ed.setAttribute("aria-multiline", zeile ? "false" : "true");
        ed.id = (ta.id || "editor-" + nr) + "-feld";
        if (label) {
            if (!label.id) { label.id = ed.id + "-label"; }
            ed.setAttribute("aria-labelledby", label.id);
            label.setAttribute("for", ed.id);
        }
        // Höhe nach den Zeilen des Textfelds (kurze Felder wie Beschreibung, Kurzbio)
        if (art === "block" && ta.rows && ta.rows < 10) { ed.style.minHeight = (ta.rows * 1.7 + 1.8) + "em"; }
        var start = ta.value.trim();
        if (start !== "" && start.indexOf("<") === -1) {
            // Klartext: Absätze übernehmen; schon umgewandelte Zeichen („&amp;“) nicht noch einmal
            var klar = function (t) { return esc(t).replace(/&amp;(#\d+|#x[0-9a-f]+|[a-z][a-z0-9]*);/gi, "&$1;"); };
            start = zeile ? klar(start) : start.split(/\n\s*\n/).map(function (a) { return "<p>" + klar(a).replace(/\n/g, "<br>") + "</p>"; }).join("");
        }
        if (art === "titel") {
            // Trennstellen sichtbar machen (gespeichert als weiches Trennzeichen)
            start = start.replace(/&shy;|\u00AD/g, TRENN);
        }
        ed.innerHTML = start !== "" ? start : (zeile ? "" : "<p><br></p>");

        var status = document.createElement("p");
        status.className = "meta klein editor-status";
        status.setAttribute("role", "status");
        status.setAttribute("aria-live", "polite");

        // Kleiner Dialog für Link und Knopf (statt prompt)
        var dlg = document.createElement("div");
        dlg.className = "rm-dialog";
        dlg.hidden = true;
        dlg.innerHTML = '<label for="ed-' + nr + '-text" data-text-label>Linktext</label><input id="ed-' + nr + '-text" type="text">'
            + '<label for="ed-' + nr + '-ziel">Adresse (https://…' + (ta.getAttribute("data-knopf-ziel") ? " oder " + esc(ta.getAttribute("data-knopf-ziel")) : "") + ')</label><input id="ed-' + nr + '-ziel" type="text">'
            + '<div class="aktionen"><button type="button" class="knopf klein" data-ok>Einfügen</button><button type="button" class="knopf zweit klein" data-weg>Abbrechen</button></div>';

        var datei = null;
        if (bildUrl) {
            datei = document.createElement("input");
            datei.type = "file";
            datei.accept = "image/jpeg,image/png";
            datei.hidden = true;
            datei.setAttribute("aria-label", "Bild hochladen");
        }

        ta.parentNode.insertBefore(leiste, ta);
        ta.parentNode.insertBefore(ed, ta);
        ta.parentNode.insertBefore(dlg, ta.nextSibling);
        dlg.parentNode.insertBefore(status, dlg.nextSibling);
        if (datei) { status.parentNode.insertBefore(datei, status.nextSibling); }
        ta.hidden = true;

        try { document.execCommand("defaultParagraphSeparator", false, "p"); } catch (e) { /* ältere Browser */ }

        var htmlModus = false;
        var gemerkt = null;
        function sync() { if (!htmlModus) { ta.value = ed.innerHTML; } }
        ed.addEventListener("input", function () { sync(); zustand(); });
        if (form) {
            form.addEventListener("submit", function () {
                if (htmlModus) { ed.innerHTML = ta.value; }
                ta.value = ed.innerHTML;
            });
        }
        function melden(t) { status.textContent = t; }
        function auswahlMerken() {
            var s = window.getSelection();
            if (s && s.rangeCount > 0 && ed.contains(s.anchorNode)) { gemerkt = s.getRangeAt(0).cloneRange(); }
        }
        function auswahlZurueck() {
            ed.focus();
            if (gemerkt) {
                var s = window.getSelection();
                s.removeAllRanges();
                s.addRange(gemerkt);
            }
        }
        function einfuegen(h) {
            auswahlZurueck();
            document.execCommand("insertHTML", false, h);
            sync();
        }

        // Anzeige, was an der Schreibmarke gilt
        function zustand() {
            var s = window.getSelection();
            if (!s || s.rangeCount === 0 || !ed.contains(s.anchorNode)) { return; }
            var setz = function (befehl, an) {
                var b = leiste.querySelector("[data-befehl=" + befehl + "]");
                if (b) { b.setAttribute("aria-pressed", an ? "true" : "false"); }
            };
            setz("fett", document.queryCommandState("bold"));
            setz("kursiv", document.queryCommandState("italic"));
            setz("liste", document.queryCommandState("insertUnorderedList"));
            setz("nliste", document.queryCommandState("insertOrderedList"));
            setz("titel", String(document.queryCommandValue("formatBlock")).toLowerCase().replace(/[<>]/g, "") === "h2");
            setz("betonen", betontBeiMarke().length > 0);
            setz("trennstelle", trennstelleBeiMarke() !== null);
        }
        // Betontes (em/i), das die Auswahl berührt. Es ist im Editor nicht kursiv,
        // deshalb hilft queryCommandState("italic") hier nicht.
        function betontBeiMarke() {
            var s = window.getSelection();
            if (!s || s.rangeCount === 0 || !ed.contains(s.anchorNode)) { return []; }
            var r = s.getRangeAt(0);
            var treffer = [];
            ed.querySelectorAll("em, i").forEach(function (x) { if (r.intersectsNode(x)) { treffer.push(x); } });
            var n = s.anchorNode.nodeType === 1 ? s.anchorNode : s.anchorNode.parentNode;
            var hoch = n.closest ? n.closest("em, i") : null;
            if (hoch && ed.contains(hoch) && treffer.indexOf(hoch) === -1) { treffer.push(hoch); }
            return treffer;
        }
        // Direkt über die Auswahl: insertHTML hängt in Chromium Stile und einen Umbruch an
        function trennstelleEinfuegen() {
            var s = window.getSelection();
            if (!s || s.rangeCount === 0 || !ed.contains(s.anchorNode)) { return; }
            var r = s.getRangeAt(0);
            r.deleteContents();
            var t = document.createElement("span");
            t.className = "trennstelle";
            t.contentEditable = "false";
            t.title = "Trennstelle";
            r.insertNode(t);
            r.setStartAfter(t);
            r.collapse(true);
            s.removeAllRanges();
            s.addRange(r);
            gemerkt = r.cloneRange();
        }
        function betonenUmschalten() {
            var weg = betontBeiMarke();
            if (weg.length === 0) {
                document.execCommand("italic", false, null);
                return;
            }
            weg.forEach(function (x) {
                while (x.firstChild) { x.parentNode.insertBefore(x.firstChild, x); }
                x.parentNode.removeChild(x);
            });
            ed.normalize();
        }
        // Trennstelle direkt vor oder hinter der Schreibmarke (oder null)
        function trennstelleBeiMarke() {
            var s = window.getSelection();
            if (!s || s.rangeCount === 0 || !s.isCollapsed || !ed.contains(s.anchorNode)) { return null; }
            var n = s.anchorNode, o = s.anchorOffset, kand = [];
            if (n.nodeType === 3) {
                if (o === 0) { kand.push(n.previousSibling); }
                if (o === n.length) { kand.push(n.nextSibling); }
            } else {
                kand.push(n.childNodes[o - 1], n.childNodes[o]);
            }
            for (var i = 0; i < kand.length; i++) {
                if (kand[i] && kand[i].nodeType === 1 && kand[i].classList.contains("trennstelle")) { return kand[i]; }
            }
            return null;
        }
        document.addEventListener("selectionchange", function () {
            var s = window.getSelection();
            if (s && s.rangeCount > 0 && ed.contains(s.anchorNode)) { auswahlMerken(); zustand(); }
        });
        ed.addEventListener("keyup", auswahlMerken);
        ed.addEventListener("mouseup", auswahlMerken);
        ed.addEventListener("blur", auswahlMerken);

        if (zeile) {
            // Eine Zeile: Enter nicht als Absatz, Einfügen nur als Text; im Titel kein Fett und Unterstrichen
            ed.addEventListener("keydown", function (ev) {
                var taste = String(ev.key).toLowerCase();
                if (ev.key === "Enter" || (art === "titel" && (ev.ctrlKey || ev.metaKey) && (taste === "b" || taste === "u"))) { ev.preventDefault(); }
                if (art === "titel" && (ev.ctrlKey || ev.metaKey) && taste === "i") {
                    ev.preventDefault();
                    betonenUmschalten();
                    sync();
                    zustand();
                }
            });
            ed.addEventListener("paste", function (ev) {
                var t = (ev.clipboardData || window.clipboardData).getData("text");
                ev.preventDefault();
                document.execCommand("insertText", false, t.replace(/\s+/g, " "));
            });
        }

        var dialogArt = null;
        function dialogAuf(w) {
            auswahlMerken();
            dialogArt = w;
            var s = window.getSelection();
            var markiert = s && s.rangeCount > 0 && ed.contains(s.anchorNode) ? s.toString() : "";
            dlg.querySelector("[data-text-label]").textContent = w === "knopf" ? "Text auf dem Knopf" : "Linktext";
            dlg.querySelector("input[type=text]").value = markiert || (w === "knopf" ? "Deine Anmeldung ansehen" : "");
            dlg.querySelectorAll("input[type=text]")[1].value = w === "knopf" && ta.getAttribute("data-knopf-ziel") ? ta.getAttribute("data-knopf-ziel") : "https://";
            dlg.hidden = false;
            dlg.querySelector("input[type=text]").focus();
        }
        dlg.querySelector("[data-weg]").addEventListener("click", function () { dlg.hidden = true; auswahlZurueck(); });
        dlg.querySelector("[data-ok]").addEventListener("click", function () {
            var felder = dlg.querySelectorAll("input[type=text]");
            var text = felder[0].value.trim();
            var ziel = felder[1].value.trim();
            var erlaubt = ta.getAttribute("data-knopf-ziel");
            if (!/^(https:\/\/\S+|mailto:\S+@\S+)$/i.test(ziel) && !(erlaubt && ziel === erlaubt)) {
                melden("Bitte eine Adresse mit https:// (oder mailto:) eintragen.");
                return;
            }
            dlg.hidden = true;
            text = text || ziel;
            if (dialogArt === "knopf") {
                einfuegen('<p><a class="knopf" href="' + esc(ziel) + '">' + esc(text) + "</a></p><p><br></p>");
            } else {
                einfuegen('<a href="' + esc(ziel) + '">' + esc(text) + "</a>");
            }
            melden("");
        });

        if (datei) {
            datei.addEventListener("change", function () {
                if (!datei.files || datei.files.length === 0) { return; }
                var fd = new FormData();
                fd.append("bild", datei.files[0]);
                melden("Bild wird hochgeladen …");
                if (csrfFeld) { fd.append("csrf", csrfFeld.value); }
                ws.post(bildUrl, fd)
                    .then(function (d) {
                        if (!d.ok) { melden(d.fehler || "Das Bild ließ sich nicht hochladen."); return; }
                        einfuegen('<p><img src="' + esc(d.url) + '" alt="" data-breite="100"></p>');
                        melden("Bild eingefügt. Klick aufs Bild: halbe oder volle Breite.");
                    })
                    .then(function () { datei.value = ""; });
            });
        }
        ed.addEventListener("click", function (ev) {
            var img = ev.target.closest ? ev.target.closest("img") : null;
            if (img && ed.contains(img)) {
                img.setAttribute("data-breite", img.getAttribute("data-breite") === "50" ? "100" : "50");
                sync();
                melden("Bildbreite: " + img.getAttribute("data-breite") + " %");
            }
        });

        leiste.addEventListener("mousedown", function (ev) {
            if (ev.target.closest("button")) { ev.preventDefault(); }
        });
        leiste.addEventListener("click", function (ev) {
            var b = ev.target.closest("button");
            if (!b) { return; }
            var ph = b.getAttribute("data-platzhalter");
            if (ph) {
                if (htmlModus) { return; }
                auswahlZurueck();
                document.execCommand("insertText", false, ph);
                sync();
                return;
            }
            var befehl = b.getAttribute("data-befehl");
            if (befehl === "html") {
                htmlModus = !htmlModus;
                if (htmlModus) { ta.value = ed.innerHTML; } else { ed.innerHTML = ta.value; }
                ta.hidden = !htmlModus;
                ed.hidden = htmlModus;
                b.setAttribute("aria-pressed", htmlModus ? "true" : "false");
                leiste.querySelectorAll("button").forEach(function (x) { if (x !== b) { x.disabled = htmlModus; } });
                (htmlModus ? ta : ed).focus();
                return;
            }
            if (htmlModus) { return; }
            auswahlZurueck();
            if (befehl === "fett") {
                document.execCommand("bold", false, null);
            } else if (befehl === "kursiv") {
                document.execCommand("italic", false, null);
            } else if (befehl === "betonen") {
                betonenUmschalten();
            } else if (befehl === "trennstelle") {
                var t = trennstelleBeiMarke();
                if (t) {
                    t.parentNode.removeChild(t);
                    melden("Trennstelle entfernt.");
                } else {
                    trennstelleEinfuegen();
                    melden("Trennstelle gesetzt: Das Wort darf nur hier getrennt werden.");
                }
            } else if (befehl === "titel") {
                var block = String(document.queryCommandValue("formatBlock")).toLowerCase().replace(/[<>]/g, "");
                document.execCommand("formatBlock", false, block === "h2" ? "<p>" : "<h2>");
            } else if (befehl === "liste") {
                document.execCommand("insertUnorderedList", false, null);
            } else if (befehl === "nliste") {
                document.execCommand("insertOrderedList", false, null);
            } else if (befehl === "link" || befehl === "knopf") {
                dialogAuf(befehl);
                return;
            } else if (befehl === "bild") {
                datei.click();
                return;
            }
            sync();
            zustand();
        });
    }

    function alle() {
        document.querySelectorAll("textarea[data-editor]").forEach(bauen);
    }
    alle();
    window.wsEditor = alle;
}());
