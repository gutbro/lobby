<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC RENDER CLASS
//
// ##################################################

class RENDER {

	private static $data = [];

	private static $javascript = [];
	private static $stylesheet = [];
	private static $inline_javascript = [];

	private static $mustache_instance;

	private static $hooks = [];
	private static $helper_hooks = [];


	// GETTER/SETTER

	public static function data($var = "", $value = null, Bool $append = false){
		switch(true){
			// All data
			case !$var	: return self::$data;

			// Set paired data
			case is_array($var):
				foreach($var as $key => $value){
					self::$data[$key] = $value;
				}
				return self::$data;

			// Append to existing
			case !is_null($value) && $append:
				if(!isset(self::$data[$var]))
					self::$data[$var] = [];
				if(!is_array(self::$data[$var]))
					self::$data[$var] = [self::$data[$var]];
				return self::$data[$var][] = $value;

			// Replace current
			case !is_null($value)	: return self::$data[$var] = $value;

			// Return index
			default					: return isset(self::$data[$var]) ? self::$data[$var] : null;
		}
	}

	private static function prepare_data(Array $data_object, Array $lang) : Array {

		// ##################################################
		// PAGE MANDATORY META DATA
		$indexes = [
			"title"			=> "",
			"description"	=> "",
			"image"			=> "",
			"canonical"		=> "",
			"keywords"		=> [],
		];

		$meta_data = array_proto(array_keys($indexes), array_extend($indexes, $data_object));
		$meta_data["title"] = sanitize($meta_data["title"]);
		$meta_data["description"] = sanitize($meta_data["description"], 250);

		// ##################################################
		// LANG OF VIEW
		$data_object = array_proto(["title", "description"], $lang + $data_object) + ["lang" => $lang] + $data_object;

		return [
			"_site_"	=> \LOBBY::data() + ["year" => date("Y")],
			"_page_"	=> $meta_data,
		] + $data_object;
	}


	// RENDER A FULL HTML OUTPUT
	public static function html(?String $tpl_name, String $view_name, Array $data_object = [], ?String $lang_path = null){
		try {

			$caller_module = new ModuleRequest(debug_backtrace()[0]["file"]);

			self::data(self::prepare_data($data_object, \LANG::get_api(($lang_path ?? $caller_module->name) . '\\' . $view_name)));

			$template_handler = instance_tpl($tpl_name);

			\EVENTS::trigger("design", "prepare", $template_handler);

			// ##################################################
			// HELPERS

			self::$helper_hooks["stylesheet"] = self::print_stylesheet();
			self::$helper_hooks["javascript"] = self::print_javascript();
			self::$helper_hooks["inline_javascript"] = self::print_inline_javascript();

			self::get_mustache_instance()->handler->addHelper("page___"	, fn() => self::parse($caller_module->dir, $view_name));
			self::get_mustache_instance()->handler->addHelper("hooks"	, self::$helper_hooks);
			self::get_mustache_instance()->handler->addHelper("widgets"	, \WIDGETS::get_helpers());

			// ##################################################
			// RENDER

			header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
			header("Cache-Control: post-check=0, pre-check=0", false);
			header("Pragma: no-cache");

			die(self::parse($template_handler->dir, $template_handler->name));

		} catch(\Exception $e) {
			ªªª($e->getMessage(), $e->getFile(), $e->getLine(), array_map(function($i){return "$i[file] : $i[line] ($i[function])";}, $e->getTrace()));
		}
	}

	public static function parse(String $template_path, String $template_name, ?Array $data_object = null) : String {
		return self::get_mustache_instance()->parse($template_path, $template_name, array_merge(self::data(), $data_object ?? []));
	}

	public static function error(Int $code, ?String $title = null, ?String $msg = null){

		$errors = [
			404 => ["code" => "Not Found", "title" => "Error 404", "msg" => "La página solicitada no existe."],
			403 => ["code" => "Forbidden", "title" => "Error 403", "msg" => "Acceso restringido."],
			/*400 => ["code" => "Bad Request", "title" => "Error 400", "msg" => ""],
			401 => ["code" => "Unauthorized", "title" => "Error 401", "msg" => ""],
			402 => ["code" => "Payment Required", "title" => "Error 402", "msg" => ""],
			403 => ["code" => "Forbidden", "title" => "Error 403", "msg" => ""],
			404 => ["code" => "Not Found", "title" => "Error 404", "msg" => ""],
			405 => ["code" => "Method Not Allowed", "title" => "Error 405", "msg" => ""],
			406 => ["code" => "Not Acceptable", "title" => "Error 406", "msg" => ""],
			407 => ["code" => "Proxy Authentication Required", "title" => "Error 407", "msg" => ""],
			408 => ["code" => "Request Timeout", "title" => "Error 408", "msg" => ""],
			409 => ["code" => "Conflict", "title" => "Error 409", "msg" => ""],
			410 => ["code" => "Gone", "title" => "Error 410", "msg" => ""],
			411 => ["code" => "Length Required", "title" => "Error 411", "msg" => ""],
			412 => ["code" => "Precondition Failed", "title" => "Error 412", "msg" => ""],
			413 => ["code" => "Request Entity Too Large", "title" => "Error 413", "msg" => ""],
			414 => ["code" => "Request-URI Too Long", "title" => "Error 414", "msg" => ""],
			415 => ["code" => "Unsupported Media Type", "title" => "Error 415", "msg" => ""],
			416 => ["code" => "Requested Range Not Satisfiable", "title" => "Error 416", "msg" => ""],
			417 => ["code" => "Expectation Failed", "title" => "Error 417", "msg" => ""],
			418 => ["code" => "I'm a teapot", "title" => "Error 418", "msg" => ""],
			422 => ["code" => "Unprocessable Entity", "title" => "Error 422", "msg" => ""],
			423 => ["code" => "Locked", "title" => "Error 423", "msg" => ""],
			424 => ["code" => "Failed Dependency", "title" => "Error 424", "msg" => ""],
			425 => ["code" => "Unassigned", "title" => "Error 425", "msg" => ""],
			426 => ["code" => "Upgrade Required", "title" => "Error 426", "msg" => ""],
			428 => ["code" => "Precondition Required", "title" => "Error 428", "msg" => ""],
			429 => ["code" => "Too Many Requests", "title" => "Error 429", "msg" => ""],
			431 => ["code" => "Request Header Fileds Too Large", "title" => "Error 431", "msg" => ""],
			449 => ["code" => "Unknown", "title" => "Error 449", "msg" => ""],
			451 => ["code" => "Unavailable for Legal Reasons" "title" => "Error 451", "msg" => ""],*/
		];

		// SET HEADER RESPONSE
		if(is_numeric($code)){
			header($_SERVER["SERVER_PROTOCOL"] . " " . $code . " " . $errors[$code]["code"]);
			$title = $errors[$code]["title"];
			$msg = $errors[$code]["msg"];
		}

		// \RENDER ERROR PAGE
		self::html("err0r", "", [
			"title"	=> $title,
			"msg"	=> $msg,
		]);
	}

	private static function get_mustache_instance(){
		return self::$mustache_instance = self::$mustache_instance ?? (new MustacheInstance);
	}



	// PREPARE FOR USE

	public static function prepare_hook(String $name, Callable|String $template, Int $priority = 50) : String {

		// Append hook on stack
		self::$hooks[$name][$priority][] = is_callable($template) ? self::ob_get($template) : $template;

		// Render the template when called from .mustache template
		self::$helper_hooks[$name] = function()use($name){
			$output = "";

			if(isset(self::$hooks[$name])){
				ksort(self::$hooks[$name]);
				foreach(self::$hooks[$name] as $hook_array){ // Loops by priority
					foreach($hook_array as $hook_string){ // Loops priority, gets string
						$output .= self::parse("", is_callable($hook_string) ? self::ob_get($hook_string) : $hook_string);
					}
				}
			}
			

			return $output;
		};

		return true;
	}

	public static function prepare_stylesheet(...$args) : Bool {
		// Assign by priority
		foreach($args as $s){

			$url = is_array($s) ? $s[0] : $s;
			$prior = is_array($s) ? $s[1] : 50;

			self::$stylesheet[$prior][] = (stripos($url, 'http') === 0 ? $url : __ASSETS__ . $url) . "?v=" . \LOBBY::data("version");
		}

		return true;
	}

	public static function prepare_javascript(...$args) : Bool {
		// Assign by priority
		foreach($args as $s){

			$url = is_array($s) ? $s[0] : $s;
			$prior = is_array($s) ? $s[1] : 50;

			self::$javascript[$prior][] = (stripos($url, 'http') === 0 ? $url : __ASSETS__ . $url) . "?v=" . \LOBBY::data("version");
		}

		return true;
	}

	public static function prepare_inline_javascript(String|Callable $closure, Int $priority = 50) : Bool {

		self::$inline_javascript[$priority][] = $closure;

		return true;
	}

	public static function instance_javascript_once(String $script, $params = null, ?String $instance = null) : bool {
		$script = self::get_namespaced_file($script);

		$params = $params ? json_encode($params) : "";
		self::prepare_javascript($script["path"]);
		self::prepare_inline_javascript(sprintf("\r\n<script>$(e=>(typeof window.%s == \"undefined\") && (window.%s = new %s(%s)));</script>\r\n", $script["instance"], $script["instance"], $script["classname"], $params));

		return true;
	}

	public static function instance_javascript(String $script, $params = null, ?String $instance = null) : bool {
		$script = self::get_namespaced_file($script);

		$params = $params ? json_encode($params) : "";
		self::prepare_javascript($script["path"]);
		self::prepare_inline_javascript(sprintf("\r\n<script>$(e=>window.%s = new %s(%s));</script>\r\n", $script["instance"], $script["classname"], $params));

		return true;
	}


	private static function get_namespaced_file(String $path) : Array {
		$script = explode("/", str_replace("\\", "/", $path));

		if(reset($script)[0] === "ui") {

			return [];

		} else {
			$modulename = array_shift($script);
			$classname = array_pop($script);
			$split = preg_split('/(?=[A-Z])/', $classname);
			$filename = strtolower(implode("-", $split));
			$instance = implode("", array_map("ucfirst", $split));

			$path = fdir("modules", $modulename, "assets", "js", fdir($script) . $filename . ".js");

			return [
				"path"		=> $path,
				"classname"	=> $classname,
				"instance"	=> $instance
			];
		}
	}



	// HELPERS (PRINTERS)

	private static function print_javascript() : String {
		ksort(self::$javascript);
		$yet = [];
		$output = "";

		foreach(self::$javascript as $j){
			foreach($j as $i){
				if(!in_array($i, $yet)){
					$output .= "<script type=\"text/javascript\" src=\"$i\"></script>\r\n\t\t";
					$yet[] = $i;
				}
			}
		}

		return "\r\n\t\t<!-- ### JAVASCRIPT ### -->\r\n\t\t" . $output . "\r\n\r\n";
	}

	private static function print_stylesheet() : String {
		ksort(self::$stylesheet);
		$yet = [];
		$output = "";

		foreach(self::$stylesheet as $j){
			foreach($j as $i){
				if(!in_array($i, $yet)){
					$output .= "<link rel=\"stylesheet\" type=\"text/css\" href=\"$i\" />\r\n\t\t";
					$yet[] = $i;
				}
			}
		}

		return "\r\n\t\t<!-- ### STYLESHEET ### -->\r\n\t\t" . $output . "\r\n\r\n";
	}

	private static function print_inline_javascript() : String {
		ksort(self::$inline_javascript);
		$output = "";

		foreach(self::$inline_javascript as $level)
			foreach($level as $callable)
				$output .= is_callable($callable) ? self::ob_get($callable) : $callable;

		return $output;
	}




	public static function code(Int $code = 200){
		return http_response_code($code);
	}

	public static function json($data, Int $code = 200){
		header('Content-Type: application/json; charset=utf-8');
		http_response_code($code);
		die(json_encode($data));
	}


	private static function ob_get(Callable $callable) : String {
		ob_start();
		$callable();
		return ob_get_clean();
	}
}