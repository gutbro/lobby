<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC TIMER CLASS
//
// ##################################################

class timer {
	private static $start = 0;
	private static $lapses = [];

	public static function start() : Int {
		return self::$start = microtime(true);
	}

	public static function lapse(String $code = "") : Array {
		if(self::$start == 0) self::start();

		return self::$lapses[$code] = microtime(true) - self::$start;
	}

	public static function get_lapses() : Array {
		return $lapses;
	}
}