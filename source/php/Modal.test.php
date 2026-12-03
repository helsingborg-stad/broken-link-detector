<?php

declare(strict_types=1);

namespace ComponentLibrary {
    // component-library is an optional dependency; provide a minimal stand-in so it can be mocked.
    if (!class_exists(Init::class)) {
        class Init
        {
            public function getEngine()
            {
                throw new \LogicException('Stub only.');
            }
        }
    }
}

namespace BrokenLinkDetector {
    use BrokenLinkDetector\Config\Config;
    use PHPUnit\Framework\TestCase;
    use WpService\Implementations\FakeWpService;

    class ModalTest extends TestCase
    {
        /**
         * @testdox renderView() does not create the component library when the modal is inactive
         */
        public function testRenderViewDoesNotCreateComponentLibraryWhenModalIsInactive(): void
        {
            $config = $this->createMock(Config::class);
            $config->method('getContextCheckIsModalActive')->willReturn(false);

            $factoryCalls = 0;
            $modal = new Modal(
                new FakeWpService(['__' => static fn(string $text) => $text]),
                $config,
                static function () use (&$factoryCalls) {
                    $factoryCalls++;
                    throw new \RuntimeException('Component library should not be created.');
                },
            );

            $this->assertFalse($modal->renderView());
            $this->assertSame(0, $factoryCalls);
        }

        /**
         * @testdox renderView() creates the component library once and reuses it
         */
        public function testRenderViewCreatesComponentLibraryOnce(): void
        {
            $config = $this->createMock(Config::class);
            $config->method('getContextCheckIsModalActive')->willReturn(true);

            $view = new class {
                public function render(): string
                {
                    return 'modal';
                }
            };
            $blade = new class($view) {
                public function __construct(
                    private object $view,
                ) {}

                public function makeView(...$args): object
                {
                    return $this->view;
                }
            };

            $componentLibrary = $this->createMock(\ComponentLibrary\Init::class);
            $componentLibrary->method('getEngine')->willReturn($blade);

            $factoryCalls = 0;
            $modal = new Modal(
                new FakeWpService(['__' => static fn(string $text) => $text]),
                $config,
                static function () use (&$factoryCalls, $componentLibrary) {
                    $factoryCalls++;
                    return $componentLibrary;
                },
            );

            ob_start();
            $this->assertTrue($modal->renderView());
            $this->assertTrue($modal->renderView());
            $output = ob_get_clean();

            $this->assertSame('modalmodal', $output);
            $this->assertSame(1, $factoryCalls);
        }
    }
}
