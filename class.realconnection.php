<?php // «
// ##################################################
//
// COPYRIGHT (C) 2021 MARIO LÓPEZ
// LOBBY FRAMEWORK v 5.0
// REALCONNECTION CLASS
//
// ##################################################

class realConnection {

	private $link = null;
	public $Mistake;

	private function lang(String $err) : String {
		$errors = [
			"err_1" => "Revisa la configuración de conexión a base de datos.",
			"err_2" => "No se puede seleccionar la base de datos.",
			"err_3" => "Juego de caracteres inválido.",
			"err_4" => "Juego de caracteres inválido.",
			"err_5" => "Zona horaria inválida.",
			"err_6" => "Configuración de grupo no válida.",
			"execute_error" => "REALCONNECTION_ERR: %s (%s)",
		];
		return $errors[$err];
	}


	public function __construct(?String $db = null){

		$database_config = \CONFIGURATION::get("admin", "database")->get_data();

		if(!@$this->link = new mysqli($database_config["host"], $database_config["user"], $database_config["pass"])) throw new \Mistake("Cant connect", 400);
		if( $this->link->connect_errno															) throw new \Mistake($this->lang("err_1"), $this->link->connect_errno);
		if(!@$this->link->select_db($db ? $db : $database_config["database"])					) throw new \Mistake($this->lang("err_2"), $this->link->errno);
		if(!@$this->link->set_charset($database_config["charset"])								) throw new \Mistake($this->lang("err_3"), $this->link->errno);
		if(!@$this->link->query("SET CHARACTER SET \"" . $database_config["charset"] . "\";")	) throw new \Mistake($this->lang("err_4"), $this->link->errno);
		if(!@$this->link->query("SET time_zone=\"" . \WATCH::get_time_zone_adjustment() . "\";")							) throw new \Mistake($this->lang("err_5"), $this->link->errno);
		// if(!$this->link->query("SET GLOBAL sql_mode=(SELECT REPLACE(@@sql_mode,'ONLY_FULL_GROUP_BY',''));")		) throw new \Mistake($this->lang("err_6"), $this->link->errno);
	}

	public function __destruct(){
		@$this->link->close();
		unset($this->link);

		return true;
	}


	public function execute(String $query, String $types = "", Array $values = []) {

		try {
			$handler = $this->link->prepare($query);
			
		} catch(\Exception $e){
			ªªª($e->getMessage(), $query);
		}

		if(count($values)) $handler->bind_param(...[$types, ...$values]);

		$handler->execute();
		$result = $handler->get_result();


		if($result === false){
			if($this->link->insert_id)
				return $this->link->insert_id;
			elseif($this->link->affected_rows !== -1)
				return $this->link->affected_rows;
			else
				return null;
		}

		$handler->close();

		$data = [];

		while($row = $result->fetch_assoc())
			$data[] = $row;

		return $data;
	}

}