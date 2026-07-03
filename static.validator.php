<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC VALYDATOR CLASS
//
// ##################################################

class VALYDATOR {

	public static function valydate($arguments, $validation, $autothrow = true, $debug = false){

		$errors = [];
		$details = [];

		foreach($validation as $key => $values) {

			// SHOULD EXIST
			if(isset($arguments[$key])) {
				$handler = new __valydator($arguments[$key]); // PUTS ARGUMENT USING KEY OF VALIDATION

				if(isset($values["type"])){
					switch($values["type"]){
						case "flt"	: case "float"		: $handler->type("flt"); break;
						case "int"	: case "integer"	: $handler->type("int"); break;
						case "str"	: case "string"		: $handler->type("str"); break;
						case "arr"	: case "array"		: $handler->type("arr"); break;
						case "bool"	: case "boolean"	: $handler->type("bool"); break;
					}
				}

				isset($values["min"]		) && $handler->min($values["min"]);
				isset($values["max"]		) && $handler->max($values["max"]);
				isset($values["filters"]	) && $handler->filters($values["filters"]);
				isset($values["match"]		) && $handler->match($values["match"]);
				isset($values["!match"]		) && $handler->not_match($values["!match"]);
				isset($values["regexp"]		) && $handler->regexp($values["regexp"]);
				isset($values["each"]		) && $handler->each($values["each"]);

				$handler->run();

				if($handler->error){
					$errors[$key] = @$values["error"] ?: "error";
					$details[$key] = $handler->error;
				}
			}

			// NOT PRESENT IN ARRAY
			else {
				$errors[$key] = @$values["error"] ?: "Error";
				$details[$key] = "El índice no existe";
			}
		}

		if(!empty($errors) && $autothrow) throw new \Mistake("Algunos campos contienen errores.", 400, $errors);

		return $errors;
	}

}



class __valydator {

	private $value = null;

	private $type = null;
	private $min = null;
	private $max = null;
	public $error = null;
	public $filters = null;
	public $match = [];
	public $not_match = [];
	public $regexp = "";
	public $each = null;


	public function __construct($value) {
		$this->value = $value;

		return $this;
	}

	public function type($type){

		if(!in_array($type, ["int", "flt", "str", "arr", "bool"])) return false;

		$this->type = $type;

		return true;
	}

	public function min($min){

		if(!is_numeric($min)) return false;

		$this->min = $min;

		return true;
	}

	public function max($max){

		if(!is_numeric($max)) return false;

		$this->max = $max;

		return true;
	}

	public function filters($filters=""){

		$this->filters = explode(",",$filters);

		return true;
	}

	public function match($match){

		$this->match = is_array($match) ? $match : [$match];

		return true;
	}

	public function not_match($not_match){

		$this->not_match = is_array($not_match) ? $not_match : [$not_match];

		return true;
	}

	public function regexp($regexp){

		$this->regexp = $regexp;

		return true;
	}

	public function each($each){

		$this->each = $each;

		return true;
	}

	public function run(){
		try {

			if(!is_null($this->type)){
				switch($this->type){
					case "int":	if(filter_var($this->value, FILTER_VALIDATE_INT) === false	) throw new Exception("invalid type", 1); break;
					case "arr":	if(!is_array($this->value)									) throw new Exception("invalid type", 1); break;
					case "str":	if(!is_string($this->value)									) throw new Exception("invalid type", 1); break;
				}
			}

			if(!is_null($this->type) && !is_null($this->min)){
				switch($this->type){
					case "str":	if($this->min > mb_strlen($this->value)	) throw new Exception("invalid size", 2); break;
					case "arr":	if($this->min > count($this->value)		) throw new Exception("invalid size", 2); break;
					case "int":	if($this->min > $this->value			) throw new Exception("invalid size", 2); break;
				}
			}

			if(!is_null($this->type) && !is_null($this->max)){
				switch($this->type){
					case "str":	if($this->max < mb_strlen($this->value)	) throw new Exception("invalid max", 3); break;
					case "arr":	if($this->max < count($this->value)		) throw new Exception("invalid max", 3); break;
					case "int":	if($this->max < $this->value			) throw new Exception("invalid max", 3); break;
				}
			}

			if(!empty($this->filters)){
				foreach($this->filters as $filter){
					switch($filter){
						case "mail"	: if(!filter_var($this->value, FILTER_VALIDATE_EMAIL)	) throw new Exception("invalid filter", 4); break;
						case "date"	:
							list($m,$d,$y) = explode("/",$this->value);
							if(!checkdate((int)$m,(int)$d,(int)$y)	) throw new Exception("invalid filter", 4);
						break;
						case "datetime":
							$format = 'Y-m-d H:i';
							$value = str_replace("T", " ", $this->value);
							$d = DateTime::createFromFormat($format, $value);
							$r = $d && $d->format($format) == $value;
							if(!$r) throw new Exception("invalid filter", 4);
						break;
					}
				}
			}

			if(!empty($this->match)){
				if(!in_array($this->value, $this->match)	) throw new Exception("invalid match", 5);
			}

			if(!empty($this->not_match)){
				if(in_array($this->value, $this->not_match)	) throw new Exception("invalid not match", 5);
			}

			if(!empty($this->regexp)){
				if(!preg_match($this->regexp, $this->value) ) throw new Exception("invalid regexp", 6);
			}

			if(is_array($this->each)){
				if(!is_array($this->value)) throw new Exception("invalid each", 6);

				$errors = [];
				foreach($this->value as $key => $value){
					// Validate each one
					$errors[] = \VALYDATOR::valydate([$key=>$value], [$key => $this->each], false, 1);
				}
				if(!empty(array_filter($errors))) throw new Exception("invalid each", 6);
			}

		} catch(Exception $e){
			$this->error = $e->getMessage();
		}
	}

}