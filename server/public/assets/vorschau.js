/*
 * Vorschau beim Bearbeiten (AP-25, E-89): Ein Formular mit data-vorschau="<Adresse>"
 * und data-vorschau-ziel="<name des iframe>" schickt seinen Stand beim Tippen (kurz
 * verzögert) per POST an die Vorschau-Seite und zeigt die Antwort im iframe – mit
 * dem Code der Startseite, ohne zu speichern. Dateifelder gehen nicht mit (das Foto
 * erscheint nach dem Speichern). Das iframe wächst mit seinem Inhalt.
 * Umschalter data-vorschau-wahl="<name des iframe>" (AP-31, Programmpunkt): Knöpfe
 * data-ansicht="formular|vorschau" zeigen den passenden Bereich data-ansicht-inhalt;
 * geladen wird dann erst, wenn die Vorschau zu sehen ist.
 * Das Absenden ins iframe macht ws.vorschau (basis.js), wie bei der Startseite.
 */
(function () {
    "use strict";

    document.querySelectorAll("form[data-vorschau][data-vorschau-ziel]").forEach(function (form) {
        var frame = document.querySelector("iframe[name=\"" + form.getAttribute("data-vorschau-ziel") + "\"]");
        if (!frame) { return; }
        var box = frame.closest("[data-vorschau-box]");
        if (box) { box.hidden = false; }
        var wahl = document.querySelector("[data-vorschau-wahl=\"" + frame.name + "\"]");
        var timer = 0;

        var laden = ws.vorschau(form, frame, { nachher: function () {
            var doc = frame.contentDocument;
            if (!doc || !doc.body) { return; }
            var anpassen = function () {
                if (doc.documentElement.scrollHeight > frame.clientHeight) { frame.style.height = (doc.documentElement.scrollHeight + 4) + "px"; }
            };
            anpassen();
            // Schriften und Bilder kommen erst nach „load“ und machen den Inhalt höher
            if (window.ResizeObserver) { new ResizeObserver(anpassen).observe(doc.body); }
        } });

        function spaeter() {
            if (frame.closest("[hidden]")) { return; }
            window.clearTimeout(timer);
            timer = window.setTimeout(laden, 400);
        }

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
