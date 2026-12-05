<?php
use PHPUnit\Framework\TestCase;
final class AuthGuestCoverageTest extends TestCase {
 public function testUnknownDriverIsNotAuthenticated(): void {
  self::assertFalse(\Auth\Auth::instance('missing-coverage-driver'));
  self::assertFalse(\Auth\Auth::verified('missing-coverage-driver'));
 }
 public function testMissingDriverIsRejected(): void {
  $this->expectException(\AuthException::class);
  \Auth\Auth::forge([]);
 }
 public function testNonStringDriverIsRejected(): void {
  $this->expectException(\AuthException::class);
  \Auth\Auth::forge(['driver'=>123]);
 }
}
