<?php // «
namespace Lobby;


/*

TODO: Añadir prefijos a las tablas
Compile:
	- Prepara un módulo para ser exportado
	- Recibe los parámetros de las cosas que van a ser exportadas (esto no lo determina el install del módulo, sino la app en general)

Recover:
	Carga una backup generada de una instalación fallida

prepare_to_install (ui):
	- Verifica si existen versiones anteriores y se ofrece descargar una copia de seguridad de:
		- Archivos de configuración
		- Tablas
		- Archivos en /uploads
		- Archivos del módulo
		- Archivos de eventos
	- Mostrar en la UI y elegir con checks qué se va a instalar/eliminar/backup

Install:
	- Recibe los parámetros de las cosas que se van a reemplazar/conservar del módulo
	- Recibe un captcha para confirmar la instalación
	- Llama a uninstall() pasando los parámetros de las cosas actuales que se van a borrar
	- Llama a cada archivo de configuración para crear en config su propio archivo
*/






class Installer extends \API {

	private $tmp_dir = "";
	private $tables_structures = [];
	private $unexistent_tables = [];
	private $module_files = [];
	private $events_files = [];


	public function __construct(){
		$this->tmp_dir = sdir(__HOME__, "uploads", "modules");
		
		return $this;
	}

	protected function lang($msg){
		$lang = [
			"cant_export"			=> "No se pudo crear el archivo zip.",
			"exported"				=> "¡Módulo exportado exitosamente!",
			"missing_tables"		=> "Hay algunas tablas que no existen.",

			"cant_create_tmp_dir"	=> "El directorio tmp no existe y no puede crearse.",
			"cant_write_tmp_dir"	=> "El directorio tmp no permite modificaciones.",

			"unexistent_zip"		=> "No se pudo encontrar el archivo .zip.",
			"cant_open_zip"			=> "No se pudo leer el archivo .zip.",
			"cant_extract_zip"		=> "No se pudo extraer el archivo .zip.",

			"installed"				=> "¡El módulo se instaló con éxito!",
			"uninstalled"			=> "¡El módulo se desinstaló con éxito!",
		];

		return $lang[$msg];
	}


	// ##################################################
	// EXPORT

	public function export($version = "1.0", $alias = "untitled") : \API {
		try {

			// TODO: Añadir exportación de configuraciones
			// TODO: Añadir backup de /uploads

			$this->obtain_tables_structures();
			$this->module_files = $this->list_module_files(sdir(__MODULES__, $this->module_name, "*"));
			$this->events_files = $this->list_module_events();

			// If there's at least 1 unexistent table
			if(!empty($this->unexistent_tables)) throw new \Mistake($this->lang("missing_tables"), 400, $this->unexistent_tables);

			return $this->create_zip();

		} catch(\Mistake $e){return $this->handle_mistakes($e);}
	}

	private function obtain_tables_structures() : \API {

		$this->tables_structures = [];
		$this->unexistent_tables = [];

		// Obtiene la estructura de cada tabla de la lista
		foreach($this->tables_list as $table){

			$exists = \RDR::QUERY("SHOW TABLES LIKE '$table';")->RUN();
			if(!count($exists)) {
				$this->unexistent_tables[] = $table;
			}

			// Si ya hay elementos en $unexistent, no genera más los SHOW CREATE
			elseif(empty($this->unexistent_tables)) {
				$result = \RDR::QUERY("SHOW CREATE TABLE `$table`;")->RUN();

				$create_table = $result[0]["Create Table"];
				$create_table = preg_replace('/AUTO_INCREMENT=\d+/', '', $create_table); // Elimina auto_increment
				$this->tables_structures[] = $create_table;
			}
		}

		return $this;
	}

	private function dump() : String {
		$config = \CONFIGURATION::get("admin", "database")->get_data();

		$export_filename = sdir($this->tmp_dir, 'dump.sql');

		require_once __HOME__ . "/vendor/shuttle-export/dumper.php";

		$dumper = \Shuttle_Dumper::create([
			'host'				=> $config["host"],
			'username'			=> $config["user"],
			'password'			=> $config["pass"],
			'db_name'			=> $config["database"],
			'include_tables'	=> $this->tables_list,
		]);
		$dumper->dump($export_filename);

		return $export_filename;
	}

	private function list_module_files(String $dir) : Array {

		$module_files = [];

		foreach(glob($dir) as $element){
			if(is_file($element)){
				if(strpos(basename(dirname($element)), "_") !== 0){

					// Delete Absolute Path for this module
					$absolute_path = realpath(sdir(__MODULES__, $this->module_name));
					$absolute_file = realpath($element);

					$module_files[] = ltrim(str_replace($absolute_path, '', $absolute_file), DIRECTORY_SEPARATOR);
				}
			}

			elseif(is_dir($element)){
				$module_files = array_merge($module_files, $this->list_module_files(sdir($element, "*")));
			}
		}

		return $module_files;
	}

	private function list_module_events() : Array {
		$events_files = [];

		foreach(glob(sdir(__HOME__, "events", "*", "*")) as $element){
			$filename = pathinfo($element, PATHINFO_FILENAME);

			if($filename == $this->module_name){
				// Delete Absolute Path for this module
				$absolute_path = realpath(__HOME__ . DIRECTORY_SEPARATOR . "events");
				$absolute_file = realpath($element);

				$events_files[] = ltrim(str_replace($absolute_path, '', $absolute_file), DIRECTORY_SEPARATOR);
			}
		}

		return $events_files;
	}

	private function create_zip() : \API {

		$this->validate_tmp_dir();

		$zip_path = sdir($this->tmp_dir, $this->module_name . "-compiled.zip");

		// Crear un nuevo objeto ZipArchive
		$zip = new \ZipArchive();

		// Abrir el archivo zip en modo de escritura
		if ($zip->open($zip_path, \ZIPARCHIVE::CREATE | \ZIPARCHIVE::OVERWRITE) !== true)
			throw new \Mistake($this->lang("cant_export"), 400);


		// Añade los archivos del módulo
		foreach($this->module_files as $file){
			$file_path = sdir(__MODULES__, $this->module_name, $file);
			$zip->addFile($file_path, "modules/$this->module_name/$file");
		}

		// Añade los archivos de eventos
		foreach($this->events_files as $file){
			$file_path = sdir(__HOME__, "events", $file);
			$zip->addFile($file_path, "events/$file");
		}

		// Crea el archivo SQL y lo añade
		$zip->addFromString("database_tables.sql", implode(";\r\n\r\n", $this->tables_structures));

		$export_filename = $this->dump();
		$zip->addFile($export_filename, "dump.sql");

		// Cerrar el archivo zip
		$zip->close();

		return $this
			->message($this->lang("exported"))
			->status(200);
	}




	// ##################################################
	// INSTALLATION

	public function install(Array $params, Array $file) : \API {
		try {

			\VIEWER::require_privileges(["admin:admin"]);

			// TODO: Requiere Pass + Captcha

			$this->extract_files($file["tmp_name"]);

			// $this->uninstall();

			// Si alguna tabla no pudo crearse, borra todo lo anterior
			$this->create_tables();
			// if(!empty($this->create_tables_errors)) $this->drop_tables();

			rename(sdir($this->tmp_dir, "modules"), sdir(__HOME__));
			rename(sdir($this->tmp_dir, "events"), sdir(__HOME__));

			return $this
				->message($this->lang("installed"))
				->status(201);

		} catch(\Mistake $e){return $this->handle_mistakes($e);}
	}

	private function extract_files(String $filename)  {

		// Valida el directorio TMP y lo limpia
		$this->validate_tmp_dir();
		$this->delete_dir($this->tmp_dir);

		// Valida el archivo ZIP
		if(!file_exists($filename)) throw new \Mistake($this->lang("unexistent_zip"), 400);

		// Extrae en la carpeta raíz (para que los archivos se acomoden solos)
		$zip = new \ZipArchive;
		if(!$zip->open($filename)			) throw new \Mistake($this->lang("cant_open_zip"), 400);
		if(!$zip->extractTo($this->tmp_dir)	) throw new \Mistake($this->lang("cant_extract_zip"), 400);
		$zip->close();

		// Limpia la carpeta temporal (aún si hubo excepciones)

		return $this;
	}

	private function create_tables() : Bool {
		
		// Si el módulo tiene un archivo de creación de tablas, lo ejecuta
		$filename = $this->tmp_dir . "/database_tables.sql";

		if(!file_exists($filename)) return true;

		$tables = file_get_contents($filename);
		$tables = array_filter(array_map("trim", explode(";", $tables)));

		$this->create_tables_errors = [];

		foreach($tables as $table){
			$result = \RDR::QUERY($table)->RUN();
			if(!$result == true) $this->create_tables_errors[] = $table;
		}

		return true;
	}





	// ##################################################
	// UNINSTALL

	public function uninstall(){
		try {

			\VIEWER::require_privileges(["admin:admin"]);

			// TODO: Requiere Pass + Captcha

			$this->drop_tables();
			$this->drop_directories();

			return $this
				->message($this->lang("uninstalled"))
				->status(200);

		} catch(\Mistake $e){return $this->handle_mistakes($e);}
	}

	private function drop_tables(){
		foreach($this->tables_list as $table){
			\RDR::QUERY("DROP TABLE IF EXISTS `$table`")->RUN();
		}
	}

	private function drop_directories(){

		// Elimina el directorio del módulo junto con sus archivos
		$this->delete_dir(sdir(__MODULES__, $this->module_name));

		// Busca los archivos de evento y los elimina (no elimina el directorio)
		foreach($this->list_module_events() as $event_file){
			unlink(sdir(__HOME__, "events", $event_file));
		}

		return true;
	}



	private function delete_dir(String $dir) : \API {
		foreach(glob(sdir($dir, "*")) as $element) {
			is_dir($element) ? $this->delete_dir($element) : unlink($element);
		}
		rmdir($dir);

		return $this;
	}

	private function validate_tmp_dir() : \API {

		// Si no existe y no puede crearse
		\PATHY::make_if_missing($this->tmp_dir);

		// Si no es escribible y no puede alterarse
		if(!is_writable($this->tmp_dir) && ! chmod($this->tmp_dir, 0777))
			throw new \Mistake($this->lang("cant_write_tmp_dir"), 400);

		// TODO: Si no está vacío, notifica que se limpió

		return $this;
	}

}