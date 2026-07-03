<?php // «



function getIPData(String $ip) : Array {
	$location = json_decode(file_get_contents2('https://api.ipbase.com/v1/json/' . $ip, 2), true);
	$details = json_decode(file_get_contents2("http://ipinfo.io/" . $ip . "/json", 2), true);

	return [
		"country_code"		=> @$location["country_code"],
		"country_name"		=> @$location["country_name"],
		"region_code"		=> @$location["region_code"],
		"region_name"		=> @$location["region_name"],
		"city"				=> @$location["city"],
		"zip"				=> @$details["postal"],
		"time_zone"			=> @$location["time_zone"],
		"latitude"			=> @$location["latitude"],
		"longitude"			=> @$location["longitude"],
		"metro"				=> @$location["metro_code"],
		"host_name"			=> @$details["hostname"],
		"host_provider"		=> @$details["org"]
	];
}