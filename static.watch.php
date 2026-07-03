<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC WATCH CLASS
//
// ##################################################

class WATCH {

	private static $time_values = [
		"year"		=> 31536000,	// 60 * 60 * 24 * 365,
		"month"		=> 2592000,		// 60 * 60 * 24 * 30,
		"week"		=> 604800,		// 60 * 60 * 24 * 7,
		"day"		=> 86400,		// 60 * 60 * 24,
		"hour"		=> 3600,		// 60 * 60,
		"minute"	=> 60,			// 60,
		"second"	=> 1,			// 1,
	];

	private static $lang = null;
	
	public static function initialize() : Bool {

		date_default_timezone_set('UTC');

		if(!is_null(self::$lang)) return true;

		self::$lang = \LANG::get_core("watch");

		$a = \CONFIGURATION::get("admin", "site")->get_data("date");

		self::$lang["formats"]["complete"] = $a["complete"];
		self::$lang["formats"]["readable"] = $a["readable"];

		return true;
	}

	public static function format(String $then_datetime) : Array {

		self::initialize();
		$then = self::formalize_dates($then_datetime);
		$left = self::difference_in_secs($then); // Remaining seconds to count
		$str = [];

		return [
			"label"		=> self::translate($then->format(self::$lang["formats"]["readable"])),
			"title"		=> self::translate($then->format(self::$lang["formats"]["complete"])),
			"datetime"	=> $then->format("c"),
		];
	}

	public static function left(String $then_datetime, Int $items = 1) : Array {

		self::initialize();
		$then = self::formalize_dates($then_datetime);
		$left = -self::difference_in_secs($then); // Remaining seconds to count
		$str = [];

		foreach(self::$time_values as $key => $seconds){
			if(($remaining = floor($left / $seconds)) > 0){ // Remaining seconds?
				$str[] = $remaining . " " . self::$lang["time_names"][$key][$remaining == 1 ? 0 : 1]; // Append {n} {times}
				$left -= $remaining * $seconds; // Substract "consumed" seconds
			}
		}

		return [
			"label"		=> implode(", ", array_slice($str, 0, $items)),
			"title"		=> self::translate($then->format(self::$lang["formats"]["complete"])),
			"datetime"	=> $then->format("c"),
		];
	}

	public static function ago(String $then_datetime) : Array {

		self::initialize();
		$then = self::formalize_dates($then_datetime);
		$difference = self::difference_in_secs($then);

		if($difference < 1) $output = self::$lang["early"]; // Less than 1 sec? right yet
		else // More? Calculate pieces of label
			foreach(self::$time_values as $key => $seconds){ // Seek for lowest and nearest {time}
				if(($left = floor($difference / $seconds)) > 0)
					switch(true){
						// Predefine 1 {time} ago:
						case $left == 1 && $key == "day"	: $output = self::$lang["absolute_times"]["yesterday"];	break 2;
						case $left <  6 && $key == "day"	: $output = sprintf(self::$lang["absolute_times"]["weekday"], self::$lang["weekdays"][$then->format("l")]); break 2;
						case $left == 1 && $key == "week"	: $output = self::$lang["absolute_times"]["lastweek"];	break 2;
						case $left == 1 && $key == "month"	: $output = self::$lang["absolute_times"]["lastmonth"];	break 2;
						case $left == 1 && $key == "year"	: $output = self::$lang["absolute_times"]["lastyear"];	break 2;
						// Not predefined: {n} {time} ago:
						default 							: $output = sprintf(self::$lang["absolute_times"]["ago"], $left, self::$lang["time_names"][$key][$left == 1 ? 0 : 1]); break 2;
					}
			}

		return [
			"label"		=> $output,
			"title"		=> self::translate($then->format(self::$lang["formats"]["complete"])),
			"datetime"	=> $then->format("c"),
		];
	}

	public static function age(String $birthdate) : Int {

		self::initialize();
		// Datetime handler for given and current date
		$then = new \DateTime($birthdate);
		$now = new \DateTime("now");

		$interval = $now->diff($then);

		return (int)$interval->format("%Y");
	}

	public static function get_calendar(Int $years = 100, ?\DateTime $current = null) : Array {

		self::initialize();
		$curr = !is_null($current);
		$curr_day	= $curr ? (int)$current->format("d") : 0;
		$curr_year	= $curr ? (int)$current->format("Y") : 0;
		$curr_month	= $curr ? (int)$current->format("m") : 0;

		$ret = [];
		for($i = 1; $i <= 31; $i++){
			$ret["days"][] = ["value" => $i, "label" => $i, "current" => $curr_day == $i];
		}
		foreach(array_values(self::$lang["shortmonths"]) as $i => $v){
			$ret["months"][] = ["value" => ($i + 1), "label" => $v, "current" => $curr_month == ++$i];
		}
		for($i = date("Y"); $i >= date("Y") - $years; $i--){
			$ret["years"][] = ["value" => $i, "label" => $i, "current" => $curr_year == $i];
		}
		return $ret;
	}

	public static function get_timezones(?String $current = null) : Array {

		self::initialize();
		try {
			$curr = new \DatetimeZone($current);
		} catch(Exception $e){
			$curr = new \DatetimeZone("UTC");
		}
		
		$sorted = [];
		$tz = \DateTimeZone::listIdentifiers();
		foreach($tz as $timezone) {
			$exp = explode("/", $timezone);
			$city = str_replace('_', ' ', end($exp));
			$dtz = new \DateTimeZone($timezone);
			$offset = $dtz->getOffset(new \DateTime);
			$sign = ($offset < 0) ? '-' : '+';
			$hours = abs($offset) / 3600;
			$offset_string = sprintf("%s%02d:00", $sign, $hours);
			$sorted[] = ["label" => "$city ($offset_string)", "value" => $timezone, "current" => $timezone == $curr->getName()];
		}
		array_multisort(array_column($sorted, 'label'), SORT_ASC, $sorted);
		return $sorted;
	}

	public static function get_time_zone_adjustment() : String {
		date_default_timezone_set("UTC");

		$mins	= (new DateTime())->getOffset() / 60;

		$sign	= $mins < 0 ? "-" : "+";

		$hours	= substr( "00" . abs( floor( $mins / 60 ) ), - 2 );
		$_mins	= substr( "00" . ( $hours * 60 - $mins ), - 2 );

		return "$sign$hours:$_mins";
	}


	private static function formalize_dates(String $then_datetime) : \DateTime {

		self::initialize();
		// Datetime handler for given and current date
		$then = new \DateTime($then_datetime);

		// Set the timezone provided for navigator if valid or UTC
		$cookie_tz = \COOKIES::get("timezone");
		$user_tz = in_array($cookie_tz, \DateTimeZone::listIdentifiers()) ? $cookie_tz : "UTC";
		$then->setTimeZone(new \DateTimeZone($user_tz));

		return $then;
	}

	private static function difference_in_secs(\DateTime $then) : Int {

		self::initialize();
		$now = new \DateTime("now");
		return strtotime($now->format("c")) - strtotime($then->format("c"));
	}

	private static function translate(String $str) : String {

		self::initialize();
		// Replace complete first (preventing replacement of incomplete words)
		$str = str_replace(array_keys(self::$lang["weekdays"]), self::$lang["weekdays"], $str);
		$str = str_replace(array_keys(self::$lang["shortweekdays"]), self::$lang["shortweekdays"], $str);
		$str = str_replace(array_keys(self::$lang["months"]), self::$lang["months"], $str);
		$str = str_replace(array_keys(self::$lang["shortmonths"]), self::$lang["shortmonths"], $str);

		return $str;
	}





	public static function interval(Int $days, String $format = 'Y-m-d') : Array {

		$now = (new \DateTime)->setTimezone(\LOBBY::$timezone)->setTimestamp(strtotime("now"));
		$then = clone $now;
		$then->modify("-$days day");

		return [$then->format($format), $now->format($format)];
	}

	public static function days_ago(Int $days = 7, String $format = 'Y-m-d\TH:i:s.vO') : String {
		$curr_dt = new \DateTime('now', \LOBBY::$timezone);

		$ago = clone $curr_dt;
		$ago->modify(sprintf('-%s days', $days));
		$ago->setTime(0, 0, 0);

		return $ago->format($format);
	}

	public static function date_interval(?String $days, String $format = 'Y-m-d\TH:i:s.vO') : Array {
		if(is_null($days) || empty($days)) return [];

		list($start, $end) = explode(" - ", $days);

		return [
			\DateTime::createFromFormat("Y-m-d", $start, \LOBBY::$timezone)->setTime(0, 0, 0)->format($format),
			\DateTime::createFromFormat("Y-m-d", $end, \LOBBY::$timezone)->setTime(0, 0, 0)->modify("+1 day -1 second")->format($format)
		];
	}

	public static function get_interval_dates(Int $days = 7) : Array {
		$to = (new \DateTime('now', \LOBBY::$timezone))->setTime(0, 0, 0)->modify('+1 day -1 second');

		$from = (clone $to)->setTime(0, 0, 0)->modify("-{$days} day");

		return [$from, $to];
	}

}