<?php declare(strict_types=1);

/**
 * @package     Triangle Engine (FrameX Project)
 * @link        https://github.com/Triangle-org/Engine Triangle Engine (v2+)
 * @link        https://github.com/localzet-archive/FrameX-Public FrameX (v1-2)
 *
 * @author      Ivan Zorin <creator@localzet.com>
 * @copyright   Copyright © 2016-2026 Localzet Group. All rights reserved.
 * @license     https://www.gnu.org/licenses/agpl-3.0 GNU Affero General Public License v3.0
 *
 *              This program is free software: you can redistribute it and/or modify
 *              it under the terms of the GNU Affero General Public License as published
 *              by the Free Software Foundation, either version 3 of the License, or
 *              (at your option) any later version.
 *
 *              This program is distributed in the hope that it will be useful,
 *              but WITHOUT ANY WARRANTY; without even the implied warranty of
 *              MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *              GNU Affero General Public License for more details.
 *
 *              You should have received a copy of the GNU Affero General Public License
 *              along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 *              For any questions, please contact <support@localzet.com>
 */

namespace Triangle\Engine;

class Plugin
{
    public static function app_reduce($callback): void
    {
        foreach (plugin(default: []) as $plugin => $config) {
            if (is_array($config)) {
                $callback($plugin, $config);
            }
        }
    }

    public static function app_by_path(string $path): ?string
    {
        $trimmedPath = trim($path, '/');
        $suffix = trim((string)config('app.plugin_uri', 'app'), '/');

        if (str_starts_with($trimmedPath, $suffix)) {
            $trimmedPath = trim(substr($trimmedPath, strlen($suffix)), '/');
            return explode('/', $trimmedPath)[0] ?? '';
        }

        return null;
    }

    public static function app_by_class(string $class): ?string
    {
        $trimmedClass = trim($class, '\\');
        $suffix = str_replace('\\', '/', trim((string)config('app.plugin_alias', 'plugin'), '/'));

        if (str_starts_with($trimmedClass, $suffix)) {
            $trimmedClass = trim(substr($trimmedClass, strlen($suffix)), '\\');
            return explode('\\', $trimmedClass)[0] ?? '';
        }

        return null;
    }

    public static function plugin_reduce($callback): void
    {
        foreach (config('plugin', []) as $vendor => $plugins) {
            foreach ($plugins as $plugin => $config) {
                if (is_array($config)) {
                    $callback($vendor, $plugins, $plugin, $config);
                }
            }
        }
    }

    public static function install(mixed $event): void
    {
        static::findHelper();
        foreach (array_keys(static::getPsr4($event)) as $namespace) {
            static::loadInstallerClass($event, $namespace);
            if (defined("\\{$namespace}Install::TRIANGLE_PLUGIN")) {
                if (is_callable($function = "\\{$namespace}Install::install")) {
                    $function(true);
                }
            }
        }
    }

    public static function update(mixed $event): void
    {
        static::findHelper();
        foreach (array_keys(static::getPsr4($event)) as $namespace) {
            static::loadInstallerClass($event, $namespace);
            if (defined("\\{$namespace}Install::TRIANGLE_PLUGIN")) {
                if (is_callable($function = "\\{$namespace}Install::update")) {
                    $function();
                } else if (is_callable($function = "\\{$namespace}Install::install")) {
                    $function();
                }
            }
        }
    }

    public static function uninstall(mixed $event): void
    {
        static::findHelper();
        foreach (array_keys(static::getPsr4($event)) as $namespace) {
            static::loadInstallerClass($event, $namespace);
            if (defined("\\{$namespace}Install::TRIANGLE_PLUGIN")) {
                if (is_callable($function = "\\{$namespace}Install::uninstall")) {
                    $function();
                }
            }
        }
    }

    protected static function findHelper(): void
    {
        $file = __DIR__ . '/functions.php';
        if (is_file($file)) {
            require_once $file;
        }
    }

    protected static function getPsr4(mixed $event): array
    {
        $operation = $event->getOperation();
        $autoload = method_exists($operation, 'getPackage') ? $operation->getPackage()->getAutoload() : $operation->getTargetPackage()->getAutoload();
        return $autoload['psr-4'] ?? [];
    }

    protected static function loadInstallerClass(mixed $event, string $namespace): void
    {
        $class = "\\{$namespace}Install";
        if (class_exists($class) || !method_exists($event, 'getComposer')) {
            return;
        }

        $operation = $event->getOperation();
        $package = method_exists($operation, 'getPackage') ? $operation->getPackage() : $operation->getTargetPackage();
        if (!is_object($package) || !method_exists($package, 'getAutoload')) {
            return;
        }

        $composer = $event->getComposer();
        if (!is_object($composer) || !method_exists($composer, 'getInstallationManager')) {
            return;
        }

        $installationManager = $composer->getInstallationManager();
        if (!is_object($installationManager) || !method_exists($installationManager, 'getInstallPath')) {
            return;
        }

        $installPath = $installationManager->getInstallPath($package);
        $root = is_string($installPath) ? realpath($installPath) : false;
        if ($root === false) {
            return;
        }

        $directories = $package->getAutoload()['psr-4'][$namespace] ?? [];
        foreach (is_array($directories) ? $directories : [$directories] as $directory) {
            if (!is_string($directory)) {
                continue;
            }

            $relativeDirectory = trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $directory), DIRECTORY_SEPARATOR);
            $candidate = $root . ($relativeDirectory === '' ? '' : DIRECTORY_SEPARATOR . $relativeDirectory) . DIRECTORY_SEPARATOR . 'Install.php';
            $file = realpath($candidate);
            if ($file !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
                require_once $file;
                if (class_exists($class, false)) {
                    return;
                }
            }
        }
    }
}
