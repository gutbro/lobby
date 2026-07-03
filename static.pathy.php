<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC PATHY CLASS
//
// ##################################################

class PATHY {

	public static function make_if_missing(String $path, Int $mode = 0777) : String {
		$created_path = "";
		$pieces = explode(DIRECTORY_SEPARATOR, $path);
		foreach($pieces as $i => $directory){
			if($directory === '') continue;
			// Si es letra de unidad (C:, D:, etc.)
			if(preg_match('/^[A-Z]:$/i', $directory)){
				$created_path = $directory . DIRECTORY_SEPARATOR;
				continue;
			}
			$created_path .= $directory . DIRECTORY_SEPARATOR;
			if(!is_dir($created_path)) mkdir($created_path, $mode);
		}
		return $path;
	}

}