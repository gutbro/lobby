<?php // «








class TABLE {

	public static function CREATE(String $table, Array $data) : Int {
		return \Instance($table)->__create($data);
	}

	public static function READ(String $table, Array $filters, Array $fields = ["*"], Int $pag = 1) : Array {
		return \Instance($table)->__read($filters, $fields, $pag);
	}

	public static function UPDATE(String $table, Array $data, Array $filters, Int $limit = 1) : Int {
		return \Instance($table)->__update($data, $filters, $limit);
	}

	public static function DELETE(String $table, Array $filters, Int $limit = 1) : Array {
		return \Instance($table)->__delete($filters, $limit);
	}




	// ##################################################
	// INSTANCE METHODS

	protected $db;
	protected $table;
	protected $page_size = 20;
	private $structure;



	public function __create(Array $data) : Int {
		$this->structure();
		return \RDR::INSERT($this->table)
			->DB($this->database ?? null)
			->SET(...$this->validate_fields($data))
			->RUN();
	}

	public function __read(Array $filters = [], Array $fields = ["*"], Int $pag = 1) : Array {
		$this->structure();
		return \RDR::SELECT($this->table)
			->DB($this->database ?? null)
			->FIELDS(...$this->handle_fields($fields))
			->FILTER(
				RDR::AND(...$this->apply_filters($filters))
			)
			->LIMIT(...$this->get_bunch($pag))
			->RUN();
	}

	public function __update(Array $data, Array $filters, Int $limit) : Int {
		$this->structure();
		return \RDR::UPDATE($this->table)
			->DB($this->database ?? null)
			->SET(...$this->validate_fields($data))
			->FILTER(
				RDR::AND(...$this->apply_filters($filters))
			)
			->LIMIT($limit)
			->RUN();
	}

	public function __delete(Array $filters, Int $limit = 1) : Int {
		$this->structure();
		return \RDR::DELETE($this->table)
			->DB($this->database ?? null)
			->FILTER(
				RDR::AND(...$this->apply_filters($filters))
			)
			->LIMIT($limit)
			->RUN(1);
	}



	// ##################################################
	// METODO PARA SELECT
	private function handle_fields(Array $fields) : Array {

		$result = [];
		$neg_found = [];
		$structure_by_field = array_column($this->structure(), "Field");

		// Mira si se pasó "negativo"
		foreach($fields as $key => $field){
			if(preg_match("/^!(\w+)$/", is_numeric($key) ? $field : $key, $matches)){
				$neg_found[] = $matches[1];
			}
		}

		// Si sí elimina los elementos de la lista completa
		if(!empty($neg_found)){
			if(!empty($unexistent = array_diff($neg_found, $structure_by_field))) throw new \Mistake(sprintf("Las columnas %s no existen", implodeampersant($unexistent)), 400);

			foreach(array_diff($structure_by_field, $neg_found) as $ok){
				$result[] = [$ok];
			}
		}

		else {
			foreach($fields as $key => $field){
				if($field == "*")
					$result[] = [$field, false, false];
				else 
					$result[] = is_numeric($key) ? [$field] : [$key, $field];
			}
		}

		return $result;
	}


	// ##################################################
	// METODOS PARA INSERT Y UPDATE
	private function validate_fields(Array $data) : Array {

		$columns_by_name = index_by($this->structure(), "Field");
		$result = [];
		$errors = [];

		foreach($data as $field => $value){

			// El campo no existe en la tabla y no se puede evaluar
			if(!@$struct = $columns_by_name[$field]){
				$errors[$field][] = sprintf("El campo `%s` no existe", $field);
				continue;
			}

			// VALIDA NULL
			if(is_null($value) && !$struct["allow_null"]){
				$errors[$field][] = sprintf("El campo no puede llevar un valor null");
				continue;
			}


			// Si es entero y en rango
			if($struct["scalar_type"] == "integer"){
				if(filter_var($value, FILTER_VALIDATE_INT) === false	) $errors[$field][] = "El valor debe ser numérico.";
				if($value > $struct["max"]								) $errors[$field][] = sprintf("El valor debe ser menor que %s.", $struct["max"]);
				if($value < $struct["min"]								) $errors[$field][] = sprintf("El valor debe ser mayor que %s.", $struct["min"]);
			}


			// Si es string y la longitud está ok
			if($struct["scalar_type"] == "string"){
				if(!is_string($value) && !is_null($value)){
					$errors[$field][] = sprintf("El campo debe ser tipo texto");
					continue;
				}
				if(strlen($value ?? "") > $struct["max"]						) $errors[$field][] = sprintf("El texto excede la longitud permitida de %s", $struct["max"]);
			}


			// Dentro de las opciones válidas // O si permite null
			if(str_starts_with($struct["Type"], 'enum')){
				preg_match_all("/'([^']+)'/" , $struct["Type"], $valid_options);

				if(!in_array($value, $valid_options[1])					) $errors[$field][] = sprintf("El valor de la columna no está permitido.");
			}


			// TODO: Utilizar fechas correctamente
			// if($struct["Type"] === "datetime" && !strtotime($v)			) $errors[] = "Formato datetime inválido para %s";
			// if($struct["Type"] === "date" && !preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)	) $errors[] = "formato date inválido para %s";


			// Valida por definición en la clase
			try {

				$value = $this->applies($value, $struct["validator"] ?? null);

			} catch(\Mistake $e){
				$errors[$field][] = sprintf($e->getMessage(), $field);
			}

			$result[] = [$field, $value, $struct["mysqli_type"]];
		}


		if(!empty($errors)) throw new \Mistake("Ocurrieron algunos errores al ingresar", 400, $errors);

		return $result;
	}

	private function applies(?String $value, ?String $validation) {

		// Si no hay validación lo toma como OK
		if(any_null($value, $validation)) return $value;

		// Separa el filtro
		preg_match("/^(int|integer|float|double|str|string|mail|email|url|link|)(?:\[(\d*)\,(\d*)\])?$/", $validation, $matches);
		[, $type, $min, $max] = array_pad($matches, 4, null);
		$min = (int)$min;
		$max = (int)$max;

		// Si el filtro no está bien definido
		if(!$matches) throw new \Mistake("El filtro indicado para `%s` no es válido.", 400);

		$opts = ["options" => ["default" => null]];

		switch($type){
			case "int": 
			case "integer":
				return $this->checklength($value, $min, $max, true);
				break;
			case "float":
			case "double":
				return $this->checklength($value, $min, $max, true, true);
				break;
			case "str":
			case "string":
				$this->checklength(strlen($value), $min, $max, false);
				return $value;
				break;
			case "mail":
			case "email":
				$this->checklength(strlen($value), $min, $max, false);
				return filter_var($value, FILTER_VALIDATE_EMAIL, $opts) ?? throw new \Mistake("El correo `%s` no es válido.", 400);
				break;
			case "url":
			case "link":
				$this->checklength(strlen($value), $min, $max, false);
				return filter_var($value, FILTER_VALIDATE_URL, $opts) ?? throw new \Mistake("El link `%s` no tiene un formato válido.", 400);
				break;
		}
	}

	private function checklength(Int $value, ?Int $min, ?Int $max, Bool $string, Bool $float = false){
		$opts = [
			'options' => array_filter([
				'min_range' => $min,
				'max_range' => $max
			])
		];

		if(($val = filter_var($value, $float ? FILTER_VALIDATE_FLOAT : FILTER_VALIDATE_INT, $opts)) === false){
			throw new \Mistake(
				$string
				? match(true){
					arent_null($min, $max) => "La longitud de %s debe ser entre $min y $max.",
					arent_null($min) => "La longitud de %s debe ser al menos de $min.",
					arent_null($min) => "La longitud de %s debe ser de máximo $max.",
					// default => "NOP"
				}
				: match(true){
					arent_null($min, $max) => "El valor de %s debe estar entre $min y $max.",
					arent_null($min) => "El valor de %s debe ser al menos de $min.",
					arent_null($min) => "El valor de %s debe ser de máximo $max.",
					// default => "NOP"
				}, 400);
		}

		return $val;
	}



	// ##################################################
	// METODOS PARA READ, UPDATE Y DELETE
	private function apply_filters(Array $filters) : Array {

		$this->structure();
		$errors = [];
		$result = [];

		$columns_by_name = index_by($this->structure, "Field");


		foreach($filters as $field => $value){

			// EXTRAE LA OPERACIÓN
			[, $field, $operator] = array_pad(do_match($field, "/^(\w+)(?:\[(=|!=|<>|<|>|<=|>=)\])?$/"), 3, null);


			// EL CAMPO EXISTA
			if(!$column = @$columns_by_name[$field]){
				$errors[$field][] = sprintf("El campo %s no existe.", $field);
				continue;
			}


			// Si el operador es de comparación el value solo puede ser uno
			if(in_array($operator, [">", "<", ">=", "<="])){
				if(is_array($value)){
					$errors[$field][] = sprintf("No se puede comparar más de un valor en %s.", $field);
					continue;
				}

				$method_operator = match($operator){"<"	=> "LT", ">" => "GT", "<=" => "LET", ">=" => "GET"};

				$result[] = \RDR::{$method_operator}($field, $value, $column["mysqli_type"]);
			}

			// Si el operador es in o not in
			else {

				$valuesss = is_array($value) ? $value : [$value];
				$neg = in_array($operator, ["<>", "!="]);

				if(in_array(null, $valuesss)){
					$result[] = \RDR::OR(
						\RDR::{$neg ? "NOTIN" : "IN"}($field, array_filter($valuesss, fn($i) => !is_null($i)), $column["mysqli_type"]),
						\RDR::{$neg ? "NOTISNULL" : "ISNULL"}($field)
					);

				} else {
					$result[] = \RDR::{$neg ? "NOTIN" : "IN"}($field, $valuesss, $column["mysqli_type"]);
				}
			}
		}

		if(!empty($errors)) throw new \Mistake("Ocurrieron errores al leer la DB", 400, array_map(fn($i) => implode(" ", $i), $errors));
		
		return $result;
	}




	private function get_bunch(Int $pag) : Array {
		return [$this->page_size, ($pag - 1) * $this->page_size];
	}


	// TODO: añadir SET, manejar bien ENUM
	private function structure(){
		if(!is_null($this->structure)) return $this->structure;

		$this->structure = \RDR::QUERY(sprintf("SHOW COLUMNS FROM %s", $this->table))->RUN();
		
		foreach($this->structure as &$structure){
			$type = strtolower($structure["Type"]);

			switch(1){
				case preg_match('/^(int|tinyint|smallint|mediumint|bigint)\((\d+)\)\s*(unsigned)?$/', $type, $match):
					$structure["scalar_type"] = "integer";
					[$structure["min"], $structure["max"]] = $this->get_max_min($match[1], $match[3] ?? false);
					$structure["mysqli_type"] = "i";
					break;
				case preg_match('/^(float|double|decimal)\s*(unsigned)?$/', $type, $match):
					$structure["scalar_type"] = "float";
					$structure["unsigned"] = @$match[2] == "unsigned";
					$structure["mysqli_type"] = "d";
					break;
				case preg_match('/(blob|binary|varbinary)\s*\(\d+\)/', $type, $match):
					$structure["scalar_type"] = "binary";
					$structure["max"] = $match[2];
					$structure["mysqli_type"] = "b";
					break;
				case preg_match('/^(tinytext|text|mediumtext|longtext)$/', $type, $match):
					$structure["scalar_type"] = "string";
					[$structure["min"], $structure["max"]] = $this->get_max_min($match[1], true);
					$structure["mysqli_type"] = "s";
					break;
				case preg_match('/^(varchar|char)\s*\((\d+)\)$/', $type, $match):
					$structure["scalar_type"] = "string";
					$structure["max"] = (int)$match[2];
					$structure["mysqli_type"] = "s";
					break;
				case preg_match('/^(datetime|date|timestamp)\s*$/', $type, $match):
					$structure["scalar_type"] = "string";
					$structure["mysqli_type"] = false;
					break;
			}

			$structure["allow_null"] = $structure["Null"] == "YES";
			$structure["validator"] = $this->delimiters[$structure["Field"]] ?? null;
		}

		return $this->structure;
	}

	private function get_max_min(String $type, Bool $unsigned = false) : Array {
		$bits = match($type){
			'tinyint'	=> 8,
			'smallint'	=> 16,
			'mediumint'	=> 24,
			'int'		=> 32,
			'bigint'	=> 64,

			'tinytext'	=> 8,
			'text'		=> 16,
			'mediumtext'=> 24,
			'longtext'	=> 32,

			default		=> 0
		};

		return $unsigned ? [0, pow(2, $bits) -1] : [-pow(2, $bits - 1), pow(2, $bits - 1) - 1];
	}

}