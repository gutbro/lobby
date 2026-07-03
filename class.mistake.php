<?php // «
// ##################################################
//
// COPYRIGHT (C) 2021 MARIO LÓPEZ
// LOBBY FRAMEWORK v 5.0
// MISTAKE CLASS
//
// ##################################################

class Mistake extends Exception {

	private $errors = [];
	public $redirect;

	function __construct(String $text, Int $code, Array $errors = []){

		parent::__construct($text, $code);

		$this->errors = $errors;

		return $this;
	}

	public function getErrors() : Array {
		return $this->errors;
	}

	public function redirect(String $url) : Exception {
		$this->redirect = $url;
		return $this;
	}

}