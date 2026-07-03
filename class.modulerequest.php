<?php // «








class ModuleRequest {
	public $name;
	public $dir;

	public function __construct(String $caller){

		$caller_path = preg_replace('/[\/\\\\]class$/', '', dirname($caller));

		$this->dir = realpath(sdir($caller_path, "mustache"));

		$this->name = last(explode(DIRECTORY_SEPARATOR, $caller_path));

		return $this;
	}
}