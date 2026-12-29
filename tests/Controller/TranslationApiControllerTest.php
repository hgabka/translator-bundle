<?php

namespace Hgabka\TranslatorBundle\Tests\Controller;

use Hgabka\TranslatorBundle\Controller\TranslationApiController;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Translation\Translator;

/**
 * @coversNothing
 */
class TranslationApiControllerTest extends TestCase
{
    public function testTheFallbackFillsWhatIsMissing(): void
    {
        $data = json_decode((string) $this->controller()->messages(Request::create('/'), 'en', 'site')->getContent(), true);

        $this->assertSame(['bye' => 'Viszlát', 'hello' => 'Hello'], $data['messages']);
    }

    public function testADomainThatIsNotPublicIsA404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller()->messages(Request::create('/'), 'en', 'admin');
    }

    private function controller(): TranslationApiController
    {
        $translator = new Translator('en');
        $translator->setFallbackLocales(['hu']);
        $translator->addLoader('array', new \Symfony\Component\Translation\Loader\ArrayLoader());
        $translator->addResource('array', ['hello' => 'Szia', 'bye' => 'Viszlát'], 'hu', 'site');
        $translator->addResource('array', ['hello' => 'Hello'], 'en', 'site');
        $translator->addResource('array', ['key' => 'secret'], 'en', 'admin');

        return new TranslationApiController($translator, $this->utils(), ['site']);
    }

    private function utils(): HgabkaUtils
    {
        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en']);
        $utils->method('getDefaultLocale')->willReturn('hu');

        return $utils;
    }
}
