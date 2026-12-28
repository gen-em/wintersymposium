/*
 * Vorschau beim Bearbeiten (AP-25, E-89): Ein Formular mit data-vorschau="<Adresse>"
 * und data-vorschau-ziel="<name des iframe>" schickt seinen Stand beim Tippen (kurz
 * verzögert) per POST an die Vorschau-Seite und zeigt die Antwort im iframe – mit
 * dem Code der Startseite, ohne zu speichern. Dateifelder gehen nicht mit (das Foto
 * erscheint nach dem Speichern). Das iframe wächst mit seinem Inhalt.
 * Umschalter data-vorschau-wahl="<name des iframe>" (AP-31, Programmpunkt): Knöpfe
 * data-ansicht="formular|vorschau" zeigen den passenden Bereich data-ansicht-inhalt;
 * geladen wird dann erst, wenn die Vorschau zu sehen ist.
 * Wie die Vorschau der Startseite (startseite.js): Firefox verwirft eine
 * Formular-Navigation, wenn die vorige ins selbe iframe noch lädt – dann nach dem
 * Laden mit dem neuesten Stand nachholen.
 */
(function () {
    "use strict";

    document.querySelectorAll("form[data-vorschau][data-vorschau-ziel]").forEach(function (form) {
        var frame = document.querySelector("iframe[name=\"" + form.getAttribute("data-vorschau-ziel") + "\"]");
        if (!frame) { return; }
        var box = frame.closest("[data-vorschau-box]");
        if (box) { box.hidden = false; }
        var wahl = document.querySelector("[data-vorschau-wahl=\"" + frame.name + "\"]");
        var laedt = 0;
        var nochmal = false;
        var timer = 0;

        function laden() {
            if (laedt && Date.now() - laedt < 8000) {
                nochmal = true;
                return;
            }
            laedt = Date.now();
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

        function spaeter() {
            if (frame.closest("[hidden]")) { return; }
            window.clearTimeout(timer);
            timer = window.setTimeout(laden, 400);
        }

        frame.addEventListener("load", function () {
            laedt = 0;
            if (nochmal) {
                nochmal = false;
                laden();
                return;
            }
            var doc = frame.contentDocument;
            if (!doc || !doc.body) { return; }
            var anpassen = function () {
                if (doc.documentElement.scrollHeight > frame.clientHeight) { frame.style.height = (doc.documentElement.scrollHeight + 4) + "px"; }
            };
            anpassen();
            // Schriften und Bilder kommen erst nach „load“ und machen den Inhalt höher
            if (window.ResizeObserver) { new ResizeObserver(anpassen).observe(doc.body); }
        });
        form.addEventListener("input", spaeter);
        form.addEventListener("change", spaeter);
        // Buttons im Formular (Termin duplizieren, + Termin) ändern den Stand ohne input-Ereignis
        form.addEventListener("click", function (ev) { if (ev.target.closest("button[type=button]")) { spaeter(); } });
        if (!wahl) {
            laden();
            return;
        }
        var knoepfe = wahl.querySelectorAll("[data-ansicht]");
        wahl.hidden = false;
        knoepfe.forEach(function (k) {
            k.addEventListener("click", function () {
                var ansicht = k.getAttribute("data-ansicht");
                knoepfe.forEach(function (a) { a.setAttribute("aria-pressed", a === k ? "true" : "false"); });
                wahl.closest(".schublade").querySelectorAll("[data-ansicht-inhalt]").forEach(function (b) { b.hidden = b.getAttribute("data-ansicht-inhalt") !== ansicht; });
                if (ansicht === "vorschau") { laden(); }
            });
        });
    });
}());
