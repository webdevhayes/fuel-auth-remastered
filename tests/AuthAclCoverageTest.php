<?php
use PHPUnit\Framework\TestCase;
use Auth\Auth_Acl_Driver;
final class AuthAclCoverageTest extends TestCase {
 public function testPermissionSyntax(): void {
  self::assertSame(['posts','read'],Auth_Acl_Driver::_parse_conditions('posts.read'));
  self::assertSame(['posts',''],Auth_Acl_Driver::_parse_conditions('posts'));
  self::assertSame(['posts',['read','write']],Auth_Acl_Driver::_parse_conditions('posts.[read, write]'));
  self::assertSame(['posts','read'],Auth_Acl_Driver::_parse_conditions(['posts','read']));
 }
 public function testInvalidPermissionSyntax(): void {
  $this->expectException(InvalidArgumentException::class);
  Auth_Acl_Driver::_parse_conditions(42);
 }
 public function testAnyAndAll(): void {
  $driver=new class(['id'=>'fixture']) extends Auth_Acl_Driver {
   public function __construct(array $config){parent::__construct($config);}
   public function has_access($condition,array $entity){return $condition==='read' && $entity[1]===1;}
  };
  self::assertTrue($driver->has_any_access(['write','read'],['fixture',1]));
  self::assertFalse($driver->has_any_access(['write'],['fixture',1]));
  self::assertFalse($driver->has_any_access([],['fixture',1]));
  self::assertTrue($driver->has_all_access(['read'],['fixture',1]));
  self::assertFalse($driver->has_all_access(['read','write'],['fixture',1]));
  self::assertTrue($driver->has_all_access([],['fixture',1]));
 }
}
