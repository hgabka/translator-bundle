<?php

namespace Hgabka\TranslatorBundle\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslationTrait;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\Doctrine\Translatable\TranslationInterface;

#[ORM\Entity]
#[ORM\Table(name: 'hg_translator_value')]
class TranslationValue implements TranslationInterface
{
    use TranslationTrait;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $text = null;

    #[Hgabka\Translatable(targetEntity: Translation::class)]
    private ?TranslatableInterface $translatable = null; // @phpstan-ignore property.unusedType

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
