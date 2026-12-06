<?php
use PHPUnit\Framework\TestCase;
use Auth\Auth_Driver;
final class AuthDriverConfigBoundaryTest extends TestCase {
 public function testConfigDistinguishesNullAndMissing(): void {
  $d=new class(['id'=>42,'nullable'=>null]) extends Auth_Driver {public function __construct(array $config){parent::__construct($config);}};
  self::assertSame('42',$d->get_id());
  self::assertNull($d->get_config('nullable','fallback'));
  self::assertSame('fallback',$d->get_config('missing','fallback'));
  $d->set_config('nullable',false);
  self::assertFalse($d->get_config('nullable',true));
  self::assertFalse($d->guest_login());
 }
}
