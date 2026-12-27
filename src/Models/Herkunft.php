<?php

namespace BermaroHerkunft\Models;

use Plenty\Modules\Plugin\DataBase\Contracts\Model;

/**
 * Werbequelle einer Bestellung. Eine Zeile je Auftrag.
 * Bewusst ohne Name, E-Mail, IP-Adresse, Browser und Klick-Kennung (gclid).
 *
 * @property int    $id
 * @property int    $auftragId
 * @property int    $plentyId
 * @property string $datum
 * @property int    $test
 * @property string $quelle
 * @property string $medium
 * @property string $kampagne
 * @property string $kampagneId
 * @property string $erstQuelle
 * @property string $erstMedium
 * @property string $erstKampagne
 * @property string $erstKampagneId
 */
class Herkunft extends Model
{
    /** @var int Laufende Nummer, wird von der Datenbank vergeben */
    public $id = 0;

    /** @var int Auftragsnummer in Plenty */
    public $auftragId = 0;

    /** @var int Shop (Plenty-ID) */
    public $plentyId = 0;

    /** @var string Datum im Format JJJJ-MM-TT */
    public $datum = '';

    /** @var int 1 = im Testbetrieb entstanden */
    public $test = 1;

    /** @var string Letzte Quelle vor dem Kauf, z. B. "google" */
    public $quelle = '';

    /** @var string Art der letzten Quelle, z. B. "cpc" */
    public $medium = '';

    /** @var string Name der Kampagne, falls der Werbelink ihn enthält */
    public $kampagne = '';

    /** @var string Nummer der Google-Ads-Kampagne, falls vorhanden */
    public $kampagneId = '';

    /** @var string Erste bekannte Quelle */
    public $erstQuelle = '';

    /** @var string Art der ersten Quelle */
    public $erstMedium = '';

    /** @var string Kampagne der ersten Quelle */
    public $erstKampagne = '';

    /** @var string Kampagnennummer der ersten Quelle */
    public $erstKampagneId = '';

    /**
     * @return string
     */
    public function getTableName(): string
    {
        return 'BermaroHerkunft::Herkunft';
    }
}
