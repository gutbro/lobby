<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC LOBBY CLASS
//
// ##################################################

class LOBBY {

	private static $config = [];
	public static $timezone = [];


	// 'CONSTRUCTOR'

	public static function initialize() : Bool {

		// START TIME MEASURE
		require_once __DIR__ . '/extensions/microtime.php';
		microtime_start();


		// DEFINE CORE CONSTANTS
		define('__CORE__'		, realpath(__DIR__)); // lobby_dir
		define('__HOME__'		, realpath(dirname($_SERVER["SCRIPT_FILENAME"]))); // (index.php)
		define('__MODULES__'	, realpath(implode(DIRECTORY_SEPARATOR, [__DIR__, '..', 'modules']))); // (prev_dir)
		define('__VENDOR__'		, realpath(implode(DIRECTORY_SEPARATOR, [__DIR__, '..', 'vendor']))); // (prev_dir)
		define('__UI__'			, realpath(implode(DIRECTORY_SEPARATOR, [__DIR__, '..', 'ui']))); // (prev_dir)


		// INCLUDES CORE CLASSES AND UTILITIES
		foreach(['/static.*.php', '/class.*.php', '/extensions/*.php'] as $g)
			foreach(glob(__CORE__ . $g) as $f)require_once $f;


		// DEFINE SITE CONSTANTS
		$default_url = (empty($_SERVER['HTTPS']) ? 'http' : 'https') . "://$_SERVER[HTTP_HOST]";

		self::$config = array_extend([
			'url'				=> $default_url,
			'assets'			=> $default_url,
			'uploads'			=> $default_url . 'uploads',
			'internal_uploads'	=> sdir(__HOME__, 'uploads'),
			'display_errors'	=> false,
		], \CONFIGURATION::get('admin', 'site')->get_data());

		define('__SITE__'				, self::$config['url']);
		define('__ASSETS__'				, self::$config['assets']);
		define('__UPLOADS__'			, self::$config['uploads']);
		\PATHY::make_if_missing($internal_uploads = str_replace("/", DIRECTORY_SEPARATOR, self::$config['internal_uploads']));
		define('__INTERNAL_UPLOADS__'	, realpath($internal_uploads));
		define('__INCOMING__'			, \COOKIES::get('current'));


		// INITIALIZE ALL SERVICES
		\LANG::initialize(self::$config['lang']);
		\COOKIES::config('domain', parse_url(__SITE__, PHP_URL_HOST));
		\WATCH::initialize();
		\SENTINEL::display_errors(self::$config['display_errors']);
		\REQUEST::initialize();
		\WIDGETS::initialize();
		\RDR::test(); // TODO: Poder utilizar el sitio sin DB (VIEWER)
		\EVENTS::trigger('lobby', 'prepare');

		self::$timezone = new \DateTimezone(\COOKIES::get("timezone") ?? "UTC");

		// FIRST ATTENDS Cron Jobs
		\CHRONOS::initialize();
		\ROUTER::initialize();

		return true;
	}

	public static function data(String $key = null){
		return $key ? @self::$config[$key] : self::$config;
	}



	public static function get_modules() : Array {
		return self::$config['module_list'];
	}

	public static function has_module(String $module_name) : Bool {
		return in_array($module_name, self::$config['module_list']);
	}



	public static function require_module_file(String $file){
		foreach(\LOBBY::generate_paths('modules', $file) as $path)
			if(file_exists($path))
				return require_once $path;

		throw new \Mistake("Cant find module file: $file", 400);
	}

	public static function require_vendor_file(String $file){
		foreach(\LOBBY::generate_paths('vendor', $file) as $path)
			if(file_exists($path))
				return require_once $path;

		throw new \Mistake("Cant find vendor file: $file", 400);
	}

	public static function require_vendor_dir(String $path){
		$tokn = substr($path, strpos($path, '*'));
		$path = substr($path, 0, strpos($path, '*'));

		foreach(\LOBBY::generate_paths('vendor', $path) as $file_path)
			if(file_exists($file_path)){
				foreach(glob($file_path . $tokn) as $fp) require_once $fp;
				return true;
			}

		throw new \Mistake("Cant find vendor dir: $path", 400);
	}

	public static function require_ui_file(String $template_name){ // Para extender

		foreach(\LOBBY::generate_paths("ui", sdir($template_name, "$template_name.php")) as $filename)
			if(file_exists($filename))
				return require_once $filename;

		throw new \Mistake(sprintf("Can't load template %s", $template_name), 400);
	}

	public static function require_tpl_file(String $template_name){ // Para instanciar

		foreach(\LOBBY::generate_paths("ui", $template_name . ".php") as $filename)
			if(file_exists($filename)){
				require_once $filename;
				return $filename;
			}

		throw new \Mistake(sprintf("Can't load template %s", $template_name), 400);
	}

	public static function generate_paths(String $type, String $tail = '') : Array {
		switch($type){
			case 'modules'	: return [sdir(__MODULES__	, $tail), sdir(__HOME__, $type, $tail)];
			case 'ui'		: return [sdir(__UI__		, $tail), sdir(__HOME__, $type, $tail)];
			case 'vendor'	: return [sdir(__VENDOR__	, $tail), sdir(__HOME__, $type, $tail)];
		}
	}

}