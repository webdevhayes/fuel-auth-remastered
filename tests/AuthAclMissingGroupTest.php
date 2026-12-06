<?php
use PHPUnit\Framework\TestCase;
final class AuthAclMissingGroupTest extends TestCase {
 public function testMissingGroupDenied(): void {
 $driver=(new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();
 self::assertFalse($driver->has_access('posts.read',['missing-fixture-group',1]));
 }
}
