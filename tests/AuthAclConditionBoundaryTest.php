<?php
use PHPUnit\Framework\TestCase;
use Auth\Auth_Acl_Driver;
final class AuthAclConditionBoundaryTest extends TestCase {
 public function testAreaOnly(): void {self::assertSame(['posts',''],Auth_Acl_Driver::_parse_conditions('posts'));}
 public function testMultipleRights(): void {self::assertSame(['posts',['read','write','delete']],Auth_Acl_Driver::_parse_conditions('posts.[read, write, delete]'));}
}
