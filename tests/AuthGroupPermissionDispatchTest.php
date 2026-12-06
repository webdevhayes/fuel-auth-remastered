<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthGroupPermissionDispatchTest extends TestCase {
 public static function cases(): array {return [['has_any_access',['deny','allow'],true,2],['has_any_access',['allow','deny'],true,1],['has_any_access',['deny'],false,1],['has_all_access',['allow','allow'],true,2],['has_all_access',['deny','allow'],false,1],['has_all_access',['allow','deny'],false,2]];}
 #[DataProvider('cases')]
 public function testForwarding(string $method,array $conditions,bool $expected,int $count): void {
 $d=new class(['id'=>'fixture']) extends \Auth\Auth_Group_Driver {
 public array $calls=[];
 public function __construct(array $config){parent::__construct($config);}
 public function member($group,$user=null){return false;}
 public function get_name($group){return 'Fixture';}
 public function has_access($condition,$driver,$group=null){$this->calls[]=[$condition,$driver,$group];return $condition==='allow';}
 };
 self::assertSame($expected,$d->$method($conditions,'acl',['fixture',1]));
 self::assertCount($count,$d->calls);
 foreach($d->calls as $i=>$call)self::assertSame([$conditions[$i],'acl',['fixture',1]],$call);
 }
}
