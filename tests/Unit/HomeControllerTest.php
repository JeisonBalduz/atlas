<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\BaseController;
use App\Utils\Config;
use flight\Engine;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersWelcomeViaEngine(): void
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
                'inicio',
                $this->callback(static function (array $data): bool {
                    return isset($data['env'], $data['debug'])
                        && $data['env'] === 'testing'
                        && $data['debug'] === true;
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        $controller = new class ($app, $config) extends BaseController {
            public function render(): void
            {
                $this->renderVista('inicio', [
                    'env' => $this->config->get('app.env'),
                    'debug' => $this->config->get('app.debug'),
                ]);
            }
        };
        $controller->render();
    }
}
