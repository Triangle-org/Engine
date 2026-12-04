<?php declare(strict_types=1);

/**
 * @package Triangle Engine
 * @link https://github.com/Triangle-org/Engine
 * @author Ivan Zorin <creator@localzet.com>
 * @copyright Copyright © 2016-2026 Localzet Group. All rights reserved.
 * @license https://www.gnu.org/licenses/agpl-3.0 GNU Affero General Public License v3.0
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Unit;

use localzet\Server;
use PHPUnit\Framework\TestCase;
use Triangle\Services\Monitor;

final class MonitorShellInjectionTest extends TestCase
{
    public function testChangedPhpFilenameCannotExecuteShellCommands(): void
    {
        $directory = sys_get_temp_dir() . '/triangle-monitor-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0700));

        $marker = $directory . '/command-executed';
        $previousLockFile = Monitor::$lockFile;
        $previousMarker = getenv('ENGINE_MONITOR_MARKER');
        $previousPidFile = Server::$pidFile;
        Monitor::$lockFile = $directory . '/monitor.lock';
        Server::$pidFile = $directory . '/server.pid';
        putenv('ENGINE_MONITOR_MARKER=' . $marker);

        try {
            $filename = 'payload.php; touch "$ENGINE_MONITOR_MARKER"; #.php';
            $file = $directory . DIRECTORY_SEPARATOR . $filename;
            file_put_contents($file, '<?php echo "valid";');
            touch($file, time() + 60);

            $monitor = new Monitor($directory, ['php'], [
                'enable_file_monitor' => false,
                'enable_memory_monitor' => false,
            ]);

            ob_start();
            try {
                $monitor->checkFilesChange($directory);
            } finally {
                ob_end_clean();
            }

            self::assertFileDoesNotExist($marker);
        } finally {
            Monitor::$lockFile = $previousLockFile;
            Server::$pidFile = $previousPidFile;
            if ($previousMarker === false) {
                putenv('ENGINE_MONITOR_MARKER');
            } else {
                putenv('ENGINE_MONITOR_MARKER=' . $previousMarker);
            }

            foreach (glob($directory . '/*') ?: [] as $path) {
                unlink($path);
            }
            rmdir($directory);
        }
    }
}
