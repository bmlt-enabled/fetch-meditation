<?php

namespace FetchMeditation;

/**
 * Test subclass that allows us to verify the date parameter is passed correctly
 */
class TestableFrenchJFT extends FrenchJFT
{
    public $capturedUrl;
    public $capturedParams;

    /**
     * Override to capture the URL and parameters
     * @param string $url The URL to fetch from
     * @param array $params The parameters to pass
     * @return string Mock data for testing
     */
    protected function fetchFromUrl(string $url, array $params = []): string
    {
        $this->capturedUrl = $url;
        $this->capturedParams = $params;

        // Return mock data
        return '<div class="cartouche"><h1>Test Title</h1><p class="info-publi">13 décembre</p></div>' .
               '<div class="chapo"><p>Test Quote</p><p>Test Source</p></div>' .
               '<div class="texte"><p>Test Content</p><h2 class="spip">Test Thought</h2></div>';
    }
}
