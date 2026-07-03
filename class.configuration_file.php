<?php // «
namespace lobby;
// ##################################################
//
// COPYRIGHT (C) 2021 MARIO LÓPEZ
// LOBBY FRAMEWORK v 5.0
// PARENT CONFIG CLASS
//
// ##################################################

class configuration_file extends \API {

	private $file = "";
	private $save_path = __HOME__ . "/config/";

	private $prefix = "conf.";
	private $sufix = "";

	protected $module = ""; // Set on every child
	protected $name = ""; // Set on every child
	protected $default = null; // Set on every child


	public function __construct(){
		$this->file = $this->save_path . $this->prefix . $this->module . "." . $this->name . $this->sufix . ".php";
	}

	protected function lang($var){
		$text = [
			"noname"	=> "No se ha definido el nombre para el archivo de configuración. No se puede guardar.",
			"cant_save"	=> "No se pudo guardar la configuración en el sistema.",
			"saved"		=> "Configuración guardada exitosamente.",
			"deleted"	=> "Configuración restaurada.",
		];

		return $text[$var];
	}

	private function checkname(){
		if(!$this->name) throw new \Mistake($this->lang("noname"), 301);
	}


	public function save($data){
		try {

			\EVENTS::trigger("lobby", "save_config", $data); // Possible validations on modules

			$this->checkname();

			// Save completed priorizing: provided > default
			$success = file_put_contents($this->file, "<?php\r\nreturn " . self::format($this->complete($data, $this->default)) . ";");

			if(!$success) throw new \Mistake($this->lang("cant_save"), 400);

			return $this
				->message($this->lang("saved"))
				->get();

		} catch(\Mistake $e) {return $this->handle_mistakes($e);}
	}

	public function get(){
		try {

			$this->checkname();

			$curr_data = file_exists($this->file) ?
				$this->complete(include $this->file, $this->default) : // Retrieves priorizing current > default
				$this->default;

			return $this
				->data($curr_data)
				->status(200);

		} catch(\Mistake $e) {return $this->handle_mistakes($e);}
	}

	public function update($data){

		// Save completed priorizing: provided > current > default
		return $this->save($this->complete($data, $this->get()->get_data()));
	}

	public function delete(){
		$this->checkname();

		$success = unlink($this->file);

		return $this->status(200);
	}


	// PRIVATE
	// Extends $default, overwriting with $prior data
	private function complete($prior, $default){
		switch(gettype($default)){
			case "array":
				if (!is_array($prior) || empty($prior))
					return $default;
				elseif (empty($default))
					return $prior;
				else {
					$return = [];
					foreach($default as $key=>$val) {
						$return[$key] = isset($prior[$key]) ? $this->complete($prior[$key], $default[$key]) : $default[$key];
					}
					return $return;
				}
			case "string"	: return stripslashes(strval($prior)) ?: $default;
			case "boolean"	: return boolval($prior);
			case "integer"	: return intval($prior);
			case "float"	:
			case "double"	: return floatval($prior);
			default			: return null;
		}
	}

	// Retrieve a text-formatted array to save
	private function format($value, $level = 1){
		switch(gettype($value)){
			case "array":
				$indexed = array_values($value) === $value; // Associative or indexed?
				$pieces = [];
				foreach($value as $k=>$v){
					$pieces[] = ($indexed ? "" : "\"$k\" => ") . $this->format($v, $level+1);
				}
				return $indexed ?
					"[" . implode(", ", $pieces) . "]" :
					"[\r\n" . str_repeat("\t", $level) . implode(",\r\n" . str_repeat("\t", $level), $pieces) . "\r\n" . str_repeat("\t", $level - 1) . "]";
			case "string"	: return "\"" . addslashes($value) . "\"";
			case "boolean"	: return $value ? "true" : "false";
			case "integer"	:
			case "float"	:
			case "double"	: return $value;
			default			: return var_export(null, true);
		}
	}
}