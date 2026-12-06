<?php
use PHPUnit\Framework\Attributes\DataProvider;
require_once __DIR__.'/fixtures/SimpleAuthLifecycleFixture.php';

final class SimpleAuthLifecycleCoverageTest extends SimpleAuthLifecycleTestCase
{
    public function testCreationLoginProfileUpdatePasswordChangeAndDeletion(): void
    {
        $id=$this->createAda();
        self::assertGreaterThan(0,$id);
        $stored=$this->row($id);
        self::assertNotSame('original-secret',$stored['password']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/',$stored['salt']);
        self::assertSame(['city'=>'London','obsolete'=>'remove'],unserialize($stored['profile_fields']));
        self::assertTrue($this->driver->login('ada','original-secret'));
        self::assertSame('ada',\Session::get('username'));
        self::assertSame($this->row($id)['login_hash'],\Session::get('login_hash'));
        self::assertSame(['lifecycle',$id],$this->driver->get_user_id());
        self::assertSame('ada',$this->driver->get_screen_name());
        self::assertSame('ada@example.test',$this->driver->get_email());
        self::assertSame([['Simplegroup',1]],$this->driver->get_groups());
        self::assertSame('London',$this->driver->get('city'));
        self::assertSame('fallback',$this->driver->get('absent','fallback'));
        self::assertSame('London',$this->driver->get_profile_fields('city'));
        self::assertTrue($this->driver->check());
        self::assertTrue($this->driver->update_user(['email'=>'ada.updated@example.test','group'=>'100','city'=>'Paris','obsolete'=>null]));
        self::assertSame('ada.updated@example.test',$this->driver->get_email());
        self::assertSame([['Simplegroup',100]],$this->driver->get_groups());
        self::assertSame(['city'=>'Paris'],$this->driver->get_profile_fields());
        self::assertFalse($this->driver->change_password('wrong','new-secret'));
        self::assertTrue($this->driver->change_password('original-secret','new-secret'));
        self::assertFalse($this->driver->validate_user('ada','original-secret'));
        self::assertSame($id,(int)$this->driver->validate_user('ada.updated@example.test','new-secret')['id']);
        self::assertNotSame($stored['salt'],$this->row($id)['salt']);
        self::assertTrue($this->driver->logout());
        self::assertNull(\Session::get('username'));
        self::assertNull(\Session::get('login_hash'));
        self::assertSame('guest',$this->driver->get_screen_name());
        self::assertTrue($this->driver->delete_user('ada.updated@example.test'));
        self::assertFalse($this->driver->delete_user('ada'));
        self::assertFalse($this->driver->validate_user('ada','new-secret'));
    }

    public function testGuestAndDisabledGuestStateAndInvalidLogin(): void
    {
        self::assertFalse($this->driver->get_user_id());
        self::assertFalse($this->driver->get_screen_name());
        self::assertFalse($this->driver->get_groups());
        self::assertFalse($this->driver->get_profile_fields());
        self::assertSame('fallback',$this->driver->get('name','fallback'));
        self::assertFalse($this->driver->force_login());
        self::assertFalse($this->driver->force_login(999));
        self::assertSame(['lifecycle',0],$this->driver->get_user_id());
        self::assertSame([],$this->driver->get_profile_fields());
        self::assertTrue($this->driver->guest_login());
        self::assertFalse($this->driver->login('missing','secret'));
        self::assertFalse($this->driver->validate_user());
        self::assertFalse($this->driver->check());
        \Config::set('simpleauth.guest_login',false);
        self::assertFalse($this->driver->login('missing','secret'));
        self::assertFalse($this->driver->get_screen_name());
        self::assertFalse($this->driver->guest_login());
        self::assertTrue($this->driver->logout());
    }

    public function testForceLoginAndSessionHashValidation(): void
    {
        $id=$this->createAda();
        self::assertTrue($this->driver->force_login($id));
        self::assertSame('ada',\Session::get('username'));
        self::assertSame('',$this->row($id)['login_hash']);
        self::assertFalse($this->driver->check());
        self::assertTrue($this->driver->login('ada','original-secret'));
        $fresh=new SimpleAuthLifecycleDriver;
        self::assertTrue($fresh->check());
        \Session::set('login_hash','invalid-hash');
        self::assertFalse($fresh->check());
        self::assertNull(\Session::get('username'));
        \Session::set('username','ada');
        \Session::set('login_hash','invalid-hash');
        \Config::set('simpleauth.multiple_logins',true);
        self::assertTrue((new SimpleAuthLifecycleDriver)->check());
    }

    #[DataProvider('identityModes')]
    public function testUpdateResetAndDeleteHonorIdentityMode(string $mode,string $identity): void
    {
        $id=$this->createAda();
        \Config::set('auth.login_type',$mode);
        self::assertTrue($this->driver->update_user(['city'=>'Rome','group'=>'not-numeric'],$identity));
        self::assertSame(1,(int)$this->row($id)['group']);
        self::assertSame('Rome',unserialize($this->row($id)['profile_fields'])['city']);
        $password=$this->driver->reset_password($identity);
        self::assertMatchesRegularExpression('/^[a-zA-Z0-9]{8}$/',$password);
        self::assertSame($id,(int)$this->driver->validate_user($identity,$password)['id']);
        self::assertTrue($this->driver->delete_user($identity));
    }
    public static function identityModes(): array { return [['username','ada'],['email','ada@example.test'],['both','ada@example.test']]; }

    #[DataProvider('invalidCreations')]
    public function testCreationRejectsInvalidAndDuplicateIdentities(string $username,string $password,string $email,int $code): void
    {
        $this->createAda();
        $this->expectException(\Auth\SimpleUserUpdateException::class);
        $this->expectExceptionCode($code);
        $this->driver->create_user($username,$password,$email);
    }
    public static function invalidCreations(): array
    {
        return [['','secret','new@example.test',1],['new','','new@example.test',1],['new','secret','invalid',1],['ada','secret','other@example.test',3],['other','secret','ada@example.test',2]];
    }

    #[DataProvider('invalidUpdates')]
    public function testUpdateRejectsInvalidValuesWithoutChangingCredentials(array $values,string $class,int $code): void
    {
        $this->createAda();
        $this->driver->create_user('grace','secret','grace@example.test');
        self::assertTrue($this->driver->login('ada','original-secret'));
        try { $this->driver->update_user($values); self::fail('Invalid update must be rejected.'); }
        catch (\FuelException $error) {
            self::assertInstanceOf($class,$error);
            self::assertSame($code,$error->getCode());
            self::assertNotFalse($this->driver->validate_user('ada','original-secret'));
        }
    }
    public static function invalidUpdates(): array
    {
        return [
            [['password'=>'changed'],\Auth\SimpleUserWrongPassword::class,0],
            [['password'=>' ','old_password'=>'original-secret'],\Auth\SimpleUserUpdateException::class,6],
            [['email'=>'invalid'],\Auth\SimpleUserUpdateException::class,7],
            [['email'=>'grace@example.test'],\Auth\SimpleUserUpdateException::class,11],
        ];
    }
    public function testResetUnknownUserIsRejected(): void
    {
        $this->expectException(\Auth\SimpleUserUpdateException::class);
        $this->expectExceptionCode(8);
        $this->driver->reset_password('missing');
    }
    public function testDeletingEmptyIdentityIsRejected(): void
    {
        $this->expectException(\Auth\SimpleUserUpdateException::class);
        $this->expectExceptionCode(9);
        $this->driver->delete_user('');
    }
    public function testLoginHashRequiresUser(): void
    {
        $this->expectException(\Auth\SimpleUserUpdateException::class);
        $this->expectExceptionCode(10);
        $this->driver->create_login_hash();
    }
    public function testMissingUpdateTargetReportsTheDocumentedException(): void
    {
        $this->expectException(\Auth\SimpleUserUpdateException::class);
        $this->expectExceptionCode(4);
        $this->driver->update_user(['city'=>'London'],'missing');
    }}
