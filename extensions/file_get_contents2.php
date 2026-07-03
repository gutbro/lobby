<?php // «


function file_get_contents2(String $url, ?Int $max_timeout = null) : ?String {
	$ch = curl_init($url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	if(!is_null($max_timeout)) curl_setopt($ch, CURLOPT_TIMEOUT, $max_timeout);
	$response = curl_exec($ch);
	curl_close($ch);
	return $response ?: "";
}

function file_get_contents_2(String $url) :? String {
	return file_get_contents($url, false, stream_context_create(["ssl" => ["verify_peer" => false, "verify_peer_name" => false]]));
}