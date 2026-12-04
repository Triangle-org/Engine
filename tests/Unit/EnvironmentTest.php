<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EnvironmentTest extends TestCase
{
    public function testTriangleEnvParsesNumericAndBooleanEnvironmentValues(): void
    {
        $integerKey = 'TRIANGLE_TEST_INTEGER_' . bin2hex(random_bytes(4));
        $booleanKey = 'TRIANGLE_TEST_BOOLEAN_' . bin2hex(random_bytes(4));
        putenv("$integerKey=12");
        putenv("$booleanKey=false");

        try {
            self::assertSame(12, triangle_env($integerKey));
            self::assertFalse(triangle_env($booleanKey));
            self::assertSame('fallback', triangle_env($integerKey . '_MISSING', 'fallback'));
        } finally {
            putenv($integerKey);
            putenv($booleanKey);
        }
    }
}
