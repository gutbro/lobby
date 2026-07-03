<?php // «



function tempfile() : mixed {

	if(function_exists("tmpfile") && is_callable("tmpfile") && ((@$resource = tmpfile()) !== null)){
		return $resource;
	}
	else {
		$path = sdir(sys_get_temp_dir(), md5(time() . uniqid()));

		$resource = fopen($path, "w");

		register_shutdown_function(fn() => unlink($path));

		return $resource;
	}
}


function sdir(...$a){
	return implode(DIRECTORY_SEPARATOR, array_map_filter(fn($i) => trim($i ?? "", '\\'), is_array(func_get_arg(0)) ? func_get_arg(0) : func_get_args()));
}


function fdir(){
	return implode("/", array_map_filter(fn($i) => trim($i, '/'), is_array(func_get_arg(0)) ? func_get_arg(0) : func_get_args()));
}


/**
 * Resuelve una ruta bajo $base comparando cada segmento sin distinguir mayúsculas.
 * Útil en Linux cuando Instance/Instapi generan nombres en minúsculas pero el disco
 * conserva PascalCase (p. ej. class.bankservice.php → class.BankService.php).
 */
function ipath(String $base, ...$segments) : ?String {
	static $cache = [];

	$current = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $base), DIRECTORY_SEPARATOR);

	foreach ($segments as $segment) {
		$segment = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $segment);

		if ($segment === '' || $segment === '.') {
			continue;
		}

		$key = $current . "\0" . strtolower($segment);

		if (isset($cache[$key])) {
			$current = $cache[$key];
			continue;
		}

		$direct = $current . DIRECTORY_SEPARATOR . $segment;
		$resolved = null;

		if (file_exists($direct)) {
			$resolved = realpath($direct) ?: $direct;
		} elseif (is_dir($current)) {
			foreach (scandir($current) ?: [] as $entry) {
				if ($entry === '.' || $entry === '..') {
					continue;
				}
				if (strcasecmp($entry, $segment) === 0) {
					$candidate = $current . DIRECTORY_SEPARATOR . $entry;
					$resolved = realpath($candidate) ?: $candidate;
					break;
				}
			}
		}

		if ($resolved === null) {
			return null;
		}

		$cache[$key] = $resolved;
		$current = $resolved;
	}

	return $current;
}


function mime2ext(String $mime_type) : ?String {
    $extensions = [
		"image/jpeg"	=> "jpg",
		"image/jpg"		=> "jpg",
		"image/png"		=> "png",
		"image/bmp"		=> "bmp",
		"image/gif"		=> "gif"
	];

    return isset($extensions[$mime_type]) ? $extensions[$mime_type] : null;
}


// Glob con ordenamiento
function sglob(String $pattern, String $sorting = "desc") : Array {
    $files = glob($pattern);

    usort($files, function($a, $b)use($sorting){
        return $sorting == "desc" ? (filectime($b) <=> filectime($a)) : (filectime($a) <=> filectime($b));
    });

    return $files;
}