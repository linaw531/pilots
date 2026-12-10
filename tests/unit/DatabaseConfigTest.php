<?php

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

/**
 * @internal
 */
final class DatabaseConfigTest extends CIUnitTestCase
{
    public function testPostgreSqlDatabaseUrlIsParsedWithoutConnecting(): void
    {
        $originalServer = $_SERVER['DATABASE_URL'] ?? null;
        $originalEnv    = $_ENV['DATABASE_URL'] ?? null;
        $originalProcess = getenv('DATABASE_URL');

        $databaseUrl = 'postgresql://pilot_user:p%40ssword@db.example:5433/pilot_db?sslmode=require';
        $_SERVER['DATABASE_URL'] = $databaseUrl;
        $_ENV['DATABASE_URL']    = $databaseUrl;
        putenv('DATABASE_URL=' . $databaseUrl);

        try {
            $config = new Database();

            $this->assertSame('Postgre', $config->default['DBDriver']);
            $this->assertSame('db.example', $config->default['hostname']);
            $this->assertSame('pilot_user', $config->default['username']);
            $this->assertSame('p@ssword', $config->default['password']);
            $this->assertSame('pilot_db', $config->default['database']);
            $this->assertSame(5433, $config->default['port']);
            $this->assertSame('require', $config->default['sslmode']);
        } finally {
            $this->restoreEnvironmentValue('DATABASE_URL', $originalServer, $originalEnv, $originalProcess);
        }
    }

    private function restoreEnvironmentValue(
        string $name,
        mixed $serverValue,
        mixed $envValue,
        string|false $processValue
    ): void {
        if ($serverValue === null) {
            unset($_SERVER[$name]);
        } else {
            $_SERVER[$name] = $serverValue;
        }

        if ($envValue === null) {
            unset($_ENV[$name]);
        } else {
            $_ENV[$name] = $envValue;
        }

        if ($processValue === false) {
            putenv($name);
        } else {
            putenv($name . '=' . $processValue);
        }
    }
}
