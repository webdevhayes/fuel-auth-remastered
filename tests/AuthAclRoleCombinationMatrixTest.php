<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthAclRoleCombinationMatrixTest extends TestCase {
 public static function roleCases(): array {return [[['admin'],['admin'=>true],'posts.write',true],[['blocked'],['blocked'=>false],'posts.read',false],[['reader','writer'],['reader'=>['posts'=>['read']],'writer'=>['posts'=>['write']]],'posts.[read, write]',true],[['unknown'],[],'posts.read',false],[[],['#'=>['posts'=>['read']]],'posts.read',true],[['reader'],['#'=>false,'reader'=>['posts'=>['read']]],'posts.read',false]];}
 #[DataProvider('roleCases')]
 public function testRoles(array $assigned,array $config,string $condition,bool $expected): void {$p=new ReflectionProperty(\Auth\Auth_Group_Driver::class,'_instances');$old=$p->getValue();$roles=\Config::get('simpleauth.roles',[]);$group=new class(['id'=>'fixture'],$assigned) extends \Auth\Auth_Group_Driver {public function __construct(array $config,private array $roles){parent::__construct($config);}public function member($group,$user=null){return true;}public function get_name($group){return 'Fixture';}public function get_roles($group){return $this->roles;}};try{$p->setValue(null,['fixture'=>$group]);\Config::set('simpleauth.roles',$config);$acl=(new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();self::assertSame($expected,$acl->has_access($condition,['fixture',1]));}finally{$p->setValue(null,$old);\Config::set('simpleauth.roles',$roles);}}
}
