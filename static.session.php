<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC SESSION CLASS
//
// ##################################################

class SESSION {

	public static function start(){

		if(!session_id()) {

			// Retrieve config
			$config = \CONFIGURATION::get("admin", "session")->get_data();

			// Initialize
			self::save_path($config["save_path"]);
			self::name($config["session_name"]);

			// SET \CONFIGURATION FOR ALL \COOKIES (dont use session_set_cookie_params neither ini_set,
			// PHP ISSUE, that's why we re-set the cookie after session_start)

			\COOKIES::config("domain", $config["cookie_domain"]);
			\COOKIES::config("path", "/");
			\COOKIES::config("secure", $config["secure"]);

			session_start();

			// UPDATE CURRENT \SESSION COOKIE FOR CORRECT HANDLING (PHP ISSUE)
			// \COOKIES::set(self::name(), self::id());
		}

		return true;
	}

	public static function close($session_id = null){

		// Switch temporary to remote
		if($session_id){
			$current = self::switch_to($session_id);
			session_destroy();					// Destroy session handler data
			session_unset();					// Remove session handler
			self::switch_to($current);
		}

		// Delete current local session
		else {
			session_destroy();					// Destroy session handler data
			session_unset();					// Remove session handler
			unset($_SESSION);					// Explicitly remove data (to prevent execution time queries)
			\COOKIES::delete(self::name());		// Explicitly remove cookie (to prevent execution time queries)
		}

		return true;
	}

	public static function switch_to($session_id){
		$current_session_id = session_id();		// Backup current session id
		session_write_close();					// Close current session
		session_id($session_id);				// Set remote session id
		session_start();						// Open remote session
		return $current_session_id;
	}


	// \SESSION STATUS GETTERS/SETTERS

	public static function started(){
		return session_id() ? true : false;
	}

	public static function name($new_name = null){
		return $new_name ? session_name($new_name) : session_name();
	}

	public static function id($new_id = null){
		return $new_id ? session_id($new_id) : session_id();
	}



	// \SESSION CRUD METHODS

	public static function set(String $name, $value = null){

		// VALUE ? SET : DELETE
		if($value !== null)
			$_SESSION[$name] = $value;
		else
			unset($_SESSION[$name]);

		return $value;
	}

	public static function get(?String $name = null){
		return $name ? @$_SESSION[$name] : $_SESSION;
	}

	public static function update(String $name, $value = null){
		return self::set($name, $value);
	}

	public static function delete(String $name){
		return self::set($name);
	}


	// \CONFIGURATION SETTERS

	public static function save_path($save_path){
		return session_save_path($save_path);
	}

	public static function save_handler($save_handler){
		return session_set_save_handler($save_handler);
	}

	public static function release(){
		// LET FILE FREE
		return session_write_close();
	}

}