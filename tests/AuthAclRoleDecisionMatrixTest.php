<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthAclRoleDecisionMatrixTest extends TestCase {
 public static function cases(): array {
 $roles=['reader'=>['posts'=>['read']],'writer'=>['posts'=>['write']],'editor'=>['posts'=>['read','write']],'admin'=>true,'blocked'=>false];
 $cases=[];foreach([['reader'],['writer'],['editor'],['admin'],['blocked'],[]] as $assigned){foreach(['read','write','delete','[read, write]'] as $right){$expected=$assigned===['admin']||($assigned===['reader']&&$right==='read')||($assigned===['writer']&&$right==='write')||($assigned===['editor']&&$right!=='delete');$cases[]=[$assigned,$roles,'posts.'.$right,$expected];}}$cases[]=[['reader','writer'],$roles,'posts.[read, write]',true];return $cases;
 }
 #[DataProvider('cases')]
 public function testDecision(array $assigned,array $config,string $condition,bool $expected): void {$p=new ReflectionProperty(\Auth\Auth_Group_Driver::class,'_instances');$old=$p->getValue();$roles=\Config::get('simpleauth.roles',[]);$group=new class(['id'=>'fixture'],$assigned) extends \Auth\Auth_Group_Driver {public function __construct(array $config,private array $roles){parent::__construct($config);}public function member($group,$user=null){return true;}public function get_name($group){return 'Fixture';}public function get_roles($group){return $this->roles;}};try{$p->setValue(null,['fixture'=>$group]);\Config::set('simpleauth.roles',$config);$acl=(new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();self::assertSame($expected,$acl->has_access($condition,['fixture',1]));}finally{$p->setValue(null,$old);\Config::set('simpleauth.roles',$roles);}}
}
