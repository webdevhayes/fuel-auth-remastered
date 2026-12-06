<?php
use PHPUnit\Framework\TestCase;
final class AuthDriverFactoryCoverageTest extends TestCase {
 public function testAbstractFactoryRejectsUnsupportedDriver(): void {
  $this->expectException(\AuthException::class);
  \Auth\Auth_Driver::forge([]);
 }
}
