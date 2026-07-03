<?php // «








class MustacheInstance {
	public $handler;

	public function __construct(){

		\LOBBY::require_vendor_file("Mustache/Autoloader.php"); // v: mustache.php-2.14.2

		\Mustache_Autoloader::register();

		$this->handler = new \Mustache_Engine([
			"loader"	=> $this->set_partials(\LOBBY::generate_paths("ui")),
			'helpers'	=> [
				"html_entities"	=> fn($text) => str_replace(["{", "}"], ["&#123;", "&#125;"], htmlentities($text)),
				"stripslashes"	=> fn($text) => stripslashes($text),
				"implode"		=> fn($text) => !is_array($text) ? $text : implode(" ", $text),
				"json_encode"	=> fn($text) => json_encode($text),
			],
			'pragmas'	=> [Mustache_Engine::PRAGMA_FILTERS],
		]);

		return $this;
	}

	public function parse(String $template_path, String $template_name, ?Array $data_object = null) : String {
		try {

			$current = $this->handler->getLoader();
			$this->handler->setLoader($this->set_partials([$template_path]));
			$rendered = $this->handler->render($template_name, $data_object ?? []);
			$this->handler->setLoader($current);

			return $rendered;

		} catch(\TypeError $e){
			ªªª("Alguno de los parámetros es un array");
		}
	}


	private function set_partials(Array $partials) : Mustache_Loader_CascadingLoader {
		$result = [];

		foreach($partials as $partial)
			if(is_dir($partial))
				$result[] = new Mustache_Loader_FilesystemLoader($partial);

		return new Mustache_Loader_CascadingLoader([...$result, new Mustache_Loader_StringLoader]);
	}

}