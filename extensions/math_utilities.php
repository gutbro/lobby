<?php // «


/**
* Obtiene N números aleatorios en un rango
* 
* @param int $min 
* @return array
* @throw Si el número de elementos excede el rango seleccionado
* 
*/

function range_unique_random(Int $min, Int $max, Int $n) : Array {
	if($n > ($max - $min)) throw new \Mistake("Can't generate unique random numbers", 400);

    $numbers = range($min, $max);

    shuffle($numbers);

    return array_slice($numbers, 0, $n);
}


// Redondea hacia arriba con un múltiplo de base
function multiplo(Float $num, Int $mult = 5) : Int {
	return ceil($num / $mult) * $mult;
}


// Devuelve 0 si es menor que 0
function zeroorpositive(Float $n) : Int {
	return $n < 0 ? 0 : (int)$n;
}