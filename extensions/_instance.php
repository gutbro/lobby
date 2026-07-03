<?php // «
/*

function Instance(String $path){
	return instance__($path, "class", "");
}

function Instapi(String $path){
	return instance__($path, "api", "api_");
}

function Instable(String $path) {
	return instance__($path, "table", "tables\\", "tables");
}

function Tables(String $path) {
	return instance__($path, "table", "tables\\");
}

function instance__(String $path, String $prefix, String $class_prefix = "", String $folder_name = "class"){
	try {

		$path = str_replace("\\", "/", $path);
		$pieces = explode("/", $path);
		$name = array_pop($pieces);

		// First one only
		$args = func_get_args();
		array_shift($args);

		$filename = $prefix . "." . strtolower($name) . ".php";
		$classname = implode("\\", $pieces) . "\\" . $class_prefix . $name;

		// Añade al inicio y al final
		array_unshift($pieces, __MODULES__);
		array_push($pieces, $folder_name, $filename);
		$path = sdir($pieces);

		if(!file_exists($path)) {
			$db = debug_backtrace()[1];
			throw new \Exception("Archivo no encontrado: $path ($db[file] : $db[line])");
		}

		require_once $path;

		if(!class_exists($classname)) {
			$db = debug_backtrace()[1];
			throw new \Exception("Clase no encontrada: $classname ($db[file] : $db[line])");
		}

		return (new $classname(...$args));
	
	} catch(\Exception $e){
		ªªª($e->getMessage());
	}
}
*/