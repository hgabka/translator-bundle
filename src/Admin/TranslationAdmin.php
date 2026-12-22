<?php

namespace Hgabka\TranslatorBundle\Admin;

use A2lix\TranslationFormBundle\Form\Type\TranslationsType;
use Hgabka\TranslatorBundle\Controller\TranslationAdminController;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Entity\TranslationValue;
use Hgabka\UtilsBundle\Form\Type\StaticControlType;
use InvalidArgumentException;
use LogicException;
use Override;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Datagrid\DatagridInterface;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Filter\Model\FilterData;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQueryInterface as OrmProxyQueryInterface;
use Sonata\DoctrineORMAdminBundle\Filter\CallbackFilter;
use Sonata\DoctrineORMAdminBundle\Filter\ChoiceFilter;
use Sonata\DoctrineORMAdminBundle\Filter\StringFilter;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Locales;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends AbstractAdmin<Translation>
 */
#[AutoconfigureTag('sonata.admin', [
    'model_class' => Translation::class,
    'controller' => TranslationAdminController::class,
    'manager_type' => 'orm',
    'group' => 'hg_translator.group',
    'label' => 'hg_translator.admin.label',
    'icon' => '<i class="fa fa-language"></i>',
    'label_translator_strategy' => 'sonata.admin.label.strategy.underscore',
    'translation_domain' => 'messages',
])]
class TranslationAdmin extends AbstractAdmin
{
    /** @var list<string> */
    private array $locales = [];

    /** @var list<string> */
    private array $defaultListLocales = [];

    /** @var array<string, string> */
    private array $domains = ['messages' => 'messages'];

    /**
     * @param list<string> $locales
     */
    #[Required]
    public function setLocales(#[Autowire(param: 'hgabka_translator.locales')] array $locales): void
    {
        $this->locales = $locales;
    }

    /**
     * @param array<string, string> $domains domain => label
     */
    #[Required]
    public function setDomains(#[Autowire(param: 'hgabka_translator.domains')] array $domains): void
    {
        $this->domains = $domains;
    }

    /**
     * @param list<string> $locales
     */
    #[Required]
    public function setDefaultListLocales(#[Autowire(param: 'hgabka_translator.list.default_locales')] array $locales): void
    {
        $this->defaultListLocales = $locales;
    }

    /**
     * @return array<string, string> locale => language name, for the column selector of the list
     */
    public function getLocaleNames(): array
    {
        $names = [];
        foreach ($this->locales as $locale) {
            $names[$locale] = $this->localeName($locale);
        }

        return $names;
    }

    /**
     * @return list<string> the locale columns the list shows until the editor chooses otherwise
     */
    public function getDefaultListLocales(): array
    {
        $configured = array_values(array_intersect($this->defaultListLocales, $this->locales));

        return [] !== $configured ? $configured : array_slice($this->locales, 0, 3);
    }

    /**
     * The translated label of a domain; the domain itself when it is not among the configured ones.
     *
     * @throws InvalidArgumentException
     */
    public function getDomainLabel(string $domain): string
    {
        $label = $this->domains[$domain] ?? null;

        return null === $label ? $domain : $this->getTranslator()->trans($label, [], 'messages');
    }

    /**
     * @return array<string, string> domain => label
     */
    public function getDomains(): array
    {
        return $this->domains;
    }

    /**
     * @return list<string>
     */
    public function getLocales(): array
    {
        return $this->locales;
    }

    #[Override]
    protected function configure(): void
    {
        $this->getTemplateRegistry()->setTemplate('list', '@HgabkaTranslator/Admin/list.html.twig');
    }

    #[Override]
    protected function generateBaseRoutePattern(bool $isChildAdmin = false): string
    {
        return 'translations';
    }

    /**
     * @param Translation $object
     */
    #[Override]
    protected function alterNewInstance(object $object): void
    {
        // the first configured domain is the default of a new key
        if ([] !== $this->domains && !isset($this->domains[$object->domain])) {
            $object->domain = (string) array_key_first($this->domains);
        }
    }

    #[Override]
    protected function configureDefaultSortValues(array &$sortValues): void
    {
        $sortValues[DatagridInterface::SORT_BY] = 'domain';
        $sortValues[DatagridInterface::SORT_ORDER] = 'ASC';
    }

    #[Override]
    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        // the list shows every locale: one query for the texts too
        if ($query instanceof OrmProxyQueryInterface) {
            $builder = $query->getQueryBuilder();
            $builder->addSelect('v')->leftJoin($builder->getRootAliases()[0] . '.translations', 'v');
        }

        return $query;
    }

    #[Override]
    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        // the table (CSV, XLSX) export and import replace the export of Sonata
        $collection->remove('export');
        $collection->remove('show');
        $collection->add('inline_save', 'inline-save', [], ['_method' => 'POST']);
        $collection->add('table_export', 'table-export');
        $collection->add('table_import', 'table-import');
        $collection->add('files_import', 'files-import');
        $collection->add('cache_clear', 'cache-clear');
    }

    #[Override]
    protected function configureActionButtons(array $buttonList, string $action, ?object $object = null): array
    {
        if ('list' === $action) {
            // the route => the permission it needs
            foreach (['table_export' => 'export', 'table_import' => 'create', 'files_import' => 'create', 'cache_clear' => 'edit'] as $route => $permission) {
                if ($this->hasRoute($route) && $this->hasAccess($permission)) {
                    $buttonList[$route] = ['template' => '@HgabkaTranslator/Admin/button.html.twig', 'route' => $route];
                }
            }
        }

        return $buttonList;
    }

    #[Override]
    protected function configureBatchActions(array $actions): array
    {
        return array_intersect_key($actions, ['delete' => true]);
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureListFields(ListMapper $list): void
    {
        $list
            ->add('domain', null, [
                'label' => 'hg_translator.label.domain',
                'sortable' => true,
                'template' => '@HgabkaTranslator/Admin/list_domain.html.twig',
            ])
            ->add('keyword', null, [
                'label' => 'hg_translator.label.keyword',
                'sortable' => true,
                'template' => '@HgabkaTranslator/Admin/list_keyword.html.twig',
            ])
        ;
        foreach ($this->locales as $locale) {
            $list->add('text_' . $locale, null, [
                'label' => $this->localeName($locale),
                'translation_domain' => false,
                'virtual_field' => true,
                'locale' => $locale,
                'template' => '@HgabkaTranslator/Admin/list_text.html.twig',
            ]);
        }
        $list->add(ListMapper::NAME_ACTIONS, null, [
            'actions' => ['edit' => [], 'delete' => []],
        ]);
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add('domain', ChoiceFilter::class, [
                'label' => 'hg_translator.label.domain',
                'field_type' => ChoiceType::class,
                'field_options' => [
                    'choices' => $this->domainChoices(),
                    'choice_translation_domain' => 'messages',
                ],
            ])
            ->add('keyword', StringFilter::class, ['label' => 'hg_translator.label.keyword'])
            ->add('text', CallbackFilter::class, [
                'label' => 'hg_translator.label.text',
                'field_name' => 'id',
                'field_type' => TextType::class,
                'callback' => $this->filterText(...),
            ])
            ->add('missing', CallbackFilter::class, [
                'label' => 'hg_translator.label.missing',
                'field_name' => 'id',
                'field_type' => ChoiceType::class,
                'field_options' => [
                    'choices' => array_combine(array_map($this->localeName(...), $this->locales), $this->locales),
                    'choice_translation_domain' => false,
                    'placeholder' => '',
                ],
                'callback' => $this->filterMissing(...),
            ])
        ;
    }

    /**
     * @throws LogicException
     */
    #[Override]
    protected function configureFormFields(FormMapper $form): void
    {
        [$domainType, $domainOptions] = $this->domainField();

        $form
            ->with('hg_translator.block.key', ['class' => 'col-md-4'])
                ->add('domain', $domainType, $domainOptions)
                ->add('keyword', TextType::class, ['label' => 'hg_translator.label.keyword'])
                ->add('description', TextareaType::class, [
                    'label' => 'hg_translator.label.description',
                    'help' => 'hg_translator.help.description',
                    'required' => false,
                    'attr' => ['rows' => 4],
                ])
            ->end()
            ->with('hg_translator.block.texts', ['class' => 'col-md-8'])
                ->add('translations', TranslationsType::class, [
                    'label' => false,
                    'translatable_class' => Translation::class,
                    'translation_class' => TranslationValue::class,
                    'enabled_locales' => $this->locales,
                    'required' => false,
                    'children_excluded' => '*',
                    'children' => [
                        'text' => [
                            'label' => 'hg_translator.label.text',
                            'required' => false,
                            'child_type' => TextareaType::class,
                            'attr' => ['rows' => 8],
                        ],
                    ],
                ])
            ->end()
        ;
    }

    #[Override]
    protected function prePersist(object $object): void
    {
        $object->pruneEmptyTexts();
    }

    #[Override]
    protected function preUpdate(object $object): void
    {
        $object->pruneEmptyTexts();
    }

    /**
     * The language name in the language of the admin interface ("magyar", "angol"), the code when it is unknown.
     */
    private function localeName(string $locale): string
    {
        $displayLocale = $this->hasRequest() ? $this->getRequest()->getLocale() : 'en';

        try {
            return Locales::getName($locale, $displayLocale);
        } catch (MissingResourceException) {
            return $locale;
        }
    }

    /**
     * @return array<string, string> label => domain
     */
    private function domainChoices(): array
    {
        $choices = [];
        foreach ($this->domains as $domain => $label) {
            $choices[$label] = (string) $domain;
        }

        return $choices;
    }

    /**
     * A single configured domain is only shown, more of them are a select. A key of an unconfigured domain (an older
     * import) keeps its domain as a choice, so it can still be edited.
     *
     * @throws InvalidArgumentException
     *
     * @return array{class-string<FormTypeInterface>, array<string, mixed>}
     */
    private function domainField(): array
    {
        $current = $this->hasSubject() ? $this->getSubject()->domain : null;
        $choices = $this->domainChoices();
        if (null !== $current && '' !== $current && !in_array($current, $choices, true)) {
            $choices[$current] = $current;
        }

        if (1 === count($choices)) {
            $label = (string) array_key_first($choices);

            return [StaticControlType::class, [
                'label' => 'hg_translator.label.domain',
                'html' => htmlspecialchars($this->getTranslator()->trans($label, [], 'messages')),
            ]];
        }

        return [ChoiceType::class, [
            'label' => 'hg_translator.label.domain',
            'choices' => $choices,
            'choice_translation_domain' => 'messages',
        ]];
    }

    /**
     * @param OrmProxyQueryInterface<Translation> $query
     */
    private function filterText(OrmProxyQueryInterface $query, string $alias, string $field, FilterData $data): bool
    {
        if (!$data->hasValue() || '' === trim((string) $data->getValue())) {
            return false;
        }
        $builder = $query->getQueryBuilder();
        $builder
            ->andWhere(sprintf('EXISTS (SELECT 1 FROM %s tv_text WHERE tv_text.translatable = %s AND tv_text.text LIKE :hg_text)', TranslationValue::class, $alias))
            ->setParameter('hg_text', '%' . addcslashes(trim((string) $data->getValue()), '%_\\') . '%')
        ;

        return true;
    }

    /**
     * @param OrmProxyQueryInterface<Translation> $query
     */
    private function filterMissing(OrmProxyQueryInterface $query, string $alias, string $field, FilterData $data): bool
    {
        $locale = (string) $data->getValue();
        if (!$data->hasValue() || !in_array($locale, $this->locales, true)) {
            return false;
        }
        $query->getQueryBuilder()
            ->andWhere(sprintf('NOT EXISTS (SELECT 1 FROM %s tv_missing WHERE tv_missing.translatable = %s AND tv_missing.locale = :hg_missing AND tv_missing.text IS NOT NULL AND tv_missing.text <> \'\')', TranslationValue::class, $alias))
            ->setParameter('hg_missing', $locale)
        ;

        return true;
    }
}
