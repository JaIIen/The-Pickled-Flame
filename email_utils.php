<?php
/*email setup (w/mailhog sim*/


define('EMAIL_DEBUG', true);


function send_email($to, $subject, $message, $from = 'The Pickled Flame <noreply@thepickledflame.com>', $debug = false) {
    // Debug information collector
    $debug_info = [
        'to' => $to,
        'subject' => $subject,
        'from' => $from,
        'php_mail_config' => [        'SMTP' => ini_get('SMTP'),
            'smtp_port' => ini_get('smtp_port'),
            'sendmail_from' => ini_get('sendmail_from'),
            'sendmail_path' => ini_get('sendmail_path'),
        ],
        'error' => null,
        'success' => false,
        'debug' => []
    ];
    
    try {
        // connect to mailhog port
        if (EMAIL_DEBUG) {
            error_log("Attempting to send email to: $to via direct socket connection");
        }
        
        // mailhog settings
        $host = 'localhost';
        $port = 1025;
        
        // open conn to mailhog
        $socket = @fsockopen($host, $port, $errno, $errstr, 5);
        if (!$socket) {
       $error_msg = "Failed to connect to SMTP server ($host:$port): $errstr ($errno)";
            error_log($error_msg);
            $debug_info['error'] = $error_msg;
            return $debug ? $debug_info : false;
        }
        
        //log response
        $response = fgets($socket, 515);
        $debug_info['debug'][] = "SERVER: $response";
        
        if (substr($response, 0, 3) != '220') {
            fclose($socket);
            $error_msg = "SMTP Server not ready: $response";
            error_log($error_msg);
            $debug_info['error'] = $error_msg;
            return $debug ? $debug_info : false;
        }
        
        
        fputs($socket, "HELO thepickledflame.com\r\n");
    $response = fgets($socket, 515);
        $debug_info['debug'][] = "CLIENT: HELO thepickledflame.com";
        $debug_info['debug'][] = "SERVER: $response";
        
        if (substr($response, 0, 3) != '250') {
            fclose($socket);
            $error_msg = "SMTP Error in HELO: $response";
            error_log($error_msg);
            $debug_info['error'] = $error_msg;
            return $debug ? $debug_info : false;
        }
        
        $fromEmail = $from;
        if (preg_match('/<([^>]+)>/', $from, $matches)) {
       $fromEmail = $matches[1];
        }
        
        // from address
        fputs($socket, "MAIL FROM:<$fromEmail>\r\n");
        $response = fgets($socket, 515);
        $debug_info['debug'][] = "CLIENT: MAIL FROM:<$fromEmail>";
        $debug_info['debug'][] = "SERVER: $response";
        
        if (substr($response, 0, 3) != '250') {
            fclose($socket);
      $error_msg = "SMTP Error in MAIL FROM: $response";
            error_log($error_msg);
    $debug_info['error'] = $error_msg;
            return $debug ? $debug_info : false;
        }
        
        // recipient
        fputs($socket, "RCPT TO:<$to>\r\n");
   $response = fgets($socket, 515);
        $debug_info['debug'][] = "CLIENT: RCPT TO:<$to>";
        $debug_info['debug'][] = "SERVER: $response";
        
        if (substr($response, 0, 3) != '250') {
            fclose($socket);
            $error_msg = "SMTP Error in RCPT TO: $response";
            error_log($error_msg);
            $debug_info['error'] = $error_msg;
            return $debug ? $debug_info : false;
        }
        
    
        fputs($socket, "DATA\r\n");
        $response = fgets($socket, 515);
        $debug_info['debug'][] = "CLIENT: DATA";
   $debug_info['debug'][] = "SERVER: $response";
       
        if (substr($response, 0, 3) != '354') {
            fclose($socket);
            $error_msg = "SMTP Error in DATA: $response";
            error_log($error_msg);
            $debug_info['error'] = $error_msg;
     return $debug ? $debug_info : false;
        }
        
        // send all email parts
        $email = "Date: " . date("r") . "\r\n";
        $email .= "To: $to\r\n";
        $email .= "From: $from\r\n";
       $email .= "Subject: $subject\r\n";
      $email .= "MIME-Version: 1.0\r\n";
        $email .= "Content-Type: text/html; charset=UTF-8\r\n";
     $email .= "Content-Transfer-Encoding: 8bit\r\n";
        $email .= "\r\n";
        $email .= "$message\r\n";
        $email .= ".\r\n";
        
        fputs($socket, $email);
  $response = fgets($socket, 515);
      $debug_info['debug'][] = "CLIENT: [EMAIL DATA SENT]";
        $debug_info['debug'][] = "SERVER: $response";
        
        if (substr($response, 0, 3) != '250') {
            fclose($socket);
            $error_msg = "SMTP Error after sending message: $response";
            error_log($error_msg);
            $debug_info['error'] = $error_msg;
            return $debug ? $debug_info : false;
        }
        
        // quit smtp session
        fputs($socket, "QUIT\r\n");
        $response = fgets($socket, 515);
        $debug_info['debug'][] = "CLIENT: QUIT";
        $debug_info['debug'][] = "SERVER: $response";
        
        fclose($socket);
        
        error_log("Email successfully sent to MailHog: To: $to, Subject: $subject");
        $debug_info['success'] = true;
        return $debug ? $debug_info : true;
        
    } catch (Exception $e) {
        $error_msg = "Exception in send_email function: " . $e->getMessage();
        error_log($error_msg);
        $debug_info['error'] = $error_msg;
        return $debug ? $debug_info : false;
    }
}

/* format for email */
function get_email_template($title, $content, $headerColor = '#4a6741') {
    return '
    <html>
    <head>
        <title>' . htmlspecialchars($title) . '</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: ' . htmlspecialchars($headerColor) . '; color: white; padding: 15px; text-align: center; }
            .content { padding: 20px; border: 1px solid #ddd; }
            .details { margin: 20px 0; }
        .details-table { width: 100%; border-collapse: collapse; }
            .details-table td { padding: 8px; border-bottom: 1px solid #eee; }
            .details-table tr:last-child td { border-bottom: none; }
          .confirmation-code { background-color: #f5f5f5; padding: 10px; text-align: center; font-weight: bold; }
            .footer { margin-top: 20px; font-size: 12px; color: #666; text-align: center; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>' . htmlspecialchars($title) . '</h1>
  </div>
            <div class="content">
                ' . $content . '
 </div>
            <div class="footer">
      <p>This is an automated message, please do not reply to this email.</p>
                <p>The Pickled Flame | 12 Cole Street, CF24 3PX | Phone: 02920302972</p>
            </div>
        </div>
    </body>
    </html>';
}
?>