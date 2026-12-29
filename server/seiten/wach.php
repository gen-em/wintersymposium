<?php
declare(strict_types=1);

/*
 * Hält die Sitzung offen, während jemand schreibt (E-109): basis.js ruft die
 * Seite beim Tippen höchstens alle 5 Minuten auf. Keine Antwort, keine neue
 * Sitzung für Besuche ohne Keks.
 */

if (isset($_COOKIE[SITZUNG_NAME])) {
    sitzung_starten();
}
kopfzeilen_json();
http_response_code(204);
