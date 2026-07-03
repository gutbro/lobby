<?php // «








class CACHET {


	public static function save(String $cache_path, String $content) : ?String {
		return file_put_contents(self::get_paths($cache_path), $content . PHP_EOL, FILE_APPEND) === false ? null : $content;
	}

	public static function get(String $cache_path) : ?String {
		return ($result = file_get_contents(self::get_paths($cache_path))) === false ? null : $result;
	}

	private static function get_paths(String $path) : String {
		$dir = sdir(__HOME__, "cache", $path);
		$path = pathinfo($dir, PATHINFO_DIRNAME);
		$file = pathinfo($dir, PATHINFO_BASENAME);

		\PATHY::make_if_missing($path);

		return $dir;
	}
}