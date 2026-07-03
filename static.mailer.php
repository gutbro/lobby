<?php // «
// ##################################################
//
// COPYRIGHT (C) 2025 MARIO LÓPEZ
// LOBBY FRAMEWORK v 1.0
// STATIC MAILER CLASS
//
// ##################################################

class MAILER {

	public static function send(Array $account, String $subject, String $html, String $alt = "") : Bool {
		$mail_config = \CONFIGURATION::get("admin", "mailing")->get_data();

		if(@$mail_config["testing"] ?: false)
			return \LOGS::set("lastmail.html", $html) ? true : false;

		\LOBBY::require_vendor_file("/phpmailer/src/PHPMailer.php");
		\LOBBY::require_vendor_file("/phpmailer/src/SMTP.php");
		\LOBBY::require_vendor_file("/phpmailer/src/Exception.php");

		$handler = new \PHPMailer\PHPMailer\PHPMailer;
		// $handler->SMTPDebug = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
		$handler->IsSMTP();
		$handler->SMTPAuth = true;
		$handler->Host = $mail_config["host"];
		$handler->Port = $mail_config["port"];
		$handler->Username = $mail_config["user"];
		$handler->Password = $mail_config["pass"];
		$handler->SMTPSecure = "ssl";
		$handler->IsHTML(true);
		$handler->CharSet = "UTF-8";
		$handler->Body = $html;
		if($alt != "") $handler->AltBody = $alt;
		$handler->setFrom($mail_config["sender_mail"], $mail_config["sender_name"]);
		$handler->Subject = $subject;
		$handler->AddAddress($account["mail"], $account["name"]);

		if (! $handler->Send() ) throw new \Mistake($handler->ErrorInfo, 400);

		return true;
	}

}