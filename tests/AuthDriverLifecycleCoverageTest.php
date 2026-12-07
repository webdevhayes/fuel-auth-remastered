<?php
require_once __DIR__.'/fixtures/SimpleAuthLifecycleFixture.php';

final class AuthDriverLifecycleCoverageTest extends SimpleAuthLifecycleTestCase
{
    private function registeredLogin(): \Auth\Auth_Login_Simpleauth
    {
        $login=\Auth\Auth::forge(['driver'=>'Simpleauth','id'=>'lifecycle']);
        (new ReflectionProperty(\Auth\Auth::class,'_instance'))->setValue(null,$login);
        \Auth\Auth_Group_Simplegroup::_init();
        \Auth\Auth_Acl_Simpleacl::_init();
        return $login;
    }

    public function testPermissionsFollowActualLoggedInUsersGroupAndRoleChanges(): void
    {
        $id=$this->createAda();
        $login=$this->registeredLogin();
        self::assertTrue($login->login('ada','original-secret'));
        self::assertTrue($login->member(1));
        self::assertTrue($login->member(1,'Simplegroup'));
        self::assertFalse($login->member(100));
        self::assertTrue($login->has_access('articles.read'));
        self::assertTrue($login->has_access('articles.read','Simpleacl'));
        self::assertFalse($login->has_access('articles.write'));
        self::assertTrue($login->has_any_access(['articles.write','articles.read']));
        self::assertFalse($login->has_any_access(['articles.write','articles.delete']));
        self::assertFalse($login->has_all_access(['articles.read','articles.write']));
        self::assertSame([0,1,100],$login->groups());
        self::assertSame([0,1,100],$login->groups('Simplegroup'));
        self::assertSame(['reader','administrator'],$login->roles());
        self::assertSame(['reader','administrator'],$login->roles('Simpleacl'));
        $array=$login->get_user_array(['user_id','unknown']);
        self::assertSame('ada@example.test',$array['email']);
        self::assertSame(['lifecycle',$id],$array['user_id']);
        self::assertSame('London',$array['profile_fields']['city']);
        self::assertArrayNotHasKey('unknown',$array);
        self::assertTrue(\Auth\Auth::member(1));
        self::assertTrue(\Auth\Auth::has_access('articles.read'));
        self::assertTrue($login->update_user(['group'=>100]));
        self::assertTrue($login->member(100));
        self::assertFalse($login->member(1));
        self::assertTrue($login->has_access('articles.write'));
        self::assertTrue($login->has_all_access(['articles.read','articles.write']));
    }

    public function testGuestPermissionsCannotInheritPreviousVerifiedUsersAccess(): void
    {
        $this->createAda();
        $login=$this->registeredLogin();
        self::assertTrue($login->login('ada','original-secret'));
        self::assertTrue($login->check());
        self::assertArrayHasKey('lifecycle',\Auth\Auth::verified());
        self::assertTrue($login->logout());
        self::assertFalse($login->check());
        self::assertSame([],\Auth\Auth::verified());
        self::assertTrue($login->member(0));
        self::assertFalse($login->member(1));
        self::assertFalse($login->has_access('articles.read'));
        self::assertFalse(\Auth\Auth::has_access('articles.read'));
        self::assertTrue(\Auth\Auth::member(0));
    }

    public function testExplicitGroupIdentityIsForwardedToTheConfiguredAcl(): void
    {
        $this->createAda();
        $login=$this->registeredLogin();
        self::assertTrue($login->login('ada','original-secret'));
        self::assertTrue($login->has_access('articles.write','Simpleacl',['Simplegroup',100]));
        self::assertFalse($login->has_access('articles.write','Simpleacl',['Simplegroup',1]));
        self::assertTrue($login->member(1,'Simplegroup',['lifecycle',1]));
        self::assertFalse(\Auth\Auth::has_access('articles.write','Simpleacl',['Simplegroup',1]));
        self::assertTrue(\Auth\Auth::has_access('articles.write','Simpleacl',['Simplegroup',100]));
    }

    public function testRememberMeUsesCurrentUserIdAndRestoresAuthenticatedSession(): void
    {
        $id=$this->createAda();
        self::assertFalse($this->driver->remember_me());
        self::assertTrue($this->driver->login('ada','original-secret'));
        $settings=\Config::get('session');
        $settings['file']['cookie_name']='auth_remember_'.bin2hex(random_bytes(6));
        $remember=new \Session_File($settings);
        $remember->start();
        $property=new ReflectionProperty(\Auth\Auth_Login_Driver::class,'remember_me');
        $property->setValue(null,$remember);
        try {
            self::assertTrue($this->driver->remember_me());
            self::assertSame($id,$remember->get('user_id'));
            $this->driver->logout();
            $fresh=new SimpleAuthLifecycleDriver;
            self::assertTrue($fresh->check());
            self::assertSame(['lifecycle',$id],$fresh->get_user_id());
            self::assertTrue($fresh->remember_me($id));
            $fresh->dont_remember_me();
            self::assertNull($remember->get('user_id'));
        } finally {
            $property->setValue(null,null);
            if ($remember->get_state()==='started') { $remember->close(false); }
        }
    }

    public function testNonCliForceLoginCreatesNewHashAndLogoutRotatesSessionCsrfIdentity(): void
    {
        $id=$this->createAda();
        $cli=\Fuel::$is_cli;
        try {
            \Fuel::$is_cli=false;
            self::assertTrue($this->driver->force_login($id));
            self::assertMatchesRegularExpression('/^[0-9a-f]{40}$/',\Session::get('login_hash'));
            self::assertSame($this->row($id)['login_hash'],\Session::get('login_hash'));
            \Config::set('security.csrf_mode','session');
            $before=$this->session->key('session_id');
            self::assertTrue($this->driver->logout());
            self::assertNotSame($before,$this->session->key('session_id'));
        } finally { \Fuel::$is_cli=$cli; }
    }
    public function testRememberMeInitializationCreatesEncryptedPersistentCookieSession(): void
    {
        \Config::set('simpleauth.remember_me',['enabled'=>true,'cookie_name'=>'remember_lifecycle_'.bin2hex(random_bytes(6)),'expiration'=>3600]);
        \Auth\Auth_Login_Simpleauth::_init();
        $property=new ReflectionProperty(\Auth\Auth_Login_Driver::class,'remember_me');
        $remember=$property->getValue();
        try {
            self::assertInstanceOf(\Fuel\Core\Session_Cookie::class,$remember);
            self::assertTrue($remember->get_config('encrypt_cookie'));
            self::assertFalse($remember->get_config('expire_on_close'));
            self::assertSame(3600,$remember->get_config('expiration_time'));
            self::assertTrue($this->driver->remember_me(7));
            self::assertSame(7,$remember->get('user_id'));
        } finally { $remember->close(false); $property->setValue(null,null); }
    }
    public function testFactoryAcceptsCustomGroupDriverConfiguration(): void
    {
        $login=\Auth\Auth::forge(['driver'=>'Simpleauth','id'=>'custom-login','drivers'=>['group'=>['Simplegroup'=>['id'=>'custom-group','drivers'=>[]]]]]);
        self::assertSame('custom-group',\Auth\Auth::group('custom-group')->get_id());
        self::assertSame('custom-login',$login->get_id());
        self::assertSame(['group'=>['Simplegroup'=>['id'=>'custom-group','drivers'=>[]]]],$login->get_config('drivers'));
    }}
