<?php

namespace Hgabka\TranslatorBundle\Api;

use Hgabka\NodeBundle\Api\OpenApi\OpenApiProviderInterface;

/**
 * The endpoints of the translator bundle in the OpenAPI description of the node bundle.
 */
final readonly class TranslationApiDescription implements OpenApiProviderInterface
{
    private const array STRING = ['type' => 'string'];

    public function getOperations(): array
    {
        return [
            'hgabka_translator_api_messages' => $this->operation('The messages of a domain', 'Messages', [['name' => 'locale', 'schema' => self::STRING], ['name' => 'domain', 'schema' => self::STRING]]),
        ];
    }

    public function getSchemas(): array
    {
        return [
            'Messages' => $this->object(['locale' => self::STRING, 'domain' => self::STRING, 'messages' => ['type' => 'object', 'description' => 'key => text']]),
        ];
    }

    /**
     * @param list<array<string, mixed>> $parameters
     *
     * @return array<string, mixed>
     */
    private function operation(string $summary, string $schema, array $parameters = []): array
    {
        return [
            'summary' => $summary,
            'tags' => ['translations'],
            'parameters' => $parameters,
            'responses' => ['200' => ['description' => 'OK', 'content' => ['application/json' => ['schema' => $this->ref($schema)]]]],
        ];
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string>         $optional
     *
     * @return array<string, mixed>
     */
    private function object(array $properties, array $optional = []): array
    {
        return ['type' => 'object', 'required' => array_values(array_diff(array_keys($properties), $optional)), 'properties' => $properties];
    }

    /**
     * @return array{'$ref': string}
     */
    private function ref(string $schema): array
    {
        return ['$ref' => '#/components/schemas/' . $schema];
    }
}
