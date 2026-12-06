<?php

class SimpleAuthLifecycleDriver extends \Auth\Auth_Login_Simpleauth
{
    public function __construct() { parent::__construct(['id'=>'lifecycle', 'drivers'=>[]]); }
}

abstract class SimpleAuthLifecycleTestCase extends \PHPUnit\Framework\TestCase
{
    protected SimpleAuthLifecycleDriver $driver;
    protected \Fuel\Core\Database_Connection $db;
    protected \Fuel\Core\Session_File $session;
    protected string $connection;
    private array $configuration = [];
    private array $state = [];
    private array $server;
    private array $cookies;

    protected function setUp(): void
    {
        class_exists('Session');
        class_exists('Auth_Login_Simpleauth');
        class_exists('Auth_Group_Simplegroup');
        class_exists('Auth_Acl_Simpleacl');
        foreach (['auth','simpleauth','session','security'] as $key) {
            $this->configuration[$key]=\Config::get($key);
        }
        foreach ([\Auth\Auth::class=>['_instance','_instances','_verified','_verify_multiple'], \Auth\Auth_Login_Driver::class=>['_instance','_instances','remember_me'], \Auth\Auth_Group_Driver::class=>['_instance','_instances'], \Auth\Auth_Acl_Driver::class=>['_instance','_instances'], \Session::class=>['_instance','_instances'], \Auth\Auth_Group_Simplegroup::class=>['_valid_groups'], \Auth\Auth_Acl_Simpleacl::class=>['_valid_roles']] as $class=>$properties) {
            foreach ($properties as $name) {
                $property=new \ReflectionProperty($class,$name);
                $this->state[]=[$property,$property->getValue()];
                $property->setValue(null, match($name) { '_instance','remember_me'=>null, '_verify_multiple'=>false, default=>[] });
            }
        }
        $this->server=$_SERVER;
        $this->cookies=$_COOKIE;
        $_COOKIE=[];
        $_SERVER['REQUEST_METHOD']='GET';
        $_SERVER['HTTP_USER_AGENT']='Auth lifecycle tests';
        $_SERVER['REMOTE_ADDR']='127.0.0.1';
        \Config::set('security.csrf_mode','legacy');
        \Config::set('auth',['driver'=>[], 'salt'=>'lifecycle-fixture-salt', 'iterations'=>1000, 'login_type'=>'both']);
        $this->connection='auth_lifecycle_'.bin2hex(random_bytes(6));
        \Config::set('simpleauth', [
            'table_name'=>'users','table_columns'=>['*'],'db_connection'=>$this->connection,
            'guest_login'=>true,'multiple_logins'=>false,'login_hash_salt'=>'lifecycle-login-salt',
            'remember_me'=>['enabled'=>false],
            'groups'=>[0=>['name'=>'Guests','roles'=>[]],1=>['name'=>'Users','roles'=>['reader']],100=>['name'=>'Admins','roles'=>['administrator']]],
            'roles'=>['reader'=>['articles'=>['read']], 'administrator'=>true],
        ]);
        $settings=require COREPATH.'config/session.php';
        $settings['driver']='file';
        $settings['file']=['cookie_name'=>'auth_lifecycle_'.bin2hex(random_bytes(6)), 'path'=>FUEL_TEST_TMP.'tmp','gc_probability'=>0];
        $settings['match_ua']=false;
        $settings['rotation_time']=false;
        $settings['encrypt_cookie']=false;
        \Config::set('session',$settings);
        $this->session=\Session::forge();
        $this->db=\Database_Connection::instance($this->connection,['type'=>'pdo','connection'=>['dsn'=>'sqlite::memory:'],'charset'=>'']);
        $this->db->query(\DB::UPDATE,'CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL UNIQUE, password TEXT NOT NULL, salt TEXT NOT NULL, email TEXT NOT NULL UNIQUE, "group" INTEGER NOT NULL, profile_fields TEXT NOT NULL, last_login INTEGER NOT NULL, login_hash TEXT NOT NULL, created_at INTEGER NOT NULL, updated_at INTEGER)',false);
        $this->driver=new SimpleAuthLifecycleDriver;
    }
    protected function tearDown(): void
    {
        if (isset($this->session) && $this->session->get_state()==='started') { $this->session->close(false); }
        if (isset($this->db)) { $this->db->disconnect(); unset(\Database_Connection::$instances[$this->connection]); }
        foreach (array_reverse($this->state) as [$property,$value]) { $property->setValue(null,$value); }
        foreach ($this->configuration as $key=>$value) { \Config::set($key,$value); }
        $_SERVER=$this->server;
        $_COOKIE=$this->cookies;
    }
    protected function createAda(): int
    {
        return (int)$this->driver->create_user('ada','original-secret','ada@example.test',1,['city'=>'London','obsolete'=>'remove']);
    }
    protected function row(int $id): array
    {
        return \DB::select()->from('users')->where('id',$id)->execute($this->connection)->current();
    }
}
