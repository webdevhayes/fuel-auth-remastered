<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthGroupPermissionMatrixTest extends TestCase {
 public static function conditions(): array {return [['posts.read',['posts','read']],['posts.write',['posts','write']],['posts.[read, write]',['posts',['read','write']]],['posts',['posts','']],['admin.delete',['admin','delete']],['',['','']]];}
 #[DataProvider('conditions')]
 public function testCondition(string $input,array $expected): void {self::assertSame($expected,\Auth\Auth_Acl_Driver::_parse_conditions($input));}
 public function testMissingAclRegistry(): void {self::assertFalse(\Auth\Auth_Acl_Driver::instance('missing-fixture'));self::assertIsArray(\Auth\Auth_Acl_Driver::instance(true));}
}
