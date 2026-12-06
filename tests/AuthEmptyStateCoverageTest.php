<?php
use PHPUnit\Framework\TestCase;
final class AuthEmptyStateCoverageTest extends TestCase {
 public function testEmptyAuthenticationState(): void {
  self::assertFalse(\Auth\Auth::check());
  self::assertFalse(\Auth\Auth::login('nobody','invalid'));
  self::assertSame([],\Auth\Auth::verified());
  \Auth\Auth::logout();
  self::assertSame([],\Auth\Auth::verified());
  self::assertTrue(\Auth\Auth::unload('missing'));
 }
}
