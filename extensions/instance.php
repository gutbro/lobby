<?php // «

function Instance(String $path, ...$args){
	return instance__($path, $args, "class", "");
}

function Instapi(String $path, ...$args){
	return instance__($path, $args, "api", "api_");
}

function Instable(String $path, ...$args) {
	return instance__($path, $args, "table", "tables\\", "tables");
}

function Tables(String $path, ...$args) {
	return instance__($path, $args, "table", "tables\\");
}



function instance_tpl(?String $tpl_name){
	
	$namesp = \LOBBY::data("main_template");

	foreach([$tpl_name ?? $namesp, "qwerty"] as $tpl){
		$filename = \LOBBY::require_tpl_file(sdir($namesp, $tpl));

		if(!class_exists($classname = "\\{$namesp}\\{$tpl}")) throw new \Exception("Template {$tpl} doesn't exist", 404);

		return (new $classname)->set_dir($filename);
	}

	throw new \Mistake("Template not found: " . $tpl, 404);
}


function instance__(String $path, $args, String $prefix, String $class_prefix = "", String $folder_name = "class"){
	try {
		
		// Namespace
		$namespace = explode("/", str_replace("\\", "/", $path));

		// Último ítem
		$class_name = array_pop($namespace);
		

		$classname = implode("\\", $namespace) . "\\" . $class_prefix . $class_name;

		// Módulo es el primer ítem
		$module = array_shift($namespace);

		// Candidatos de archivo: convención histórica (minúsculas) y nombre literal del path
		$filename_stem = strtolower($class_name);
		$filenames = array_unique([
			$prefix . "." . $filename_stem . ".php",
			$prefix . "." . $class_name . ".php",
		]);

		$file_path = null;

		foreach ($filenames as $filename) {
			$candidate = ipath(__MODULES__, $module, $folder_name, ...array_merge($namespace, [$filename]));

			if ($candidate && is_file($candidate)) {
				$file_path = $candidate;
				break;
			}
		}

		if (!$file_path) {
			$dir = ipath(__MODULES__, $module, $folder_name, ...$namespace);
			if ($dir && is_dir($dir)) {
				$target = strtolower($filenames[0]);
				foreach (scandir($dir) ?: [] as $entry) {
					if ($entry === "." || $entry === "..") continue;
					if (strtolower($entry) === $target && is_file($dir . DIRECTORY_SEPARATOR . $entry)) {
						$file_path = $dir . DIRECTORY_SEPARATOR . $entry;
						break;
					}
				}
			}
		}

		if (!$file_path) {
			$db = debug_backtrace()[1];
			throw new \Mistake("Archivo no encontrado: " . sdir([__MODULES__, $module, $folder_name, ...$namespace, $filenames[0]]) . " ($db[file] : $db[line])", 400);
		}

		require_once $file_path;

		if(!class_exists($classname)) {
			$db = debug_backtrace()[1];
			throw new \Mistake("Clase no encontrada: $classname ($db[file] : $db[line])", 400);
		}

		// Al instanciar manda los argumentos
		$args = (array)$args;

		return $args ? (new $classname(...$args)) : (new $classname);

	} catch(\Mistake $e){
		ªªª($e->getMessage());
	}
}