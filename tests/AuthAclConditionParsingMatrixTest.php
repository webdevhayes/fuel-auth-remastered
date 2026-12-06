<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthAclConditionParsingMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['posts','users','admin','reports','settings','files','groups','teams','billing','profile'] as $area){$r[]=[$area,[$area,'']];$r[]=[$area.'.read',[$area,'read']];$r[]=[$area.'.[read, write]',[$area,['read','write']]];$r[]=[$area.'.[read,write,delete]',[$area,['read','write','delete']]];$r[]=[[$area,['read']],[$area,['read']]];}return $r;}
 #[DataProvider('cases')]
 public function testParse(mixed $input,array $expected): void {self::assertSame($expected,\Auth\Auth_Acl_Driver::_parse_conditions($input));}
}
