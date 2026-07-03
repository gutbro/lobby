<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC WIDGETS CLASS
//
// ##################################################

class WIDGETS {

	private static $widget_list = [];
	private static $instances_list = [];
	private static $helpers_list = [];

	// "CONSTRUCTOR"

	public static function initialize(){

		// Itera los módulos partiendo de CORE y de HOME
		foreach(\LOBBY::generate_paths("modules", sdir("*", "widgets", "widget.*.php")) as $path){
			foreach(glob($path) as $filename){
				$filename = realpath($filename);

				// Únicamente los presentes en la lista de módulos
				if(\LOBBY::has_module(basename(dirname(dirname($filename))))){

					// Matchea el módulo/widget para añadirlo a la lista
					preg_match("/modules[\\\\\/](?<module>[^\\\\\/]+)[\\\\\/]widgets[\\\\\/]widget.(?<widget>[^.]+).php$/", $filename, $m);

					// ["module_name"]["widget_name"]
					self::$widget_list[$m["module"]][$m["widget"]] = [
						"filename"	=> $filename,
						"instance"	=> "\\$m[module]\\$m[widget]"
					];
				}
			}
		}
	}

	// Instanciar un Widget
	public static function instance(String $module, String $widget, $data = [], ?String $alias = null){

		if(!($picked_widget = @self::$widget_list[$module][$widget])) return false;

		// Instance
		require_once $picked_widget["filename"];
		$instance = new $picked_widget["instance"]($data);

		if($alias){
			self::$instances_list	[$module][$widget][$alias] = $instance;
			self::$helpers_list		[$module][$widget][$alias] = self::drawWidget($instance);
		} else {
			self::$instances_list	[$module][$widget] = $instance;
			self::$helpers_list		[$module][$widget] = self::drawWidget($instance);
		}

		return $instance;
	}


	// PARSE WHEN CALLED FROM RENDER
	private static function drawWidget(\lobby\Widget $instance) : Callable {
		// $argument comes from tpl calling {{somestring | W.filter}}
		return fn($arg = null) => \RENDER::parse($instance->get_partials(), $instance->get_template(), $instance->get_instance_data($arg));
	}

	// GETTERS
	public static function get_widgets() : Array {
		return self::$widget_list;
	}

	public static function get_instances() : Array {
		return self::$instances_list;
	}

	public static function get_helpers() : Array {
		return self::$helpers_list;
	}
}