<?php // «



class Navigation {
	protected $dir = null;
	protected $lang = null;

	// Aquí se manejan los aspectos de navegación de los módulos
	/*

	Utiliza un método lang para separar por idiomas en carpetas
	Los módulos heredan esta clase para que cualquier otro módulo que requiera información del mismo la obtenga
	
	Método menus
		devuelve los menús disponibles del módulo

	Método breadcrumbs
		genera una cadena breadcrumb con los títulos en lang correcto
	Método fix url
		para manejar urls canónicas y redirecciones



	Debería ser estático para manejar los listens? Creo que no, estos deberían estar en inglés siempre

	Cómo se manejan los menús ya creados en config?
	Se copia el array? Buena idea, si no, instanciar cada vez sería terrible

	*/
	
	protected function lang(String $msg){
		
		// Llama una vez a lang si no se ha requerido el archivo de lang
		$module = explode("\\", get_class($this))[0];

		if(is_null($this->lang)) $this->lang = \LANG::get_navigation($module);

		return $this->lang[$msg];
	}

}