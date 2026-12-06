<?php
/**
 * Fuel is a fast, lightweight, community driven PHP 5.4+ framework.
 *
 * @package    Fuel
 * @version    1.9-dev
 * @author     Fuel Development Team
 * @license    MIT License
 * @copyright  2010-2026 Fuel Development Team
 * @link       https://fuelphp.com
 */

namespace Auth;

class AuthException extends \FuelException {}

/**
 * Auth
 *
 * @package     Fuel
 * @subpackage  Auth
 */
class Auth
{
	/**
	 * @var  Auth_Login_Driver	default instance
	 */
	protected static $_instance = null;

	/**
	 * @var  Array  contains references if multiple were loaded
	 */
	protected static $_instances = array();

	/**
	 * @var  Array  Login drivers that verified a current login
	 */
	protected static $_verified = array();

	/**
	 * @var  bool  Whether to verify multiple
	 */
	protected static $_verify_multiple = false;

	/**
	 * @var  Array  subdriver registry, takes driver name and method for checking it
	 */
	protected static $_drivers = array(
		'member' => 'group',
		'has_access' => 'acl',
		'has_any_access' => 'acl',
		'has_all_access' => 'acl',
	);

	public static function _init()
	{
		\Config::load('auth', true);

		foreach((array) \Config::get('auth.driver', array()) as $driver => $config)
		{
			$config = is_int($driver)
				? array('driver' => $config)
				: array_merge($config, array('driver' => $driver));
			static::forge($config);
		}

		// Set the first (or only) as the default instance for static usage
		if ( ! empty(static::$_instances))
		{
			static::$_instance = reset(static::$_instances);
			static::check();
		}
	}

	/**
	 * Load a login driver to the array of loaded drivers
	 *
	 * @param   Array  settings for the new driver
	 * @throws  AuthException  on driver load failure
	 */
	public static function forge($custom = array())
	{
		// make sure custom is an array
		$custom = ! is_array($custom) ? array('driver' => $custom) : $custom;

		// driver must be set
		if (empty($custom['driver']) or ! is_string($custom['driver']))
		{
			throw new \AuthException('No auth driver specified when calling forge().');
		}

		// fetch any custom config for this driver and merge it in
		$config = \Config::get('auth.'.$custom['driver'].'_config', array());
		$config = array_merge($config, $custom);

		// determine the driver to load
		$driver = \Auth_Login_Driver::forge($config);

		// get the driver's cookie name
		$id = $driver->get_id();

		// do we already have a driver instance for this cookie?
		if (isset(static::$_instances[$id]))
		{
			// if so, they must be using the same driver class!
			$class = get_class($driver);
			if ( ! static::$_instances[$id] instanceof $class)
			{
				throw new \AuthException('You can not instantiate two different login drivers using the same id "'.$id.'"');
			}
		}
		else
		{
			// store this instance
			static::$_instances[$id] = $driver;
		}

		// If we have more then one driver instance, check if we need concurrency
		if (count(static::$_instances) > 1)
		{
			// Whether to allow multiple drivers of any type, defaults to not allowed
			static::$_verify_multiple = \Config::get('auth.verify_multiple_logins', false);
		}

		return static::$_instances[$id];
	}

	/**
	 * Prevent instantiation
	 */
	final private function __construct() {}

	/**
	 * Remove individual driver, or all drivers of $type
	 *
	 * @param   string  driver id or null for default driver
	 * @throws  AuthException  when $driver_id isn't valid or true
	 */
	public static function unload($driver_id = null)
	{
		if ($driver_id === null)
		{
			if (static::$_instance === null)
			{
				return true;
			}
			$driver_id = static::$_instance->get_id();
		}

		if ( ! array_key_exists($driver_id, static::$_instances))
		{
			return true;
		}

		if (static::$_instance === static::$_instances[$driver_id])
		{
			static::$_instance = null;
		}

		unset(static::$_instances[$driver_id], static::$_verified[$driver_id]);
		return true;
	}

	/**
	 * Return a specific driver, or the default instance (is created if necessary)
	 *
	 * @param   string  driver id
	 * @return  Auth_Login_Driver
	 */
	public static function instance($instance = null)
	{
		if ($instance !== null)
		{
			if ( ! array_key_exists($instance, static::$_instances))
			{
				return false;
			}

			return static::$_instances[$instance];
		}

		if (static::$_instance === null)
		{
			static::$_instance = static::forge();
		}

		return static::$_instance;
	}

	/**
	 * Check login drivers for validated login
	 *
	 * @param   string|Array  specific driver or drivers, in this case it will always terminate after first success
	 * @return  bool
	 */
	public static function check($specific = null)
	{
		$drivers = $specific === null ? static::$_instances : (is_array($specific) ? $specific : array($specific));
		$resolved = array();
		foreach ($drivers as $driver)
		{
			$driver = $driver instanceof Auth_Login_Driver ? $driver : ((is_string($driver) || is_int($driver)) ? static::instance($driver) : false);
			if ($driver instanceof Auth_Login_Driver)
			{
				$resolved[$driver->get_id()] = $driver;
			}
		}
		$verified = $specific === null ? static::$_verified : array_intersect_key(static::$_verified, $resolved);
		foreach ($resolved as $id => $driver)
		{
			if ( ! static::$_verify_multiple && ! empty($verified))
			{
				return true;
			}
			if ( ! isset($verified[$id]))
			{
				$driver->check();
				$verified = $specific === null ? static::$_verified : array_intersect_key(static::$_verified, $resolved);
			}
			if ($specific !== null && isset($verified[$id]))
			{
				return true;
			}
		}
		return ! empty($verified);
	}

	/**
	 * Get verified driver or all verified drivers
	 * returns false when specific driver has not validated
	 * when all were requested and none validated an empty array is returned
	 *
	 * @param   null|string  driver id or null for all verified driver in an array
	 * @return  Array|Auth_Login_Driver|false
	 */
	public static function verified($driver = null)
	{
		if ($driver === null)
		{
			return static::$_verified;
		}

		if ( ! array_key_exists($driver, static::$_verified))
		{
			return false;
		}

		return static::$_verified[$driver];
	}

	/**
	 * Login user
	 *
	 * @param   string
	 * @param   string
	 * @return  bool
	 */
	public static function login($username_or_email = '', $password = '')
	{
		$loggedin = false;

		foreach (static::$_instances as $i)
		{
			if ($i instanceof Auth_Login_Driver)
			{
				if ($i->login($username_or_email, $password))
				{
					$loggedin = true;
					if ( ! static::$_verify_multiple)
					{
						break;
					}
				}
			}
		}

		return $loggedin;
	}

	/**
	 * Logs out all current logged in drivers
	 */
	public static function logout()
	{
		foreach (static::$_verified as $v)
		{
			$v->logout();
		}

		static::$_verified = array();
	}

	/**
	 * Register verified Login driver
	 *
	 * @param  Auth_Login_Driver
	 */
	public static function _register_verified(Auth_Login_Driver $driver)
	{
		static::$_verified[$driver->get_id()] = $driver;
	}

	/**
	 * Unregister verified Login driver
	 *
	 * @param  Auth_Login_Driver
	 */
	public static function _unregister_verified(Auth_Login_Driver $driver)
	{
		unset(static::$_verified[$driver->get_id()]);
	}

	/**
	 * Register a new driver type
	 *
	 * @param   string  name of the driver type, may not conflict with class method name
	 * @param   string  name of the method to use for checking this type of driver, also cannot conflict with method
	 * @return  bool
	 */
	public static function register_driver_type($type, $check_method)
	{
		if (is_string($type) && is_string($check_method) && isset(static::$_drivers[$check_method]) && static::$_drivers[$check_method] === $type)
		{
			return true;
		}

		if ( ! is_string($type) || ! is_string($check_method)
			|| $type === '' || $check_method === '' || $type === $check_method
			|| in_array($type, array('login', 'group', 'acl'), true)
			|| in_array($type, static::$_drivers, true)
			|| in_array($check_method, static::$_drivers, true)
			|| array_key_exists($type, static::$_drivers)
			|| array_key_exists($check_method, static::$_drivers)
			|| method_exists(get_called_class(), $type)
			|| method_exists(get_called_class(), $check_method))
		{
			\Errorhandler::notice('Cannot add driver type, its name conflicts with another driver or method.');
			return false;
		}

		static::$_drivers[$check_method] = $type;

		return true;
	}

	/**
	 * Unregister a driver type
	 *
	 * @param   string  name of the driver type
	 * @return  bool
	 */
	public static function unregister_driver_type($type)
	{
		if (in_array($type, array('login', 'group', 'acl')))
		{
			\Errorhandler::notice('Cannot remove driver type, included drivers login, group and acl cannot be removed.');
			return false;
		}

		static::$_drivers = array_diff(static::$_drivers, array($type));
		return true;
	}

	/**
	 * Magic method used to retrieve driver instances and check them for validity
	 *
	 * @param   string
	 * @param   array
	 * @return  mixed
	 * @throws  BadMethodCallException
	 */
	public static function __callStatic($method, $args)
	{
		if (in_array($method, static::$_drivers))
		{
			array_unshift($args, $method);
			return static::_driver_instance(...$args);
		}
		if (array_key_exists($method, static::$_drivers))
		{
			array_unshift($args, $method);
			return static::_driver_check(...$args);
		}
		if (static::$_verify_multiple !== true and static::$_instance !== null and method_exists(static::$_instance, $method))
		{
			return call_fuel_func_array(array(static::$_instance, $method), $args);
		}

		throw new \BadMethodCallException('Invalid method: '.get_called_class().'::'.$method);
	}

	/**
	 * Retrieve a loaded driver instance
	 * (loading must be done by other driver class)
	 *
	 * @param   string       driver type
	 * @param   string|true  driver id or true for an array of all loaded drivers
	 * @return  Auth_Driver|array
	 */
	protected static function _driver_instance($type, $instance)
	{
		$class = 'Auth_'.\Str::ucwords($type).'_Driver';
		return $class::instance($instance);
	}

	/**
	 * Check driver
	 *
	 * @param   string  driver method
	 * @param   mixed   condition for which the driver is checked
	 * @param   string  driver id or null to check all
	 * @param   Array   identifier to check, should default to current user or relation therof and be
	 *                  in the form of array(driver_id, user_id)
	 * @return bool
	 */
	public static function _driver_check($method, $condition, $driver = null, $entity = null)
	{
		$type = static::$_drivers[$method];
		if ($driver === null)
		{
			if ($entity === null)
			{
				if ( ! empty(static::$_verified))
				{
					foreach (static::$_verified as $v)
					{
						if ($v->$method($condition))
						{
							return true;
						}
					}
				}
				else
				{
					foreach (static::$_instances as $i)
					{
						if ($i->guest_login() and $i->$method($condition))
						{
							return true;
						}
					}
				}
			}
			else
			{
				foreach (static::$_instances as $i)
				{
					if ($i->$method($condition, null, $entity))
					{
						return true;
					}
				}
			}
			return false;
		}
		else
		{
			if ($entity === null)
			{
				foreach (static::$_verified as $v)
				{
					if (static::$type($driver)->$method($condition))
					{
						return true;
					}
				}
			}
			elseif (static::$type($driver)->$method($condition, $entity))
			{
				return true;
			}

			return false;
		}
	}
}

/* end of file auth.php */
