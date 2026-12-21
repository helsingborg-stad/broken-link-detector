<?php

declare(strict_types=1);

namespace BrokenLinkDetector;

use AcfService\AcfService;
use BrokenLinkDetector\BrokenLinkRegistry\Registry\ManageRegistry;
use BrokenLinkDetector\Cli\CommandRunner;
use BrokenLinkDetector\Config\Config;
use BrokenLinkDetector\Database\Database;
use ComponentLibrary\Init;
use PHPUnit\Framework\TestCase;
use WpService\Implementations\FakeWpService;

class AppTest extends TestCase
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRegistersModalWhenTheThemeLoadsComponentLibrary(): void
    {
        $actions = [];
        $this->constructAppAndRecordActions($actions);

        static::assertArrayNotHasKey('wp_footer', $actions);
        static::assertCount(1, $actions['after_setup_theme'] ?? []);

        require dirname(__DIR__, 2) . '/tests/fixtures/ComponentLibraryInit.php';
        $actions['after_setup_theme'][0]();

        static::assertCount(1, $actions['wp_footer'] ?? []);
        static::assertInstanceOf(Modal::class, $actions['wp_footer'][0][0]);
        static::assertSame('renderView', $actions['wp_footer'][0][1]);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testDoesNotRegisterModalWhenFrontendStylesAreDisabled(): void
    {
        // Feature has no runtime override; replace it only in this test process.
        require dirname(__DIR__, 2) . '/tests/fixtures/FeatureWithoutFrontendStyles.php';

        $actions = [];
        $this->constructAppAndRecordActions($actions);

        static::assertArrayNotHasKey('after_setup_theme', $actions);
        static::assertArrayNotHasKey('wp_footer', $actions);
    }

    private function constructAppAndRecordActions(array &$actions): void
    {
        $wpService = new FakeWpService([
            'addFilter' => true,
            'addAction' => static function (string $hook, callable $callback) use (&$actions): true {
                $actions[$hook][] = $callback;
                return true;
            },
        ]);
        $config = $this->createMock(Config::class);
        $config->method('getPluginPath')->willReturn(dirname(__DIR__, 2) . '/broken-link-detector.php');
        $config->method('getPluginFieldsPath')->willReturn('/fields');
        $config->expects($this->never())->method('getTemplateDirectory');

        static::assertFalse(class_exists(Init::class, false));
        new App(
            $wpService,
            $this->createMock(AcfService::class),
            $this->createMock(Database::class),
            $this->createMock(ManageRegistry::class),
            $config,
            new CommandRunner($wpService, $config),
        );
        static::assertFalse(class_exists(Init::class, false));
    }
}
