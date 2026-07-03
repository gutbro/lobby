<?php // «

function ordinal_number(Int $int, Bool $case = false, String $gender = "f"){

	$literal = [
		1	=> "primer",
		2 	=> "segund",
		3 	=> "tercer",
		4 	=> "cuart",
		5 	=> "quint",
		6 	=> "sext",
		7 	=> "séptim",
		8 	=> "octav",
		9 	=> "noven",
	];

	$literalDec = [
		10	=> "décim",
		20 	=> "vigésim",
		30 	=> "trigésim",
		40 	=> "cuadragésim",
		50 	=> "quicuagésim",
		60 	=> "sexagésim",
		70 	=> "septuagésim",
		80 	=> "octogésim",
		90 	=> "nonagésim",
	];

	$literalCen = [
		100		=> "centésim",
		200		=> "ducentésim",
		300 	=> "tricentésim",
		400 	=> "cuadringentésim",
		500 	=> "quingentésim",
		600 	=> "sexcentésim",
		700 	=> "septingentésim",
		800 	=> "octingentésim",
		900 	=> "noningentésim",
	];


	switch($int){
		case 1	: $o = "primer"; break;
		case 2	: $o = "segund"; break;
		case 3	: $o = "tercer"; break;
		case 4	: $o = "cuart"; break;
		case 5	: $o = "quint"; break;
		case 6	: $o = "sext"; break;
		case 7	: $o = "séptim"; break;
		case 8	: $o = "octav"; break;
		case 9	: $o = "noven"; break;
		case 10	: $o = "décim";
		default: $o = "$int" . "ésimo";
	}

	if($case)
		$o = ucfirst($o);

	return $o . ($gender == "m" ? "o" : "a");
}