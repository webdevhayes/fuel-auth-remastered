<?php
require_once __DIR__.'/fixtures/AuthOrmLifecycleFixture.php';
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class AuthOrmLifecycleCoverageTest extends AuthOrmLifecycleTestCase
{
    public function testCreateValidateLoginUpdatePasswordAndDeleteUseRealOrmModels(): void
    {
        $id=$this->createAda(); self::assertGreaterThan(0,$id);
        self::assertFalse($this->driver->validate_user('ada','wrong'));
        self::assertSame($id,(int)$this->driver->validate_user('ada','original-secret')->id);
        self::assertTrue($this->driver->login('ada','original-secret'));
        self::assertSame(['Ormauth',$id],$this->driver->get_user_id());
        self::assertSame('ada',$this->driver->get_screen_name()); self::assertSame('ada@example.test',$this->driver->get_email());
        self::assertSame('Members',$this->driver->get_groups()[0][1]->name);
        self::assertSame(['city'=>'London','obsolete'=>'remove'],$this->driver->get_profile_fields());
        self::assertSame('London',$this->driver->get_profile_fields('city'));
        self::assertSame('fallback',$this->driver->get_profile_fields('absent','fallback'));
        self::assertTrue($this->driver->update_user(['email'=>'updated@example.test','group'=>2,'city'=>'Paris','obsolete'=>null]));
        self::assertSame('updated@example.test',$this->driver->get_email()); self::assertSame('Paris',$this->driver->get('city'));
        self::assertSame('fallback',$this->driver->get('absent','fallback'));
        self::assertFalse($this->driver->change_password('wrong','new-secret','ada'));
        self::assertTrue($this->driver->change_password('original-secret','new-secret','ada'));
        self::assertFalse($this->driver->validate_user('ada','original-secret'));
        self::assertInstanceOf(\Model\Auth_User::class,$this->driver->validate_user('ada','new-secret'));
        self::assertTrue($this->driver->logout()); self::assertNull(\Session::get('username'));
        self::assertTrue($this->driver->delete_user('ada')); self::assertFalse($this->driver->delete_user('ada'));
    }
    public function testGuestForceLoginAndSessionVerificationBoundaries(): void
    {
        self::assertSame('guest',$this->driver->get_screen_name()); self::assertTrue($this->driver->guest_login());
        self::assertFalse($this->driver->force_login()); self::assertFalse($this->driver->force_login(999)); self::assertFalse($this->driver->validate_user());
        $id=$this->createAda(); self::assertTrue($this->driver->force_login($id)); self::assertSame('ada',\Session::get('username'));
        self::assertTrue($this->driver->force_login(\Model\Auth_User::find($id))); self::assertTrue($this->driver->login('ada','original-secret'));
        $fresh=\Auth\Auth_Login_Ormauth::forge(['driver'=>'Ormauth','id'=>'fresh','drivers'=>[]]); self::assertTrue($fresh->check());
        \Session::set('login_hash','wrong'); self::assertFalse((\Auth\Auth_Login_Ormauth::forge(['driver'=>'Ormauth','id'=>'invalid','drivers'=>[]]))->check());
        \Config::set('ormauth.guest_login',false); self::assertFalse($this->driver->login('missing','wrong'));
        self::assertFalse($this->driver->get_user()); self::assertFalse($this->driver->get_user_id()); self::assertFalse($this->driver->get_groups());
        self::assertFalse($this->driver->guest_login()); self::assertFalse($this->driver->has_access('articles.read'));
    }
    public function testIdentityModesAndValidationFailures(): void
    {
        $this->createAda();
        foreach(['username'=>'ada','email'=>'ada@example.test','both'=>'ada@example.test'] as $mode=>$identity){
            \Config::set('auth.login_type',$mode);
            self::assertInstanceOf(\Model\Auth_User::class,$this->driver->validate_user($identity,'original-secret'));
            self::assertTrue($this->driver->update_user(['city'=>$mode,'group'=>'nonnumeric'],$identity));
            self::assertFalse($this->driver->update_user(['city'=>$mode],$identity));
        }
        foreach([['','secret','valid@example.test',1],['ada','secret','other@example.test',3],['other','secret','ada@example.test',2]] as [$name,$password,$email,$code]){
            try{$this->driver->create_user($name,$password,$email);self::fail('Invalid creation must fail');}
            catch(\SimpleUserUpdateException $error){self::assertSame($code,$error->getCode());}
        }
        foreach([['password'=>'new','old_password'=>'wrong'],['password'=>'','old_password'=>'original-secret'],['email'=>'invalid']] as $values){
            try{$this->driver->update_user($values,'ada@example.test');self::fail('Invalid update must fail');}
            catch(\SimpleUserUpdateException|\SimpleUserWrongPassword $error){self::assertNotSame('',$error->getMessage());}
        }
        $this->expectException(\SimpleUserUpdateException::class); $this->driver->update_user(['city'=>'x'],'missing');
    }
    public function testGroupNamesMembershipAndRolesUsePersistedRelationships(): void
    {
        $this->createAda(); self::assertTrue($this->driver->login('ada','original-secret')); $groups=\Auth::group('Ormgroup');
        self::assertCount(2,$groups->groups()); self::assertTrue($groups->member(1));
        self::assertTrue($groups->member(\Model\Auth_Group::find(1),['Ormauth',1]));
        self::assertFalse($groups->member(2)); self::assertFalse($groups->member(999));
        self::assertSame('Members',$groups->get_name()); self::assertSame('Editors',$groups->get_name(2)); self::assertNull($groups->get_name(999));
        self::assertSame([],$groups->get_roles()); self::assertSame([],$groups->get_roles(2)); self::assertSame([],$groups->get_roles(999));
    }
    public function testAclCombinesRoleGroupAndUserPermissionsAndCachesResults(): void
    {
        $id=$this->createAda();
        $this->sql("INSERT INTO {users}_roles (id,name,filter,user_id,created_at,updated_at) VALUES (1,'reader','',0,0,0)");
        $this->sql("INSERT INTO {users}_permissions (id,area,permission,description,actions,user_id,created_at,updated_at) VALUES (1,'articles','read','Read articles','a:2:{i:0;s:4:\"list\";i:1;s:6:\"detail\";}',0,0,0)");
        $this->sql('INSERT INTO {users}_group_roles VALUES (1,1)');
        $this->sql("INSERT INTO {users}_role_permissions (role_id,perms_id,actions) VALUES (1,1,'a:1:{i:0;i:0;}')");
        $this->sql("INSERT INTO {users}_group_permissions (group_id,perms_id,actions) VALUES (1,1,'a:1:{i:0;i:1;}')");
        $this->sql("INSERT INTO {users}_user_permissions (user_id,perms_id,actions) VALUES ($id,1,'a:1:{i:0;i:0;}')");
        self::assertTrue($this->driver->login('ada','original-secret')); $acl=\Auth::acl('Ormacl');
        self::assertTrue($this->driver->has_access('articles.read[list,detail]')); self::assertTrue($this->driver->has_access('articles.read'));
        self::assertFalse($this->driver->has_access('articles.edit')); self::assertFalse($this->driver->has_access('articles.read[delete]'));
        self::assertTrue($acl->has_access('articles',['Ormgroup',\Model\Auth_Group::find(1)])); self::assertCount(0,$acl->roles());
        self::assertFalse($acl->has_access('articles.read',['missing-group-driver',null]));
    }
    public function testModelObserversRecordTheAuthenticatedEditor(): void
    {
        $id=$this->createAda(); self::assertTrue($this->driver->login('ada','original-secret'));
        foreach([\Model\Auth_Group::class=>['name'=>'New group'],\Model\Auth_Role::class=>['name'=>'New role','filter'=>''],\Model\Auth_Permission::class=>['area'=>'test','permission'=>'view','description'=>'View','actions'=>[]],\Model\Auth_Metadata::class=>['parent_id'=>$id,'key'=>'new','value'=>'value']] as $model=>$values){
            $record=$model::forge($values); self::assertTrue($record->save()); self::assertEquals($id,$record->user_id);
            $record->user_id=0; self::assertTrue($record->save()); self::assertEquals($id,$record->user_id);
        }
    }
    public function testSimpleauthUserModelAdaptsItsRealPropertiesAndTable(): void
    {
        $properties=\Model\Auth_User::properties();
        self::assertArrayNotHasKey('group_id',$properties);
        self::assertArrayNotHasKey('previous_login',$properties);
        self::assertArrayNotHasKey('user_id',$properties);
        self::assertSame($this->table,\Model\Auth_User::table());
        self::assertSame([],\Model\Auth_User::relations());
    }
    public function testFailedCreationAndDuplicateEmailUpdatesPreserveExistingAccounts(): void
    {
        $this->createAda();
        self::assertGreaterThan(0,$this->driver->create_user('other','other-secret','other@example.test'));
        try { $this->driver->update_user(['email'=>'other@example.test'],'ada'); self::fail('Duplicate email must be rejected'); }
        catch (\SimpleUserUpdateException $error) { self::assertSame(11,$error->getCode()); }
        $this->sql("CREATE TRIGGER refuse_new_auth BEFORE INSERT ON {users} BEGIN SELECT RAISE(ABORT,'registration disabled'); END");
        self::assertFalse($this->driver->create_user('blocked','blocked-secret','blocked@example.test'));
        self::assertInstanceOf(\Model\Auth_User::class,$this->driver->validate_user('ada','original-secret'));
    }
    public function testDeleteIdentityModesAndEmptyIdentityValidation(): void
    {
        foreach (['username'=>'ada','email'=>'ada@example.test'] as $mode=>$identity) {
            $this->createAda(); \Config::set('auth.login_type',$mode);
            self::assertTrue($this->driver->delete_user($identity));
        }
        $this->expectException(\SimpleUserUpdateException::class);
        $this->driver->delete_user('');
    }
    public function testDisabledGuestsHaveNoGroupMembershipAndCannotCreateLoginHashes(): void
    {
        \Config::set('ormauth.guest_login',false);
        self::assertTrue($this->driver->logout());
        $groups=\Auth::group('Ormgroup');
        self::assertFalse($groups->member(1));
        self::assertFalse($groups->get_name());
        self::assertSame([],$groups->get_roles());
        $this->expectException(\SimpleUserUpdateException::class);
        $this->driver->create_login_hash();
    }
    public function testSessionCsrfLogoutRotatesTheSession(): void
    {
        $this->createAda(); self::assertTrue($this->driver->login('ada','original-secret'));
        \Config::set('security.csrf_mode','session');
        self::assertTrue($this->driver->logout());
        self::assertNull(\Session::get('login_hash'));
    }
    public function testGlobalAllowAndDenyRolesOverrideOrdinaryRights(): void
    {
        $this->createAda();
        foreach (['A'=>true,'D'=>false] as $filter=>$expected) {
            $this->sql('DELETE FROM {users}_group_roles');
            $this->sql('DELETE FROM {users}_roles');
            $this->sql("INSERT INTO {users}_roles (id,name,filter,user_id,created_at,updated_at) VALUES (1,'global','$filter',0,0,0)");
            $this->sql('INSERT INTO {users}_group_roles VALUES (1,1)');
            \Orm\Model::flush_cache(null);
            \Config::set('ormauth.cache_prefix','global-'.bin2hex(random_bytes(4)));
            self::assertTrue($this->driver->login('ada','original-secret'));
            $acl=\Auth_Acl_Ormacl::forge(['driver'=>'Ormacl','id'=>'global-'.$filter]);
            self::assertSame($expected,$acl->has_access('anything.anything',['Ormgroup',$this->driver->get_user()->group]));
        }
    }
    public function testRoleRevocationsRemoveSpecificActionsBeforeGlobalAccess(): void
    {
        $this->createAda();
        $this->sql("INSERT INTO {users}_roles (id,name,filter,user_id,created_at,updated_at) VALUES (1,'allow','A',0,0,0),(2,'revoke','R',0,0,0)");
        $this->sql("INSERT INTO {users}_permissions (id,area,permission,description,actions,user_id,created_at,updated_at) VALUES (1,'articles','read','Read articles','a:2:{i:0;s:4:\"list\";i:1;s:6:\"detail\";}',0,0,0)");
        $this->sql('INSERT INTO {users}_group_roles VALUES (1,1),(1,2)');
        $this->sql("INSERT INTO {users}_role_permissions (role_id,perms_id,actions) VALUES (2,1,'a:1:{i:0;i:1;}')");
        self::assertTrue($this->driver->login('ada','original-secret'));
        self::assertFalse($this->driver->has_access('articles.read[detail]'));
        self::assertTrue($this->driver->has_access('articles.read[list]'));
        self::assertFalse($this->driver->has_access('articles.read'));
    }
    public function testRememberMeCreatesARealEncryptedCookieSessionAndRestoresAUser(): void
    {
        $id=$this->createAda();
        \Config::set('crypt',['sodium'=>['cipherkey'=>bin2hex(random_bytes(SODIUM_CRYPTO_STREAM_KEYBYTES))]]);
        \Config::set('ormauth.table_columns',['*']);
        \Config::set('ormauth.remember_me.enabled',true);
        \Auth_Login_Ormauth::_init();
        self::assertSame([],\Config::get('ormauth.table_columns'));
        $remember=(new \ReflectionProperty(\Auth_Login_Driver::class,'remember_me'))->getValue();
        self::assertInstanceOf(\Session_Cookie::class,$remember);
        $remember->set('user_id',$id);
        \Session::delete('username'); \Session::delete('login_hash');
        $fresh=\Auth_Login_Ormauth::forge(['driver'=>'Ormauth','id'=>'remembered','drivers'=>[]]);
        self::assertTrue($fresh->check());
        self::assertSame($id,$fresh->get_user_id()[1]);
        $remember->close(false);
    }
    public function testResetPasswordReturnsACredentialThatTheUserCanActuallyUse(): void
    {
        $this->createAda();
        $password=$this->driver->reset_password('ada');
        self::assertMatchesRegularExpression('/^[A-Za-z0-9]{8}$/',$password);
        self::assertInstanceOf(\Model\Auth_User::class,$this->driver->validate_user('ada',$password));
    }
    public function testResetPasswordRejectsUnknownUsers(): void
    {
        $this->expectException(\SimpleUserUpdateException::class);
        $this->expectExceptionMessage('user was invalid');
        $this->driver->reset_password('nonexistent');
    }
    public function testCheckingImmediatelyAfterLoginRetainsTheVerifiedUser(): void
    {
        $this->createAda(); self::assertTrue($this->driver->login('ada','original-secret'));
        self::assertTrue($this->driver->check());
    }
    public function testExistingUsersStillRequireTheCurrentSessionHashAndUsername(): void
    {
        $this->createAda();
        self::assertTrue($this->driver->login('ada','original-secret'));
        \Session::set('login_hash','changed');
        self::assertFalse($this->driver->check());
        self::assertNull(\Session::get('username'));
        self::assertTrue($this->driver->login('ada','original-secret'));
        \Session::set('username','nonexistent');
        self::assertFalse($this->driver->check());
        self::assertSame('guest',$this->driver->get_screen_name());
        self::assertTrue($this->driver->login('ada','original-secret'));
        \Session::delete('username');
        self::assertFalse($this->driver->check());
    }
    public function testSessionUsernameChangesReloadTheUserAndMultipleLoginPolicyIsPreserved(): void
    {
        $this->createAda();
        $id=$this->driver->create_user('other','other-secret','other@example.test');
        self::assertTrue($this->driver->login('other','other-secret'));
        $hash=\Session::get('login_hash');
        self::assertTrue($this->driver->login('ada','original-secret'));
        \Session::set('username','other'); \Session::set('login_hash',$hash);
        self::assertTrue($this->driver->check());
        self::assertSame((int)$id,$this->driver->get_user_id()[1]);
        \Config::set('ormauth.multiple_logins',true);
        \Session::set('login_hash','a different concurrent login');
        self::assertTrue($this->driver->check());
        \Session::set('username','nonexistent');
        self::assertFalse($this->driver->check());
    }
    public function testFacadeLoginLogoutAndConfigurationSupportMultipleRealDrivers(): void
    {
        $this->createAda();
        \Config::set('auth.driver',['Ormauth'=>['id'=>'Ormauth']]);
        \Auth\Auth::_init();
        self::assertFalse(\Auth::login('ada','incorrect'));
        self::assertTrue(\Auth::login('ada','original-secret'));
        self::assertSame('ada',\Auth::get_screen_name());
        \Auth::logout();
        self::assertSame([],\Auth::verified());
        $other=\Auth::forge(['driver'=>'Ormauth','id'=>'secondary','drivers'=>[]]);
        self::assertSame($other,\Auth::instance('secondary'));
        self::assertTrue(\Auth::login('ada','original-secret'));
        self::assertFalse(\Auth::register_driver_type('group','another_member'));
        self::assertFalse(\Auth::register_driver_type('custom','login'));
        self::assertFalse(\Auth::unregister_driver_type('group'));
    }
    public function testFacadeRejectsDifferentDriverClassesSharingAnId(): void
    {
        \Config::load('simpleauth',true);
        $this->expectException(\AuthException::class);
        $this->expectExceptionMessage('two different login drivers');
        \Auth::forge(['driver'=>'Simpleauth','id'=>'Ormauth','drivers'=>[]]);
    }
    public function testFacadeWithoutALoadedDriverReportsMissingConfiguration(): void
    {
        \Auth::unload('Ormauth');
        $this->expectException(\AuthException::class);
        $this->expectExceptionMessage('No auth driver specified');
        \Auth::instance();
    }
    public function testRealDriverFactoriesCanBuildNestedConfiguredSubdrivers(): void
    {
        \Config::load('simpleauth',true);
        \Config::set('simpleauth.groups',[0=>['name'=>'Guests','roles'=>[]],1=>['name'=>'Members','roles'=>['reader']]]);
        \Config::set('simpleauth.roles',['reader'=>['articles'=>['read']]]);
        $acl=\Auth_Acl_Driver::forge(['driver'=>'Simpleacl','id'=>'nested-indexed','drivers'=>['group'=>['Simplegroup']]]);
        self::assertInstanceOf(\Auth_Acl_Simpleacl::class,$acl);
        $acl=\Auth_Acl_Driver::forge(['driver'=>'Simpleacl','id'=>'nested-assoc','drivers'=>['group'=>['Simplegroup'=>['id'=>'nested-group','drivers'=>[]]]]]);
        self::assertInstanceOf(\Auth_Group_Simplegroup::class,\Auth::group('nested-group'));
        $group=\Auth_Group_Driver::forge(['driver'=>'Simplegroup','id'=>'nested-acl-group','drivers'=>['acl'=>['Simpleacl'=>['id'=>'nested-acl']]]]);
        self::assertInstanceOf(\Auth_Acl_Simpleacl::class,\Auth::acl('nested-acl'));
    }
    public function testSimpleGroupsAndAclDelegationUseARealSimpleauthAccount(): void
    {
        \Config::load('simpleauth',true);
        $table=$this->table.'_simple';
        $this->db->query(\DB::UPDATE,'CREATE TABLE '.$table.' (id INTEGER PRIMARY KEY AUTOINCREMENT,username TEXT,password TEXT,salt TEXT,email TEXT,"group" INTEGER,profile_fields TEXT,last_login INTEGER,login_hash TEXT,created_at INTEGER,updated_at INTEGER)',false);
        \Config::set('simpleauth',['table_name'=>$table,'table_columns'=>['*'],'db_connection'=>$this->connection,'guest_login'=>true,'multiple_logins'=>false,'login_hash_salt'=>'simple-coverage','remember_me'=>['enabled'=>false],'groups'=>[0=>['name'=>'Guests','roles'=>[]],1=>['name'=>'Readers','roles'=>['reader']]],'roles'=>['reader'=>['articles'=>['read']]]]);
        \Config::set('auth.driver',['Simpleauth'=>['id'=>'simple']]);
        \Auth::unload('Ormauth');
        \Auth\Auth::_init();
        $login=\Auth::instance('simple');
        self::assertGreaterThan(0,$login->create_user('simple-user','simple-secret','simple@example.test',1));
        self::assertTrue(\Auth::login('simple-user','simple-secret'));
        $group=\Auth::group('Simplegroup');
        self::assertTrue($group->member(1));
        self::assertFalse($group->member(999));
        self::assertSame('Readers',$group->get_name());
        self::assertSame(['reader'],$group->get_roles());
        self::assertTrue($group->has_access('articles.read',null,['Simplegroup',1]));
        self::assertFalse($group->has_access('articles.write',null,['Simplegroup',1]));
        self::assertTrue($group->has_access('articles.read','Simpleacl',['Simplegroup',1]));
        self::assertTrue($group->has_access('articles.read',null));
        self::assertFalse($group->has_access('articles.write',null));
        self::assertTrue(\Auth::member(1,'Simplegroup'));
        self::assertTrue(\Auth::member(1,null,['simple',$login->get_user_id()[1]]));
        \Config::set('simpleauth.guest_login',false);
        self::assertTrue($login->logout());
        self::assertFalse($group->member(1));
        self::assertFalse($group->get_name());
        self::assertSame([],$group->get_roles());
    }
}
