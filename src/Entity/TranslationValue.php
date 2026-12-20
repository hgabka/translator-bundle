<?php

namespace Hgabka\TranslatorBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslationTrait;
use Hgabka\Doctrine\Translatable\TranslationInterface;

/**
 * @implements TranslationInterface<Translation>
 */
#[ORM\Entity]
#[ORM\Table(name: 'hg_translator_value')]
class TranslationValue implements TranslationInterface
{
    /**
     * @use TranslationTrait<Translation>
     */
    use TranslationTrait;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $text = null;

    #[Hgabka\Translatable(targetEntity: Translation::class)]
    protected ?Translation $translatable = null;

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(?string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function getTranslatable(): ?Translation
    {
        return $this->translatable instanceof Translation ? $this->translatable : null;
    }
}
