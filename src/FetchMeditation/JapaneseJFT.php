<?php

namespace FetchMeditation;

use FetchMeditation\Utilities\HttpUtility;

class JapaneseJFT extends JFT
{
    public function fetch(): JFTEntry
    {
        $data = HttpUtility::httpGet('https://najapan.org/just_for_today/');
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

        // Extract the date and title
        $h1Element = $xpath->query('//h2')->item(0);
        if ($h1Element !== null) {
            $dateParts = explode("　", $h1Element->textContent);
            $result['date'] = trim($dateParts[0]);
            $result['title'] = trim(end($dateParts));
        }

        // Extract quote
        $p0Element = $xpath->query('//p')->item(0);
        if ($p0Element !== null) {
            $result['quote'] = trim($p0Element->textContent);
        }

        // Extract the source and page
        $p1Element = $xpath->query('//p')->item(1);
        if ($p1Element !== null) {
            $result['source'] = trim($p1Element->textContent);
        }

        // Extract the thought: the paragraph that starts with a bold "今日だけ："
        $thoughtElement = $xpath->query('//p[b[starts-with(normalize-space(.), "今日だけ")]]')->item(0);
        if ($thoughtElement !== null) {
            $result['thought'] = trim(preg_replace('/\s+/u', ' ', $thoughtElement->textContent));
        }

        // Extract the copyright, when the page has one
        $centerElement = $doc->getElementsByTagName('center')->item(0);
        if ($centerElement !== null) {
            $result['copyright'] = trim($centerElement->textContent);
        }

        // Extract the content
        $rightAlignedP = $xpath->query('//p[@style="text-align:right"]')->item(0);
        if ($rightAlignedP) {
            $paragraphs = [];
            $nextNode = $rightAlignedP->nextSibling;
            while ($nextNode) {
                if ($nextNode->nodeName === 'p' && $nextNode->getElementsByTagName('b')->length > 0) {
                    break; // Stop when next <p> with <b> tag is found
                }
                $paragraphs[] .= trim($nextNode->textContent);
                $nextNode = $nextNode->nextSibling;
            }
            $result['content'] = array_map(function ($paragraph) {
                return trim(preg_replace('/\s+/u', ' ', $paragraph));
            }, array_values(array_filter($paragraphs)));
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
}
