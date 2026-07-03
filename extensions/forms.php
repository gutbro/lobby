<?php // «



function make_form_select(Array $arr, $curr = null) : Array {
	$result = [];

	foreach($arr as $name => $opts){
		$opt_list = [];
		foreach($opts as $val => $lbl){
			$l = ["value" => $val, "label" => $lbl];
			if($curr == $val) $l["current"] = true;
			$opt_list[] = $l;
		}
		$result[] = ["name" => $name, "options" => $opt_list];
	}

	return $result;
}