<?php // «



function get_inheritance($class) : Array {
	$inheritance = [get_class($class)];

	while(($class = get_parent_class($class)) !== false)
		$inheritance[] = $class;

	return $inheritance;
}