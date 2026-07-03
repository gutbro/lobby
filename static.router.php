<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC ROUTER CLASS
//
// ##################################################

class ROUTER {

	private static $routes = [];
	private static $endpoints_protected = false;


	public static function initialize(){
		try {

			// Lee la configuración para manejar los paths
			$c = \CONFIGURATION::get("admin", "router")->get_data();
			if($c["protect_api_endpoints"]) self::protect_api_endpoints();
			if($c["protect_source"]) self::protect_source();
			if(1) self::force_https();
			if($c["force_non_www"]) self::force_non_www();
			self::kill_if_dead();

			// Itera sobre los archivos router.php, quienes llaman a ::listen para añadir los patrones a la lista
			foreach(\LOBBY::generate_paths("modules", sdir("*", "router.php")) as $path)
				foreach(glob($path) as $filename)
					if(\LOBBY::has_module(basename(dirname($filename))))
						require_once $filename;

			usort(self::$routes, fn($a, $b) => $b['priority'] <=> $a['priority']);

			foreach([
				array_filter(self::$routes, fn($r) => $r["method"] === _METHOD_),
				array_filter(self::$routes, fn($r) => is_null($r["method"])),
			] as $group){
				foreach($group as $route){
					if(($params = self::match($route["pattern"])) !== false){
						self::run($route, $params);
						return;
					}
				}
			}

			\RENDER::error(404);

		} catch (Exception $e) {
			ªªª($e->getMessage(), $e->getFile(), $e->getLine());
		}
	}
	
	private static function match(String $pattern) : Array|false {
		if(@preg_match($pattern, null) === false && \REQUEST::requested_url() == $pattern)
			return [];

		if(@preg_match($pattern, \REQUEST::requested_url(), $params)){
			unset($params[0]);
			return array_values($params);
		}

		return false;
	}

	private static function run($route, Array $params = []){
		if(self::$endpoints_protected && strpos(\REQUEST::requested_url(), "api/") !== false) \REQUEST::ajax_only();

		if(self::is_api_handler($route["closure"])){
			self::dispatch_api($route["closure"], $params);
		}

		elseif(is_callable($route["closure"])){
			call_user_func_array($route["closure"], $params);
		}

		else {

			if(file_exists($path = sdir($route["dirname"], "class", "class.router.php"))){
				$classname = "\\" . basename($route["dirname"]) . "\\Router";

				require_once $path;

				call_user_func_array([(new $classname), $route["closure"]], $params);
			}
		}

		throw new \Mistake("UNHANDLED ROUTER ERROR", 404);
	}

	private static function is_api_handler($handler) : Bool {
		return is_array($handler)
			&& count($handler) === 2
			&& is_string($handler[0])
			&& is_string($handler[1]);
	}

	private static function build_api_args(Array $params) : Array {
		return match(_METHOD_) {
			"get"                    => [...$params, $_GET],
			"post", "patch", "put"   => [...$params, _BODY_],
			default                  => $params,
		};
	}

	private static function dispatch_api(Array $handler, Array $params) : void {
		[$path, $method] = $handler;
		call_user_func_array([\Instapi($path), $method], self::build_api_args($params))->json();
	}

	private static function register(?String $method, String $pattern, Callable|String|Array $closure, Int $priority = 0){
		self::$routes[] = [
			"pattern"	=> $pattern,
			"closure"	=> $closure,
			"priority"	=> $priority,
			"method"	=> $method,
			"dirname"	=> realpath(dirname(debug_backtrace()[0]["file"]))
		];
	}

	private static function listen_method(String $method, String $pattern, Callable|String|Array $handler, Int $priority = 0){
		self::register($method, $pattern, $handler, $priority);
	}


	public static function listen(String $pattern, Callable|String|Array $closure, Int $priority = 0){
		self::register(null, $pattern, $closure, $priority);
	}

	public static function get(String $pattern, Callable|String|Array $handler, Int $priority = 0){
		self::listen_method("get", $pattern, $handler, $priority);
	}

	public static function post(String $pattern, Callable|String|Array $handler, Int $priority = 0){
		self::listen_method("post", $pattern, $handler, $priority);
	}

	public static function patch(String $pattern, Callable|String|Array $handler, Int $priority = 0){
		self::listen_method("patch", $pattern, $handler, $priority);
	}

	public static function put(String $pattern, Callable|String|Array $handler, Int $priority = 0){
		self::listen_method("put", $pattern, $handler, $priority);
	}

	public static function delete(String $pattern, Callable|String|Array $handler, Int $priority = 0){
		self::listen_method("delete", $pattern, $handler, $priority);
	}

	public static function redirect(?String $url = null, ?Int $code = null, ?Array $query = null){
		$url = "Location: " . self::build_query($url ?? __SITE__, $query ?? $_GET);
		$code ? header($url, true, $code) : header($url);
		die();
	}

	public static function fix_url(String $valid_url, Bool $keep_get_query = true){
		if(\REQUEST::current_url(!$keep_get_query) != $valid_url){

			// Saves on the log
			\LOGS::append("redirections", "301 " . date(DATE_RFC2822) . " From: " . \REQUEST::current_url() . ", to: " . $valid_url . " (in " . (__INCOMING__) . ")");

			// Redirects
			self::redirect($valid_url, 301);
		}
	}


	public static function build_query(String $base_url, Array $query = []) : String {
		return $base_url . (!empty($query) ? ("?" . http_build_query($query)) : "");
	}

	public static function remove_query(String $base_url) : String {
		$parsed = parse_url($base_url);
		return $parsed['scheme'] . '://' . $parsed['host'] . $parsed['path'];
	}


	public static function protect_source(){
		if(preg_match("/^modules(?:\/(?:(?:[^\/]+)\/?(?:(?!assets)[^\/]+\/?)?)?)?/", \REQUEST::requested_url())) \RENDER::error(403);
	}

	public static function force_non_www(){
		if(substr($_SERVER['HTTP_HOST'], 0, 4) === 'www.') die(header('Location: http' . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on' ? 's' : '') . '://' . substr($_SERVER['HTTP_HOST'], 4) . $_SERVER['REQUEST_URI']));
	}

	public static function force_https(){
		if(!(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on')) die(header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']));
	}

	public static function protect_api_endpoints(Bool $protect = true) : Bool {
		return self::$endpoints_protected = (bool)$protect;
	}

	public static function kill_if_dead(){
		register_shutdown_function(function() {
			$error = error_get_last();
			if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
				if (!headers_sent()) {
					http_response_code(499);
				}
			}
		});
	}

}