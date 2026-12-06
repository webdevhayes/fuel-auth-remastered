<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class SimpleAuthProfileRound5Test extends TestCase {
 public static function cases(): array {
  $r=[];foreach([0,1,2,99,100] as $id)foreach([false,true] as $serialized)foreach(['','Alice','0','café','<literal>'] as $name)$r[]=[$id,$serialized,$name];return $r;
 }
 #[DataProvider('cases')]
 public function testProfile(int $id,bool $serialized,string $name): void {
  $d=new Round5ProfileDriver(['id'=>'profile','drivers'=>[]]);
  $profile=['name'=>$name,'nested'=>['value'=>$id],'email'=>'shadow@example.test'];
  $d->seed(['id'=>(string)$id,'group'=>3,'username'=>'account','email'=>'actual@example.test','profile_fields'=>$serialized?serialize($profile):$profile]);
  self::assertSame(['profile',$id],$d->get_user_id());
  self::assertSame([['Simplegroup',3]],$d->get_groups());
  self::assertSame('account',$d->get_screen_name());
  self::assertSame('actual@example.test',$d->get_email());
  self::assertSame($name,$d->get('name'));
  self::assertSame($id,$d->get_profile_fields('nested.value'));
  self::assertSame($profile,$d->get_profile_fields());
  self::assertSame('fallback',$d->get('missing','fallback'));
  $d->seed([]);self::assertFalse($d->get_user_id());self::assertFalse($d->get_groups());self::assertFalse($d->get_profile_fields());
 }
}
final class Round5ProfileDriver extends \Auth\Auth_Login_Simpleauth {
 public function __construct(array $config){parent::__construct($config);}
 public function seed(array $user): void {$this->user=$user;}
}
