<?php

declare(strict_types=1);

namespace OctopusViewer\Test\View\Helper;

use Laminas\View\Model\ViewModel;
use OctopusViewer\Test\TestCase;
use OctopusViewer\View\Helper\OctopusViewer;

class OctopusViewerTest extends TestCase
{
    protected $site = null;

    public function setUp(): void
    {
        parent::setUp();

        $this->site = $this->api()->create('sites', ['o:title' => 'Test', 'o:slug' => 'test', 'o:theme' => 'default'])->getContent();
    }

    public function tearDown(): void
    {
        $this->loginAsAdmin();
        $this->api()->delete('sites', $this->site->id());
        $this->site = null;

        parent::tearDown();
    }

    public function testForItemReturnsEmptyStringWhenItemHasNoMedia(): void
    {
        $item = $this->createItem('Item without media');

        $result = $this->getOctopusViewerHelper()->forItem($item);

        $this->assertSame('', $result);
    }

    public function testForItemReturnsEmptyStringWhenItemHasNoVisibleMedia(): void
    {
        $item = $this->createItem('Item with only a private media');
        $this->createMedia($item, 'Private media', false);

        // Simulate a public visitor: the private media is not visible
        $this->logout();
        $item = $this->api()->read('items', $item->id())->getContent();

        $result = $this->getOctopusViewerHelper()->forItem($item);

        $this->assertSame('', $result);
    }

    public function testForItemReturnsNonEmptyStringWhenItemHasVisibleMediaEvenIfNotPrimary(): void
    {
        $item = $this->createItem('Item with a private primary media and a public media');
        $privateMedia = $this->createMedia($item, 'Private media', false);
        $this->createMedia($item, 'Public media', true);
        $this->api()->update('items', $item->id(), ['o:primary_media' => ['o:id' => $privateMedia->id()]], [], ['isPartial' => true]);

        // Simulate a public visitor: the primary media is not visible, but the
        // item still has another visible media
        $this->logout();
        $item = $this->api()->read('items', $item->id())->getContent();

        $result = $this->getOctopusViewerHelper()->forItem($item);

        $this->assertNotSame('', $result);
        $this->assertStringContainsString('octopusviewer-wrapper', $result);
    }

    protected function createItem(string $title)
    {
        return $this->api()->create('items', [
            'o:is_public' => true,
            'dcterms:title' => [
                ['property_id' => 1, 'type' => 'literal', '@value' => $title],
            ],
        ])->getContent();
    }

    protected function createMedia($item, string $title, bool $isPublic)
    {
        return $this->api()->create('media', [
            'o:item' => ['o:id' => $item->id()],
            'o:ingester' => 'html',
            'html' => '<p>' . $title . '</p>',
            'o:is_public' => $isPublic,
            'dcterms:title' => [
                ['property_id' => 1, 'type' => 'literal', '@value' => $title],
            ],
        ])->getContent();
    }

    protected function getOctopusViewerHelper(): OctopusViewer
    {
        // The partials rendered by the helper expect a site context, as it is
        // the case during a site request
        $this->getServiceLocator()->get('Omeka\Settings\Site')->setTargetId($this->site->id());

        $viewHelperManager = $this->getServiceLocator()->get('ViewHelperManager');
        $renderer = $viewHelperManager->getRenderer();

        $layout = new ViewModel();
        $layout->setVariable('site', $this->site);
        $renderer->plugin('view_model')->setRoot($layout);

        return $viewHelperManager->get('octopusViewer');
    }
}
