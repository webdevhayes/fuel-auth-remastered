<?php
use PHPUnit\Framework\TestCase;
final class AuthSimpleAclRolesTest extends TestCase {
 public function testConfiguredRoles(): void {
  $old=\Config::get('simpleauth.roles',[]);
  try {
   \Config::set('simpleauth.roles',['reader'=>['posts'=>['read']],'admin'=>true]);
   \Auth\Auth_Acl_Simpleacl::_init();
   $driver=(new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();
   self::assertSame(['reader','admin'],$driver->roles());
  } finally {\Config::set('simpleauth.roles',$old);\Auth\Auth_Acl_Simpleacl::_init();}
 }
}
