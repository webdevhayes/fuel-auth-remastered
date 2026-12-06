<?php

use Auth\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AuthBoundaryCoverageTest extends TestCase
{
    private array $saved = [];

    protected function setUp(): void
    {
        foreach (['_instance', '_instances', '_verified', '_verify_multiple', '_drivers'] as $name) {
            $property = new ReflectionProperty(Auth::class, $name);
            $this->saved[$name] = $property->getValue();
        }
        foreach (['_instance' => null, '_instances' => [], '_verified' => [], '_verify_multiple' => false] as $name => $value) {
            (new ReflectionProperty(Auth::class, $name))->setValue(null, $value);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            (new ReflectionProperty(Auth::class, $name))->setValue(null, $value);
        }
    }

    public static function invalidDrivers(): array
    {
        return [
            'empty array' => [[]],
            'null' => [null],
            'false' => [false],
            'true' => [true],
            'zero' => [0],
            'empty string' => [''],
            'zero string' => ['0'],
            'integer' => [123],
            'float' => [1.5],
            'object' => [new stdClass()],
            'missing driver' => [['id' => 'test']],
            'array driver' => [['driver' => ['simpleauth']]],
            'null driver' => [['driver' => null]],
            'boolean driver' => [['driver' => true]],
            'numeric driver' => [['driver' => 42]],
        ];
    }

    #[DataProvider('invalidDrivers')]
    public function testForgeRejectsInvalidDriver(mixed $config): void
    {
        $this->expectException(\Auth\AuthException::class);
        $this->expectExceptionMessage('No auth driver specified');
        Auth::forge($config);
    }

    public static function missingDrivers(): array
    {
        return [
            'unknown' => ['unknown'],
            'empty' => [''],
            'numeric string' => ['123'],
            'integer' => [123],
            'zero' => [0],
            'negative' => [-1],
            'case sensitive' => ['SIMPLEAUTH'],
            'whitespace' => [' '],
            'unicode' => ['é'],
            'punctuation' => ['driver.invalid'],
        ];
    }

    #[DataProvider('missingDrivers')]
    public function testMissingDriverCannotBeRetrieved(string|int $id): void
    {
        self::assertFalse(Auth::instance($id));
        self::assertFalse(Auth::verified($id));
        self::assertTrue(Auth::unload($id));
    }

    public static function invalidChecks(): array
    {
        return [
            'unknown' => ['unknown'],
            'empty list' => [[]],
            'unknown list' => [['unknown', 'other']],
            'false' => [false],
            'true' => [true],
            'object' => [new stdClass()],
            'nested list' => [[['unknown']]],
            'mixed list' => [[false, null, 'unknown']],
            'integer' => [123],
            'float' => [1.5],
        ];
    }

    #[DataProvider('invalidChecks')]
    public function testCheckFailsClosed(mixed $specific): void
    {
        self::assertFalse(Auth::check($specific));
        self::assertSame([], Auth::verified());
    }

    public static function accessConditions(): array
    {
        return [
            'single permission' => ['has_access', 'exam.read'],
            'multiple permissions' => ['has_access', ['exam.read', 'exam.write']],
            'any permission' => ['has_any_access', ['exam.read']],
            'all permissions' => ['has_all_access', ['exam.read']],
            'empty permissions' => ['has_all_access', []],
            'numeric group' => ['member', 1],
            'group list' => ['member', [1, 2]],
            'zero group' => ['member', 0],
            'empty group' => ['member', ''],
            'explicit entity' => ['has_access', 'exam.read', null, ['missing', 1]],
        ];
    }

    #[DataProvider('accessConditions')]
    public function testAccessWithoutDriversFailsClosed(string $method, mixed $condition, mixed $driver = null, mixed $entity = null): void
    {
        self::assertFalse(Auth::_driver_check($method, $condition, $driver, $entity));
    }

    public function testEmptyRegistryCannotLogin(): void
    {
        self::assertFalse(Auth::login('candidate', 'password'));
    }

    public function testEmptyRegistryCannotCheck(): void
    {
        self::assertFalse(Auth::check());
    }

    public function testLogoutClearsEmptyRegistry(): void
    {
        Auth::logout();
        self::assertSame([], Auth::verified());
    }

    public function testUnloadWithoutDefaultIsIdempotent(): void
    {
        self::assertTrue(Auth::unload());
        self::assertTrue(Auth::unload());
    }

    public function testUnknownFacadeMethodThrows(): void
    {
        $this->expectException(BadMethodCallException::class);
        Auth::unknownCoverageMethod();
    }
}
