<?php
use PHPUnit\Framework\TestCase;
use Auth\Auth_Group_Driver;
final class AuthGroupRegistryCoverageTest extends TestCase {
 public function testMissingGroupRegistryEntry(): void {self::assertFalse(Auth_Group_Driver::instance('missing-fixture'));self::assertIsArray(Auth_Group_Driver::instance(true));}
}
