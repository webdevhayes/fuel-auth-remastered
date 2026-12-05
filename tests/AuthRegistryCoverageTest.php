<?php
use PHPUnit\Framework\TestCase;
final class AuthRegistryCoverageTest extends TestCase {
 public function testRegistryLookups(): void {
  $driver = new class extends \Auth\Auth_Driver {
   protected static $_instance;
   protected static $_instances = [];
   public function __construct() {
    parent::__construct(['id'=>'fixture']);
    static::$_instance = $this;
    static::$_instances = ['fixture'=>$this];
   }
  };
  self::assertSame($driver,$driver::instance());
  self::assertSame($driver,$driver::instance('fixture'));
  self::assertSame(['fixture'=>$driver],$driver::instance(true));
  self::assertFalse($driver::instance('missing'));
 }
}
