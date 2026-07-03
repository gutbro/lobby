<?php // «








class CHRONOS {

	public static function initialize(){
		
		if(\REQUEST::requested_url() == "chronos"){
			
			// Si es llamado desde el CLI de Cron, ejecuta la búsqueda de tareas pendientes y llama a sus handlers
			
		}
	}

}