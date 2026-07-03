<?php // «
// ##################################################
//
// COPYRIGHT (C) 2021 MARIO LÓPEZ
// LOBBY FRAMEWORK v 5.0
// PARENT API CLASS
//
// ##################################################

abstract class API {

	private $API_status = 200;
	private $API_body = [];

	private $Mistake;
	private $rethrow_mistakes = false;

	private $loaded_lang = null;

	// Api response

	public function status($status=null){
		if(is_null($status)) return $this->API_status;
		else $this->API_status = $status;

		return $this;
	}

	public function success($msg=""){
		return $this->status(200)->message($msg);
	}

	public function deleted($msg=""){
		return $this->status(200)->message($msg);
	}

	public function created($msg=""){
		return $this->status(201)->message($msg);
	}

	public function readed($msg=""){
		return $this->status(200)->message($msg);
	}

	public function data($data=[]) : API {
		$this->API_body["data"] = $data;

		return $this;
	}

	public function get_mistake(){
		return $this->Mistake;
	}

	public function get_data(?String $key = null){
		return is_null($key) ? ($this->API_body["data"] ?? null) : ($this->API_body["data"][$key] ?? null);
	}

	public function get_status(){
		return $this->API_status;
	}

	public function get_message(){
		return @$this->API_body["message"] ?: null;
	}

	public function message(String $message) : API {
		$this->API_body["message"] = $message;

		return $this;
	}

	public function lang_msg(String $message) : API {
		$this->API_body["message"] = $this->lang($message);

		return $this;
	}

	public function errorlist($errorlist) : API {
		$this->API_body["errors"] = $errorlist;

		return $this;
	}

	public function toggle(Array $togglelist) : API {
		$this->API_body["toggle"] = $togglelist;

		return $this;
	}

	public function redirect($url, $timeout = 0) : API {
		if($url){
			unset($this->API_body["refresh"]);
			$this->API_body["redirect"] = [
				"url"		=> $url,
				"timeout"	=> $timeout
			];
		}

		return $this;
	}

	public function refresh($timeout = 0) : API {
		$this->API_body["refresh"] = ["timeout" => $timeout];
		unset($this->API_body["redirect"]);

		return $this;
	}

	public function include_tpl() : API {
		$list = func_get_args();
		$path = array_shift($list);
		$templates = [];

		foreach($list as $tpl){
			if(is_array($tpl)) list($key, $tpl) = $tpl; else $key = $tpl;
			$templates[$key] = file_get_contents($path . "/" . $tpl . ".mustache");
		}

		$this->API_body["templates"] = $templates;

		return $this;
	}


	// Data modelling

	public function index_by($column_name) : API {
		$this->API_body["data"] = index_by($this->API_body["data"], $column_name);

		return $this;
	}

	public function group_by($column_name) : API {
		$this->API_body["data"] = group_by($this->API_body["data"], $column_name);

		return $this;
	}

	public function randomize() : API {
		shuffle($this->API_body["data"]); // Passed by refference

		return $this;
	}

	public function first() : API {
		if(isset($this->API_body["data"])){
			$this->API_body["data"] = first($this->API_body["data"]);
		}
		is_null($this->API_body["data"]) && $this->status(404);

		return $this;
	}


	// PAGINATION HANDLER
	protected function navigation($base_url, $total_data, $bunch_size, $current_page) : Int {

		// Extract current query from url (if any)
		if(empty($base_url)) $base_url = \REQUEST::current_url();
		$query = parse_url($base_url, PHP_URL_QUERY);
		@parse_str($query, $current_query);
		$base_url = strtok($base_url, "?");


		$current_page = abs(intval($current_page)) ?: 1;

		$this->API_body["navigation"] = [
			"total"			=> intval($total_data),
			"bunch_size"	=> intval($bunch_size),
			"current_page"	=> intval($current_page),
			"current"		=> intval($current_page), // Double for compatibility TODO: Remove
			"base_url"		=> $base_url,
			"base_get"		=> $current_query,
			"offset"		=> ($current_page - 1) * $bunch_size,
		];

		// Calculates prev & next
		if($bunch_size){
			if($current_page + 1 <= ceil($total_data / $bunch_size)	) $this->API_body["navigation"]["next"]	= \ROUTER::build_query($base_url, array_merge($current_query, ["pag" => ($current_page + 1)]));
			if($current_page - 1 > 0								) $this->API_body["navigation"]["prev"]	= \ROUTER::build_query($base_url, array_merge($current_query, ["pag" => ($current_page - 1)]));
		}

		return ($current_page - 1) * $bunch_size; // Returns offset
	}

	public function get_navigation(){
		if(!isset($this->API_body["navigation"]))
			$this->navigation("", 0, 1, 0);

		return $this->API_body["navigation"];
	}



	// OUTPUT
	public function json($dev = 0){
		if(\LOBBY::data("dev") && $dev) $this->API_body["queries"] = \RDR::__get_queries();

		\RENDER::json($this->API_body, $this->API_status);
	}

	public function rethrow(Bool $status = true) : API {
		$this->rethrow_mistakes = $status ? true : false;

		if($this->Mistake) throw $this->Mistake;

		return $this;
	}

	protected function handle_mistakes($mistake) : API {
		$this->Mistake = $mistake;

		if($this->rethrow_mistakes) throw $this->Mistake;

		return $this
			->redirect($mistake->redirect)
			->status($mistake->getCode())
			->message($mistake->getMessage())
			->errorlist($mistake->getErrors());
	}

	protected function create_if_not_exists(String ...$paths) : API {
		foreach($paths as $path) \PATHY::make_if_missing($path);

		return $this;
	}

	protected function lang(?String $msg) {

		if($this->loaded_lang === null) $this->loaded_lang = \LANG::get_api(get_class($this));

		return @$this->loaded_lang[$msg] ?: "ERROR: $msg";
	}

	protected function valydate(Array $params, Array $validation, Bool $throw = true){
		foreach($validation as &$v){
			@$v["error"] = $this->lang($v["error"]);
		}

		return \VALYDATOR::valydate($params, $validation, $throw);
	}



	// Validation

	protected function validate_pag($pag = 1) : Int {
		return filter_var($pag, FILTER_VALIDATE_INT) && $pag > 0 ? $pag : 1;
	}

	public function force_ready() : API {
		$this->API_body["force_ready"] = true;
		return $this;
	}
}
