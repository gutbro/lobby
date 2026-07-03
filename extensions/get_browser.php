<?php // «

function getBrowser(){
    $u_agent	= $_SERVER['HTTP_USER_AGENT'];
    $bname		= 'Navegador desconocido';
    $platform	= 'SO desconocido';
    $version	= "";


    if (preg_match('/linux/i', $u_agent)) {//First get the platform?
        $platform = 'Linux';
    } elseif (preg_match('/macintosh|mac os x/i', $u_agent)) {
        $platform = 'MAC';
    } elseif (preg_match('/windows|win32/i', $u_agent)) {
        $platform = 'Windows';
    }


    if(preg_match('/MSIE/i',$u_agent) && !preg_match('/Opera/i',$u_agent)) {// Next get the name of the useragent yes seperately and for good reason
        $bname	= 'Internet Explorer';
        $ub		= "MSIE";
    } elseif(preg_match('/Firefox/i',$u_agent)) {
        $bname	= 'Mozilla Firefox';
        $ub		= "Firefox";
    } elseif(preg_match('/Chrome/i',$u_agent)) {
        $bname	= 'Google Chrome';
        $ub		= "Chrome";
    } elseif(preg_match('/Safari/i',$u_agent)) {
        $bname	= 'Apple Safari';
        $ub		= "Safari";
    } elseif(preg_match('/Opera/i',$u_agent)) {
        $bname	= 'Opera';
        $ub		= "Opera";
    } elseif(preg_match('/Netscape/i',$u_agent)) {
        $bname	= 'Netscape';
        $ub		= "Netscape";
    }


    $known		= ['Version', $ub, 'other']; // finally get the correct version number
    $pattern	= '#(?<browser>' . join('|', $known) . ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';

	if (!preg_match_all($pattern, $u_agent, $matches)) { // we have no matching number just continue

    }

    $i = count($matches['browser']); // see how many we have
    if ($i != 1) {
        if (strripos($u_agent,"Version") < strripos($u_agent,$ub)){ //we will have two since we are not using 'other' argument yet
            $version= $matches['version'][0];						//see if version is before or after the name
        } else {
            $version= $matches['version'][1];
        }
    } else {
        $version= $matches['version'][0];
    }

    if ($version==null || $version=="") {$version="?";}// check if we have a number

    return [
        'userAgent'	=> $u_agent,
        'name'		=> $bname,
        'version'	=> $version,
        'platform'	=> $platform,
        'pattern'	=> $pattern
    ];
}