<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SimpleAuthDatabaseMatrixTest extends TestCase
{
    public static function credentials(): array
    {
        $cases = [];
        foreach (['username','email','both','default',''] as $mode) {
            foreach (['candidate','candidate@example.test','missing',' candidate ','missing@example.test'] as $identity) {
                foreach (['secret','incorrect'] as $password) {
                    $cases[] = [$mode,$identity,$password];
                }
            }
        }
        return $cases;
    }

    #[DataProvider('credentials')]
    public function testValidateUserAgainstDatabase(string $mode,string $identity,string $password): void
    {
        $name = 'auth_round4_matrix';
        $settings = [
            'simpleauth.table_name'=>'users',
            'simpleauth.table_columns'=>['*'],
            'simpleauth.db_connection'=>$name,
            'auth.login_type'=>$mode,
            'auth.salt'=>'fixture-salt',
            'auth.iterations'=>1000,
        ];
        $previous = [];
        foreach ($settings as $key=>$value) {
            $previous[$key] = \Config::get($key);
            \Config::set($key,$value);
        }
        $db = null;
        try {
            $db = \Database_Connection::instance($name,['type'=>'pdo','connection'=>['dsn'=>'sqlite::memory:'],'charset'=>'']);
            $db->query(\DB::UPDATE,'CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, email TEXT, salt TEXT, password TEXT)',false);
            $driver = new SimpleAuthDatabaseFixture(['id'=>'matrix','drivers'=>[]]);
            $hash = $driver->hash_password('secret'.'user-salt');
            $db->query(\DB::INSERT,'INSERT INTO users VALUES (1, '.$db->quote('candidate').', '.$db->quote('candidate@example.test').', '.$db->quote('user-salt').', '.$db->quote($hash).')',false);
            $result = $driver->validate_user($identity,$password);
            $identity = trim($identity);
            $valid = $password === 'secret' && (($mode !== 'email' && $identity === 'candidate') || ($mode !== 'username' && $identity === 'candidate@example.test'));
            if ($valid) {
                self::assertSame(1,(int)$result['id']);
                self::assertSame('candidate',$result['username']);
            } else {
                self::assertFalse($result);
            }
        } finally {
            if ($db) { $db->disconnect(); }
            unset(\Database_Connection::$instances[$name]);
            foreach ($previous as $key=>$value) { \Config::set($key,$value); }
        }
    }
}

final class SimpleAuthDatabaseFixture extends \Auth\Auth_Login_Simpleauth
{
    public function __construct(array $config) { parent::__construct($config); }
}
