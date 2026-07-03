<?php // «

// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC MISTAKER CLASS
//
// ##################################################

// TODO:
// - Manejar correctamente los errores fatales
// - Documentar el uso de la clase
// Logs
// Notificar vía mail o en panel admin
// 

class SENTINEL {

	private static $display = false;

	// Registrar una función de manejo de errores
	public static function display_errors(Bool $switch = false) : Bool {
		
		self::$display = $switch;

		error_reporting(E_ALL);			// REPORTA TODOS LOS ERRORES (EN PANTALLA Y LOG)
		ini_set("display_errors", 1);	// INDICA SI MOSTRARLOS EN PANTALLA O NO
		ini_set("log_errors", 1);		// INDICA SI REGISTRARLOS EN EL LOG
		

		// AQUI MANEJA LOS ERRORES
		set_error_handler(function($errno, $errstr, $errfile, $errline){
			if(!in_array($errno, [E_WARNING, E_DEPRECATED])){
				self::$display
				? self::show_error("Ocurrió un error", $errstr, debug_backtrace())
				: self::show_friendly_error();
			}
		});


		// REGISTRAR UNA FUNCIÓN DE MANEJO DE EXCEPCIONES
		set_exception_handler(function($e){
			self::$display
			? self::show_error("Ocurrió una excepción no manejada", $e->getMessage(), [["file" => $e->getFile(), "line" => $e->getLine()], ...$e->getTrace()])
			: self::show_friendly_error();
		});


		// LLAMADO AL FINAL DEL SCRIPT
		// register_shutdown_function(function(){
			// if($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])){
				// self::$display
				// ? self::show_error("Ocurrió error fatal", $exception->getMessage(), $exception->getTrace())
				// : self::show_friendly_error();
			// }
		// });

		return $switch;
	}


	public static function get_constants() : Array {
		return array_filter(get_defined_constants(true)['Core'], fn($key) => str_starts_with($key, 'E_'), ARRAY_FILTER_USE_KEY);
	}



	private static function show_error(String $title, String $message, Array $trace){
			$parsed = \RENDER::parse("", '
			<!DOCTYPE html>
				<html lang="es">
				<head>
					<meta name="viewport" content="width=device-width, initial-scale=1.0">
					<meta charset="UTF-8">
					<title>{{title}}</title>
					<style>
					* {
						
						box-sizing: border-box;
					}
					body {
						box-sizing: border-box;
						font-family: monospace;
						margin:0;
						padding:0;
						height:100vh;
						/*display:flex;*/
						justify-content:center;
						align-items:center;
						background:#333;
					}
					main {
						background:#000;
						color:#fff;
						border-radius:5px;
						display: flex;
						flex-direction:column;
						justify-content:between;
						padding: 1em;
					}
					table{
						width: 100%;
						font-size: 1.2em;border: 1px solid gray;border-spacing: 0;
					}
					td {border: 1px solid rgba(128,128,128,.5); padding: .5em;color: #fff;}
					h1 {
						width: 100%;
						padding: .5em;
						margin: 0;
						text-align: center;
						background: red;
					}
					code {
						width: 100%;
						display: block;
						background-color: gray;
						padding: 1em;
						margin: .5em 0;
					}
					.bold {
						font-weight: bold;
						color: white;
					}
					</style>
				</head>
				<body>
					<main>
					<h1>{{title}}</h1>
					<code>{{message}}</code>
					<table>
						{{#trace}}
						<tr class="{{bold}}">
							<td>{{file}}</td>
							<td>{{func}}</td>
							<td>{{args}}</td>
						</tr>
						{{/trace}}
					</table>
					</main>
				</body>
			</html>
			',
			[
				"trace"		=> self::model($trace),
				"title"		=> $title,
				"message"	=> $message,
			]);

			http_response_code(500);
			die($parsed);
			exit();
	}

	private static function show_friendly_error(){
		http_response_code(500);
		die("Whoopsie");
		exit();
	}

	private static function model(Array $trace) : Array {
		$trace = array_reverse($trace);

		$result = [];

		foreach($trace as $i => $t){
			$result[] = [
				"file"	=> sprintf("%s : %s", $t["file"], $t["line"]),
				"func"	=> sprintf("%s%s%s", $t["class"], $t["type"], $t["function"]),
				"args"	=> json_encode($t["args"], true),
				"bold"	=> $i == (count($trace) - 1) ? "bold" : "",
			];
		}
		
		return $result;
	}
	
	private static function args($args, $k = null){
		$result = [];

		if(is_array($args)){
			foreach($args as $k => $a){
				$result[$k] = self::args($a, $k);
			}
		}
		else {
			$result[$k] = $args;
		}

		return $result;
	}

}