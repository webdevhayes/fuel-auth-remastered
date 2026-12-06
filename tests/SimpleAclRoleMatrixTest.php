<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SimpleAclRoleMatrixTest extends TestCase
{
    public static function cases(): array
    {
        $cases = [];
        foreach ([
            [[], []],
            [['reader'], ['read']],
            [['writer'], ['write']],
            [['reader','writer'], ['read','write']],
            [['unknown','reader'], ['read']],
            [['unknown'], []],
            [['reader','reader'], ['read']],
            [['other'], []],
            [['admin'], ['read','write','delete','list','publish']],
            [['denied'], []],
        ] as [$roles,$allowed]) {
            foreach (['read','write','delete','list','publish'] as $right) {
                $cases[] = [$roles,$right,in_array($right,$allowed,true)];
            }
        }
        return $cases;
    }

    #[DataProvider('cases')]
    public function testRolePermission(string|array $roles, string $right, bool $expected): void
    {
        $registry = new ReflectionProperty(\Auth\Auth_Group_Driver::class, '_instances');
        $old = $registry->getValue();
        $config = \Config::get('simpleauth.roles');
        try {
            $group = new AclMatrixGroup(['id'=>'matrix']);
            $group->roles = $roles;
            $registry->setValue(null, ['matrix'=>$group]);
            \Config::set('simpleauth.roles', [
                'reader'=>['exam'=>['read']],
                'writer'=>['exam'=>['write']],
                'other'=>['different'=>['read']],
                'admin'=>true,
                'denied'=>false,
            ]);
            $acl = (new ReflectionClass(\Auth\Auth_Acl_Simpleacl::class))->newInstanceWithoutConstructor();
            self::assertSame($expected, $acl->has_access('exam.'.$right, ['matrix',1]));
        } finally {
            $registry->setValue(null,$old);
            \Config::set('simpleauth.roles',$config);
        }
    }
}

final class AclMatrixGroup extends \Auth\Auth_Group_Driver
{
    public array $roles = [];
    public function __construct(array $config) { parent::__construct($config); }
    public function member($group,$user=null) { return false; }
    public function get_name($group) { return 'matrix'; }
    public function get_roles($group) { return $this->roles; }
}
