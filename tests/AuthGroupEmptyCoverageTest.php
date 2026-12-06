<?php
use PHPUnit\Framework\TestCase;
use Auth\Auth_Group_Driver;
final class AuthGroupEmptyCoverageTest extends TestCase {
 public function testNoAuthenticatedGroups(): void {
  $driver=new class(['id'=>'fixture']) extends Auth_Group_Driver {
   public function __construct(array $config){parent::__construct($config);}
   public function member($group,$user=null){return false;}
   public function get_name($group){return 'fixture';}
  };
  self::assertFalse($driver->has_access('read',null));
  self::assertFalse($driver->has_any_access([],null));
  self::assertTrue($driver->has_all_access([],null));
 }
}
