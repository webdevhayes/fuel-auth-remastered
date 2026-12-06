<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LoginDriverBehaviorMatrixTest extends TestCase
{
    private function driver(array $config = []): LoginDriverCoverageFixture
    {
        return new LoginDriverCoverageFixture($config + ['id' => 'coverage', 'additional_fields' => []]);
    }

    public static function permissions(): array
    {
        return [
            [[], false, true],
            [['read'], true, true],
            [['write'], false, false],
            [['read','write'], true, false],
            [['write','read'], true, false],
            [['read','read'], true, true],
            [['write','delete'], false, false],
            [['delete','read','write'], true, false],
            [['read','list'], true, true],
            [['list','read','list'], true, true],
        ];
    }

    #[DataProvider('permissions')]
    public function testAnyAccess(array $conditions, bool $any, bool $all): void
    {
        self::assertSame($any, $this->driver()->has_any_access($conditions, 'fixture', ['coverage', 7]));
    }

    #[DataProvider('permissions')]
    public function testAllAccess(array $conditions, bool $any, bool $all): void
    {
        self::assertSame($all, $this->driver()->has_all_access($conditions, 'fixture', ['coverage', 7]));
    }

    public static function fields(): array
    {
        return [
            [[], [], []],
            [['user_id'], [], ['user_id'=>['coverage',7]]],
            [[], ['user_id'], ['user_id'=>['coverage',7]]],
            [['unknown'], [], []],
            [[], ['unknown'], []],
            [['email'], [], []],
            [['screen_name'], ['groups'], []],
            [['user_id','unknown'], [], ['user_id'=>['coverage',7]]],
            [['user_id'], ['user_id'], ['user_id'=>['coverage',7]]],
            [['config'], [], []],
        ];
    }

    #[DataProvider('fields')]
    public function testUserArray(array $configured, array $requested, array $extra): void
    {
        // get_config requires an argument and is not a supported additional field.
        if ($configured === ['config']) {
            $this->expectException(ArgumentCountError::class);
        }
        self::assertSame(['email'=>'candidate@example.test','screen_name'=>'Candidate','groups'=>[['coverage',2]]] + $extra,
            $this->driver(['additional_fields'=>$configured])->get_user_array($requested));
    }

    public static function passwords(): array
    {
        return [
            [''], ['password'], ['0'], [' spaces '], ['Café'],
            ['🔒'], ["line\nbreak"], [str_repeat('a',128)], ["a\0b"], ['UPPERcase'],
        ];
    }

    #[DataProvider('passwords')]
    public function testPasswordHash(string $password): void
    {
        $salt = \Config::get('auth.salt');
        $iterations = \Config::get('auth.iterations');
        try {
            \Config::set('auth.salt', 'coverage-fixture-salt');
            \Config::set('auth.iterations', 1000);
            $expected = base64_encode(hash_pbkdf2('sha256', $password, 'coverage-fixture-salt', 1000, 32, true));
            self::assertSame($expected, $this->driver()->hash_password($password));
        } finally {
            \Config::set('auth.salt', $salt);
            \Config::set('auth.iterations', $iterations);
        }
    }

    public static function configValues(): array
    {
        return [[null],[false],[true],[0],[1],[''],['0'],['value'],[[]],[['nested'=>1]]];
    }

    #[DataProvider('configValues')]
    public function testConfigPreservesExplicitValues(mixed $value): void
    {
        $driver = $this->driver();
        $driver->set_config('fixture', $value);
        self::assertSame($value, $driver->get_config('fixture', 'fallback'));
        self::assertSame('fallback', $driver->get_config('missing', 'fallback'));
    }
}

final class LoginDriverCoverageFixture extends \Auth\Auth_Login_Driver
{
    public function __construct(array $config) { parent::__construct($config); }
    protected function perform_check() { return false; }
    public function validate_user() { return false; }
    public function login() { return false; }
    public function logout() {}
    public function get_user_id() { return ['coverage',7]; }
    public function get_groups() { return [['coverage',2]]; }
    public function get_email() { return 'candidate@example.test'; }
    public function get_screen_name() { return 'Candidate'; }
    public function has_access($condition, $driver = null, $entity = null)
    {
        return $driver === 'fixture' && $entity === ['coverage',7] && in_array($condition, ['read','list'], true);
    }
}
