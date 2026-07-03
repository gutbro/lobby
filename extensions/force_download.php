<?php // «



function force_download(String $name){
	header('Content-Type: application/octet-stream');
	header('Content-Disposition:attachment;filename=' . $name);
	header('Expires: 0');
	header('Cache-Control: must-revalidate');
	header('Pragma: public');
	header('Content-Description: File Transfer');
}


function download_url(String $url, String $name){
	$content = file_get_contents_2($url);

	if($content === false) throw new \Mistake('Error al descargar el archivo.', 400);

	header('Content-Type: application/x-gzip');
	header('Content-Disposition:attachment;filename=' . $name);
	header('Content-Length: ' . strlen($content));
	header('Expires: 0');
	header('Cache-Control: must-revalidate');
	header('Pragma: public');
	header('Content-Description: File Transfer');
	die($content);
}