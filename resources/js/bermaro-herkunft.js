/**
 * BERMARO Herkunft
 *
 * Merkt sich NACH der Zustimmung im Cookie-Banner, über welche Werbequelle der Besucher kam,
 * und meldet sie auf der Bestellbestätigung an den eigenen Shop. Es geht nichts an Dritte.
 *
 * Ohne Zustimmung wird nichts gespeichert und nichts gesendet.
 * Bei einem Widerruf wird der gemerkte Eintrag gelöscht.
 */
(function (window, document) {
    "use strict";

    var element = document.querySelector("script[data-bermaro-herkunft]");
    if (!element || window.BermaroHerkunftGestartet) {
        return;
    }
    window.BermaroHerkunftGestartet = true;

    /** Name des Eintrags im Browser-Speicher (localStorage) */
    var SPEICHER = "bermaro_herkunft";
    /** So lange gilt eine gemerkte Quelle */
    var GUELTIG_TAGE = 90;
    var ZUSTIMMUNG = element.getAttribute("data-zustimmung");
    var IST_BESTELLUNG = element.getAttribute("data-bestellung") === "1";

    var SUCHMASCHINEN = ["google", "bing", "duckduckgo", "ecosia", "yahoo", "startpage", "qwant", "t-online"];
    var KI_DIENSTE = ["chatgpt.com", "openai.com", "perplexity.ai", "gemini.google.com", "copilot.microsoft.com", "claude.ai"];
    /** Rückkehr von der Bezahlseite ist keine neue Quelle */
    var ZAHLUNG = ["paypal.com", "mollie.com", "klarna.com", "ppro.com", "amazon.de", "amazon.com", "payments-amazon.com"];

    var gesendet = false;

    function hostVon(adresse) {
        try {
            return new URL(adresse).hostname.toLowerCase().replace(/^www\./, "");
        } catch (fehler) {
            return "";
        }
    }

    function gehoertZu(host, liste) {
        return liste.some(function (eintrag) {
            return host === eintrag || host.slice(-eintrag.length - 1) === "." + eintrag;
        });
    }

    function quelle(name, medium, kampagne, kampagneId) {
        return { quelle: name, medium: medium, kampagne: kampagne || "", kampagneId: kampagneId || "" };
    }

    /** Quelle aus den Angaben im Werbelink lesen, sonst null */
    function ausWerbelink(adresse) {
        var angaben;
        try {
            angaben = new URL(adresse).searchParams;
        } catch (fehler) {
            return null;
        }
        // Die Klick-Kennungen selbst (gclid usw.) werden nicht gespeichert, nur dass es ein Werbeklick war
        if (angaben.get("gclid") || angaben.get("gbraid") || angaben.get("wbraid") || angaben.get("gad_campaignid")) {
            return quelle("google", "cpc", angaben.get("utm_campaign"), angaben.get("gad_campaignid"));
        }
        if (angaben.get("msclkid")) {
            return quelle("bing", "cpc", angaben.get("utm_campaign"), "");
        }
        if (angaben.get("utm_source")) {
            return quelle(angaben.get("utm_source"), angaben.get("utm_medium") || "", angaben.get("utm_campaign"), angaben.get("utm_id"));
        }
        if (angaben.get("srsltid")) {
            return quelle("google", "organic", "Kostenlose Produkteinträge", "");
        }
        return null;
    }

    /** Woher kam dieser Seitenaufruf? null = direkt oder innerhalb des Shops */
    function ermittleQuelle() {
        var eigenerHost = hostVon(window.location.href);
        var verweis = document.referrer || "";
        var verweisHost = hostVon(verweis);

        var ausLink = ausWerbelink(window.location.href);
        if (ausLink) {
            return ausLink;
        }
        if (!verweisHost) {
            return null;
        }
        if (verweisHost === eigenerHost) {
            // Zustimmung kam erst auf der zweiten Seite: Der Werbelink steht dann noch in der Vorseite
            return ausWerbelink(verweis);
        }
        if (gehoertZu(verweisHost, ZAHLUNG)) {
            return null;
        }
        if (gehoertZu(verweisHost, KI_DIENSTE)) {
            return quelle(verweisHost, "ki", "", "");
        }
        var suchmaschine = SUCHMASCHINEN.filter(function (name) {
            return verweisHost.split(".").indexOf(name) !== -1;
        })[0];
        if (suchmaschine) {
            return quelle(suchmaschine, "organic", "", "");
        }
        return quelle(verweisHost, "verweis", "", "");
    }

    /** Hat der Besucher zugestimmt? Ohne Antwort immer "nein". */
    function istErlaubt() {
        var manager = window.ConsentManager;
        if (manager && typeof manager.isConsented === "function" && typeof manager.hasResponse === "function") {
            return !!(manager.hasResponse() && manager.isConsented(ZUSTIMMUNG));
        }
        try {
            var treffer = document.cookie.match(/(?:^|;\s*)plenty-shop-cookie=([^;]*)/);
            var daten = treffer ? JSON.parse(decodeURIComponent(treffer[1])) : null;
            var teile = ZUSTIMMUNG.split(".");
            return !!(daten && daten[teile[0]] && daten[teile[0]][teile[1]] === true);
        } catch (fehler) {
            return false;
        }
    }

    function lies() {
        try {
            var daten = JSON.parse(window.localStorage.getItem(SPEICHER));
            if (daten && daten.letzte && Date.now() - daten.zeit <= GUELTIG_TAGE * 86400000) {
                return daten;
            }
        } catch (fehler) {
            // Nicht lesbar: neu beginnen
        }
        return null;
    }

    function merke(neueQuelle) {
        var daten = lies();
        // Ein direkter Aufruf überschreibt eine bekannte Werbequelle nicht
        if (!neueQuelle && daten) {
            return daten;
        }
        var letzte = neueQuelle || quelle("direkt", "", "", "");
        daten = { zeit: Date.now(), erste: daten ? daten.erste : letzte, letzte: letzte };
        try {
            window.localStorage.setItem(SPEICHER, JSON.stringify(daten));
        } catch (fehler) {
            // Speicher gesperrt: Die Quelle gilt dann nur für diese Seite
        }
        return daten;
    }

    function sende(daten) {
        if (gesendet) {
            return;
        }
        gesendet = true;
        var felder = new URLSearchParams();
        ["quelle", "medium", "kampagne", "kampagneId"].forEach(function (feld) {
            felder.set(feld, daten.letzte[feld]);
            felder.set("erst" + feld.charAt(0).toUpperCase() + feld.slice(1), daten.erste[feld]);
        });
        window.fetch("/bermaro-herkunft/speichern", {
            method: "POST",
            credentials: "same-origin",
            keepalive: true,
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: felder.toString()
        }).catch(function () {
            // Fehler dürfen den Shop nie stören
        });
    }

    var aktuelleQuelle = null;
    var ausgewertet = false;

    function wendeAn() {
        try {
            if (!istErlaubt()) {
                window.localStorage.removeItem(SPEICHER);
                return;
            }
            // Erst nach der Zustimmung wird die Quelle überhaupt ausgelesen
            if (!ausgewertet) {
                aktuelleQuelle = ermittleQuelle();
                ausgewertet = true;
            }
            var daten = merke(aktuelleQuelle);
            if (IST_BESTELLUNG) {
                sende(daten);
            }
        } catch (fehler) {
            // Fehler dürfen den Shop nie stören
        }
    }

    document.addEventListener("consent-change", function () {
        window.setTimeout(wendeAn, 100);
    });
    wendeAn();
})(window, document);
