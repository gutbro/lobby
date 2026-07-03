<?php // «
// ##################################################
//
// COPYRIGHT (C) 2021 MARIO LÓPEZ
// LOBBY FRAMEWORK v 5.0
// CURLY CLASS
//
// ##################################################

class Curly {

	private $multi_handler = null;
	protected $nodes = [];
	private $curl_handles = [];
	private $i = 0;
	private $errors = [];
	private $executed;

	private $lang = [
		"invalid_url"		=> "CURLY EXCEPTION: Invalid URL (%s)",
		"invalid_query"		=> "CURLY EXCEPTION: Invalid Query",
		"curl_error"		=> "CURLY EXCEPTION",
	];

	public function __desctruct(){
		// curl_close($this->instance);
	}


    private function add(String $url, String $method, Array $data = []) : Curly {
		$data = array_extend([
			"query"		=> [],
			"body"		=> [],
			"headers"	=> [],
			"cookies"	=> [],
			"options"	=> [],
			"json"		=> true,
		], $data);

		$method = strtoupper($method);

        $this->nodes[] = [
			"request"	=> [
				"url"		=> $this->set_url($url),
				"method"	=> $method,
				"query"		=> $this->set_query($data),
				"body"		=> $this->set_body($data),
				"headers"	=> $this->set_headers($data),
				"cookies"	=> $this->set_cookies($data),
				"options"	=> $this->set_options($data),
				"json"		=> $data["json"],
			],
			"response"	=> [
				"code"		=> null,
				"body"		=> null,
				"headers"	=> null,
			],
        ];

		return $this;
    }


    public function get(String $url, Array $data = []) : Curly {
        return $this->add($url, 'GET', $data);
    }

    public function post(String $url, Array $data = []) : Curly {
        return $this->add($url, 'POST', $data);
    }

    public function patch(String $url, Array $data = []) : Curly {
        return $this->add($url, 'PATCH', $data);
    }

    public function put(String $url, Array $data = []) : Curly {
        return $this->add($url, 'PUT', $data);
    }

    public function delete(String $url, Array $data = []) : Curly {
        return $this->add($url, 'DELETE', $data);
    }



    public function run($stop = false) : Curly {
		if($stop) ªªª($this->summary());
		
        $this->multi_handler = curl_multi_init();

		// INSTANCIA Y PREPARA CADA ITEM
        foreach($this->nodes as $id => $node) {

            $handler = curl_init();

			// AÑADE QUERY O BODY
            curl_setopt_array($handler, [
                CURLOPT_URL					=> $node["request"]['url'] . $node["request"]["query"],
				CURLOPT_POST				=> $node["request"]["method"] === "POST",
                CURLOPT_CUSTOMREQUEST		=> $node["request"]['method'],
				CURLOPT_POSTFIELDS			=> $node["request"]["body"],	// Calculado en set_body
				CURLOPT_HTTPHEADER			=> $node["request"]["headers"],	// Calculado en set_body
				CURLOPT_COOKIE				=> $node["request"]["cookies"],

                CURLOPT_RETURNTRANSFER		=> $node["request"]["options"]["returntransfer"],
				CURLOPT_NOSIGNAL			=> $node["request"]["options"]["nosignal"],
				CURLOPT_CONNECTTIMEOUT		=> $node["request"]["options"]["connecttimeout"],
				CURLOPT_TIMEOUT_MS			=> $node["request"]["options"]["timeout_ms"],
				CURLOPT_HTTP_VERSION		=> CURL_HTTP_VERSION_1_1,
				CURLOPT_HEADER				=> true,
            ]);
			

            $this->curl_handles[$id] = $handler;
            curl_multi_add_handle($this->multi_handler, $handler);
        }



		// EJECUTA TODOS LOS ITEMS
        $active = null;
        do {
            $status = curl_multi_exec($this->multi_handler, $active);
        } while ($status === CURLM_CALL_MULTI_PERFORM || $active);



		// ORGANIZA LAS RESPUESTAS
        foreach ($this->curl_handles as $id => $handler) {

            // OBTIENE LOS DATOS DE RESPUESTA
            $header_size = curl_getinfo($handler, CURLINFO_HEADER_SIZE);
			$code = curl_getinfo($handler, CURLINFO_HTTP_CODE);

			$this->nodes[$id]["response"] = [
				"code"			=> is_int($code) ? (int)$code : -1,
				"header_size"	=> $header_size,
				"headers"		=> array_filter(explode("\r\n", substr(curl_multi_getcontent($handler), 0, $header_size))),
				"body"			=> substr(curl_multi_getcontent($handler), $header_size),
				"raw"			=> curl_multi_getcontent($handler),
			];

            if (!empty($error = curl_error($handler))) {
                $this->errors[$i] = [
					"error"		=> $error,
					"errno"		=> curl_errno($handler),
					"details"	=> curl_strerror(curl_errno($handler)),
					"headers"	=> $this->nodes[$id]["response"]["headers"],
				];
                // continue; // Pasar a la siguiente solicitud si hay un error
            }

            curl_multi_remove_handle($this->multi_handler, $handler);
        }

        // curl_multi_close($this->multi_handler);
        $this->executed = true;

		if(!empty($this->errors)) throw new \Mistake(sprintf($this->lang["curl_error"]), 400, $this->errors);
		
		if($stop) ªªª($this->summary());

		return $this;
    }




	private function set_url(String $url) : String {
		if (!preg_match('/^(https?|ftp):\/\/[^\s\/$.?#].[^\s]*$/i', $url) && filter_var($url, FILTER_VALIDATE_URL)) throw new \Mistake(sprintf($this->lang["invalid_url"], $url), 400);

		return $url;
	}

	private function set_query(Array $data) : String {

		// Verifica que los elementos no sean arrays multidimensionales
		$errors = [];
		foreach($data["query"] as $element){
			// if(is_array($element)) 
				//$errors[] = $element;
		}
		if(!empty($errors)) throw new \Mistake($this->lang["invalid_query"], 400, $errors);

		return !empty($data["query"]) ? ('?' . http_build_query($data["query"])) : "";
	}

	private function set_body(Array $data) {
		if(empty($data["body"]) && empty($data["files"])) return "";

		switch(true){
			case !empty($data["files"])	:

				$append = [];
				foreach($data["files"] as $key => $file){
					$append[$key] = curl_file_create($file["tmp_name"], mime_content_type($file["tmp_name"]), $file["name"]);
				}

				return array_merge($data["body"], $append);

			case $data["json"]	: return json_encode($data["body"], JSON_HEX_APOS|JSON_HEX_QUOT);
			default				: return http_build_query($data["body"]);
		}
	}

	private function set_headers(Array $data, Int $len = 0) : Array {
		$merge = [];

		switch(true){
			case !empty(@$data["headers"]["content-type"])	:
			case !empty(@$data["headers"]["Content-Type"])	: break;
			case !empty($data["files"])						: $merge[] = "Content-Type: multipart/form-data"; break;
			case $data["json"] && !empty($data["body"])		: $merge[] = "Content-Type: application/json"; break;
			default											: $merge[] = "Content-Type: application/x-www-form-urlencoded"; break;
		}

		// Si se pasaron Headers como [key => value] se convierten
		if(array_values($data["headers"]) !== $data["headers"])
			$data["headers"] = array_map2(function($key, $value){return "$key: $value";}, $data["headers"], false); // false = remove keys


		$merge[] = "Connection: keep-alive";   // Mantener la conexión abierta
		// $merge[] = "Keep-Alive: timeout=5, max=1000";  // Tiempo de espera y número máximo de solicitudes permitidas

		return array_values(array_merge($data["headers"], $merge));
	}

	private function set_cookies(Array $data) : String {
		return http_build_query($data["cookies"]);
	}

	private function set_options(Array $data) : Array {
		return array_extend([
			"returntransfer"	=> true,
			"nosignal"			=> 1,
			"connecttimeout"	=> 0, // 0 = infinite
			"timeout_ms"		=> 0,
		], $data["options"]);
	}



	public function first() : Curly {
		$this->i = 0;
		return $this;
	}

	public function get_nodes(){
		return $this->nodes;
	}

	public function get_code() : Int {
		return @((int)$this->nodes[$this->i]["response"]["code"]);
	}

	public function get_all_codes() : Array {
		return array_map(function($i){return (int)$i["response"]["code"];}, $this->nodes);
	}

	public function get_body(Bool $json = true){
		return $this->get_data($json);
	}

	public function get_all_bodies(Bool $json = true){
		return $this->get_all_data($json);
	}

	public function get_data(Bool $json = true){
		return @($json ? json_decode($this->nodes[$this->i]["response"]["body"], true) : $this->nodes[$this->i]["response"]["body"]);
	}

	public function get_all_data(Bool $json = true){
		return array_map(function($i)use($json){return $json ? json_decode($i["response"]["body"], true) : $i["response"]["body"];}, $this->nodes);
	}

	public function get_headers(){
		return $this->nodes[$this->i]["response"]["headers"];
	}

	public function get_all_headers(){
		return array_map(function($i){return $i["response"]["headers"];}, $this->nodes);
	}

	public function get_url() : String {
		return $this->nodes[$this->i]["request"]["url"];
	}

	public function get_all_urls() : Array {
		return array_map(function($i){return $i["request"]["url"];}, $this->nodes);
	}

	public function get_errors() : Array {
		return $this->errors;
	}

    public function summary() : Array {
        return [
			"nodes"		=> $this->nodes,
			"ran"		=> $this->executed
		];
    }

	public function rethrow(String $message) : Curly {
		// debug() && ªªª($message, $this->executed);
		if($this->executed){
			$codes = $this->get_all_codes();
			$errors = array_diff($codes, [200, 201, 202, 203, 204, 205, 206, 207, 208, 209, 210]);
			if($errors) throw new \Mistake($message, reset($errors));
		}

		return $this;
	}
}