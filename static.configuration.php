<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC CONFIGURATION CLASS
//
// ##################################################

class CONFIGURATION {

	public static function save(String $module, String $config_file, $data = []) : \lobby\configuration_file {
		return self::get_instance($module, $config_file)->save($data);
	}

	public static function get(String $module, String $config_file) {
		return self::get_instance($module, $config_file)->get();
	}

	private static function get_instance(String $module, String $config_file) : \lobby\configuration_file {

		foreach(\LOBBY::generate_paths("modules", sdir($module, "config", "config.$config_file.php")) as $filename)
			if(file_exists($filename)){
				require_once $filename;
				$classname = "\\$module\\config_$config_file";
				return new $classname();
			}

		throw new \Mistake(sprintf("Config file not found: %s / %s", $module, $config_file), 400);
	}

}