<?php
require_once __DIR__.'/fixtures/AuthOrmLifecycleFixture.php';
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class AuthOpauthCoverageTest extends AuthOrmLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if ($this->name()==='testMissingOpauthDependencyIsReported') return;
        require_once __DIR__.'/fixtures/OpauthProviderBoundary.php';
        \Config::load('opauth',true);
        \Config::set('opauth',['security_salt'=>'provider-fixture-salt','path'=>'/auth/login/','Strategy'=>['Local'=>[]],'auto_registration'=>false]);
        if ($this->name()==='testUnsupportedAuthDriverAndUnconfiguredProviderTableAreReported') return;
        class_exists('Auth_Opauth');
    }
    private function providerCallback(array $response,bool $serialized=false): \Auth\Auth_Opauth
    {
        $_GET=['opauth'=>base64_encode($serialized?serialize($response):json_encode($response))];
        \Request::reset_request(true); \Request::active(null);
        \Request::active(\Request::forge('auth/callback',false));
        return \Auth_Opauth::forge(['path'=>'/auth/login/'],false);
    }
    private function response(array $info=[]): array
    {
        return ['auth'=>['provider'=>'Local','uid'=>'remote-123','info'=>$info,'credentials'=>['token'=>'token','secret'=>'secret','expires'=>1234567890,'refresh_token'=>'refresh']],'timestamp'=>'2020-01-01T00:00:00Z','signature'=>'valid-signature'];
    }
    public function testForgeBuildsCallbackConfigurationAndExposesTheExternalInstance(): void
    {
        $auth=\Auth_Opauth::forge(false); $provider=$auth->get_instance();
        self::assertInstanceOf(\Opauth::class,$provider); self::assertFalse($provider->autorun);
        self::assertSame('get',$provider->config['callback_transport']); self::assertSame('Callback',$provider->config['provider']);
        self::assertSame('/auth/callback/',$provider->config['callback_url']);
        self::assertSame($this->table.'_providers',$provider->config['table']);
        self::assertSame(300,$provider->config['security_iteration']); self::assertSame('2 minutes',$provider->config['security_timeout']);
        self::assertSame('fallback',$auth->get('missing','fallback'));
        $auth=\Auth_Opauth::forge(['provider'=>'Local']); self::assertTrue($auth->get_instance()->autorun);
    }
    public function testUnknownProviderAndMissingSaltAreRejected(): void
    {
        try{\Auth_Opauth::forge(['provider'=>'Missing']);self::fail('Unknown provider must be rejected');}
        catch(\OpauthException $e){self::assertStringContainsString('not supported',$e->getMessage());}
        $this->expectException(\OpauthException::class); \Auth_Opauth::forge(['security_salt'=>''],false);
    }
    public function testValidCallbackPersistsARegistrationRequestAndValidatesItsAuthHash(): void
    {
        $response=$this->response(['email'=>'remote@example.test']); $auth=$this->providerCallback($response);
        self::assertSame('register',$auth->login_or_register());
        self::assertSame('remote-123',$auth->get('auth.uid')); self::assertSame('remote@example.test',\Session::get('auth-strategy.user.email'));
        self::assertSame('remote-123',\Session::get('auth-strategy.authentication.uid'));
        self::assertSame([sha1(print_r($response['auth'],true)),$response['timestamp'],'valid-signature'],$auth->get_instance()->validated);
    }
    public function testSerializedCallbacksAreAcceptedAndKnownProviderUsersCanLogIn(): void
    {
        $id=$this->createAda(); $auth=$this->providerCallback($this->response(),true);
        self::assertGreaterThan(0,$auth->link_provider(['parent_id'=>$id,'provider'=>'Local','uid'=>'remote-123','expires'=>1234567890]));
        self::assertSame('logged_in',$auth->login_or_register()); self::assertSame($id,$this->driver->get_user_id()[1]);
    }
    public function testUnknownProviderUserIdFailsRatherThanAuthenticating(): void
    {
        $auth=$this->providerCallback($this->response()); $auth->link_provider(['parent_id'=>999,'provider'=>'Local','uid'=>'remote-123','expires'=>1234567890]);
        $this->expectException(\OpauthException::class); $auth->login_or_register();
    }
    public function testAutoRegistrationCreatesARealUserAndLinksProviderCredentials(): void
    {
        \Config::set('opauth.auto_registration',true); \Config::set('opauth.default_group',1);
        $auth=$this->providerCallback($this->response(['email'=>'remote@example.test','first_name'=>'Remote','last_name'=>'User']));
        self::assertSame('registered',$auth->login_or_register());
        self::assertSame('remote@example.test',$this->driver->get_screen_name()); self::assertSame('Remote User',$this->driver->get('fullname'));
        $rows=\DB::select()->from($this->table.'_providers')->execute($this->connection)->as_array();
        self::assertCount(1,$rows); self::assertSame('token',$rows[0]['access_token']); self::assertSame('refresh',$rows[0]['refresh_token']);
    }
    public function testLinkProviderReplacesDuplicateUidsAndNormalizesExpiryFormats(): void
    {
        $auth=\Auth_Opauth::forge(false);
        foreach(['2020-01-02T03:04:05+0000'=>1577934245,'2020-01-02 03:04:05'=>1577934245,'invalid'=>null] as $expires=>$expected){
            $before=time(); self::assertGreaterThan(0,$auth->link_provider(['parent_id'=>1,'provider'=>'Local','uid'=>'same','expires'=>$expires]));
            $rows=\DB::select()->from($this->table.'_providers')->execute($this->connection)->as_array(); self::assertCount(1,$rows);
            if($expected!==null)self::assertEquals($expected,$rows[0]['expires']);else self::assertGreaterThanOrEqual($before,(int)$rows[0]['expires']);
        }
    }
    public function testCallbackErrorsMissingFieldsAndBadSignaturesAreRejected(): void
    {
        foreach([[],['error'=>['message'=>'provider denied']],['auth'=>[]],array_replace($this->response(),['signature'=>'wrong'])] as $response){
            $auth=$this->providerCallback($response);
            try{$auth->login_or_register();self::fail('Invalid provider responses must be rejected');}
            catch(\OpauthException $e){self::assertNotSame('',$e->getMessage());}
        }
    }
    public function testLoggedInUsersCanLinkProvidersAndMultipleProviderPolicyIsEnforced(): void
    {
        $id=$this->createAda(); self::assertTrue($this->driver->login('ada','original-secret'));
        $auth=$this->providerCallback($this->response());
        self::assertSame('linked',$auth->login_or_register());
        self::assertSame(1,(int)\DB::select(\DB::expr('COUNT(*) AS total'))->from($this->table.'_providers')->where('parent_id',$id)->execute($this->connection)->get('total'));
        try { $auth->login_or_register(); self::fail('A second provider must require explicit policy permission'); }
        catch (\OpauthException $error) { self::assertStringContainsString('already linked',$error->getMessage()); }
        \Config::set('opauth.link_multiple_providers',true);
        $response=$this->response(); $response['auth']['uid']='second-provider-id';
        self::assertSame('linked',$this->providerCallback($response)->login_or_register());
        self::assertSame(2,(int)\DB::select(\DB::expr('COUNT(*) AS total'))->from($this->table.'_providers')->where('parent_id',$id)->execute($this->connection)->get('total'));
    }
    public function testProviderPathAndCallbackUrlAreDerivedFromTheRealControllerRoute(): void
    {
        require_once __DIR__.'/fixtures/OpauthRouteController.php';
        \Request::reset_request(true); \Request::active(null);
        $request=\Request::forge('authcover/login/Local'); \Request::active($request);
        \Config::set('opauth.path','');
        $provider=\Auth_Opauth::forge()->get_instance();
        self::assertSame('/authcover/login/',$provider->config['path']);
        self::assertSame('/authcover/callback/',$provider->config['callback_url']);
        self::assertSame('Local',$provider->config['provider']);
    }
    public function testSimpleauthProviderTableCanAlsoBeDetected(): void
    {
        \Config::load('simpleauth',true);
        \Config::set('auth.driver',['Simpleauth']);
        \Config::set('simpleauth.table_name','simple_provider_users');
        \Auth_Opauth::_init();
        self::assertSame('simple_provider_users_providers',\Auth_Opauth::forge(false)->get_instance()->config['table']);
    }
    public function testUnsupportedAuthDriverAndUnconfiguredProviderTableAreReported(): void
    {
        \Config::set('auth.driver',['Unsupported']);
        try { class_exists('Auth_Opauth'); self::fail('Unsupported Auth drivers must be rejected'); }
        catch (\OpauthException $error) { self::assertStringContainsString('No supported driver',$error->getMessage()); }
        $this->expectException(\OpauthException::class);
        $this->expectExceptionMessage('No providers table configured');
        \Auth\Auth_Opauth::forge(false);
    }
    public function testMissingOpauthDependencyIsReported(): void
    {
        $this->expectException(\OpauthException::class);
        $this->expectExceptionMessage('Opauth composer package not installed');
        class_exists('Auth_Opauth');
    }
    public function testFailedAutomaticRegistrationCannotAuthenticate(): void
    {
        \Config::set('opauth.auto_registration',true);
        $this->sql("CREATE TRIGGER refuse_provider_registration BEFORE INSERT ON {users} BEGIN SELECT RAISE(ABORT,'registration disabled'); END");
        $auth=$this->providerCallback($this->response(['nickname'=>'remote','email'=>'remote@example.test','password'=>'remote-secret','name'=>'Remote User']));
        $this->expectException(\OpauthException::class);
        $this->expectExceptionMessage('automatically creating a user');
        $auth->login_or_register();
    }
    public function testCustomProviderCallbacksMustStillSupplyARemoteIdentity(): void
    {
        require_once __DIR__.'/fixtures/OpauthIdentitylessProvider.php';
        $auth=\OpauthIdentitylessProvider::forge(false);
        self::assertNull($auth->get('auth.uid'));
        $this->expectException(\OpauthException::class);
        $this->expectExceptionMessage('No uid in response from the provider');
        $auth->login_or_register();
    }
}
