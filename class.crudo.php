<?php // «



class CRUDO {

	protected $table_name = null;
	protected $validation = null;
	protected $db_types = null;
	protected $default_params = null;

	protected $default_limit = 20;


	public function Create(
		Array $NewData,
		?Array $Validation = null
	) : Int {

		if(is_array($Validation)) $this->__validate($NewData, $Validation);
		$NewData = $this->__apply_data($NewData);

		return $this->__insert($NewData);

	}


	public function Read(
		Array $Filter = null,
		Array $Fields = null,
		Array $OrderBy = null,
		?Array $Validation = null,
		Array $Default = [],
		Int $Limit = 0,
		Int $Offset = 0,
		Int $Pag = 1,
		$Stop = false
	) : Array {

		$handler = \RDR::SELECT($this->table_name);
		if($this->db) $handler->DB($this->db);
		if($Filter	) $handler->FILTER($this->__apply_filter(($Default ?: $this->default_params) ?: [], $Filter));
		if($OrderBy	) $handler->ORDERBY($OrderBy);
		if($Fields	) $handler->FIELDS($Fields);
		if($Pag		) $handler->LIMIT($Limit ?: $this->default_limit, ($Pag - 1) * ($Limit ?: $this->default_limit));

		return $handler->RUN($Stop ? 1 : 0);

	}


	public function Update(
		Array $NewData,
		Array $Filters,
		Int $Limit = 1,
		?Array $Validation = null
	) : Int {

		if(is_array($Validation)) $NewData = $this->__validate($NewData, $Validation);
		$NewData = $this->__apply_data($NewData);

		$Filters = $this->__apply_filter($Filters);

		$handler = \RDR::UPDATE($this->table_name);
		if($this->db) $handler->DB($this->db);
		
		return $handler
			->SET(...$NewData)
			->FILTER($Filters)
			->LIMIT($Limit ?: $this->default_limit)
			->RUN();

	}


	public function Delete(
		Array $filters,
		Int $Limit = 0
	) : \CRUDO {

		// Valida que existan
		
		
	}


	public function Count(
		?Array $Filters = null
	) : Int {

		$handler = \RDR::COUNT($this->table_name);

		if($Filters) $handler->FILTER($Filters);

		return $handler->RUN();
	}



	private function __apply_filter(Array $Default, Array $Filter) : Array {
		// ªªª(func_get_args());

		$Filter = array_extend($Default, $Filter);

		$result = [];
		foreach($Filter as $field => $value)
			if(is_array($Default[$field]))
				$result[] = \RDR::IN($field, $value, $this->db_types[$field]);
			else
				$result[] = \RDR::IS($field, $value, $this->db_types[$field]);

		return \RDR::_AND(...$result);
	}



	private function __insert(Array $data) : Int {
		$handler = \RDR::INSERT($this->table_name);
		
		if($this->db) $handler->DB($this->db);
		
		return $handler
			->SET(...$data)
			->RUN();
	}

	private function __validate(Array $new_row, ?Array $validation) : Array {

		\VALYDATOR::valydate($new_row, $validation);

		return $new_row;
	}

	private function __apply_data(Array $data) : Array {
		$result = [];

		foreach($data as $k => $d){
			if(!isset($this->db_types[$k])) throw new \Mistake(sprintf("El parámetro %s no está definido en la tabla %s", $k, get_class($this)), 400, $data);
			$result[] = [$k, $d, $this->db_types[$k]];
		}

		return $result;
	}

}










class Crudo2 {

	protected $table_name = "";
	protected $default_limit = 20;
	protected $limit = 20;
	protected $valid_filters = [];
	protected $filters = [];


	public function create() : \Crudo2 {
		try {
			
			ªªª("K");
			
			
		} catch(\Mistake$e){$this->mistaken($e);}
	}

	public function read(Array $filters) : Array {
		try {

			return \RDR::SELECT($this->table_name)
				->FILTER($this->handle_filters($filters))
				->LIMIT($this->limit)
				->RUN();

		} catch(\Mistake$e){$this->mistaken($e);}
	}


	private function handle_filters(Array $filters) : Array {

		// Min required
		$filters = array_extend($this->extended_filters, $filters);

		// Valid
		\VALYDATOR::valydate($filters, $this->valid_filters);

		$this->set_limit($filters);

		return $this->filters = $this->build_read_query($filters);
	}
	
	protected function build_read_query(Array $filters) : Array {
		$result = [];

		foreach($filters as $key => $filter){
			if(empty($filter)) continue;

			if(!@$valid = $this->valid_filters[$key]) continue;

			switch($valid["type"]){
				case "arr":
					$result[] = \RDR::IN($key, $filter, $this->dtype($valid["each"]["type"]));
					break;
				case "int":
				case "str":
					$result[] = \RDR::IS($key, $filter, $this->dtype($valid["each"]["type"]));
					break;
			}
		}

		return \RDR::AND_(...$result);
	}


	private function dtype(String $type) : String {
		switch($type){
			case "int": return "i";
			case "str": return "s";
			case "float": return "d";
			case "blob": return "b";
		}

		throw new \Mistake("Invalid type: " . $type, 400);
	}


	private function set_limit(Array &$filters) : \Crudo2 {
		if(in_array("limit", $filters) && is_int($filters["limit"]))
			$this->limit = $filters["limit"];
		else
			$this->limit = $this->default_limit;

		return $this;
	}

	private function mistaken(\Mistake $e) : \Crudo2 {
		ªªª($e->getMessage());
	}
}