<?php

namespace Hgabka\TranslatorBundle\DataCollector;

use Hgabka\TranslatorBundle\Admin\TranslationAdmin;
use Override;
use Symfony\Bundle\FrameworkBundle\DataCollector\AbstractDataCollector;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\LateDataCollectorInterface;
use Symfony\Component\Translation\DataCollector\TranslationDataCollector;
use Symfony\Component\Translation\DataCollectorTranslator;
use Symfony\Component\VarDumper\Cloner\Data;
use Throwable;

/**
 * Toolbar panel: the translation keys used by the page, the missing ones first, with a link to their admin.
 * Registered only when the Symfony translation collector exists (debug mode with the profiler).
 */
final class TranslationsDataCollector extends AbstractDataCollector implements LateDataCollectorInterface
{
    public function __construct(
        private readonly TranslationDataCollector $translationCollector,
        private readonly TranslationAdmin $admin,
    ) {
    }

    #[Override]
    public function collect(Request $request, Response $response, ?Throwable $exception = null): void
    {
        $this->data = ['keys' => [], 'missing' => 0];
    }

    public function lateCollect(): void
    {
        $messages = $this->translationCollector->getMessages();
        $messages = $messages instanceof Data ? $messages->getValue(true) : $messages;
        if (!is_iterable($messages)) {
            $messages = [];
        }

        $keys = [];
        $missing = 0;
        foreach ($messages as $message) {
            $isMissing = DataCollectorTranslator::MESSAGE_MISSING === $message['state'];
            $missing += $isMissing ? 1 : 0;
            $keys[] = [
                'id' => (string) $message['id'],
                'domain' => (string) $message['domain'],
                'locale' => (string) $message['locale'],
                'count' => (int) ($message['count'] ?? 1),
                'missing' => $isMissing,
                'url' => $this->admin->hasRoute('list')
                    ? $this->admin->generateUrl('list', ['filter' => ['domain' => ['value' => (string) $message['domain']], 'keyword' => ['value' => (string) $message['id']]]])
                    : null,
            ];
        }
        usort($keys, static fn (array $a, array $b): int => [$b['missing'], $a['domain'], $a['id']] <=> [$a['missing'], $b['domain'], $b['id']]);

        $this->data = ['keys' => $keys, 'missing' => $missing];
    }

    /**
     * @return list<array{id: string, domain: string, locale: string, count: int, missing: bool, url: null|string}>
     */
    public function getKeys(): array
    {
        return $this->data['keys'] ?? [];
    }

    public function getMissingCount(): int
    {
        return $this->data['missing'] ?? 0;
    }

    /**
     * Must match the id of the data_collector tag: the profiler finds the template by it.
     */
    #[Override]
    public function getName(): string
    {
        return 'hgabka_translator';
    }

    public static function getTemplate(): string
    {
        return '@HgabkaTranslator/Toolbar/translator.html.twig';
    }
}
