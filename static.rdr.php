<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC RDR CLASS
//
// ##################################################

class RDR {

	private static $__QUERIES = [];

	public static function test(){

		$handler = new realConnection();

		if( $handler->Mistake ) {
			\RENDER::error(null, "Error en la base de datos",
				"<p>" . $handler->Mistake->getMessage() . "</p>
				<p>Código de error: " . $handler->Mistake->getCode() . "</p>"
			);
		}

		return true;
	}


	public static function __append_query($str, $types, $values, $backtrace){
		self::$__QUERIES[] = [$str, $types, $values, $backtrace];
	}

	public static function __get_queries(){
		return self::$__QUERIES;
	}



	// CRUD ACTIONS
	public static function INSERT(String|Array $table){return new RDR("INSERT", $table);}
	public static function SELECT(String|Array $table){return new RDR("SELECT", $table);}
	public static function UPDATE(String|Array $table){return new RDR("UPDATE", $table);}
	public static function DELETE(String|Array $table){return new RDR("DELETE", $table);}
	public static function QUERY(String $query){return new RDR("QUERY", $query);}


	// QUICK ACTIONS
	public static function COUNT(String|Array $table, String $column = "*"){return self::summarize($table, "COUNT", $column);}
	public static function SUM	(String|Array $table, String $column = "*"){return self::summarize($table, "SUM", $column);}


	private static function summarize(String|Array $table, String $operation, String $column){
		return (new RDR("SELECT", $table))->FIELDS(["$operation($column)", "__RESULT__", 0])->WHEN("RUN", fn($data) => (int)$data[0]["__RESULT__"]);
	}


	// LOGICAL OPERATORS

	public static function _AND	(...$args){return self::AND(...$args);}
	public static function AND_	(...$args){return self::AND(...$args);}
	public static function _OR	(...$args){return self::OR(...$args);}
	public static function OR_	(...$args){return self::OR(...$args);}
	public static function AND	(...$args){return self::logical_op($args, " AND ");}
	public static function OR	(...$args){return self::logical_op($args, " OR ");}

	private static function logical_op(Array $args, String $operation) : Array {

		$args = array_values(array_filter($args));

		if(empty($args)) return [];
		if(count($args) == 1) return $args[0];

		$string = "(" . implode($operation, array_column($args, 0)) . ")";
		$values = [];
		foreach($args as $logical){
			if(isset($logical[1]))
				foreach($logical[1] as $log){
					$values[] = $log;
				}
		}

		return [$string, $values];
	}


	// COMPARATIVE OPERATORS

	public static function IS	($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, "=");}
	public static function LIKE	($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, "LIKE");}
	public static function NOTIS($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, "<>");}
	public static function ISNOT($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, "<>");}
	public static function LT	($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, "<");}
	public static function GT	($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, ">");}
	public static function GET	($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, ">=");}
	public static function LET	($field, $value, $type = null, $f_type = null){return self::__compare($field, $value, $type, $f_type, "<=");}
	public static function ISNULL	($field){return self::__compare($field, "NULL", false, null, "IS");}
	public static function NOTISNULL($field){return self::__compare($field, "NULL", false, null, "IS NOT");}
	public static function ISNOTNULL($field){return self::__compare($field, "NULL", false, null, "IS NOT");}

	private static function __compare(Array|String|Null $field, Array|String|Null $value, $value_type = null, $field_type = null, String $operation = "="){
		// IS("a", $value, "i")
		// IS("a", "NOW()")
		// IS(["a", "field"], $value, "i")
		// IS(["a", "field"], ["b", "field"])

		$replaces = [];

		switch(true){
			case(is_array($field) && is_array($value)):
				$field_type = false;
				$field	= implode(".", wrap("`", array_slice($field, 0, 2), "`"));
				$val	= implode(".", wrap("`", array_slice($value, 0, 2), "`"));
				break;

			case(in_array($value_type, ["i", "s", "b", "d"], true)): // Explicit valid type? Append to bind vars
				$val = "?";
				$replaces[] = [$value_type, $value];
				break;

			case($value_type === false || $value_type === 0): // Explicit false or 0? Don't quote
				$val = $value;
				break;

			case(is_bool($value)): // Given value is boolean? Convert bool to string, don't quote
				$val = var_export($value, true);
				break;

			default: // Any other: Quote
				$val = wrap("\"", $value, "\"");
				break;
		}

		// Quote or not field
		$field = $field_type === false || $field_type === 0 ? $field : "`$field`";

		return ["$field $operation $val", $replaces];
	}


	// IN
	public static function IN	($fields, $values, $type = null, $process = true){return self::included($fields, $values, $type, $process, "IN");}
	public static function NOTIN($fields, $values, $type = null, $process = true){return self::included($fields, $values, $type, $process, "NOT IN");}


	private static function included(Array|String $fields, Array|String $values, ?String $type = null, Bool $process = true, String $operation = ""){
		switch (true){

			// \RDR::IN ( ["a", "b"], "c" ) => "c" IN (`a`, `b`)
			case is_array($fields) && !is_array($values):
				if(empty($fields)) return [];
				$print = "";
				$replaces = [];

				if($type !== null){	// SET TYPE? APPENDS MYSQLI VALS
					$print = "?";
					$replaces[] = [$type, $values];
				} else {
					$print = "\"$values\"";
				}

				return [$print . " $operation (" . implode(", ", $process ? wrap("`", $fields, "`") : $fields) . ")", $replaces];

			// \RDR::IN( "a", ["b", "c"] ) => "a" IN ("b", "c")
			case !is_array($fields) && is_array($values):
				if(empty($values)) return [];
				$replaces = [];
				$pieces = [];

				if($type !== null){	// SET TYPE? APPENDS MYSQLI VALS
					foreach($values as $value){
						$pieces[] = "?";
						$replaces[] = [$type, $value];
					}
				} else {
					$pieces = wrap("\"", $values, "\"");
				}

				return [($process ? "`$fields`" : $fields) . " $operation (" . implode(", ", $pieces) . ")", $replaces];

			// \RDR::IN( ["a", "b"], ["c", "d"] ) => "c" IN ("a", "b") ... "c" IN ("a", "b")
			case is_array($fields) && is_array($values):
				if(empty($fields) || empty($values)) return [];

				$return = [];

				foreach($values as $value){
					$print = "";
					$replaces = [];
					if($type !== null){	// SET TYPE? APPENDS MYSQLI VALS
						$print = "?";
						$replaces[] = [$type, $value];
					} else {
						$print = "\"$value\"";
					}
					$return[] = [$print . " $operation (" . implode(", ", $process ? wrap("`", $fields, "`") : $fields) . ")", $replaces];
				}

				return $return;
		}
	}





	private $query = "";
	private $db = null;
	private $types = "";
	private $replaces = [];

	private $action = "";
	private $fields = ["*"];
	private $values = "";
	private $filter = "";
	private $having = "";
	private $limit = "";
	private $sorting = "";
	private $grouping = "";
	private $connection = null;

	private $distinct = "";
	private $ignore = "";
	private $table = "";
	private $joins;

	private $events = [];


	public function __construct(String $action, String|Array $table_or_query) {

		$this->action = $action;

		if($action == "QUERY")
			$this->query = $table_or_query;
		else
			$this->table = is_array($table_or_query) ? "`{$table_or_query[0]}` AS {$table_or_query[1]}" : "`$table_or_query`";

		return $this;
	}

	public function DISTINCT() : RDR {
		$this->__is_allowed(["SELECT"]);

		$this->distinct = "DISTINCT";

		return $this;
	}

	public function IGNORE() : RDR {
		$this->__is_allowed(["INSERT"]);

		$this->ignore = "IGNORE";

		return $this;
	}

	public function SET(...$a) : RDR {
		$this->__is_allowed(["INSERT", "UPDATE"]);

		// Mapea los argumentos recibidos (strings o arrays)
		$this->values = array_map(function($field){
			@list($field, $value, $type) = is_array($field) ? $field : [$field];

			switch(true){
				case in_array($type, ["i", "s", "b", "d"], true)		: $this->__bind($type, $value); return "`$field` = ?";	// Establece reemplazo
				case is_bool($value)									: return "`$field` = " . var_export($value, true);		// Valor booleano
				case $type === false || $type === 0 || is_null($type)	: return "`$field` = $value";							// Sin comillar
				default													: return "`$field` = \"$value\"";						// Comillado
			}

		}, $a);

		return $this;
	}

	public function FIELDS(...$a) : RDR {
		if(empty(array_filter($a))) return $this;

		$this->__is_allowed(["SELECT"]);

		$this->fields = array_map(function($field){
			@list($field, $alias, $unquoted) = is_array($field) ? $field : [$field];

			return ($unquoted === null ? "`$field`" : $field) . ($alias ? " AS `$alias`" : "");
		}, $a);

		return $this;
	}

	public function FILTER($filter = []) : RDR {
		$this->__is_allowed(["SELECT", "UPDATE", "DELETE"]);

		if(empty($filter[0])) return $this;

		$this->filter = $filter[0]; // STRING

		foreach($filter[1] as $i){ // VALUES
			$this->__bind($i[0], $i[1]);
		}

		return $this;
	}

	public function HAVING($filter = []) : RDR {
		$this->__is_allowed(["SELECT", "UPDATE", "DELETE"]);

		if(empty($filter[0])) return $this;

		$this->having = $filter[0]; // STRING

		foreach($filter[1] as $i){ // VALUES
			$this->__bind($i[0], $i[1]);
		}
		return $this;
	}

	public function LIMIT($limit = null, $offset = null) : RDR {
		if(!is_null($limit) && !$limit === false && is_int($limit)){
			if(!is_null($offset) && !$offset === false && is_int($offset)){
				$this->limit = "?, ?";
				$this->__bind("i", $offset);
				$this->__bind("i", $limit);
			} else {
				$this->limit = "?";
				$this->__bind("i", $limit);
			}
		}

		return $this;
	}

	public function ORDERBY(...$a) : RDR {

		if(empty($a) || is_null($a) || !$a) return $this;
		
		$this->__is_allowed(["SELECT"]);

		$this->sorting = $this->by($a, true);

		return $this;
	}

	public function GROUPBY(...$a) : RDR {

		if(empty($a) || is_null($a) || !$a) return $this;

		$this->__is_allowed(["SELECT"]);

		$this->grouping = $this->by($a);

		return $this;
	}

	public function DB(?String $db_name) : RDR {
		$this->db = $db_name;

		return $this;
	}

	public function INNERJOIN($table, $conditions = null) : RDR {
		$this->__is_allowed(["SELECT"]);

		// INNER JOIN `table_a` AS `alias_a`
		$join = is_array($table) ? array_slice($table, 0, 2) : [$table];
		$join = implode(" AS ", wrap("`", $join, "`"));

		// ON (`alias_a`.`field` = `alias_b`.`field`)
		$on = $conditions[0]; // STRING

		$this->joins[] = "INNER JOIN $join ON $on";

		foreach($conditions[1] as $i){ // VALUES
			$this->__bind($i[0], $i[1]);
		}

		return $this;
	}

	public function BIND(...$a) : RDR {

		array_map(function($val){
			@list($value, $type) = is_array($val) ? $val : [$val];
			$replace = in_array($type, ["i", "s", "b", "d"], true);
			if($replace){
				$this->__bind($type, $value);
			}
		}, $a);

		return $this;
	}

	public function RUN(Int $retrieve = 0){

		$this->query = $this->generate();

		if($retrieve > 0){
			$summary = [
				"query"		=> $this->query,
				"types"		=> $this->types,
				"replaces"	=> $this->replaces,
				"backtrace"	=> debug_backtrace(),
			];
			$retrieve === 1 ? ªªª($summary) : ºº($summary);
		}

		$data = (new realConnection($this->db))->execute($this->query, $this->types, $this->replaces);

		foreach(@$this->events["RUN"] ?? [] as $e) $data = $e($data);


		// LOG
		$d = debug_backtrace();
		\RDR::__append_query($this->query, $this->types, $this->replaces, merge_columns(array_column($d, "file"), array_column($d, "line")));

		return $data;
	}

	public function WHEN(String $event, Callable $callback) : RDR {
		$this->events[$event][] = $callback;

		return $this;
	}



	private function by($params, Bool $sorting = false) : Array {
		return array_map(function($params) use($sorting){
			@list($field, $asc_desc, $unquoted) = is_array($params) ? $params : [$params];

			return ($unquoted === null ? "`$field`" : $field) . ($sorting ? (" " . ($asc_desc !== null ? $asc_desc : "ASC")) : "");
		}, $params);
	}

	private function __is_allowed(Array $types){
		if(!in_array($this->action, $types)) throw new \Mistake("El método llamado para esta consulta no está permitido", 400);
	}
	
	private function __bind(String $type, $value){
		$this->types .= $type;
		$this->replaces[] = $value;

		return true;
	}


	// GENERATE QUERY
	public function RETRIEVE(){
		$replace = wrap("\"", $this->replaces, "\"");
		return preg_replace_callback('/\?/', function($match) use(&$replace){
			return array_shift($replace);
		}, $this->generate(1));
	}

	private function generate($formatted = 0) : String {

		$pieces = [];

		// Formatted or whitespaced?
		$s = $formatted ? "\r\n\t" : " ";

		switch($this->action){
			case "INSERT":
				$pieces = [
					"INSERT ". $this->ignore . " INTO " . $this->table,
					"SET" . $s . implode("," . $s, $this->values)
				];
				break;
			case "SELECT":
				$pieces = [
					"SELECT " . $this->distinct . $s . implode("," . $s, $this->fields),
					"FROM " . $this->table
				];
				!empty($this->joins		) && $pieces[] = implode(" ", $this->joins);
				!empty($this->filter	) && $pieces[] = "WHERE" . $s . $this->filter;
				!empty($this->having	) && $pieces[] = "HAVING" . $s . $this->having;
				!empty($this->grouping	) && $pieces[] = "GROUP BY" . $s . implode(", ", $this->grouping);
				!empty($this->sorting	) && $pieces[] = "ORDER BY" . $s . implode(", ", $this->sorting);
				!empty($this->limit		) && $pieces[] = "LIMIT " . $this->limit;
				break;
			case "UPDATE":
				$pieces = [
					"UPDATE " . $this->table,
					"SET" . $s . implode("," . $s, $this->values),
					($this->filter	? ("WHERE" . $s . $this->filter) : ""),
					($this->having	? ("HAVING" . $s . $this->having) : ""),
					($this->limit	? ("LIMIT " . $this->limit) : "")
				];
				break;
			case "DELETE":
				$pieces = [
					"DELETE FROM " . $this->table,
					($this->filter	? ("WHERE" . $s . $this->filter) : ""),
					($this->having	? ("HAVING" . $s . $this->having) : ""),
					($this->limit	? ("LIMIT " . $this->limit) : "")
				];
				break;
			case "QUERY":
				return $this->query;
				break;
		}
		$pieces[] = ";";

		return $formatted ? implode("\r\n", ["##########", ...$pieces, "##########"]) : implode(" ", $pieces);
	}

}