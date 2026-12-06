<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthSimpleAclPermissionMatrixTest extends TestCase {
 public static function rights(): array {return [['posts.read',true],['posts.write',false],['posts.[read, write]',false],['other.read',false],['posts',true]];}
 #[DataProvider('rights')]
 public function testPermissions(string $condition,bool $expected): void {
 $class=\Auth\Auth_Group_Driver::class;$p=new ReflectionProperty($class,'_instances');$old=$p->getValue();$roles=\Config::get('simpleauth.roles',[]);
 $group=new class(['id'=>'fixture']) extends \Auth\Auth_Group_Driver {public function __construct(array $config){parent::__construct($config);}public function member($group,$user=null){return true;}public function get_name($group){return 'Fixture';}public function get_roles($group){return ['reader'];}};
 try {$p->setValue(null,['fixture'=>$group]);\Config::set('simpleauth.roles',['reader'=>['posts'=>['read']]]);$acl=(new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();self::assertSame($expected,$acl->has_access($condition,['fixture',1]));}finally{$p->setValue(null,$old);\Config::set('simpleauth.roles',$roles);}
 }
}
