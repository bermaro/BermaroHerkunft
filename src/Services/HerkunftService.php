<?php

namespace BermaroHerkunft\Services;

use BermaroHerkunft\Models\Herkunft;
use Plenty\Modules\Frontend\Session\Storage\Contracts\FrontendSessionStorageFactoryContract;
use Plenty\Modules\Plugin\DataBase\Contracts\DataBase;

/**
 * Speichert die Werbequelle zur Bestellung, liefert sie aus und löscht alte Einträge.
 */
class HerkunftService
{
    /** Name des Merkers in der Kunden-Sitzung: Nummer der gerade angelegten Bestellung */
    const SITZUNG_AUFTRAG = 'BERMARO_HERKUNFT_AUFTRAG_ID';

    /** Nach so vielen Tagen werden Einträge gelöscht (13 Monate, damit ein Vorjahresvergleich möglich ist) */
    const AUFBEWAHRUNG_TAGE = 396;

    /** Höchstlänge der gespeicherten Texte */
    const MAX_LAENGE = 100;

    /** @var DataBase */
    private $datenbank;

    /**
     * @param DataBase $datenbank
     */
    public function __construct(DataBase $datenbank)
    {
        $this->datenbank = $datenbank;
    }

    /**
     * Merkt sich die Nummer der gerade angelegten Bestellung in der Sitzung des Kunden.
     *
     * @param int $auftragId
     */
    public function merkeAuftrag(int $auftragId)
    {
        $this->sitzung()->setValue(self::SITZUNG_AUFTRAG, $auftragId);
    }

    /**
     * Speichert die Quelle zur Bestellung dieser Sitzung.
     * Die Auftragsnummer kommt vom Server. So kann niemand Quellen zu fremden Aufträgen einschleusen.
     *
     * @param array $angaben
     * @param int   $plentyId
     * @param bool  $testbetrieb
     * @return bool true, wenn gespeichert wurde
     */
    public function speichere(array $angaben, int $plentyId, bool $testbetrieb): bool
    {
        $auftragId = (int)$this->sitzung()->getValue(self::SITZUNG_AUFTRAG);
        $quelle = $this->saeubere($angaben['quelle'] ?? '');
        if ($auftragId <= 0 || $quelle === '') {
            return false;
        }

        $vorhanden = $this->datenbank->query(Herkunft::class)->where('auftragId', '=', $auftragId)->count();
        if ((int)$vorhanden === 0) {
            /** @var Herkunft $herkunft */
            $herkunft = pluginApp(Herkunft::class);
            $herkunft->auftragId = $auftragId;
            $herkunft->plentyId = $plentyId;
            $herkunft->datum = date('Y-m-d');
            $herkunft->test = $testbetrieb ? 1 : 0;
            $herkunft->quelle = $quelle;
            $herkunft->medium = $this->saeubere($angaben['medium'] ?? '');
            $herkunft->kampagne = $this->saeubere($angaben['kampagne'] ?? '');
            $herkunft->kampagneId = $this->nurZiffern($angaben['kampagneId'] ?? '');
            $herkunft->erstQuelle = $this->saeubere($angaben['erstQuelle'] ?? '');
            $herkunft->erstMedium = $this->saeubere($angaben['erstMedium'] ?? '');
            $herkunft->erstKampagne = $this->saeubere($angaben['erstKampagne'] ?? '');
            $herkunft->erstKampagneId = $this->nurZiffern($angaben['erstKampagneId'] ?? '');
            $this->datenbank->save($herkunft);
        }

        // Jede Bestellung nur einmal
        $this->sitzung()->unsetKey(self::SITZUNG_AUFTRAG);

        return (int)$vorhanden === 0;
    }

    /**
     * Alle Einträge eines Zeitraums, ältester Auftrag zuerst.
     *
     * @param string $von JJJJ-MM-TT
     * @param string $bis JJJJ-MM-TT
     * @return array
     */
    public function eintraege(string $von, string $bis): array
    {
        $zeilen = $this->datenbank->query(Herkunft::class)
            ->where('datum', '>=', $von)
            ->where('datum', '<=', $bis)
            ->orderBy('auftragId', 'asc')
            ->get();

        $liste = [];
        foreach ($zeilen as $zeile) {
            // Kommt eine Anfrage doppelt an, können zwei gleiche Zeilen entstehen. Ausgegeben wird nur eine.
            if (isset($liste[(int)$zeile->auftragId])) {
                continue;
            }
            $liste[(int)$zeile->auftragId] = [
                'auftragId'      => (int)$zeile->auftragId,
                'plentyId'       => (int)$zeile->plentyId,
                'datum'          => (string)$zeile->datum,
                'test'           => (int)$zeile->test === 1,
                'quelle'         => (string)$zeile->quelle,
                'medium'         => (string)$zeile->medium,
                'kampagne'       => (string)$zeile->kampagne,
                'kampagneId'     => (string)$zeile->kampagneId,
                'erstQuelle'     => (string)$zeile->erstQuelle,
                'erstMedium'     => (string)$zeile->erstMedium,
                'erstKampagne'   => (string)$zeile->erstKampagne,
                'erstKampagneId' => (string)$zeile->erstKampagneId
            ];
        }

        return array_values($liste);
    }

    /**
     * Löscht Einträge, die älter als die Aufbewahrungszeit sind.
     */
    public function loescheAlte()
    {
        $grenze = date('Y-m-d', strtotime('-' . self::AUFBEWAHRUNG_TAGE . ' days'));
        $this->datenbank->query(Herkunft::class)->where('datum', '<', $grenze)->delete();
    }

    /**
     * Lässt nur harmlose Zeichen durch und begrenzt die Länge.
     *
     * @param mixed $wert
     * @return string
     */
    private function saeubere($wert): string
    {
        if (!is_string($wert)) {
            return '';
        }
        // Ungültige Zeichenfolgen ergeben hier null und damit einen leeren Text
        $wert = (string)preg_replace('/[^\p{L}\p{N} ._|()+\/:&-]/u', '', $wert);

        return trim(mb_substr($wert, 0, self::MAX_LAENGE));
    }

    /**
     * @param mixed $wert
     * @return string
     */
    private function nurZiffern($wert): string
    {
        return is_string($wert) && preg_match('/^\d{1,20}$/D', $wert) === 1 ? $wert : '';
    }

    /**
     * Eigener Bereich dieses Plugins in der Kunden-Sitzung.
     *
     * @return mixed
     */
    private function sitzung()
    {
        /** @var FrontendSessionStorageFactoryContract $sitzung */
        $sitzung = pluginApp(FrontendSessionStorageFactoryContract::class);

        return $sitzung->getPlugin();
    }
}
