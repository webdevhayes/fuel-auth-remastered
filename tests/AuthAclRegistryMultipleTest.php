<?php
use PHPUnit\Framework\TestCase;
final class AuthAclRegistryMultipleTest extends TestCase {
 public function testMultipleInstances(): void {$class=\Auth\Auth_Acl_Driver::class;$p=new ReflectionProperty($class,'_instances');$q=new ReflectionProperty($class,'_instance');$old=$p->getValue();$default=$q->getValue();try{$p->setValue(null,[]);$q->setValue(null,null);$a=$class::forge(['driver'=>'Simpleacl','id'=>'a']);$b=$class::forge(['driver'=>'Simpleacl','id'=>'b']);self::assertNotSame($a,$b);self::assertSame($a,$class::instance());self::assertSame(['a'=>$a,'b'=>$b],$class::instance(true));}finally{$p->setValue(null,$old);$q->setValue(null,$default);}}
}
