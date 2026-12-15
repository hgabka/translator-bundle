<?php

namespace Hgabka\TranslatorBundle\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\TranslatorBundle\Admin\TranslationAdmin;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Export\CsvExporter;
use Hgabka\TranslatorBundle\Import\CsvImporter;
use Hgabka\TranslatorBundle\Import\FileImporter;
use Hgabka\TranslatorBundle\Import\ImportResult;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use Hgabka\TranslatorBundle\Translation\CacheManager;
use InvalidArgumentException;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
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
    ) {
    }

    /**
     * Saves one text from the list: POST id, locale, text and the CSRF token.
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

    public function csvExportAction(): Response
    {
        $this->admin->checkAccess('export');

        $content = $this->exporter->export(
            $this->repository->findBy([], ['domain' => 'ASC', 'keyword' => 'ASC']),
            $this->admin->getLocales(),
        );

        $response = new Response($content);
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            'translations-' . date('Ymd-His') . '.csv',
        ));

        return $response;
    }

    public function csvImportAction(Request $request): Response
    {
        $this->admin->checkAccess('create');
        $this->admin->checkAccess('edit');

        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'hg_translator_import_csv'])
            ->add('file', FileType::class, [
                'label' => 'hg_translator.import.csv.file',
                'constraints' => [new File(extensions: ['csv'])],
            ])
            ->add('force', CheckboxType::class, ['label' => 'hg_translator.import.force', 'required' => false])
            ->getForm()
        ;
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();

            try {
                $this->addImportFlash($this->csvImporter->import($file->getPathname(), (bool) $form->get('force')->getData()));

                return $this->redirectToList();
            } catch (InvalidArgumentException $exception) {
                $this->addFlash('sonata_flash_error', $exception->getMessage());
            }
        }

        return $this->render('@HgabkaTranslator/Admin/import_csv.html.twig', [
            'action' => 'csv_import',
            'form' => $form->createView(),
            'admin' => $this->admin,
            'base_template' => $this->admin->getTemplateRegistry()->getTemplate('layout'),
        ]);
    }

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

    public function cacheClearAction(Request $request): RedirectResponse
    {
        $this->admin->checkAccess('edit');

        if ($this->isCsrfTokenValid('hg_translator_clear_cache', $request->query->getString('_token'))) {
            $files = $this->cacheManager->clear();
            $this->addFlash('sonata_flash_success', $this->trans('hg_translator.flash.cache_cleared', ['%files%' => $files], 'messages'));
        }

        return $this->redirectToList();
    }

    private function addImportFlash(ImportResult $result): void
    {
        $this->addFlash('sonata_flash_success', $this->trans('hg_translator.flash.imported', [
            '%created%' => $result->created,
            '%updated%' => $result->updated,
            '%skipped%' => $result->skipped,
        ], 'messages'));
    }
}
