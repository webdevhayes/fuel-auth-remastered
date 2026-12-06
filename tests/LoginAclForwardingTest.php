<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class LoginAclForwardingFixture extends \Auth\Auth_Login_Driver {
 public array $calls=[];
 public function __construct(){parent::__construct(['id'=>'fixture']);}
 public function has_access($condition,$driver=null,$entity=null){$this->calls[]=[$condition,$driver,$entity];return $condition==='allow';}
 protected function perform_check(){return false;}public function validate_user(){return false;}public function login(){return false;}public function logout(){}public function get_user_id(){return [];}public function get_groups(){return [];}public function get_email(){return '';}public function get_screen_name(){return '';}
}
final class LoginAclForwardingTest extends TestCase {
 public static function cases(): array {$r=[];foreach([[],['allow'],['deny'],['allow','deny'],['deny','allow']] as $conditions)foreach([null,'acl-a','acl-b'] as $driver)foreach([null,['fixture',42]] as $entity)foreach(['any','all'] as $mode)$r[]=[$conditions,$driver,$entity,$mode];return $r;}
 #[DataProvider('cases')]
 public function testForward(array $conditions,?string $driver,?array $entity,string $mode): void {
 $fixture=new LoginAclForwardingFixture;$method='has_'.$mode.'_access';$expected=$mode==='any'?in_array('allow',$conditions,true):!in_array('deny',$conditions,true);
 self::assertSame($expected,$fixture->$method($conditions,$driver,$entity));$calls=[];foreach($conditions as $condition){$calls[]=[$condition,$driver,$entity];if(($mode==='any'&&$condition==='allow')||($mode==='all'&&$condition==='deny'))break;}self::assertSame($calls,$fixture->calls);
 }
}
