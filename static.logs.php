<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC LOGS CLASS
//
// ##################################################

class LOGS {

	private static $base_dir = __HOME__ . "/logs/";

	public static function set(String $filename, String $content) : Bool {
		return self::save($filename, $content);
	}

	public static function append(String $filename, String $content) : Bool {
		return self::save($filename, $content, true);
	}


	private static function save(String $filename, String $content, Bool $append = false) : Bool {
		\PATHY::make_if_missing(self::$base_dir);

		return file_put_contents(self::$base_dir . $filename . ".log", $content . PHP_EOL, $append ? FILE_APPEND : 0);
	}

}