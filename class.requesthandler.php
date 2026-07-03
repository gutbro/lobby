<?php // «








class RequestHandler {

	private $file_pointers = [];


	public function form_body() : ?Array {
		try {

			return $this->model_blocks($this->get_blocks($this->get_boundary()));

		} catch(Exception $e){
			return null;
		}
	}

	private function model_blocks(Array $blocks) : Array {
		$fields = [];
		$files = [];

		foreach($blocks as $block){
			if(empty($block))
				continue;

			if(strpos($block, "Content-Type") !== false)
				$files[] = $this->handle_file($block);

			else
				$fields[] = $this->handle_field($block);
		}

		// Filtra los que no tuvieron nombre
		$filtered = array_filter($fields, fn($i) => !is_null($i));

		// Une las claves que sean iguales de forma recursiva
		return [
			"body"	=> array_merge_recursive(...$filtered),
			"files"	=> array_merge_recursive(...$files),
		];
	}


	private function handle_field(String $block) : ?Array {

		preg_match("/name=\"([^\"]+)\"\r\n\r\n(.*?)\r\n$/s", $block, $matches);

		if(!isset($matches[1])) return null;

		return $this->build_url_encoded_array($matches[1], $matches[2]);
	}

	private function handle_file(String $block) : mixed {
		try {

			preg_match('/[\r\n]*Content-Disposition:\s*(?:[\w-]+);\s*name="([^"]+)";\s*filename="([^"]+)"[\r\n]*Content-Type:\s*([\w\/-]+)[\r\n]*/', $block, $filedata);

			list($headers, $file_field_name, $file_name, $file_mime_type) = $filedata;
			$file_raw = substr(str_replace($headers, "", $block), 0, -1);

			// CHECK THE UPLOADING FEATURE
			if(!in_array(strtolower(ini_get("file_uploads")), ["1", "true", "on", true, 1])) throw new Exception("", UPLOAD_ERR_NO_FILE);

			// FILE SIZE
			if(($file_size = strlen($file_raw)) > $this->get_max_size()) throw new Exception("", UPLOAD_ERR_INI_SIZE);

			if(!$tmp_resource = tempfile($file_raw)) throw new Exception("", UPLOAD_ERR_NO_TMP_DIR);

			if(fwrite($tmp_resource, $file_raw) === false) throw new Exception("", 5);

			$this->file_pointers[] = $tmp_resource; // Requiere mantener el puntero al archivo para no borrarlo

		} catch(Exception $e) {
			$error = $e->getCode();
		}

		$file_data = [
			"name"		=> @$file_name ?: "",
			"type"		=> @$file_mime_type ?: "",
			"tmp_name"	=> @stream_get_meta_data($tmp_resource)["uri"] ?: "",
			"error"		=> @$error ?: 0,
			"size"		=> @$file_size ?: 0,
		];

		return $this->build_url_encoded_array($file_field_name, $file_data);
	}


	private function build_url_encoded_array(string $input, String|Array $value) : Array {
		$keys = [];
		$pattern = '/\[([^\[\]]*)\]|([^\[\]]+)/';
		preg_match_all($pattern, $input, $matches);

		foreach($matches[0] as $i => $match){
			if($matches[2][$i] !== ''){
				$keys[] = $matches[2][$i];
			} else {
				$keys[] = $matches[1][$i];
			}
		}

		$result = [];
		$ref = &$result;

		foreach($keys as $i => $key){
			if($i === count($keys) - 1){
				if ($key === '') {
					$ref[] = $value;
				} else {
					$ref[$key] = $value;
				}
			} else {
				if($key === ''){
					$ref[] = [];
					end($ref);
					$ref = &$ref[key($ref)];
				} else {
					$ref[$key] = [];
					$ref = &$ref[$key];
				}
			}
		}

		return $result;
	}



	private function get_boundary() : String {

		if(!isset($_SERVER["CONTENT_TYPE"])) throw new Exception("");

		preg_match("/boundary=(.*)$/", $_SERVER["CONTENT_TYPE"], $matches);

		if (!isset($matches[1])) throw new Exception("");

		return $matches[1];
	}

	private function get_blocks(String $boundary) : Array {
		$blocks = preg_split("/-+$boundary/", file_get_contents("php://input"));
		array_pop($blocks);
		return $blocks;
	}

	private function get_max_size(){
		preg_match("/^(\d+)(\w+)$/", ini_get("upload_max_filesize") ?: "0", $max_size);

		switch(strtolower($max_size[2])){
			case "p": case "pb"	: return (int)$max_size[1] * pow(1024, 3);
			case "t": case "tb"	: return (int)$max_size[1] * pow(1024, 3);
			case "g": case "gb"	: return (int)$max_size[1] * pow(1024, 3);
			case "m": case "mb"	: return (int)$max_size[1] * pow(1024, 2);
			case "k": case "kb"	: return (int)$max_size[1] * 1024;
			case "b": default	: return (int)$max_size[1];
		}
	}

}