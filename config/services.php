<?php

use Hgabka\TranslatorBundle\Admin\TranslationAdmin;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
    ;

    $services->load('Hgabka\\TranslatorBundle\\', '../src/')
        ->exclude('../src/{Admin,DataCollector,DependencyInjection,Entity,HgabkaTranslatorBundle.php}')
    ;

    // the service id gives the Sonata roles: ROLE_HG_TRANSLATOR_ADMIN_TRANSLATION_{LIST,CREATE,EDIT,DELETE,EXPORT,ALL}
    $services->set('hg_translator.admin.translation', TranslationAdmin::class);
};
