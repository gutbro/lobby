<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC LANG CLASS
//
// ##################################################

class LANG {
	
	public static function initialize(String $lang = "en") : Bool {
		define('__LANG__', $lang);

		return true;
	}

	// Obtiene desde namespace dado
	public static function get_api(String $classname) : Array {
		$namespace = explode('\\', $classname);

		return self::require(sdir(__MODULES__, $namespace[0], 'lang', __LANG__, __LANG__ . '.' . $namespace[1] . '.php'));
	}

	// Llamado desde LOBBY WATCH
	public static function get_core(String $file) : Array {
		return self::require(sdir(__CORE__, 'lang', __LANG__ , __LANG__ . ".{$file}.php"));
	}

	public static function get_navigation(String $module) : Array {
		return self::require(sdir(__MODULES__, $module, 'lang', __LANG__ , __LANG__ . '.navigation.php'));
	}

	private static function require(String $path) : Array {
		return file_exists($path) ? require $path : [];
	}

}