<?php // «


// Toma los valores de b por defecto y los reemplaza con los existentes en a
function array_extend(Array $a, Array $b, Bool $clearinvalid = false) : Array {
	$c = $b;

	foreach($a as $k => $v)
		$c[$k] = (is_array($v) && isset($b[$k]) && is_array($b[$k])) ? (array_extend($v, (isset($b[$k]) ? $b[$k] : $v))) : ((isset($b[$k]) && ($clearinvalid ? !empty($b[$k]) : true)) ? $b[$k] : $v);

    return $c;
}

// Devuelve los keys del arr ordenados
function array_proto(Array $keys, Array $arr) : Array {
	$result = [];

	foreach($keys as $k)
		$result[$k] = $arr[$k] ?? null;

	return $result;
}

/**
 * Extrae un subconjunto de elementos de un arreglo basándose en las claves indicadas.
 *
 * Devuelve un nuevo arreglo que contiene solo las claves especificadas en `$keys`.
 * Si alguna clave no existe en `$arr`, se incluirá con valor `null`.
 *
 * @param array $arr Arreglo original del cual se extraerán los valores.
 * @param array $keys  Lista de claves que se desean conservar en el resultado.
 *
 * @return array Arreglo asociativo con solo las claves solicitadas (faltantes con valor null).
 *
 */
function array_only(Array $arr, ...$keys): Array {
	return array_intersect_key($arr, array_flip(is_array($keys[0]) ? $keys[0] : $keys));
}

// Devuelve solamente las columnas seleccionadas
function array_columns(Array $arr, ...$col_names) : Array {
	return array_map(fn($i) => array_only($i, is_array($col_names[0]) ? $col_names[0] : $col_names), $arr);
}


// Excava por los elementos como columnas
function array_dig(Array $arr, ...$columns) : ?Array {

	foreach($columns as $column)
		$arr = array_column($arr, $column);

	return $arr;
}





// Unifica dos columnas
function merge_columns(...$columns) : Array {
	$result = [];

	if(count($columns)){
		// Loop through first one, take its key
		foreach($columns[0] as $key => $data){
			$result[$key] = [];
			// Fills generated array with every column key
			foreach($columns as $column){
				$result[$key][] = $column[$key];
			}
		}
	}

	return $result;
}

// Combina los datos
function combine_columns(Array $array_model) : Array {
	$result = [];

	$keys = array_keys($array_model);

	if(count($array_model)){
		// Loop down first column
		foreach($array_model[$keys[0]] as $key => $value){
			$_result = [];
			foreach($array_model as $i => $columns){
				$_result[$i] = $columns[$key];
			}
			$result[] = $_result;
		}
	}

	return $result;
}







// ##################################################
// OPERACIONES INDEXADAS


/**
 * Reindexa un array de arrays u objetos usando los valores de una columna específica como claves.
 *
 * @param array        $arr         Array de entrada a reindexar.
 * @param string|int   $column_name Nombre o índice de la columna cuyos valores serán usados como claves.
 *
 * @return array Array reindexado usando los valores de la columna especificada como claves.
 *               Devuelve un array vacío si el array de entrada está vacío o si la columna no existe.
 */
function index_by(Array $arr, String|Int $key_column) : Array {

	if(empty($arr) || empty($keys = array_column($arr, $key_column))) return [];

	return array_combine($keys, $arr);
}

// Coloca como key el valor de una columna y como value el valor de otra
function index_value(Array $arr, $key_column, $value_column, $conflict_solve_method = "replace") {
	if(!is_array($arr) || (is_array($arr) && empty($arr))) return [];
	
	$ret = [];
	$multiple_values = is_array($value_column);
	foreach($arr as $ad){
		if($multiple_values){
			foreach($value_column as $vc){
				if($conflict_solve_method == "replace"){
					@$ret[$ad[$key_column]][$vc] = $ad[$vc];
				} elseif($conflict_solve_method == "sum"){
					@$ret[$ad[$key_column]][$vc] += $ad[$vc];
				}
			}
		} else {
			if($conflict_solve_method == "replace"){
				@$ret[$ad[$key_column]] = $ad[$value_column];
			} elseif($conflict_solve_method == "sum"){
				@$ret[$ad[$key_column]] += $ad[$value_column];
			}
		}
	}
	return $ret;
}

// Coloca una columna como key y la suma de otras como value
function index_sum(Array $arr, String|Int $key_column, Array $value_sum_columns) : Array {
	$result = [];

	foreach($arr as $a)
		$result[$a[$key_column]] = array_sum(array_intersect_key($a, array_flip($value_sum_columns)));

	return $result;
}

// Agrupa elementos de un array de acuerdo a una columna
function group_by(Array $arr, String|Int $key_column, Bool $preserve_keys = true) : Array {
	$result = [];

	foreach($arr as $value)
		$result[$value[$key_column]][] = $value;

	return $preserve_keys ? $result : array_values($result);
}




// ##################################################
// ORDENAMIENTO

// Ordena los elementos de un array según una columna
function order_by(Array $arr, String|Int $column_name) : Array {

	usort($arr, fn($a, $b) => $a[$column_name] <=> $b[$column_name]);

	return $arr;
}

// Ordena el array según sus keys
function array_sort_keys(Array $keys, Array $arr) : Array {
	return array_replace(array_flip($keys), $arr);
}

// Ordena un array [z,x,y,a,b] || [ASC|DESC]
function sort_by_criteria(Array &$arr, Array $criteria) : Array {
	usort($arr, function($a, $b)use($criteria){
		$comparison = [];

		// Generate "comparison" array for each of both items
		foreach(["_a" => $a, "_b" => $b] as $k => $level){
			$$k = [];
			foreach($criteria as $key => $crit){
				if(isset($level[$key])){ // If property applies on items
					switch(true){
						case is_string($crit) && in_array(strtolower($crit), ["asc", "desc"])	: $$k[] = $level[$key]; break;
						case is_array($crit)													: $pos = array_search(strtoupper($level[$key]), array_map("strtoupper", $criteria[$key])); if(is_numeric($pos)) $$k[] = $pos; break;
					}
				}
			}
		}

		return $_a <=> $_b;
	});

	return $arr;
}




// ##################################################
// MAPEO

// Mapea usando keys y values
function array_map2(callable $callback, Array $arr, bool $preserve_keys = true) {
    $result = [];

    foreach($arr as $key => $value)
		$result[$preserve_keys ? $key : count($result)] = $callback($key, $value);

    return $result;
}

// Mapea usando los keys del array
function array_map_keys(Callable $callback, Array $arr, Bool $preserve_keys = true) : Array {

	return $preserve_keys ?
		array_combine(array_keys($arr), array_map($callback, $arr, array_keys($arr))) :
		array_map($callback, $arr, array_keys($arr));
}


function array_map_with_keys(Callable $callback, Array $arr) : Array {
    $result = [];

    foreach($arr as $key => $value){
        [$newKey, $newValue] = $callback($key, $value);
        $result[$newKey] = $newValue;
    }

    return $result;
}

/**
 * Aplica un callback a cada elemento de un array y devuelve un nuevo array
 * solo con los resultados que no sean null.
 *
 * @param callable $callback   Función que se aplicará a cada elemento del array.
 *                             Debe retornar el valor transformado o null para omitirlo.
 * @param array    $arr        Array de entrada a procesar.
 * @param bool     $preserve_keys  Si es true, preserva las claves originales del array;
 *                                si es false, reindexa numéricamente el array resultante.
 *
 * @return array Array con los valores retornados por el callback que no sean null.
 */
function array_map_filter(Callable $callback, Array $arr, Bool $preserve_keys = true) : Array {
	$result = [];

	foreach($arr as $k => $i)
		if(!is_null($response = $callback($i)))
			$result[$preserve_keys ? $k : count($result)] = $response;

	return $result;
}





// ##################################################
// PRIMERO Y ULTIMO

// Devuelve el primer elemento (sin importar index o keys)
function first(?Array $data){
	return is_array($data) ? @array_values($data)[0] : null;
}

function last(?Array $data){
	return is_array($data) ? array_values($data)[count($data) - 1] : null;
}




// ##################################################
// ELIMINAR VALORES

// Elimina el elemento indicado
function arr_del_val(Array &$array, $value) : Array {
	if(($key = array_search($value, $array)) !== false) {
		unset($array[$key]);
	}

	return $array;
}

// Elimina un valor del array
function remove_value(Array $arr, $value, Bool $preserve_keys = true) : Array {
	$result = array_diff($arr, is_array($value) ? $value : [$value]);

	return $preserve_keys ? $result : array_values($result);
}

// Elimina todas las veces que aparezca
function remove_all_occurrences(Array $arr, $value, Bool $preserve_keys = false) : Array {
	$result = array_filter($arr, fn($v) => $v !== $value);

    return $preserve_keys ? $result : array_values($result);
}






// Recibe a y b, devuelve 0 = a!b, 1 = ab, 2 = !ab
function array_join(Array $a, Array $b) : Array {

	$left = [];
	$right = [];
	$both = [];

	if(is_array($a)){
		foreach($a as $key => $a_) {
			if(in_array($a_, $b)) {
				$both[$key] = $a_;
			}
			else {
				$left[$key] = $a_;
			}
		}
	}

	$handler = array_merge(is_array($left) ? $left : [], is_array($both) ? $both : []);

	if(is_array($b))foreach($b as $key => $b_) {
		if (!in_array($b_, $handler)) {
			$right[$key] = $b_;
		}
	}

	return [$left, $both, $right];
}





// Elimina llaves de un array recursivamente, n = niveles
function array_values_rec(Array $array, Int $levels) : Array {

	foreach($array as &$a)
		if($levels > 0)
			$a = array_values_rec($a, $levels - 1);

	return array_values($array);
}




/**
 * Obtiene una lista única de todas las claves presentes en un array de arrays.
 *
 * @param array $arr Array de entrada compuesto por subarrays.
 *
 * @return array Lista de nombres de columnas únicos, reindexada numéricamente.
 */
function unique_column_names(Array $arr) : Array {
	return array_values(array_unique(array_merge(...array_map('array_keys', $arr))));
}




// FUNCIONES DE EXCEL ? 

// Devuelve el valor máximo de una columna
function array_max_column(Array $array, $column) : Float {
	$column = array_column($array, $column);
	return !empty($column) ? max($column) : 0;
}

// Suma una columna
function array_sum_column(Array $array, $column) : Float {
	return @array_sum(array_column($array, $column));
}

// Cuenta los valores de una columna
function array_count_column(Array $array, $column) : Int {
	return array_sum(array_map(function($i){return !empty($i) ? 1 : 0;},array_column($array, $column)));
}

// Promedia una columna
function array_avg_column(Array $array, $column) : Float {
	return count($array) ? (array_sum_column($array, $column) / count($array)) : 0;
}

// Filtra si una columna contiene un valor
function array_filter_column(Array $array, $column_name, $column_value) : Array {
	return array_filter($array, function($i)use($column_name, $column_value){return $i["$column_name"] == $column_value;});
}

// Añade una columna a todo el array con un valor particular
function array_add_column(Array $array, $column_name, $value) : Array {
	foreach($array as &$i){
		$i["$column_name"] = $value;
	}
	return $array;
}

/**
 * Calcula el promedio de una lista de números o de un array numérico.
 *
 * @param mixed ...$args Números individuales o un solo array numérico.
 *
 * @return float Promedio de los valores proporcionados.
 */
function avg(...$args) : Float {
	$vals = is_array($args[0]) ? $args[0] : $args;
	return count($vals) ? array_sum($vals) / count($vals) : 0;
}





// : [a pero no b, a y b, b pero no a]
function dif(Array $a, Array $b, Array $keys = []) : Array {
	
	$compare = function(Array $a, Array $b)use($keys){
		if(!empty($keys)){
			$a = array_only($a, $keys);
			$b = array_only($b, $keys);
		}
		recursive_ksort($a);
		recursive_ksort($b);
		return json_encode($a) <=> json_encode($b);
	};

	return [
		array_udiff($a, $b, $compare),
		array_uintersect($b, $a, $compare), // dejar b primero
		array_udiff($b, $a, $compare),
	];
}

// : [a pero no b, a y b, b pero no a]
function dif2(Array $a, Array $b) : Array {
	return [
		array_values(array_diff($a, $b)),
		array_values(array_intersect($b, $a)), // dejar b primero
		array_values(array_diff($b, $a)),
	];
}


// Devuelve los elementos del array únicos según uno de sus keys
function unique_duplicated_keys(Array $elements, String $key) {
	$unique = [];
	$duplicated = [];
	$saw = [];

	foreach($elements as $element){
		if(!in_array($element[$key], $saw)){
			$unique[] = $element;
			$saw[] = $element[$key];
		} else {
			$duplicated[] = $element;
		}
	}

	return [$unique, $duplicated];
}


// Ordena un array recursivamente por sus keys (usado para convertir y comparar con JSON)
function recursive_ksort(&$arr){
    if(is_array($arr)){
        ksort($arr); // Ordena el array actual por sus claves
        foreach($arr as &$value)
            if(is_array($value))
                recursive_ksort($value); // Llama a sí misma para ordenar el array interno
    }
}

// Obtiene n elementos al azar de un array
function get_random_items(Array $arr, Int $amount) : Array {
	return count($arr) >= $amount ? array_intersect_key($arr, array_flip(array_rand($arr, $amount))) : [];
}


/**
 * Busca el primer elemento en un array de arrays donde una columna específica coincida con un valor.
 *
 * @param array        $arr           Array de entrada (cada elemento debe ser un array asociativo).
 * @param int|string   $search_column   Nombre o índice de la columna a comparar.
 * @param mixed        $requested_value Valor a buscar en la columna.
 * @param string|null  $return_column   (Opcional) Columna a devolver del elemento encontrado.
 *                                      Si es null, devuelve el array completo.
 *
 * @return mixed|null Valor encontrado, el subarray completo o null si no hay coincidencia.
 */
function findy(Array $arr, Int|String $search_column, $requested_value, ?String $return_column = null){
	foreach($arr as $i)
		if(is_array($i) && isset($i[$search_column]) && $i[$search_column] == $requested_value)
			return is_null($return_column) ? $i : $i[$return_column] ?? null;

	return null;
}








// Convierte los indexes en arrays si no lo son ( si input = ["a", "b"] devuelve [["a"], ["b"]]. Si input [["a", "b"], ["c", "d"]] devuelve lo mismo.
function array_normalize(Array $array) : Array {
	return array_map(function($i){return is_array($i) ? $i : [$i];}, $array);
}


// Rota la matriz 90º. Si input = [[0: "a", 1: "b"], [0: "c", 1: "d"]] devuelve [0: ["a", "c"], 1: ["b", "d"]]
// Convierte los keys hijos en los padres y vice-versa
function array_rotate(Array $array) : Array {
	$result = [];

	foreach($array as $key => $value){
		foreach($value as $k => $v){
			$result[$k][$key] = $v;
		}
	}

	return $result;
}




// ##################################################
// STRINGS

/**
 * Añade un prefijo a cada elemento de un array.
 *
 * @param array  $arr			Array de entrada con valores escalares.
 * @param string $string		Texto a anteponer a cada elemento.
 * @param bool   $preserve_keys	Si es true, preserva las claves originales.
 *
 * @return array Array resultante con el texto añadido antes de cada valor.
 *
 * @throws \Mistake Si algún elemento del array es otro array.
 */
function array_prepend(array $arr, string $string, bool $preserve_keys = true) : array {
	$result = [];
	foreach($arr as $key => $e){
		if(is_array($e)) throw new \Mistake("Imposible añadir texto a un elemento del array ($key)", 400);
		$result[$preserve_keys ? $key : count($result)] = $string.$e;
	}
	return $result;
}

/**
 * Añade un sufijo a cada elemento de un array.
 *
 * @param array  $arr			Array de entrada con valores escalares.
 * @param string $string		Texto a añadir al final de cada elemento.
 * @param bool   $preserve_keys	Si es true, preserva las claves originales.
 *
 * @return array Array resultante con el texto añadido al final de cada valor.
 *
 * @throws \Mistake Si algún elemento del array es otro array.
 */
function array_append(array $arr, string $string, bool $preserve_keys = true) : array {
	$result = [];
	foreach($arr as $key => $e){
		if(is_array($e)) throw new \Mistake("Imposible añadir texto a un elemento del array ($key)", 400);
		$result[$preserve_keys ? $key : count($result)] = $e.$string;
	}
	return $result;
}





// Coloca cada key => value en un array [$key => key, $value => value]
function keyvalueify(Array $arr, String $key = "key", String $value = "value") : Array {
	return array_map(fn($k, $v) => [$key => $k, $value => $v], array_keys($arr), $arr);
}

function keyify(Array $arr, Array $keys) : ?Array {
	try {

		return array_map(fn($a) => array_combine($keys, $a), $arr);

	} catch(ValueError $e){
		return null;
	}
}



/**
 * Verifica si al menos una de las variables pasadas está definida y no es null.
 *
 * @param mixed ...$vars  Variables a comprobar (pasadas por referencia).
 *
 * @return bool True si alguna variable está definida, false si ninguna lo está.
 */
function isset_any(&...$vars) : Bool {
	foreach ($vars as &$var)
		if(isset($var))
			return true;

	return false;
}




// Filtra un array usando un regexp sobre sus keys
function preg_grep_keys($pattern, $input, $flags = 0) {
    return array_intersect_key($input, array_flip(preg_grep($pattern, array_keys($input), $flags)));
}



// true si alguno es null
function any_null(...$vars): bool {
	return in_array(null, $vars, true);
}

// true si todos son null
function are_null(...$vars): bool {
    return array_filter($vars, fn($v) => $v !== null) === [];
}

// true si ninguna es null
function arent_null(...$vars) : Bool {
	return !in_array(null, $vars, true);
}


function do_match(String $subject, String $regex) : Array {
	preg_match($regex, $subject, $matches);

	return $matches ?? [];
}

function replace_key(Array &$arr, String $key, String $new_key) : Array {
	$arr[$new_key] = $arr[$key] ?? null;
	unset($arr[$key]);
	return $arr;
}

function str_replace_2(Array $search, Array $replace, $subject) : String {
	ksort($search);
	ksort($replace);
	return str_replace($search, $replace, $subject);
}

function array_find(Array $array, Callable $callback) : ?Array {
	foreach ($array as $item) 
		if ($callback($item))
			return $item;

	return null;
}