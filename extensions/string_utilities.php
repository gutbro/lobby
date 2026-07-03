<?php // «



function replace_nbsp($str){
	return str_replace("\xC2\xA0", " ", $str);
}


function sanitize_utf8(String|Array $dat){
	if(is_string($dat)){
		return mb_convert_encoding($dat, 'UTF-8', 'UTF-8');
	} elseif(is_array($dat)){
		$ret = [];
		foreach($dat as $i => $d){
			$ret[$i] = sanitize_utf8($d);
		}
		return $ret;
	} else{
		return $dat;
	}
}


function mb_ucfirst(String $st, String $enc = "utf8") : String {
	$first = mb_substr($st, 0, 1, $enc);
	$left = mb_substr($st, 1,strlen($st),$enc);
    return mb_strtoupper($first, $enc) . mb_strtolower($left, $enc);
}


function dash_url($str) {

	if (is_array($str)) {
		foreach($str as $key => $item){
			$str[$key] = dash_url($item);
		}
	}
	else {
		$str = lower($str);
		$str = remove_accents($str);
		$str = preg_replace("/[^A-Za-z0-9 -]\./", "", $str);
		$str = str_replace(["+", "_"], ["-", "-"], urlencode($str));
	}
	// DEPRECATED MULTIBYTE/WP NON GLOBAL METHOD
		// // Multi-byte Lowercase
		// $str = mb_convert_case($str, MB_CASE_LOWER, "UTF-8");

		// // Removes accents
		// $str = strip_accents($str);
		// $str = preg_replace("/[^A-Za-z0-9 -]/", "", $str);

		// // Replaces special characters, and + to -
		// $str = str_replace("+", "-", urlencode($str));
		// $str = str_replace(".", "", $str);
		// $str = str_replace("_", "-", $str);
	// }

	// Returns replaced
	return $str;
}

function undash_url($str){

	// Multi-byte Lowercase
	//$str = mb_convert_case($string, MB_CASE_LOWER, "UTF-8");

	// Removes accents
	//$str = strip_accents($str);

	// Replaces special characters, and + to -
	if(is_array($str)){
		foreach($str as $key => $val){
			$str[$key] = str_replace("-", " ", $val);
		}
	}
	else{
		$str = str_replace("-", " ", $str);
	}

	// Returns replaced
	return $str;
}

function lower($str){
	return mb_convert_case($str, MB_CASE_LOWER);
}

function upper($str){
	return mb_convert_case($str, MB_CASE_UPPER);
}

// [!] Muted because of Male/Female characters
function strip_accents(String $string) : String {
	// [OLD ONE:] return @str_replace(["'","~","`","´", '"'], "", iconv('UTF-8','ASCII//TRANSLIT',$string));
	return remove_accents($string);
}


function wrap(String $begin, String|Array $text, String $end) : String|Array {

	if(is_array($text)){
		foreach($text as &$value){
			$value = wrap($begin, $value, $end);
		}
	} else {
		return $begin . $text . $end;
	}

	return $text;
}


function zerofill(Int|String $int, Int $length) : String {
	return str_pad($int, $length, "0", STR_PAD_LEFT);
}





function random(Int $length) : String {
    $charset = "ABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890";

	if($length > strlen($charset)) throw new \Mistake("Can't generage random combination larger than charset", 400);

    return substr(str_shuffle($charset), 0, $length);
}



/**
 * Extrae la subcadena contenida entre dos delimitadores dentro de un string.
 *
 * @param string $str   Cadena de entrada donde se realizará la búsqueda.
 * @param string $start Subcadena que marca el inicio del fragmento a extraer.
 * @param string $end   Subcadena que marca el final del fragmento a extraer.
 *
 * @return string|false Subcadena encontrada entre $start y $end, o false si no se encuentran los delimitadores.
 */
function subsearch(String $str, String $start, String $end) : ?String {
	if(($start_pos = strpos($str, $start)) === false) return null;
	$start_pos += strlen($start);
	if(($end_pos = strpos($str, $end, $start_pos)) === false) return null;
	return substr($str, $start_pos, $end_pos - $start_pos);
}



/**
 * Divide un string en un array usando un carácter separador,
 * eliminando espacios en blanco alrededor de cada elemento y descartando elementos vacíos.
 *
 * @param string $string  El string a dividir.
 * @param string $char    Carácter separador. Por defecto ','.
 *
 * @return array Array de elementos no vacíos, ya recortados.
 */
function commasplit(?String $string, String $char = ",") : Array {
	return array_values(array_filter(array_map("trim", explode($char, $string ?? ""))));
}



function implodeAmpersant(Array $array, String $symbol = "&", String $comma = ",", ?Int $max = null, String $max_symbol = "more"){
	if(!is_null($max)){
		$ar = array_slice($array, 0, $max);
		$left = count($array) - count($ar);
	} else {
		$ar = $array;
	}

	if(isset($left) && $left){
		$last = "$left $max_symbol";
	} else {
		$last = array_pop($ar);
	}

	$string = count($ar) ? (implode(", ", $ar) . " $symbol " . $last) : $last;

	return "$string";
}


function sanitize(String $string, ?Int $max = null) : String {

	$string = str_replace(["\r", "\n", "&amp;"], [' ', ' ', '&'], htmlspecialchars($string, ENT_QUOTES));

	return $max ? mb_substr($string, 0, $max) : $string;
}