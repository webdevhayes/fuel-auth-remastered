<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthAclFactoryMatrixTest extends TestCase {
 public static function ids(): array {return [['fixture-one'],['fixture-two'],['0'],['custom_acl']];}
 #[DataProvider('ids')]
 public function testFactoryRegistry(string $id): void {$class=\Auth\Auth_Acl_Driver::class;$p=new ReflectionProperty($class,'_instances');$q=new ReflectionProperty($class,'_instance');$old=$p->getValue();$default=$q->getValue();try{$p->setValue(null,[]);$q->setValue(null,null);$d=$class::forge(['driver'=>'Simpleacl','id'=>$id]);self::assertSame($id,$d->get_id());self::assertSame($d,$class::instance($id));self::assertSame($d,$class::instance());}finally{$p->setValue(null,$old);$q->setValue(null,$default);}}
}
