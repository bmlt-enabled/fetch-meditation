<?php

namespace FetchMeditation;

use FetchMeditation\Utilities\HttpUtility;

class FrenchJFT extends JFT
{
    const URL = 'https://jpa.narcotiquesanonymes.org/';

    const DEFAULT_TIME_ZONE = 'Europe/Paris';

    public function fetch(): JFTEntry
    {
        // The source serves any day's reading through its `date` parameter, so we
        // ask for today's date in the configured time zone (France time by default).
        $data = $this->fetchFromUrl(self::URL, ['date' => $this->getDate()]);
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">' . $data);
        libxml_clear_errors();
        libxml_use_internal_errors(false);
        $xpath = new \DOMXpath($doc);

        $result = [
            'date' => '',
            'quote' => '',
            'source' => '',
            'thought' => '',
            'content' => [],
            'title' => '',
            'page' => '',
            'copyright' => 'Copyright (c) ' . date("Y") . ', NA World Services, Inc. All Rights Reserved',
        ];

        // Extract the title
        $titleElement = $xpath->query('//div[@class="cartouche"]/h1');
        if ($titleElement->length > 0) {
            $result['title'] = trim($titleElement->item(0)->textContent);
        }

        // Extract the date
        $dateElement = $xpath->query('//p[@class="info-publi"]');
        if ($dateElement->length > 0) {
            $result['date'] = trim($dateElement->item(0)->textContent);
        }

        // Extract the quote and source
        $quoteDiv = $xpath->query('//div[@class="chapo"]')->item(0);
        if ($quoteDiv) {
            $pTags = $quoteDiv->getElementsByTagName('p');
            if ($pTags->length >= 2) {
                // First <p> is the quote
                $result['quote'] = trim($pTags->item(0)->textContent);
                // Second <p> is the source
                $result['source'] = trim($pTags->item(1)->textContent);
            } elseif ($pTags->length === 1) {
                // Fallback: try splitting by common patterns
                $quoteText = $pTags->item(0)->textContent;
                $parts = explode('Texte de base', $quoteText);
                if (count($parts) >= 2) {
                    $result['quote'] = trim($parts[0]);
                    $result['source'] = 'Texte de base' . trim($parts[1]);
                } else {
                    // If no split pattern found, treat whole text as quote
                    $result['quote'] = trim($quoteText);
                }
            }
        }

        // Extract the thought
        $thoughtElement = $xpath->query('//h2[@class="spip"]');
        if ($thoughtElement->length > 0) {
            $result['thought'] = trim($thoughtElement->item(0)->textContent);
        }

        // Extract the content
        $textDiv = $xpath->query('//div[@class="texte"]');
        if ($textDiv->length > 0) {
            $result['content'] = [];
            $pTags = $textDiv->item(0)->getElementsByTagName('p');
            foreach ($pTags as $pTag) {
                // Skip the last paragraph if it's the thought (it's already captured)
                if ($pTag->textContent === $result['thought']) {
                    continue;
                }
                $result['content'][] = trim($pTag->textContent);
            }
        }

        return new JFTEntry(
            $result['date'],
            $result['title'],
            $result['page'],
            $result['quote'],
            $result['source'],
            $result['content'],
            $result['thought'],
            $result['copyright']
        );
    }

    /**
     * Today's date (Y-m-d) in the settings time zone, or Europe/Paris when the
     * time zone is unset or not a valid identifier.
     *
     * @return string
     */
    protected function getDate(): string
    {
        $timeZone = $this->settings->timeZone;
        $validTimeZones = \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC);
        if ($timeZone === null || !in_array($timeZone, $validTimeZones, true)) {
            $timeZone = self::DEFAULT_TIME_ZONE;
        }
        return (new \DateTime('now', new \DateTimeZone($timeZone)))->format('Y-m-d');
    }

    /**
     * Fetch data from the given URL with parameters
     *
     * @param string $url The URL to fetch from
     * @param array $params The parameters to pass
     * @return string The fetched data
     * @throws \Exception If there's an error fetching the data
     */
    protected function fetchFromUrl(string $url, array $params = []): string
    {
        return HttpUtility::httpGet($url, $params);
    }
}
