<?php
use PHPUnit\Framework\TestCase;
use Auth\Auth_Acl_Driver;
final class AuthAclShortCircuitCoverageTest extends TestCase {
 public function testShortCircuit(): void {
  $driver=new class(['id'=>'fixture']) extends Auth_Acl_Driver {
   public array $calls=[];
   public function __construct(array $config){parent::__construct($config);}
   public function has_access($condition,array $entity){$this->calls[]=$condition;return $condition==='allow';}
  };
  self::assertTrue($driver->has_any_access(['deny','allow','unused'],['fixture',1]));
  self::assertSame(['deny','allow'],$driver->calls);
  $driver->calls=[];
  self::assertFalse($driver->has_all_access(['allow','deny','unused'],['fixture',1]));
  self::assertSame(['allow','deny'],$driver->calls);
 }
}
