<?php // «
namespace lobby;

// ##################################################
//
// COPYRIGHT (C) 2021 MARIO LÓPEZ
// LOBBY FRAMEWORK v 5.0
// PARENT WIDGET CLASS
//
// ##################################################


class widget {
	private $partials;
	protected $template;
	private $data = [];
	protected $lang;

	public function __construct($params = null) {

		$namespace = explode("\\", get_class($this))[0];

        $filename = pathinfo((new \ReflectionClass(get_class($this)))->getFileName(), PATHINFO_FILENAME);

		$this->lang = \LANG::get_api($namespace . "\\" . $filename);
		
		$this->data = ["lang" => $this->lang];

		// Busca la clase widget heredada y obtiene su path, regresa y entra en mustache
		$this->partials = realpath(sdir(dirname((new \ReflectionClass(get_called_class()))->getFileName()), "..", "mustache"));

		return $params ? $this->initialize($params) : $this->initialize();
	}

	public function initialize(){}


	public function get_data(?String $key = null) {
		if(!is_null($key)){
			if(isset($this->data[$key])) return $this->data[$key];
			else return null;
		}
		return $this->data ?: [];
	}

	public function set_data(Array $data = []) : widget {

		$this->data = $data + ["lang" => $this->lang]; // + and not merge to keep indexes

		return $this;
	}


	public function get_template() : String {
		return $this->template;
	}
	
	public function get_partials() : String {
		return $this->partials;
	}

	// Se llama desde STATIC.RENDER.
	// Permite recibir parámetros desde el Template y se parsean desde algún método del widget (filters)
	public function get_instance_data($arg){
		return method_exists($this, "handler") ? ($arg ? $this->handler($arg) : $this->handler()) : $this->data;
	}

}