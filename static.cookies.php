<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC COOKIES CLASS
//
// ##################################################

class COOKIES {
	private static $domain = __SITE__;
	private static $path = "/";
	private static $secure = false;

	public static function config(String $config, $value = null){
		@$current = [
			"domain"	=> self::$domain,
			"path"		=> self::$path,
			"secure"	=> self::$secure
		][$config];

		if(!is_null($value)) self::$$config = $value;

		return $current;
	}

	public static function set(String $name, String|Int|Null $value, Int $lifetime = 0) : String|Int|Null {

		// \SESSION COOKIE OR LIFETIME COOKIE
		$time = $lifetime != 0 ? (time() + $lifetime) : 0;

		// FOR HEADER TO BROWSER
		setcookie($name, is_null($value) ? "" : $value, is_null($value) ? -3600 : $time, self::$path, self::$domain, self::$secure);

		// FOR IMMEDIATE USE
		if(is_null($value)){
			unset($_COOKIE[$name]);
			return null;
		}

		return $_COOKIE[$name] = $value;
	}

	public static function get(?String $name = null) : Array|String|Int|Null {
		return $name ? @$_COOKIE[$name] : $_COOKIE;
	}

	public static function update(String $name, String|Int $value, Int $lifetime = 0) : String|Int {
		return self::set($name, $value, $lifetime);
	}

	public static function delete(String $name) : Null {
		return self::set($name, null, -1);
	}
}
