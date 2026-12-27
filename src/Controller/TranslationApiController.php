<?php

namespace Hgabka\TranslatorBundle\Controller;

use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatorBagInterface;

/**
 * Read-only JSON API of the translations (for the texts of the interface of headless frontends).
 *
 * Opt-in: import "@HgabkaTranslatorBundle/config/routing_api.yaml" with the prefix you want (e.g. /api/v1). Only the
 * domains named in hgabka_translator.api.domains are given: the others may hold the texts of the admin and the emails.
 */
#[AsController]
readonly class TranslationApiController
{
    private const int CACHE_MAX_AGE = 300;

    public function __construct(
        #[Autowire(service: 'translator')]
        private TranslatorBagInterface $translator,
        private HgabkaUtils $utils,
        /** @var list<string> */
        #[Autowire(param: 'hgabka_translator.api.domains')]
        private array $domains = [],
    ) {
    }

    /**
     * The messages of a domain in a language: the files and the database together, the fallback languages filling
     * what is missing. {locale, domain, messages: {key: text}}
     *
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     * @throws \Symfony\Component\Translation\Exception\InvalidArgumentException
     */
    #[Route('/translations/{locale}/{domain}', name: 'hgabka_translator_api_messages', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function messages(Request $request, string $locale, string $domain): JsonResponse
    {
        $this->assertLocale($request, $locale);
        if (!in_array($domain, $this->domains, true)) {
            throw new NotFoundHttpException('No domain: ' . $domain);
        }

        $messages = [];
        for ($catalogue = $this->translator->getCatalogue($locale); null !== $catalogue; $catalogue = $catalogue->getFallbackCatalogue()) {
            // what is already there is of a language before this one
            $messages += $catalogue->all($domain);
        }
        ksort($messages);

        return $this->respond($request, ['locale' => $locale, 'domain' => $domain, 'messages' => [] === $messages ? (object) [] : $messages]);
    }

    /**
     * @throws NotFoundHttpException
     */
    private function assertLocale(Request $request, string $locale): void
    {
        if (!in_array($locale, $this->utils->getAvailableLocales(), true)) {
            throw new NotFoundHttpException('Locale not enabled: ' . $locale);
        }

        $request->setLocale($locale);
    }

    /**
     * Same for everybody and never part of a session: cacheable, validated by the ETag.
     *
     * @param array<string, mixed> $data
     *
     * @throws InvalidArgumentException
     */
    private function respond(Request $request, array $data): JsonResponse
    {
        $response = new JsonResponse($data);
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->setPublic();
        $response->setMaxAge(self::CACHE_MAX_AGE);
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
