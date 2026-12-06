<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthSimpleGroupMatrixTest extends TestCase {
 private function withGroups(callable $test): void {$old=\Config::get('simpleauth.groups',[]);try{\Config::set('simpleauth.groups',[1=>['name'=>'Reader','roles'=>['read']],2=>['name'=>'Editor','roles'=>['read','write']],3=>['name'=>'Guest','roles'=>[]]]);\Auth\Auth_Group_Simplegroup::_init();$d=(new ReflectionClass(\Auth\Auth_Group_Simplegroup::class))->newInstanceWithoutConstructor();$test($d);}finally{\Config::set('simpleauth.groups',$old);\Auth\Auth_Group_Simplegroup::_init();}}
 public static function groupCases(): array {return [[1,'Reader',['read']],[2,'Editor',['read','write']],[3,'Guest',[]],[99,null,[]],[-1,null,[]]];}
 #[DataProvider('groupCases')]
 public function testGroup(int $id,?string $name,array $roles): void {$this->withGroups(function($d)use($id,$name,$roles){self::assertSame($name,$d->get_name($id));self::assertSame($roles,$d->get_roles($id));});}
 public function testGroupIds(): void {$this->withGroups(function($d){self::assertSame([1,2,3],$d->groups());});}
}
