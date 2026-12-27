<?php

use Hgabka\TranslatorBundle\Admin\TranslationAdmin;
use Hgabka\TranslatorBundle\Api\TranslationApiDescription;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
    ;

    // the endpoints in the OpenAPI description of the node bundle (8.23)
    if (interface_exists('Hgabka\\NodeBundle\\Api\\OpenApi\\OpenApiProviderInterface')) {
        $services->set(TranslationApiDescription::class)->tag('hgabka_node.openapi_provider');
    }

    $services->load('Hgabka\\TranslatorBundle\\', '../src/')
        ->exclude('../src/{Admin,Api,DataCollector,DependencyInjection,Entity,HgabkaTranslatorBundle.php}')
    ;

    // the service id gives the Sonata roles: ROLE_HG_TRANSLATOR_ADMIN_TRANSLATION_{LIST,CREATE,EDIT,DELETE,EXPORT,ALL}
    $services->set('hg_translator.admin.translation', TranslationAdmin::class);
};
