<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiDocumentationTest extends TestCase
{
    private function spec(): array
    {
        $path = base_path('docs/openapi.json');
        $this->assertFileExists($path);

        $spec = json_decode(file_get_contents($path), true);
        $this->assertIsArray($spec, 'docs/openapi.json gecerli JSON degil');

        return $spec;
    }

    /** @return list<string> */
    private function documented(array $spec): array
    {
        $found = [];

        foreach ($spec['paths'] as $path => $operations) {
            foreach (array_keys($operations) as $method) {
                $found[] = strtoupper($method) . ' ' . $path;
            }
        }

        sort($found);

        return $found;
    }

    /** @return list<string> */
    private function routes(): array
    {
        $found = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method !== 'HEAD') {
                    $found[] = $method . ' /' . $route->uri();
                }
            }
        }

        sort($found);

        return $found;
    }

    private function collectRefs(mixed $node, array &$refs): void
    {
        if (! is_array($node)) {
            return;
        }

        foreach ($node as $key => $value) {
            if ($key === '$ref' && is_string($value)) {
                $refs[] = $value;

                continue;
            }

            $this->collectRefs($value, $refs);
        }
    }

    public function test_the_document_is_a_valid_openapi_file(): void
    {
        $spec = $this->spec();

        $this->assertStringStartsWith('3.', $spec['openapi']);
        $this->assertNotSame('', trim((string) $spec['info']['title']));
        $this->assertNotSame('', trim((string) $spec['info']['version']));
        $this->assertNotEmpty($spec['servers']);
        $this->assertNotEmpty($spec['paths']);
    }

    public function test_every_api_route_is_documented_and_nothing_extra_is(): void
    {
        $documented = $this->documented($this->spec());
        $routes = $this->routes();

        $this->assertNotEmpty($routes);
        $this->assertSame(
            [],
            array_values(array_diff($routes, $documented)),
            'Belgelenmemis API rotasi var; docs/openapi.json guncellenmeli.'
        );
        $this->assertSame(
            [],
            array_values(array_diff($documented, $routes)),
            'Belgede olup gercekte olmayan islem var.'
        );
    }

    public function test_every_operation_is_described_and_declares_its_path_parameters(): void
    {
        foreach ($this->spec()['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $label = strtoupper($method) . ' ' . $path;

                $this->assertNotSame('', trim((string) ($operation['summary'] ?? '')), "{$label}: ozet yok");
                $this->assertNotEmpty($operation['tags'] ?? [], "{$label}: etiket yok");
                $this->assertNotEmpty($operation['responses'] ?? [], "{$label}: cevap yok");
                $this->assertArrayHasKey('security', $operation, "{$label}: guvenlik bilgisi yok");

                preg_match_all('/\{(\w+)\}/', $path, $matches);
                $declared = collect($operation['parameters'] ?? [])->where('in', 'path')->pluck('name')->all();

                foreach ($matches[1] as $name) {
                    $this->assertContains($name, $declared, "{$label}: {$name} yol parametresi tanimsiz");
                }
            }
        }
    }

    public function test_only_the_expected_endpoints_are_public(): void
    {
        $public = [];

        foreach ($this->spec()['paths'] as $path => $operations) {
            foreach ($operations as $method => $operation) {
                $label = strtoupper($method) . ' ' . $path;

                if (empty($operation['security'])) {
                    $public[] = $label;

                    continue;
                }

                $this->assertArrayHasKey(401, $operation['responses'], "{$label}: 401 cevabi yok");
            }
        }

        sort($public);

        $this->assertSame(['POST /api/login', 'POST /api/password/forgot', 'POST /api/register'], $public);
    }

    public function test_every_reference_points_to_something_that_exists(): void
    {
        $spec = $this->spec();
        $refs = [];
        $this->collectRefs($spec, $refs);

        $this->assertNotEmpty($refs);

        foreach (array_unique($refs) as $ref) {
            $this->assertStringStartsWith('#/components/', $ref, $ref);
            $this->assertTrue(Arr::has($spec, str_replace('/', '.', substr($ref, 2))), "{$ref} bulunamadi");
        }
    }
}
