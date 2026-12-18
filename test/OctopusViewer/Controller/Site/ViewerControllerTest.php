<?php

declare(strict_types=1);

namespace OctopusViewer\Test\Controller\Site;

use OctopusViewer\Test\TestCase;

class ViewerControllerTest extends TestCase
{
    protected $site = null;

    public function setUp(): void
    {
        parent::setUp();

        $this->site = $this->api()->create('sites', ['o:title' => 'Test', 'o:slug' => 'test', 'o:theme' => 'default'])->getContent();
        $this->settings()->set('octopusviewer_embed_origin_allowlist', ['https://example.org']);
    }

    public function tearDown(): void
    {
        $this->api()->delete('sites', $this->site->id());
        $this->site = null;

        parent::tearDown();
    }

    public function testEmbedActionSetsFrameAncestorsHeaderWithAllowlist(): void
    {
        $this->dispatch('/s/test/octopusviewer/viewer/embed');
        $response = $this->getResponse();

        $this->assertResponseStatusCode(200);

        $csp = $response->getHeaders()->get('Content-Security-Policy');
        if ($csp instanceof \ArrayIterator) {
            $csp = $csp[0];
        }
        $this->assertNotFalse($csp, 'embed action must set a Content-Security-Policy header');
        $this->assertSame(
            "frame-ancestors 'self' https://example.org;",
            $csp->getFieldValue()
        );
    }
}
