<?php

namespace OctopusViewer\Controller\Site;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\JsonModel;
use Laminas\View\Model\ViewModel;

class MediaController extends AbstractActionController
{
    public function renderAction()
    {
        $mediaId = $this->params()->fromRoute('id');
        $media = $this->api()->read('media', $mediaId)->getContent();

        $view = new ViewModel();
        $view->setVariable('media', $media);
        $view->setTerminal(true);

        $this->addAccessControlAllowOriginHeader();

        return $view;
    }

    public function infoAction()
    {
        $partialHelper = $this->viewHelpers()->get('partial');

        $mediaId = $this->params()->fromRoute('id');
        $media = $this->api()->read('media', $mediaId)->getContent();

        $values = [
            'media' => $media,
        ];

        $view = new JsonModel([
            'content' => $partialHelper('octopus-viewer/site/media/info', $values),
        ]);

        $this->addAccessControlAllowOriginHeader();

        return $view;
    }

    public function downloadAction()
    {
        $partialHelper = $this->viewHelpers()->get('partial');

        $mediaId = $this->params()->fromRoute('id');
        $media = $this->api()->read('media', $mediaId)->getContent();

        $view = new JsonModel([
            'originalUrl' => $media->originalUrl(),
        ]);

        $this->addAccessControlAllowOriginHeader();

        return $view;
    }

    protected function addAccessControlAllowOriginHeader()
    {
        $originHeader = $this->getRequest()->getHeaders()->get('Origin');
        if ($originHeader === false) {
            return;
        }

        $origin = $originHeader->getFieldValue();
        $embedOriginAllowlist = $this->settings()->get('octopusviewer_embed_origin_allowlist', []);
        if (in_array('*', $embedOriginAllowlist) || in_array($origin, $embedOriginAllowlist)) {
            $this->getResponse()->getHeaders()->addHeaderLine('Access-Control-Allow-Origin', $origin);
            $this->getResponse()->getHeaders()->addHeaderLine('Vary', 'Origin');
        }
    }
}
