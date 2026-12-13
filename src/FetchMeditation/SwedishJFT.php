<?php

namespace FetchMeditation;

use FetchMeditation\Utilities\HttpUtility;

class SwedishJFT extends JFT
{
    public function fetch(): JFTEntry
    {
        $data = HttpUtility::httpGet('https://www.nasverige.org/dagens-text/');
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

        $reading = $xpath->query('//article[contains(@class, "na-daily-reading")]')->item(0);
        if ($reading !== null) {
            $text = function (string $query) use ($xpath, $reading): string {
                $node = $xpath->query($query, $reading)->item(0);
                return $node !== null ? self::cleanText($node->textContent) : '';
            };

            $result['date'] = $text('.//*[contains(@class, "na-daily-date")]');
            $result['title'] = $text('.//header//h2');
            $result['quote'] = $text('.//blockquote[contains(@class, "na-daily-quote")]/p');
            $result['source'] = $text('.//blockquote[contains(@class, "na-daily-quote")]/footer');

            $copyright = $text('.//*[contains(@class, "na-daily-copyright")]');
            if ($copyright !== '') {
                $result['copyright'] = $copyright;
            }

            // The body is plain paragraphs; the last one starts with a bold "Bara för idag:".
            foreach ($xpath->query('.//div[contains(@class, "na-daily-body")]/p', $reading) as $p) {
                $paragraph = self::cleanText($p->textContent);
                if ($paragraph === '') {
                    continue;
                }
                if ($xpath->query('./strong', $p)->length > 0) {
                    $result['thought'] = $paragraph;
                } else {
                    $result['content'][] = $paragraph;
                }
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

    private static function cleanText(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text));
    }
}
