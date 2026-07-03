<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC STOP CLASS
//
// ##################################################

class STOP {
	public static $it = false;

	public static $debug__ = [];

	public static function ºadd($mix){
		self::$debug__[] = $mix;
	}

	public static function ºall(){
		ººº(self::$debug__);
	}
}