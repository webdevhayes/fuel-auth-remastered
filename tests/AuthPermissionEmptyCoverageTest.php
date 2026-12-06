<?php
use PHPUnit\Framework\TestCase;
final class AuthPermissionEmptyCoverageTest extends TestCase {
 public function testNoVerifiedDrivers(): void {
  self::assertFalse(\Auth\Auth::_driver_check('has_access','private'));
  self::assertFalse(\Auth\Auth::_driver_check('has_access','private',null,['fixture',1]));
  self::assertFalse(\Auth\Auth::_driver_check('has_access','private','missing'));
 }
}
