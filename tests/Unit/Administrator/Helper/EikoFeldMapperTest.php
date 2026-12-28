<?php

declare(strict_types=1);

namespace Blaulicht\Tests\Unit\Administrator\Helper;

use Blaulicht\Component\Blaulicht\Administrator\Helper\EikoFeldMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit-Tests für die Feldzuordnung der Migration aus der Einsatzkomponente.
 */
class EikoFeldMapperTest extends TestCase
{
    public function testKlartextEntferntHtmlUndEntities(): void
    {
        self::assertSame(
            'Brand in Garage & Keller',
            EikoFeldMapper::klartext("<p>Brand in <b>Garage</b></p>\n<p>&amp; Keller</p>")
        );
    }

    public function testKlartextTrenntAbsaetzeMitLeerzeichen(): void
    {
        self::assertSame('Zeile1 Zeile2', EikoFeldMapper::klartext('Zeile1<br>Zeile2'));
    }

    public function testKuerzenLaesstKurzenTextUnveraendert(): void
    {
        self::assertSame('Kurzer Text', EikoFeldMapper::kuerzen('Kurzer Text', 50));
    }

    public function testKuerzenSchneidetAnWortgrenze(): void
    {
        $ergebnis = EikoFeldMapper::kuerzen('Alpha Beta Gamma Delta Epsilon', 20);

        self::assertSame('Alpha Beta Gamma…', $ergebnis);
        self::assertLessThanOrEqual(20, mb_strlen($ergebnis));
    }

    public function testKurzberichtIstHoechstensDreihundertZeichen(): void
    {
        $desc = '<p>' . str_repeat('Wort ', 500) . '</p>';

        self::assertLessThanOrEqual(EikoFeldMapper::KURZBERICHT_LAENGE, mb_strlen(EikoFeldMapper::kurzbericht($desc)));
    }

    public function testTitelBevorzugtSummary(): void
    {
        self::assertSame('Ölspur B12', EikoFeldMapper::titel('<p>Ölspur B12</p>', 'THL 1', 'Technische Hilfe'));
    }

    public function testTitelFaelltAufStichwortUndEinsatzartZurueck(): void
    {
        self::assertSame('THL 1', EikoFeldMapper::titel('', 'THL 1', 'Technische Hilfe'));
        self::assertSame('Technische Hilfe', EikoFeldMapper::titel(' ', '', 'Technische Hilfe'));
        self::assertSame('Einsatz', EikoFeldMapper::titel('', '', ''));
    }

    public function testTeileKategorieMitTrenner(): void
    {
        self::assertSame(['Brand', 'BMA'], EikoFeldMapper::teileKategorie('Brand > BMA'));
    }

    public function testTeileKategorieOhneTrenner(): void
    {
        self::assertSame(['B2', 'B2'], EikoFeldMapper::teileKategorie('B2'));
    }

    /**
     * @return array<string, array{0: string, 1: ?int}>
     */
    public static function baujahrProvider(): array
    {
        return [
            'vierstellig'     => ['2015', 2015],
            'mit Text'        => ['Bj. 1998', 1998],
            'leer'            => ['', null],
            'zweistellig'     => ['98', null],
            'Kennzeichen'     => ['AB-CD 123', null],
        ];
    }

    #[DataProvider('baujahrProvider')]
    public function testBaujahr(string $wert, ?int $erwartet): void
    {
        self::assertSame($erwartet, EikoFeldMapper::baujahr($wert));
    }

    public function testFarbe(): void
    {
        self::assertSame('#ff0000', EikoFeldMapper::farbe('#FF0000'));
        self::assertSame('#00aa11', EikoFeldMapper::farbe('00aa11'));
        self::assertSame('#cc0000', EikoFeldMapper::farbe('red'));
    }

    public function testFahrzeugDetailsStandardbelegung(): void
    {
        $row = (object) [
            'detail3' => 'Florian Musterstadt 42/1',
            'detail4' => '2012',
            'link'    => 'https://example.org/hlf',
            'image'   => 'images/fahrzeuge/hlf.jpg',
        ];

        self::assertSame([
            'funkrufname' => 'Florian Musterstadt 42/1',
            'baujahr'     => 2012,
            'url'         => 'https://example.org/hlf',
            'bild'        => 'images/fahrzeuge/hlf.jpg',
        ], EikoFeldMapper::fahrzeugDetails($row));
    }

    public function testFahrzeugDetailsNachBeschriftung(): void
    {
        $row = (object) [
            'detail1_label' => 'Baujahr',
            'detail1'       => '2005',
            'detail2_label' => 'Funkrufname',
            'detail2'       => 'Florian 1/44',
            'detail3'       => 'falsch',
            'detail4'       => '1999',
        ];

        $details = EikoFeldMapper::fahrzeugDetails($row);

        self::assertSame('Florian 1/44', $details['funkrufname']);
        self::assertSame(2005, $details['baujahr']);
    }
}
