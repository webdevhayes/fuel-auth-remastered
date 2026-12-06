<?php
use PHPUnit\Framework\TestCase;
final class AuthDriverRegistryLifecycleTest extends TestCase {
 public function testLifecycle(): void {
 $class=\Auth\Auth::class;$p=new ReflectionProperty($class,'_drivers');$old=$p->getValue();
 try{self::assertTrue($class::register_driver_type('fixture','fixture_check'));self::assertTrue($class::register_driver_type('fixture','fixture_check'));self::assertSame('fixture',$p->getValue()['fixture_check']);self::assertTrue($class::unregister_driver_type('fixture'));self::assertArrayNotHasKey('fixture_check',$p->getValue());self::assertTrue($class::register_driver_type('fixture','fixture_check'));}finally{$p->setValue(null,$old);}
 }
}
