# BERMARO Herkunft

Eigenes Plugin der BERMARO GmbH für plentyShop LTS (lackier-bedarf.info, pelletgrill.rocks, b2b.bermaro.de). Es speichert zu jeder Bestellung, über welche Werbung oder Webseite der Kunde kam. Die Daten bleiben in der eigenen Plenty-Datenbank und gehen nicht an Google oder andere Dienste.

## So arbeitet es

1. Das Plugin trägt sich im Cookie-Banner in der Gruppe „Statistik“ ein.
2. Erst nach der Zustimmung merkt sich der Browser die erste und die letzte Quelle, höchstens 90 Tage.
3. Auf der Bestellbestätigung wird die Quelle zur Auftragsnummer gespeichert.
4. Nach 13 Monaten wird der Eintrag gelöscht.

Wer nicht zustimmt, wird nicht verfolgt. Diese Bestellungen stehen in Plenty und werden in der Auswertung nur als Summe hochgerechnet.

Gespeichert werden Auftragsnummer, Shop, Datum, Quelle, Medium, Kampagne und Kampagnennummer. Nicht gespeichert werden Klick-Kennung (gclid), IP-Adresse, Browser, Name und E-Mail.

## Einstellungen

Nach der Installation ist das Plugin ausgeschaltet und der Testbetrieb eingeschaltet. Je Plugin-Set muss die passende Plenty-ID eingetragen sein:

| Shop | Plenty-ID |
|---|---|
| lackier-bedarf.info | 22871 |
| pelletgrill.rocks | 31551 |
| b2b.bermaro.de | 39189 |

## Daten auslesen

Nur mit Plenty-Anmeldung: `GET /rest/bermaro-herkunft/auftraege?von=2027-01-01&bis=2027-01-31`

Dieses Repository enthält keine Passwörter, Zugangsschlüssel oder Kundendaten.
