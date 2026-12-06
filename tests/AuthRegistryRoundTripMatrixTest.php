<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthRegistryRoundTripMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['fixture','custom','external','local','secondary'] as $prefix)foreach(range(1,10) as $i)$r[]=[$prefix.$i,$prefix.'_check_'.$i];return $r;}
 #[DataProvider('cases')]
 public function testRegistry(string $type,string $method): void {$class=\Auth\Auth::class;$p=new ReflectionProperty($class,'_drivers');$old=$p->getValue();try{self::assertTrue($class::register_driver_type($type,$method));self::assertSame($type,$p->getValue()[$method]);self::assertTrue($class::register_driver_type($type,$method));self::assertTrue($class::unregister_driver_type($type));self::assertArrayNotHasKey($method,$p->getValue());self::assertSame($old,$p->getValue());}finally{$p->setValue(null,$old);}}
}
