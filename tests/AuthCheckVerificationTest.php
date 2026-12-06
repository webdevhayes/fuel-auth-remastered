<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthCheckFixtureDriver extends \Auth\Auth_Login_Driver {
 public int $calls=0;
 public function __construct(string $id,private bool $valid){parent::__construct(['id'=>$id]);}
 protected function perform_check(){++$this->calls;return $this->valid;}
 public function validate_user(){return false;}public function login(){return false;}public function logout(){}public function get_user_id(){return [];}public function get_groups(){return [];}public function get_email(){return '';}public function get_screen_name(){return '';}
}
final class AuthCheckVerificationTest extends TestCase {
 public static function cases(): array {$r=[];foreach([true,false] as $a)foreach([true,false] as $b)foreach([true,false] as $multiple)foreach(['all','a','b','missing','list','object','mixed'] as $mode)$r[]=[$a,$b,$multiple,$mode];return $r;}
 #[DataProvider('cases')]
 public function testCheck(bool $a,bool $b,bool $multiple,string $mode): void {
 $class=\Auth\Auth::class;$props=[];$old=[];foreach(['_instances','_verified','_verify_multiple'] as $key){$props[$key]=new ReflectionProperty($class,$key);$old[$key]=$props[$key]->getValue();}
 $first=new AuthCheckFixtureDriver('a',$a);$second=new AuthCheckFixtureDriver('b',$b);
 try{$props['_instances']->setValue(null,['a'=>$first,'b'=>$second]);$props['_verified']->setValue(null,[]);$props['_verify_multiple']->setValue(null,$multiple);
 $specific=match($mode){'all'=>null,'a'=>'a','b'=>'b','missing'=>'missing','list'=>['a','b'],'object'=>$first,'mixed'=>['missing','b']};
 $expected=match($mode){'all','list'=>$a||$b,'a','object'=>$a,'b','mixed'=>$b,default=>false};
 self::assertSame($expected,$class::check($specific));self::assertSame($expected,$class::check($specific));
 if($mode==='missing'){self::assertSame(0,$first->calls);self::assertSame(0,$second->calls);}
 }finally{foreach($props as $key=>$p)$p->setValue(null,$old[$key]);}
 }
}
