<?php

namespace Hgabka\TranslatorBundle\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use Hgabka\UtilsBundle\Traits\TimestampableEntity;
use Hgabka\UtilsBundle\Traits\TranslatableTrait;

/**
 * One translation key of a domain; the texts are its translations (TranslationValue), one per locale.
 *
 * @implements TranslatableInterface<TranslationValue>
 */
#[ORM\Entity(repositoryClass: TranslationRepository::class)]
#[ORM\Table(name: 'hg_translator_translation')]
#[ORM\UniqueConstraint(name: 'hg_translator_domain_keyword', columns: ['domain', 'keyword'])]
class Translation implements TranslatableInterface
{
    use TimestampableEntity;

    /**
     * @use TranslatableTrait<TranslationValue>
     */
    use TranslatableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column(length: 100)]
    public string $domain = 'messages';

    #[ORM\Column(length: 255)]
    public string $keyword = '';

    /**
     * A note for the translators about what the key is; not translated, never shown on the site.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    /**
     * @var Collection<int|string, TranslationValue>
     */
    #[Hgabka\Translations(targetEntity: TranslationValue::class)]
    private Collection $translations;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->domain . ':' . $this->keyword;
    }

    public static function getTranslationEntityClass(): string
    {
        return TranslationValue::class;
    }

    /**
     * @return array<string, string> the non-empty texts by locale
     */
    public function getTexts(): array
    {
        $texts = [];
        foreach ($this->translations as $locale => $value) {
            if (null !== $value->getText() && '' !== $value->getText()) {
                $texts[(string) $locale] = $value->getText();
            }
        }

        return $texts;
    }

    public function getText(string $locale): ?string
    {
        $text = $this->translations->get($locale)?->getText();

        return '' === $text ? null : $text;
    }

    /**
     * Sets the text of a locale; an empty text removes the value.
     */
    public function setText(string $locale, ?string $text): static
    {
        $value = $this->translations->get($locale);
        if (null === $text || '' === $text) {
            if (null !== $value) {
                $this->removeTranslation($value);
            }

            return $this;
        }

        if (null === $value) {
            $value = new TranslationValue();
            $value->setLocale($locale);
            $this->addTranslation($value);
        }
        $value->setText($text);

        return $this;
    }

    /**
     * @param array<string, null|string> $texts
     */
    public function setTexts(array $texts): static
    {
        foreach ($texts as $locale => $text) {
            $this->setText((string) $locale, $text);
        }

        return $this;
    }

    /**
     * The edit form (a2lix) creates a value for every locale, the empty ones are dropped before saving.
     */
    public function pruneEmptyTexts(): static
    {
        foreach ($this->translations->toArray() as $value) {
            if (null === $value->getText() || '' === $value->getText()) {
                $this->removeTranslation($value);
            }
        }

        return $this;
    }
}
