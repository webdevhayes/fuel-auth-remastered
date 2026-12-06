<?php
use PHPUnit\Framework\TestCase;
final class AuthSimpleAclEmptyRolesTest extends TestCase {
 public function testEmptyRoles(): void {
 $old=\Config::get('simpleauth.roles',[]);
 try {\Config::set('simpleauth.roles',[]);\Auth\Auth_Acl_Simpleacl::_init();$driver=(new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();self::assertSame([],$driver->roles());}
 finally {\Config::set('simpleauth.roles',$old);\Auth\Auth_Acl_Simpleacl::_init();}
 }
}
