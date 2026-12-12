<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Triangle\Engine\Plugin;

class PluginLifecycleTest extends TestCase
{
    public function testLifecycleLoadsInstallerFromPackageBeforeAutoloadRefresh(): void
    {
        $id = bin2hex(random_bytes(5));
        $namespace = "Triangle\\EngineTests\\Plugin{$id}\\";
        $installPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'triangle-plugin-' . $id;
        $sourcePath = $installPath . DIRECTORY_SEPARATOR . 'src';
        $marker = '__triangle_plugin_lifecycle_' . $id;

        mkdir($sourcePath, 0777, true);
        file_put_contents(
            $sourcePath . DIRECTORY_SEPARATOR . 'Install.php',
            "<?php\nnamespace " . rtrim($namespace, '\\') . ";\n"
            . "class Install {\n"
            . "    public const TRIANGLE_PLUGIN = true;\n"
            . "    public static function install(bool \$new = false): void { \$GLOBALS["
            . var_export($marker, true) . "] = ['install', \$new]; }\n"
            . "    public static function update(): void { \$GLOBALS["
            . var_export($marker, true) . "] = ['update']; }\n"
            . "    public static function uninstall(): void { \$GLOBALS["
            . var_export($marker, true) . "] = ['uninstall']; }\n"
            . "}\n"
        );

        $package = new class($namespace) {
            public function __construct(private string $namespace)
            {
            }

            public function getAutoload(): array
            {
                return ['psr-4' => [$this->namespace => 'src']];
            }
        };

        $operation = new class($package) {
            public function __construct(private object $package)
            {
            }

            public function getPackage(): object
            {
                return $this->package;
            }
        };

        $installationManager = new class($installPath) {
            public function __construct(private string $installPath)
            {
            }

            public function getInstallPath(object $package): string
            {
                return $this->installPath;
            }
        };

        $composer = new class($installationManager) {
            public function __construct(private object $installationManager)
            {
            }

            public function getInstallationManager(): object
            {
                return $this->installationManager;
            }
        };

        $event = new class($composer, $operation) {
            public function __construct(private object $composer, private object $operation)
            {
            }

            public function getComposer(): object
            {
                return $this->composer;
            }

            public function getOperation(): object
            {
                return $this->operation;
            }
        };

        try {
            Plugin::install($event);
            self::assertSame(['install', true], $GLOBALS[$marker] ?? null);

            Plugin::update($event);
            self::assertSame(['update'], $GLOBALS[$marker] ?? null);

            Plugin::uninstall($event);
            self::assertSame(['uninstall'], $GLOBALS[$marker] ?? null);
        } finally {
            unset($GLOBALS[$marker]);
            @unlink($sourcePath . DIRECTORY_SEPARATOR . 'Install.php');
            @rmdir($sourcePath);
            @rmdir($installPath);
        }
    }
}
