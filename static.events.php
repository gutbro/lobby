<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC EVENTS CLASS
//
// ##################################################

class EVENTS {

	// EXECUTE EVENT

	public static function trigger(String $module, String $event) : Bool {

		// Take caller arguments 3 and 4 (if any)
		$args = array_slice(func_get_args(), 0, 4);
		unset($args[0], $args[1]);
		$args = array_values($args);

		$__caller_context = debug_backtrace()[1];

		// Select callback and/or params if any
		switch(true){
			// NO ARGS && NO CALLBACK
			case !isset($args[0]) && !isset($args[1]):
				$trigger_callback = function(){};
				$trigger_arguments = [];
				break;

			// ARGS && NO CALLBACK
			case (isset($args[0]) && !is_callable($args[0])) && !isset($args[1]):
				$trigger_callback = function(){};
				$trigger_arguments = $args[0];
				break;

			// CALLBACK && NO ARGS
			case is_callable($args[0]) && !isset($args[1]):
				$trigger_callback = $args[0];
				$trigger_arguments = [];
				break;

			// ARGS && CALLBACK
			case (isset($args[0]) && !is_callable($args[0])) && (is_callable($args[1])):
				$trigger_callback = $args[1];
				$trigger_arguments = $args[0];
				break;

			// CALLBACK && ARGS
			case is_callable($args[0]) && (isset($args[0]) && !is_callable($args[0])):
				$trigger_callback = $args[0];
				$trigger_arguments = $args[1];
				break;
		}

		// Loop event levels
		foreach(glob(sdir(__MODULES__, "*")) as $path){
			foreach(glob(sdir($path, "events", "*.php")) as $file){
				$responser = basename($path);
				if(\LOBBY::has_module($responser) && pathinfo($file, PATHINFO_FILENAME) == $module){
					require_once $file;
					$classname = "\\" . $responser . "\\" . $module . "_events";

					// Event assigned?
					if(method_exists($classname, $event)){
						$instance = new $classname;
						isset($trigger_callback) ?
						$trigger_callback(call_user_func_array([$instance, $event], [$__caller_context, $trigger_arguments])) :
						call_user_func_array([$instance, $event], [$__caller_context, $trigger_arguments]);
					}
				}
			}
		}

		return true;
	}

}