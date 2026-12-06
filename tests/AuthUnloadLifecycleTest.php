<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthUnloadLifecycleTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['alpha','beta','gamma','delta','epsilon'] as $id)foreach([true,false] as $default)foreach([true,false] as $verified)foreach(['explicit','missing','null'] as $mode)$r[]=[$id,$default,$verified,$mode];return $r;}
 #[DataProvider('cases')]
 public function testUnload(string $id,bool $default,bool $verified,string $mode): void {
 $class=\Auth\Auth::class;$props=[];$old=[];foreach(['_instance','_instances','_verified'] as $key){$props[$key]=new ReflectionProperty($class,$key);$old[$key]=$props[$key]->getValue();}
 $driver=new class($id){public function __construct(private string $id){}public function get_id(){return $this->id;}};
 $other=new stdClass;
 try{$props['_instance']->setValue(null,$default?$driver:null);$props['_instances']->setValue(null,[$id=>$driver,'other'=>$other]);$props['_verified']->setValue(null,$verified?[$id=>$driver]:[]);
 $target=match($mode){'explicit'=>$id,'missing'=>'missing',default=>null};
 $removed=$mode==='explicit'||($mode==='null'&&$default);
 self::assertSame($removed,$class::unload($target));self::assertSame($removed?false:$driver,$class::instance($id));self::assertSame($other,$class::instance('other'));self::assertSame(!$removed&&$verified?$driver:false,$class::verified($id));self::assertSame(!$removed&&$default?$driver:null,$props['_instance']->getValue());
 }finally{foreach($props as $key=>$p)$p->setValue(null,$old[$key]);}
 }
}
