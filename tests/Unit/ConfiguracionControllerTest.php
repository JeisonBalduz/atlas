<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ConfiguracionController;
use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

final class ConfiguracionControllerTest extends TestCase
{
    public function testRenderCallsConfiguracionView(): void
    {
        \Flight::map('session', static fn() => new class {
            public function get(string $key, mixed $default = null): mixed
            {
                return $default;
            }
        });

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
                'configuracion',
                $this->callback(static function (array $data): bool {
                    return isset($data['env'], $data['debug'], $data['usuario'])
                        && $data['env'] === 'testing'
                        && $data['debug'] === false;
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => false,
            ],
        ]);

        $controller = new ConfiguracionController($app, $config);
        $controller->render();
    }
}
