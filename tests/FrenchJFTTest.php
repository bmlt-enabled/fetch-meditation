<?php

namespace FetchMeditation;

use PHPUnit\Framework\TestCase;
use FetchMeditation\TestableFrenchJFT;

class FrenchJFTTest extends TestCase
{
    private function today(string $timeZone): string
    {
        return (new \DateTime('now', new \DateTimeZone($timeZone)))->format('Y-m-d');
    }

    private function fetchDate(?string $timeZone): string
    {
        $jft = new TestableFrenchJFT(new JFTSettings(JFTLanguage::French, $timeZone));
        $result = $jft->fetch();

        $this->assertEquals('https://jpa.narcotiquesanonymes.org/', $jft->capturedUrl);
        $this->assertInstanceOf(JFTEntry::class, $result);
        $this->assertEquals('Test Title', $result->title);

        return $jft->capturedParams['date'];
    }

    public function testFetchWithoutTimeZoneUsesParis()
    {
        $this->assertEquals($this->today('Europe/Paris'), $this->fetchDate(null));
    }

    public function testFetchWithTimeZone()
    {
        // UTC+14 and UTC-11 are always on different days, so this proves the time zone is used.
        $this->assertEquals($this->today('Pacific/Kiritimati'), $this->fetchDate('Pacific/Kiritimati'));
        $this->assertEquals($this->today('Pacific/Pago_Pago'), $this->fetchDate('Pacific/Pago_Pago'));
    }

    public function testFetchWithInvalidTimeZoneUsesParis()
    {
        $this->assertEquals($this->today('Europe/Paris'), $this->fetchDate('Not/A_Zone'));
    }
}
