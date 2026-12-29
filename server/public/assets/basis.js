/*
 * JS-Basis (AP-17 Unterpunkt 7, Review V-42 bis V-45): auf jeder Seite zuerst
 * geladen (defer, also nach dem Aufbau der Seite). Enthält
 *   window.ws   gemeinsame Helfer für die übrigen Skripte:
 *     ws.csrf()                 CSRF-Token aus <meta name="csrf"> bzw. dem ersten Formularfeld
 *     ws.post(url, felder)      POST (Objekt oder FormData) mit CSRF, Antwort als Objekt {ok, fehler, …}
 *     ws.get(url)               GET, Antwort als Objekt {ok, fehler, …}
 *     ws.melden(el, text)       Meldung in ein Element schreiben (leer = verbergen)
 *     ws.dialog({titel, inhalt, art, knoepfe})  einheitlicher Dialog (gefahr, bestaetigen, info)
 *     ws.oeffnen(dialogEl)      ein <dialog> modal öffnen; Klick daneben schließt
 *     ws.geaendert(form)        ungespeicherte Änderungen? (Formulare mit knopfzeile(), AP-31)
 *     ws.verwerfen(dann)        Rückfrage „Änderungen verwerfen?“, ruft bei „Verwerfen“ dann() auf
 *     ws.minuten("19:30"), ws.hm(1170)          Uhrzeiten (mit führender Null)
 *     ws.b64u(buffer), ws.bytes(text)           Base64url für WebAuthn
 *     ws.pkAntwort(c), ws.pkAbgebrochen(e)      Passkey: Antwort für den Server, Abbruch durch die Person
 *     ws.vorschau(form, frame, opt)             Formularstand im iframe zeigen, liefert laden()
 *   die Bestätigungsdialoge (bisher dialog.js),
 *   die Popups der Einstellungen und die Schublade (AP-31, AP-24),
 *   die stehende Kopfleiste (bisher kopf.js) und
 *   den Schutz vor doppeltem Absenden eines Formulars (AP-30).
 *
 * Codestil (CLAUDE.md): doppelte Anführungszeichen, 4 Leerzeichen, NodeList.forEach.
 */
(function () {
    "use strict";

    var ws = {};

    ws.csrf = function () {
        var m = document.querySelector("meta[name=csrf]");
        if (m) { return m.getAttribute("content") || ""; }
        var f = document.querySelector("input[name=csrf]");
        return f ? f.value : "";
    };

    /** Antwort als Objekt: JSON des Servers, ok nur bei HTTP-Erfolg und ohne ok:false. */
    function antwort(r) {
        return r.json().then(function (d) {
            d = d && typeof d === "object" ? d : {};
            d.ok = r.ok && d.ok !== false;
            return d;
        }, function () {
            return { ok: false, fehler: "Unerwartete Antwort. Bitte die Seite neu laden." };
        });
    }
    function netzFehler() {
        return { ok: false, fehler: "Keine Verbindung. Bitte die Seite neu laden." };
    }

    ws.post = function (url, felder) {
        var fd = felder instanceof FormData ? felder : new FormData();
        if (!(felder instanceof FormData)) {
            Object.keys(felder || {}).forEach(function (k) { fd.append(k, felder[k]); });
        }
        if (!fd.has("csrf")) { fd.append("csrf", ws.csrf()); }
        return fetch(url, { method: "POST", body: fd, credentials: "same-origin", headers: { "Accept": "application/json" } })
            .then(antwort, netzFehler);
    };

    ws.get = function (url) {
        return fetch(url, { credentials: "same-origin", headers: { "Accept": "application/json" } }).then(antwort, netzFehler);
    };

    ws.melden = function (el, text) {
        if (!el) { return; }
        el.textContent = text || "";
        el.hidden = !text;
    };

    ws.minuten = function (hm) {
        var t = String(hm).split(":");
        return Number(t[0]) * 60 + Number(t[1]);
    };
    ws.hm = function (min) {
        min = Math.max(0, Math.min(23 * 60 + 59, Math.round(min)));
        var h = Math.floor(min / 60), m = min % 60;
        return (h < 10 ? "0" : "") + h + ":" + (m < 10 ? "0" : "") + m;
    };

    ws.b64u = function (buf) {
        var b = new Uint8Array(buf), s = "";
        for (var i = 0; i < b.length; i++) { s += String.fromCharCode(b[i]); }
        return btoa(s).replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
    };
    ws.bytes = function (text) {
        var s = atob(text.replace(/-/g, "+").replace(/_/g, "/") + "===".slice((text.length + 3) % 4));
        var b = new Uint8Array(s.length);
        for (var i = 0; i < s.length; i++) { b[i] = s.charCodeAt(i); }
        return b.buffer;
    };

    /** Antwort des Passkeys als JSON für /passkey, beim Bestätigen (Signatur) und beim Anlegen (attestationObject). */
    ws.pkAntwort = function (c) {
        var r = c.response, a = { rawId: ws.b64u(c.rawId), clientDataJSON: ws.b64u(r.clientDataJSON) };
        if (r.attestationObject) {
            a.attestationObject = ws.b64u(r.attestationObject);
        } else {
            a.authenticatorData = ws.b64u(r.authenticatorData);
            a.signature = ws.b64u(r.signature);
        }
        return JSON.stringify(a);
    };
    /** Hat die Person die Passkey-Abfrage abgebrochen (oder ist sie abgelaufen)? */
    ws.pkAbgebrochen = function (e) {
        return !!e && (e.name === "NotAllowedError" || e.name === "AbortError");
    };

    /**
     * Vorschau (AP-25, E-89): schickt den Stand des Formulars per POST an data-vorschau und zeigt die Antwort
     * im iframe, ohne zu speichern. Dateifelder gehen nicht mit. Liefert die Funktion zum Laden.
     *   opt.vorher   direkt vor dem Absenden, zum Beispiel um die Scrollstelle zu merken
     *   opt.nachher  wenn die Vorschau mit dem neuesten Stand geladen ist
     * Firefox verwirft eine Formular-Navigation, wenn die vorige ins selbe iframe noch lädt: dann nicht neu
     * absenden, sondern nach dem Laden mit dem neuesten Stand nachholen (Browser-Lauf nach AP-19).
     */
    ws.vorschau = function (form, frame, opt) {
        var laedt = 0; // Zeitpunkt des laufenden Ladens, 0 = keins
        var nochmal = false;
        function laden() {
            if (laedt && Date.now() - laedt < 8000) {
                nochmal = true;
                return;
            }
            laedt = Date.now();
            if (opt.vorher) { opt.vorher(); }
            var aktion = form.getAttribute("action");
            var enctype = form.getAttribute("enctype");
            var dateien = form.querySelectorAll("input[type=file]:not([disabled])");
            dateien.forEach(function (d) { d.disabled = true; });
            form.setAttribute("action", form.getAttribute("data-vorschau"));
            form.setAttribute("target", frame.name);
            form.removeAttribute("enctype");
            HTMLFormElement.prototype.submit.call(form);
            form.setAttribute("action", aktion);
            form.removeAttribute("target");
            if (enctype) { form.setAttribute("enctype", enctype); }
            dateien.forEach(function (d) { d.disabled = false; });
        }
        frame.addEventListener("load", function () {
            laedt = 0;
            if (nochmal) {
                nochmal = false;
                laden();
                return;
            }
            opt.nachher();
        });
        return laden;
    };

    /** <dialog> modal öffnen; Klick auf den Hintergrund schließt (Escape schließt der Browser). */
    ws.oeffnen = function (dlg) {
        if (!dlg || typeof dlg.showModal !== "function") { return false; }
        if (!dlg.hasAttribute("data-ws-offen")) {
            dlg.setAttribute("data-ws-offen", "1");
            dlg.addEventListener("click", function (ev) {
                if (ev.target !== dlg) { return; }
                var r = dlg.getBoundingClientRect();
                if (ev.clientX < r.left || ev.clientX > r.right || ev.clientY < r.top || ev.clientY > r.bottom) {
                    dlg.close();
                }
            });
        }
        dlg.showModal();
        return true;
    };

    var nr = 0;
    /**
     * Einheitlicher Dialog (Rückmeldung 2026-10-30, Entwurf C). Liefert das <dialog>.
     *   titel    Überschrift
     *   inhalt   Element(e) oder Text für den Inhalt
     *   art      "gefahr" (Standard), "bestaetigen" oder "info"
     *   knoepfe  Liste von Elementen (z. B. Absende-Knöpfe) für die Knopfzeile; „Abbrechen“
     *            (info: „Schließen“, ohne weitere Knöpfe „Verstanden“) kommt selbst dazu
     *   nein     Text des Knopfs, der nur schließt (Standard wie oben)
     *   nach     Element, hinter dem der Dialog im Dokument steht (Standard: Ende von body)
     */
    ws.dialog = function (opt) {
        nr += 1;
        var art = opt.art || "gefahr";
        var dlg = document.createElement("dialog");
        dlg.className = "dlg dlg-" + art;
        dlg.setAttribute("aria-labelledby", "dlg-t-" + nr);
        var karte = document.createElement("div");
        karte.className = "dlg-karte";
        karte.innerHTML = "<h2 class=\"dlg-titel\" id=\"dlg-t-" + nr + "\"></h2><div class=\"dlg-inhalt\"></div><div class=\"dlg-knoepfe\"></div>";
        karte.querySelector(".dlg-titel").textContent = opt.titel || "";
        var inhalt = karte.querySelector(".dlg-inhalt");
        [].concat(opt.inhalt || []).forEach(function (n) {
            inhalt.appendChild(typeof n === "string" ? Object.assign(document.createElement("p"), { textContent: n }) : n);
        });
        var knoepfe = karte.querySelector(".dlg-knoepfe");
        (opt.knoepfe || []).forEach(function (b) {
            b.classList.remove("gefahr", "zweit", "klein");
            b.classList.add("knopf", "dlg-ja");
            knoepfe.appendChild(b);
        });
        var nein = document.createElement("button");
        nein.type = "button";
        nein.className = "knopf zweit dlg-nein";
        nein.textContent = opt.nein || (art === "info" ? "Schließen" : "Abbrechen");
        nein.addEventListener("click", function () { dlg.close(); });
        knoepfe.insertBefore(nein, knoepfe.firstChild);
        if (knoepfe.querySelectorAll(".dlg-ja").length === 0 && art === "info") {
            nein.textContent = "Verstanden";
            nein.className = "knopf dlg-ja";
        }
        // Bei Löschen ist „Abbrechen“ vorausgewählt
        if (art === "gefahr") { nein.setAttribute("autofocus", ""); }
        dlg.appendChild(karte);
        if (opt.nach && opt.nach.parentNode) {
            opt.nach.parentNode.insertBefore(dlg, opt.nach.nextSibling);
        } else {
            document.body.appendChild(dlg);
        }
        dlg.addEventListener("click", function (ev) { if (ev.target === dlg) { dlg.close(); } });
        return dlg;
    };

    window.ws = ws;

    /* ---- Sitzung beim Schreiben offen halten (E-109) -----------------------------
     * Die Sitzung endet nach 30 Minuten ohne Anfrage. Wer so lange an einem Text schreibt, ist aber nicht
     * weg: Beim Tippen meldet sich die Seite höchstens alle 5 Minuten, sonst ginge der Text beim Speichern verloren. */
    var gemeldet = Date.now();
    document.addEventListener("input", function () {
        if (Date.now() - gemeldet < 300000) { return; }
        gemeldet = Date.now();
        fetch("/wach", { credentials: "same-origin", cache: "no-store" }).catch(function () { return null; });
    });

    /* ---- Bestätigungen (bisher dialog.js) --------------------------------------
     * Ohne JavaScript bleibt jede Nachfrage ein aufklappbares <details class="bestaetigen">
     * mit Formular darin (bestaetigung_html). Mit JavaScript wird daraus ws.dialog:
     *   data-art="bestaetigen|gefahr|info", data-titel="…", data-ausloeser="id [id …]" (andere Knöpfe öffnen).
     * Die Knöpfe bleiben in ihrem Formular (Attribut form), Absenden funktioniert wie vorher.
     * Steht details schon offen (z. B. nach einem Fehler), öffnet sich der Dialog sofort. */
    function umbauen(det) {
        var summary = det.querySelector(":scope > summary");
        if (!summary) { return; }
        var art = det.getAttribute("data-art") || "gefahr";
        var titel = det.getAttribute("data-titel") || summary.textContent.trim().replace(/\s*…$/, "") + "?";
        var teile = [];
        det.childNodes.forEach(function (n) { if (n !== summary) { teile.push(n); } });
        var halter = document.createElement("div");
        teile.forEach(function (n) { halter.appendChild(n); });
        // Absende-Knöpfe in die Knopfzeile, im eigenen Formular (getAttribute statt f.id:
        // ein Feld name="id" im Formular überdeckt sonst die Eigenschaft)
        var ja = [];
        halter.querySelectorAll("button[type=submit], button:not([type])").forEach(function (b) {
            var f = b.form;
            if (f) {
                if (!f.getAttribute("id")) {
                    f.setAttribute("id", "dlg-form-" + (nr + 1) + "-" + Math.random().toString(36).slice(2, 7));
                }
                b.setAttribute("form", f.getAttribute("id"));
            }
            ja.push(b);
        });
        var inhalt = [];
        halter.childNodes.forEach(function (n) { inhalt.push(n); });
        var dlg = ws.dialog({ titel: titel, inhalt: inhalt, art: art, knoepfe: ja, nach: det });

        var andere = (det.getAttribute("data-ausloeser") || "").split(" ").map(function (id) { return id && document.getElementById(id); }).filter(Boolean);
        var knopf = andere[0] || document.createElement("button");
        if (andere.length === 0) {
            knopf.type = "button";
            knopf.className = summary.className;
            knopf.innerHTML = summary.innerHTML;
            if (summary.id) {
                var sid = summary.id;
                summary.removeAttribute("id");
                knopf.id = sid;
            }
            det.parentNode.insertBefore(knopf, det);
        }
        (andere.length ? andere : [knopf]).forEach(function (k) {
            k.hidden = false;
            k.setAttribute("aria-haspopup", "dialog");
            k.addEventListener("click", function () { knopf = k; dlg.showModal(); });
        });
        var offen = det.hasAttribute("open");
        det.remove();
        dlg.addEventListener("close", function () { knopf.focus(); });
        if (offen) { dlg.showModal(); }
    }
    function alleDialoge() {
        if (typeof HTMLDialogElement !== "function") { return; }
        document.querySelectorAll("details.bestaetigen").forEach(umbauen);
    }
    alleDialoge();
    window.wsDialoge = alleDialoge;

    /* ---- Ungespeicherte Änderungen (AP-31) --------------------------------------
     * Gilt für jedes Formular mit knopfzeile(). Verglichen wird der Inhalt der Felder mit dem Stand
     * beim Laden: Ist alles wieder wie vorher, gilt nichts mehr als geändert. data-ungespeichert an
     * der Zeile (nach einem Fehler) heißt: Die Eingaben sind schon beim Laden nicht gespeichert. */
    var beobachtet = [];
    function stand(form) {
        var teile = [];
        Array.prototype.forEach.call(form.elements, function (f) {
            if (!f.name || f.type === "submit" || f.type === "button") { return; }
            var wert = f.value;
            if (f.type === "checkbox" || f.type === "radio") {
                wert = f.checked ? f.value : null;
            } else if (f.type === "file") {
                wert = Array.prototype.map.call(f.files, function (d) { return d.name + ":" + d.size; }).join("|");
            } else if (f.hidden && f.getAttribute("data-editor-fertig")) {
                // Textfeld mit Editor: Das Schreibfeld zählt, der Editor formt den Text im Textfeld erst beim Tippen um
                wert = document.getElementById(f.id + "-feld").innerHTML;
            }
            teile.push([f.name, wert]);
        });
        return JSON.stringify(teile);
    }
    function eintrag(form) { return beobachtet.filter(function (b) { return b.form === form; })[0]; }
    ws.geaendert = function (form) {
        var b = eintrag(form);
        return !!b && (b.offen || stand(form) !== b.vorher);
    };
    function anzeigen() {
        beobachtet.forEach(function (b) {
            var an = ws.geaendert(b.form);
            if (b.an === an) { return; }
            b.an = an;
            b.zeile.classList.toggle("ungespeichert", an);
            b.zeile.querySelector(".knopfzeile-stand").textContent = an ? "Noch nicht gespeichert" : "";
        });
    }
    ws.verwerfen = function (dann) {
        var ja = document.createElement("button");
        ja.type = "button";
        ja.textContent = "Verwerfen";
        var dlg = ws.dialog({ titel: "Änderungen verwerfen?", inhalt: "Deine Änderungen sind noch nicht gespeichert.", knoepfe: [ja], nein: "Weiter bearbeiten" });
        ja.addEventListener("click", function () { dlg.close(); dann(); });
        dlg.addEventListener("close", function () { dlg.remove(); });
        dlg.showModal();
    };
    // Erst nach allen Skripten: Editor und Termine haben die Felder dann fertig aufgebaut
    document.addEventListener("DOMContentLoaded", function () {
        document.querySelectorAll(".knopfzeile").forEach(function (zeile) {
            var form = zeile.querySelector("button[type=submit]").form;
            if (form) { beobachtet.push({ form: form, zeile: zeile, vorher: stand(form), offen: zeile.hasAttribute("data-ungespeichert"), an: false }); }
        });
        if (beobachtet.length === 0) { return; }
        anzeigen();
        // Knöpfe (Termin duplizieren, Liste im Editor) ändern Felder ohne eigenes Ereignis, darum auch nach Klicks
        ["input", "change", "click"].forEach(function (art) {
            document.addEventListener(art, function () { window.setTimeout(anzeigen, 0); });
        });
    });

    /* ---- Popups der Einstellungen (AP-31) ---------------------------------------
     * Ohne JavaScript klappt <details class="einst-auf"> in der Kachel auf. Mit JavaScript wird der Inhalt
     * ein <dialog>: Kopf mit Titel und „Schließen“, scrollender Inhalt, feste Knopfzeile. Offen ausgeliefert
     * (nach einem Fehler): öffnet sich gleich. */
    function zumPopup(det) {
        var summary = det.querySelector(":scope > summary");
        var form = det.querySelector("form");
        var titel = summary.querySelector(".kasten-titel");
        nr += 1;
        var dlg = document.createElement("dialog");
        dlg.className = "popup popup-formular";
        dlg.setAttribute("aria-labelledby", "popup-t-" + nr);
        dlg.innerHTML = "<div class=\"popup-innen\"><div class=\"popup-kopf\"><h2 class=\"kasten-titel\" tabindex=\"-1\" id=\"popup-t-" + nr + "\"></h2>"
            + "<button type=\"button\" class=\"knopf zweit klein\">Schließen</button></div></div>";
        dlg.querySelector("h2").textContent = titel.textContent;
        dlg.firstChild.appendChild(form);

        var kopf = document.createElement("div");
        kopf.className = "einst-kopf";
        kopf.appendChild(titel);
        var knopf = document.createElement("button");
        knopf.type = "button";
        knopf.className = "knopf zweit klein";
        knopf.textContent = "Bearbeiten";
        knopf.setAttribute("aria-label", "Bearbeiten: " + titel.textContent);
        knopf.setAttribute("aria-haspopup", "dialog");
        kopf.appendChild(knopf);
        var offen = det.open;
        det.parentNode.insertBefore(kopf, det);
        det.parentNode.replaceChild(dlg, det);

        var abbrechen = form.querySelector("button[value=abbrechen]");
        var verwerfen = function () {
            // Nach einem Fehler stehen die falschen Werte im Formular: den gespeicherten Stand neu laden
            if (eintrag(form).offen) {
                abbrechen.setAttribute("data-laden", "");
                abbrechen.click();
                return;
            }
            form.reset();
            anzeigen();
            dlg.close();
        };
        var schliessen = function () {
            if (ws.geaendert(form)) { ws.verwerfen(verwerfen); } else { dlg.close(); }
        };
        var oeffnen = function () {
            dlg.showModal();
            (form.querySelector("[aria-invalid=true]") || dlg.querySelector("h2")).focus();
        };
        knopf.addEventListener("click", oeffnen);
        dlg.querySelector(".popup-kopf .knopf").addEventListener("click", schliessen);
        abbrechen.addEventListener("click", function (ev) {
            if (abbrechen.hasAttribute("data-laden")) { return; }
            ev.preventDefault();
            schliessen();
        });
        // Klick daneben nur, wenn er dort auch begann (nicht beim Markieren von Text über den Rand hinaus)
        var daneben = false;
        dlg.addEventListener("mousedown", function (ev) { daneben = ev.target === dlg; });
        dlg.addEventListener("click", function (ev) { if (daneben && ev.target === dlg) { schliessen(); } });
        // Escape über die Taste abfangen (ein zweites „cancel“ lässt Chrome nicht aufhalten), „cancel“ für die Zurück-Geste
        dlg.addEventListener("keydown", function (ev) {
            if (ev.key === "Escape") { ev.preventDefault(); schliessen(); }
        });
        dlg.addEventListener("cancel", function (ev) {
            if (ev.target === dlg) { ev.preventDefault(); schliessen(); }
        });
        dlg.addEventListener("close", function (ev) { if (ev.target === dlg) { knopf.focus(); } });
        return offen ? oeffnen : null;
    }
    if (typeof HTMLDialogElement === "function") {
        var offene = [];
        document.querySelectorAll("details.einst-auf").forEach(function (det) {
            var auf = zumPopup(det);
            if (auf) { offene.push(auf); }
        });
        if (offene.length) { offene[0](); }
    }

    // Aufklapp-Menüs schließen bei Klick daneben und mit Escape: Zeilen-Menüs (Team-Konten, AP-13, auch nach der
    // Wahl eines Punkts), Personen-Menü, Wechsler der Veranstaltung, Handy-Menüs (Rückmeldung 2026-12-02)
    var MENUES = "details.zeilen-menue[open], details.person-menue[open], details.va-wechsler[open], details.menue[open], details.team-menue[open]";
    document.addEventListener("click", function (ev) {
        var punkt = ev.target.closest ? ev.target.closest(".zeilen-menue .menue-punkt") : null;
        if (ev.target.closest && ev.target.closest(".kopf-menue-knopf")) { return; } // öffnet das Kopfmenü von außen
        document.querySelectorAll(MENUES).forEach(function (m) {
            if (punkt ? m.contains(punkt) : !m.contains(ev.target)) {
                m.open = false;
            }
        });
    });
    document.addEventListener("keydown", function (ev) {
        if (ev.key !== "Escape" || document.querySelector("dialog[open]")) { return; }
        document.querySelectorAll(MENUES).forEach(function (m) {
            m.open = false;
            if (m.contains(document.activeElement)) { m.querySelector("summary").focus(); }
            ev.preventDefault();
        });
    });

    /* ---- Stehende Kopfleiste (bisher kopf.js; AP-12, E-60) ---------------------
     * Desktop: Die Zeile mit Name und Navigation bleibt oben (CSS sticky), beim Scrollen mit Linie; ihre
     * Höhe ändert sich nie. Handy: Beim Scrollen nach unten verschwindet sie, rechts
     * oben bleibt ein kleiner „Menü“-Knopf; beim Scrollen nach oben kommt sie zurück. */
    (function () {
        var kopf = document.querySelector("header.kopf");
        if (!kopf) { return; }
        var menue = kopf.querySelector("details.menue");
        var schmal = window.matchMedia("(max-width: 759px)");
        var knopf = document.createElement("button");
        knopf.type = "button";
        knopf.className = "kopf-menue-knopf";
        knopf.textContent = "Menü";
        knopf.setAttribute("aria-label", "Menü öffnen");
        document.body.appendChild(knopf);

        var letztes = window.scrollY, wartet = false;
        function setzen(weg) {
            kopf.classList.toggle("versteckt", weg);
            document.body.classList.toggle("kopf-weg", weg);
        }
        function pruefen() {
            wartet = false;
            var y = window.scrollY;
            kopf.classList.toggle("gescrollt", y > 8);
            if (!schmal.matches || (menue && menue.open)) {
                setzen(false);
            } else if (y > 120 && y > letztes + 4) {
                setzen(true);
            } else if (y < letztes - 4 || y <= 120) {
                setzen(false);
            }
            letztes = y;
        }
        window.addEventListener("scroll", function () {
            if (!wartet) { wartet = true; window.requestAnimationFrame(pruefen); }
        }, { passive: true });
        if (schmal.addEventListener) { schmal.addEventListener("change", pruefen); } else { schmal.addListener(pruefen); }
        knopf.addEventListener("click", function () {
            setzen(false);
            if (menue) {
                menue.open = true;
                var s = menue.querySelector("summary");
                if (s) { s.focus(); }
            }
        });
        pruefen();
    }());

    // Doppelklick auf „Senden“, „Speichern“ …: dasselbe Formular einige Sekunden lang nicht noch einmal
    // abschicken (AP-30). Am window, also nach allen anderen Skripten: Was sie selbst übernehmen, bleibt frei.
    var DOPPELT_MS = 8000;
    window.addEventListener("submit", function (ev) {
        var f = ev.target;
        if (ev.defaultPrevented || String(f.getAttribute("method")).toLowerCase() !== "post" || f.getAttribute("target")) { return; }
        if (Date.now() - Number(f.getAttribute("data-gesendet") || 0) < DOPPELT_MS) {
            ev.preventDefault();
            return;
        }
        f.setAttribute("data-gesendet", String(Date.now()));
    });
    window.addEventListener("pageshow", function (ev) {
        // Mit „Zurück“ aus dem Speicher des Browsers geholt: alles wieder frei
        if (ev.persisted) {
            document.querySelectorAll("form[data-gesendet]").forEach(function (f) { f.removeAttribute("data-gesendet"); });
        }
    });

    // Auswahlfeld, das sein Formular gleich abschickt (Personen: „Gruppieren nach“, AP-24)
    document.querySelectorAll("select[data-auto-senden]").forEach(function (s) {
        s.addEventListener("change", function () { if (s.form) { s.form.submit(); } });
    });

    // Schublade (Personen, AP-24): Fokus auf den Titel, Escape schließt (außer ein Dialog ist offen)
    var schublade = document.querySelector(".schublade[data-zu]");
    if (schublade) {
        var sTitel = schublade.querySelector("#schublade-titel");
        if (sTitel && !schublade.querySelector(".meldung.fehler")) {
            sTitel.setAttribute("tabindex", "-1");
            sTitel.focus({ preventScroll: true });
        }
        var sForm = function () { return beobachtet.map(function (b) { return b.form; }).filter(function (f) { return schublade.contains(f) && ws.geaendert(f); })[0]; };
        // Jeder Link, der die Schublade verlässt (Schließen, Abbrechen, Klick daneben), fragt bei Änderungen nach (AP-31)
        document.addEventListener("click", function (ev) {
            var a = ev.target.closest(".schublade a[href], a.schublade-grund");
            if (!a || a.target || ev.defaultPrevented || ev.ctrlKey || ev.metaKey || ev.shiftKey || !sForm()) { return; }
            ev.preventDefault();
            ws.verwerfen(function () { window.location.href = a.href; });
        });
        // Schließt Escape gerade einen Dialog, feuert danach „cancel“; erst danach entscheiden
        var dialogZu = 0;
        document.addEventListener("cancel", function () { dialogZu = Date.now(); }, true);
        document.addEventListener("close", function () { dialogZu = Date.now(); }, true);
        document.addEventListener("keydown", function (ev) {
            if (ev.key !== "Escape" || ev.defaultPrevented || document.querySelector("dialog[open]") || ev.target.closest("input, textarea, select, dialog")) { return; }
            window.setTimeout(function () {
                if (Date.now() - dialogZu <= 300 || document.querySelector("dialog[open]")) { return; }
                var zu = function () { window.location.href = schublade.getAttribute("data-zu"); };
                if (sForm()) { ws.verwerfen(zu); } else { zu(); }
            }, 50);
        });
    }

    // Fehlermeldung nach dem Absenden sichtbar machen (AP-13): liegt sie außerhalb, dorthin scrollen
    var fehler = document.querySelector(".meldung.fehler");
    if (fehler) {
        var r = fehler.getBoundingClientRect();
        if (r.top < 0 || r.bottom > window.innerHeight) {
            fehler.scrollIntoView({ block: "center" });
        }
    }
}());
