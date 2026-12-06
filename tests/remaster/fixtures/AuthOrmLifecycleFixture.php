<?php
abstract class AuthOrmLifecycleTestCase extends \PHPUnit\Framework\TestCase
{
    protected \Database_Connection $db;
    protected \Auth\Auth_Login_Ormauth $driver;
    protected \Session_File $session;
    protected string $table;
    protected string $connection;
    protected function setUp(): void
    {
        class_exists('Session');
        $orm=getenv('FUEL_ORM_PATH') ?: dirname(__DIR__,4).'/fuel-orm-remastered';
        self::assertFileExists($orm.'/bootstrap.php','Install the real sibling fuel-orm-remastered checkout or set FUEL_ORM_PATH.');
        require_once $orm.'/bootstrap.php';
        require_once $orm.'/classes/model.php';
        \Finder::instance()->add_path($orm.'/');
        \Finder::instance()->add_path(dirname(__DIR__,3).'/');
        \Config::load('orm',true); \Config::load('auth',true); \Config::load('ormauth',true);
        $this->table='orm_auth_'.bin2hex(random_bytes(4));
        $this->connection='orm-auth-'.bin2hex(random_bytes(5));
        \Config::set('auth',['driver'=>['Ormauth'],'salt'=>'orm-auth-fixture','iterations'=>100,'login_type'=>'both']);
        if ($this->name()==='testSimpleauthUserModelAdaptsItsRealPropertiesAndTable') {
            \Config::load('simpleauth',true);
            \Config::set('auth.driver',['Simpleauth']);
            \Config::set('simpleauth.table_name',$this->table);
            return;
        }
        \Config::set('ormauth',['table_name'=>$this->table,'table_columns'=>[],'db_connection'=>$this->connection,'guest_login'=>true,'multiple_logins'=>false,'cache_prefix'=>'orm-auth-'.bin2hex(random_bytes(4)),'login_hash_salt'=>'orm-login','remember_me'=>['enabled'=>false]]);
        \Config::set('db.active',$this->connection); \Config::set('security.csrf_mode','legacy');
        $_COOKIE=[]; $_SERVER['REQUEST_METHOD']='GET'; $_SERVER['REMOTE_ADDR']='127.0.0.1'; $_SERVER['HTTP_USER_AGENT']='Auth ORM coverage';
        $settings=require COREPATH.'config/session.php'; $settings['driver']='file';
        $settings['file']=['cookie_name'=>'orm_auth_'.bin2hex(random_bytes(4)),'path'=>FUEL_TEST_TMP.'tmp','gc_probability'=>0];
        $settings['match_ua']=false; $settings['rotation_time']=false; $settings['encrypt_cookie']=false;
        \Config::set('session',$settings); $this->session=\Session::forge();
        $this->db=\Database_Connection::instance($this->connection,['type'=>'pdo','connection'=>['dsn'=>'sqlite::memory:'],'identifier'=>'"','charset'=>'']);
        foreach(['User','Group','Role','Permission','Metadata','Provider','Userpermission','Grouppermission','Rolepermission'] as $name){
            $class='Model\\Auth_'.$name; $columns=[];
            foreach($class::properties() as $column=>$settings) $columns[]=$this->db->quote_identifier($column).($column==='id'?' INTEGER PRIMARY KEY AUTOINCREMENT':' TEXT');
            $this->db->query(\DB::UPDATE,'CREATE TABLE '.$class::table().' ('.implode(',',$columns).')',false);
        }
        foreach(['user_roles'=>['user_id','role_id'],'group_roles'=>['group_id','role_id']] as $suffix=>$columns) $this->db->query(\DB::UPDATE,'CREATE TABLE '.$this->table.'_'.$suffix.' ('.$columns[0].' INTEGER,'.$columns[1].' INTEGER)',false);
        $this->db->query(\DB::INSERT,'INSERT INTO '.$this->table." (id,username,password,salt,email,group_id,last_login,previous_login,login_hash,user_id,created_at,updated_at) VALUES (0,'guest','','','guest@example.test',1,0,0,'',0,0,0)",false);
        $this->db->query(\DB::INSERT,'INSERT INTO '.$this->table."_groups (id,name,user_id,created_at,updated_at) VALUES (1,'Members',0,0,0),(2,'Editors',0,0,0)",false);
        if ($this->name()==='testSimpleGroupsAndAclDelegationUseARealSimpleauthAccount') return;
        \Auth\Auth::_init(); $this->driver=\Auth::instance('Ormauth');
    }
    protected function tearDown(): void
    {
        if(isset($this->session) && $this->session->get_state()==='started') $this->session->close(false);
        if(isset($this->db)) $this->db->disconnect();
    }
    protected function createAda(): int { return (int)$this->driver->create_user('ada','original-secret','ada@example.test',1,['city'=>'London','obsolete'=>'remove']); }
    protected function sql(string $sql): void { $this->db->query(\DB::UPDATE,str_replace('{users}',$this->table,$sql),false); }
}
