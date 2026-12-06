<?php
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
final class AuthDriverConfigurationMatrixTest extends TestCase {
 public static function cases(): array {$r=[];foreach(['fixture','0','custom'] as $id)foreach([null,false,true,0,'',[],['nested'=>1],42] as $value)$r[]=[$id,$value];return $r;}
 #[DataProvider('cases')]
 public function testConfiguration(string $id,mixed $value): void {$d=new class(['id'=>$id,'value'=>$value]) extends \Auth\Auth_Driver {public function __construct(array $config){parent::__construct($config);}};self::assertSame($id,$d->get_id());self::assertSame($value,$d->get_config('value','fallback'));self::assertSame('fallback',$d->get_config('missing','fallback'));$d->set_config('value','updated');self::assertSame('updated',$d->get_config('value'));self::assertFalse($d->guest_login());}
 public function testDefaultConfigMerge(): void {$d=new class(['id'=>'fixture','override'=>false]) extends \Auth\Auth_Driver {protected $config=['default'=>1,'override'=>true];public function __construct(array $config){parent::__construct($config);}};self::assertSame(1,$d->get_config('default'));self::assertFalse($d->get_config('override'));}
}
