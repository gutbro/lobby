<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC REQUEST CLASS
//
// ##################################################

class REQUEST {

	private static $handler;


	// "CONSTRUCTOR"

	public static function initialize(){
		define("_METHOD_", strtolower($_SERVER["REQUEST_METHOD"]));

		switch(self::method()){
			case "post"		: self::is_json() ? self::handle_json_body() : self::handle_php_body(); break;
			case "get"		: self::handle_get_body(); break;
			case "put"		:
			case "patch"	:
			case "delete"	: self::is_json() ? self::handle_json_body() : self::handle_http_verb(); break;
		}
	}

	private static function is_json() : Bool {
		$headers = self::headers();
		$content_type = @$headers["Content-Type"] ?: "";
		$content_type = strtolower($content_type);
		return strpos($content_type, "application/json") === 0;
	}



	// ##################################################
	// HANDLERS FOR DISTINCT BODIES RECEIVED

	private static function handle_get_body(): Array {
		// Convierte "boleanos" en bool
		define("_BODY_", array_map(fn($v) => is_array($v) ? $v : (in_array(strtolower($v), ['true','false']) ? filter_var($v, FILTER_VALIDATE_BOOLEAN) : $v), $_GET));
		define("_FILES_", $_FILES);

		return _BODY_;
	}

	private static function handle_php_body() : Array {
		define("_BODY_", $_POST);
		define("_FILES_", $_FILES);

		return _BODY_;
	}

	private static function handle_json_body() : Array {
		define("_BODY_", json_decode(file_get_contents('php://input'), true));
		define("_FILES_", $_FILES);

		return _BODY_;
	}

	private static function handle_http_verb() : Array {
		self::$handler = (new RequestHandler); // Keeping reference prevents file deletion
		$handled = self::$handler->form_body();

		define("_BODY_", $handled["body"] ?? []);
		define("_FILES_", $handled["files"] ?? []);

		return _BODY_;
	}



	// GETTERS

	public static function method() : String {
		return _METHOD_;
	}

	public static function requested_url() : String {
		return @$_SERVER["REDIRECT_ORIGINAL_URI"] ?: "";
	}

	public static function current_url(Bool $keep_query = true) : String {
		$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == "on" ? 'https://' : 'http://';

		return $protocol . $_SERVER["HTTP_HOST"] . ($keep_query ? $_SERVER["REQUEST_URI"] : parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH));

		$escaped_link = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');

		return $escaped_link;
	}

	public static function url(Bool $keep_query = true) : String {
		return self::current_url($keep_query);
	}

	public static function incoming_url() : ?String {
		return @$_SERVER["HTTP_REFERER"] ?: null;
	}

	public static function ipv4() : String {
		return in_array("REMOTE_ADDR", array_keys($_SERVER)) && $_SERVER["REMOTE_ADDR"] != "::1" ? $_SERVER["REMOTE_ADDR"] : "0.0.0.0";
	}

	public static function ipv6() : String {
		return in_array("HTTP_X_FORWARDED_FOR", array_keys($_SERVER)) && $_SERVER["HTTP_X_FORWARDED_FOR"] != "::1" ? $_SERVER["HTTP_X_FORWARDED_FOR"] : "0.0.0.0";
	}

	public static function is_ajax() : Bool {
		return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
	}


	// HEADERS/BODY/ATTACHED FILES

	public static function headers() : Array {
		return getallheaders();
	}

	public static function body(?String $key = null) {
		return (!is_null($key) ? (isset(_BODY_[$key]) ? _BODY_[$key] : null) : _BODY_);
	}

	public static function files(?String $filename = null) {
		return $filename ? (isset(_FILES_[$filename]) ? _FILES_[$filename] : null) : _FILES_;
	}



	// DENIERS

	public static function ajax_only(Int $error = 403) : Bool {
		if(!self::is_ajax()) \RENDER::error($error);

		return true;
	}

	public static function internal_only(Int $error = 403) : Bool {
		if($_SERVER['HTTP_REFERER'] != \LOBBY::data("url")) \RENDER::error($error);

		return true;
	}

}