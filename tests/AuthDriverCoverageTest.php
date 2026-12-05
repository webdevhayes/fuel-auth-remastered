<?php
use PHPUnit\Framework\TestCase;
final class AuthDriverCoverageTest extends TestCase {
 public function testConfigurationAndGuestDefaults(): void {
  $driver = new class(['id'=>42,'enabled'=>false]) extends \Auth\Auth_Driver {
   public function __construct(array $config) { parent::__construct($config); }
  };
  self::assertSame('42',$driver->get_id());
  self::assertFalse($driver->guest_login());
  self::assertFalse($driver->get_config('enabled',true));
  self::assertSame('fallback',$driver->get_config('missing','fallback'));
  $driver->set_config('enabled',true);
  self::assertTrue($driver->get_config('enabled'));
  $driver->set_config('nullable',null);
  self::assertNull($driver->get_config('nullable','fallback'));
 }
 public function testBaseFactoryRejectsDirectUse(): void {
  $this->expectException(\AuthException::class);
  \Auth\Auth_Driver::forge();
 }
}
