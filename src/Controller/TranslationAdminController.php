<?php

namespace Hgabka\TranslatorBundle\Controller;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Admin\TranslationAdmin;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Export\CsvExporter;
use Hgabka\TranslatorBundle\Export\XlsxExporter;
use Hgabka\TranslatorBundle\Import\CsvImporter;
use Hgabka\TranslatorBundle\Import\FileImporter;
use Hgabka\TranslatorBundle\Import\ImportResult;
use Hgabka\TranslatorBundle\Import\XlsxImporter;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use Hgabka\TranslatorBundle\Translation\CacheManager;
use InvalidArgumentException;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Form\Exception\LogicException;
use Symfony\Component\Form\Exception\OutOfBoundsException;
use Symfony\Component\Form\Exception\RuntimeException;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Validator\Constraints\File;

/**
 * @extends CRUDController<Translation>
 *
 * @property TranslationAdmin $admin
 */
#[AutoconfigureTag('controller.service_arguments')]
class TranslationAdminController extends CRUDController
{
    public const string INLINE_TOKEN = 'hg_translator_inline';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslationRepository $repository,
        private readonly CsvExporter $exporter,
        private readonly CsvImporter $csvImporter,
        private readonly FileImporter $fileImporter,
        private readonly CacheManager $cacheManager,
        private readonly XlsxExporter $xlsxExporter,
        private readonly XlsxImporter $xlsxImporter,
    ) {
    }

    /**
     * Saves one text from the list: POST id, locale, text and the CSRF token.
     *
     * @throws BadRequestException
     * @throws InvalidArgumentException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function inlineSaveAction(Request $request): JsonResponse
    {
        if (!$this->isCsrfTokenValid(self::INLINE_TOKEN, $request->request->getString('_token'))) {
            return new JsonResponse(['ok' => false, 'error' => 'csrf'], Response::HTTP_FORBIDDEN);
        }

        $translation = $this->repository->find($request->request->getInt('id'));
        if (null === $translation) {
            return new JsonResponse(['ok' => false, 'error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }
        $this->admin->checkAccess('edit', $translation);

        $locale = $request->request->getString('locale');
        if (!in_array($locale, $this->admin->getLocales(), true)) {
            return new JsonResponse(['ok' => false, 'error' => 'locale'], Response::HTTP_BAD_REQUEST);
        }

        // the cache invalidation listener clears the caches after the flush
        $translation->setText($locale, $request->request->getString('text'));
        $this->entityManager->flush();

        return new JsonResponse(['ok' => true, 'text' => $translation->getText($locale) ?? '']);
    }

    /**
     * @throws LogicException
     * @throws OutOfBoundsException
     * @throws RuntimeException
     * @throws \RuntimeException
     * @throws InvalidArgumentException
     */
    public function tableExportAction(Request $request): Response
    {
        $this->admin->checkAccess('export');

        $form = $this->createFormBuilder(['format' => 'xlsx'], ['csrf_token_id' => 'hg_translator_export'])
            ->add('format', ChoiceType::class, [
                'label' => 'hg_translator.export.format',
                'choices' => ['XLSX' => 'xlsx', 'CSV' => 'csv'],
                'choice_translation_domain' => false,
                'expanded' => true,
            ])
            ->getForm()
        ;
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $locales = $this->admin->getLocales();

            return 'csv' === $form->get('format')->getData()
                ? $this->download($this->exporter->export($this->exported(), $locales), 'csv', 'text/csv; charset=UTF-8')
                : $this->download($this->xlsxExporter->export($this->exported(), $locales), 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        return $this->render('@HgabkaTranslator/Admin/export.html.twig', [
            'action' => 'table_export',
            'form' => $form->createView(),
            'admin' => $this->admin,
            'base_template' => $this->admin->getTemplateRegistry()->getTemplate('layout'),
        ]);
    }

    /**
     * @throws LogicException
     * @throws OutOfBoundsException
     * @throws RuntimeException
     * @throws \LogicException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function tableImportAction(Request $request): Response
    {
        $this->admin->checkAccess('create');
        $this->admin->checkAccess('edit');

        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'hg_translator_import_table'])
            ->add('file', FileType::class, [
                'label' => 'hg_translator.import.table.file',
                'constraints' => [new File(extensions: ['csv', 'xlsx'])],
            ])
            ->add('force', CheckboxType::class, ['label' => 'hg_translator.import.force', 'required' => false])
            ->getForm()
        ;
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();

            try {
                // the temporary file has no extension, the uploaded name tells the format
                $importer = 'xlsx' === strtolower($file->getClientOriginalExtension()) ? $this->xlsxImporter : $this->csvImporter;
                $this->addImportFlash($importer->import($file->getPathname(), (bool) $form->get('force')->getData()));

                return $this->redirectToList();
            } catch (InvalidArgumentException $exception) {
                $this->addFlash('sonata_flash_error', $exception->getMessage());
            }
        }

        return $this->render('@HgabkaTranslator/Admin/import_table.html.twig', [
            'action' => 'table_import',
            'form' => $form->createView(),
            'admin' => $this->admin,
            'base_template' => $this->admin->getTemplateRegistry()->getTemplate('layout'),
        ]);
    }

    /**
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws OutOfBoundsException
     * @throws RuntimeException
     * @throws \LogicException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function filesImportAction(Request $request): Response
    {
        $this->admin->checkAccess('create');
        $this->admin->checkAccess('edit');

        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'hg_translator_import_files'])
            ->add('force', CheckboxType::class, ['label' => 'hg_translator.import.force', 'required' => false])
            ->getForm()
        ;
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->addImportFlash($this->fileImporter->import((bool) $form->get('force')->getData()));

            return $this->redirectToList();
        }

        return $this->render('@HgabkaTranslator/Admin/import_files.html.twig', [
            'action' => 'files_import',
            'form' => $form->createView(),
            'admin' => $this->admin,
            'base_template' => $this->admin->getTemplateRegistry()->getTemplate('layout'),
        ]);
    }

    /**
     * @throws BadRequestException
     * @throws \LogicException
     * @throws IOException
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function cacheClearAction(Request $request): RedirectResponse
    {
        $this->admin->checkAccess('edit');

        if ($this->isCsrfTokenValid('hg_translator_clear_cache', $request->query->getString('_token'))) {
            $files = $this->cacheManager->clear();
            $this->addFlash('sonata_flash_success', $this->trans('hg_translator.flash.cache_cleared', ['%files%' => $files], 'messages'));
        }

        return $this->redirectToList();
    }

    /**
     * @return list<Translation>
     */
    private function exported(): array
    {
        return $this->repository->findBy([], ['domain' => 'ASC', 'keyword' => 'ASC']);
    }

    /**
     * @throws InvalidArgumentException
     */
    private function download(string $content, string $extension, string $contentType): Response
    {
        $response = new Response($content);
        $response->headers->set('Content-Type', $contentType);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'translations-' . date('Ymd-His') . '.' . $extension,
        ));

        return $response;
    }

    /**
     * @throws \LogicException
     */
    private function addImportFlash(ImportResult $result): void
    {
        $this->addFlash('sonata_flash_success', $this->trans('hg_translator.flash.imported', [
            '%created%' => $result->created,
            '%updated%' => $result->updated,
            '%skipped%' => $result->skipped,
        ], 'messages'));
    }
}
