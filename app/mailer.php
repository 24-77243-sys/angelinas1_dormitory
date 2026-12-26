<?php
// Notifications remain queued until configured. No credentials are stored in the database.
function smtp_send(array $cfg, array $n): void {
    $host=$cfg['smtp_host']; $port=(int)($cfg['smtp_port']??587); $enc=$cfg['smtp_encryption']??'tls';
    if(!in_array($enc,['tls','ssl'],true) || !extension_loaded('openssl')) throw new RuntimeException('Enable the PHP OpenSSL extension to use encrypted SMTP.');
    $sock=stream_socket_client(($enc==='ssl'?'ssl://':'tcp://').$host.':'.$port,$errno,$errstr,15);
    if(!$sock) throw new RuntimeException('Cannot connect to the SMTP server.');
    stream_set_timeout($sock,15);
    $read=function(array $expected) use($sock,$host) {
        $response=''; do { $line=fgets($sock,4096); if($line===false) throw new RuntimeException('SMTP connection timed out or closed.'); $response.=$line; } while(isset($line[3]) && $line[3]==='-');
        $code=(int)substr($response,0,3);
        if(!in_array($code,$expected,true)) {
            if(strcasecmp($host,'smtp.gmail.com')===0 && in_array($code,[534,535],true)) throw new RuntimeException('Gmail rejected SMTP authentication ('.$code.'). Use a valid Google App Password and the matching Gmail address.');
            throw new RuntimeException('SMTP server rejected the request ('.$code.').');
        }
    };
    $cmd=function(string $line,array $codes) use($sock,$read) { fwrite($sock,$line."\r\n"); $read($codes); };
    try {
        $read([220]); $cmd('EHLO localhost',[250]);
        if($enc==='tls') { $cmd('STARTTLS',[220]); if(!stream_socket_enable_crypto($sock,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('TLS negotiation failed.'); $cmd('EHLO localhost',[250]); }
        $cmd('AUTH LOGIN',[334]); $cmd(base64_encode($cfg['smtp_user']),[334]); $cmd(base64_encode($cfg['smtp_password']),[235]);
        $from=$cfg['smtp_from']?:$cfg['smtp_user']; if(!filter_var($from,FILTER_VALIDATE_EMAIL)||!filter_var($n['email'],FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Invalid sender or recipient email.');
        $cmd('MAIL FROM:<'.$from.'>',[250]); $cmd('RCPT TO:<'.$n['email'].'>',[250,251]); $cmd('DATA',[354]);
        $subject='=?UTF-8?B?'.base64_encode($n['subject']).'?=';
        $boundary='angelinas_'.bin2hex(random_bytes(12));
        $plain=chunk_split(base64_encode($n['message']));
        $html=notification_html_body($n['message']);
        $message='From: Angelina Dormitory <'.$from.">\r\nTo: ".$n['email']."\r\nSubject: ".$subject."\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"".$boundary."\"\r\nDate: ".date(DATE_RFC2822)."\r\n\r\n".
            '--'.$boundary."\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".$plain.
            '--'.$boundary."\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($html)).
            '--'.$boundary."--\r\n.";
        $cmd($message,[250]); $cmd('QUIT',[221]);
    } finally { fclose($sock); }
}
function notification_html_body(string $message): string {
    $content=nl2br(htmlspecialchars($message,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'),false);
    return '<!doctype html><html><body style="margin:0;padding:24px 12px;background-color:#f8f1f2;color:#332629;font-family:Arial,sans-serif;">'.
        '<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto;background-color:#fff0f2;border:1px solid #dbb2b8;border-radius:8px;overflow:hidden;">'.
        '<tr><td style="padding:24px 30px;background-color:#842b37;color:#ffffff;">'.
        '<strong style="display:block;font-size:17px;letter-spacing:1px;">ANGELINA\'S DORMITORY</strong>'.
        '<span style="display:block;margin-top:5px;font-size:12px;color:#f3dfe2;">Dormitory notification</span></td></tr>'.
        '<tr><td style="padding:28px 30px;font-size:15px;line-height:1.7;color:#332629;">'.$content.'</td></tr>'.
        '<tr><td style="padding:14px 30px;background-color:#f1dadd;border-top:1px solid #dbb2b8;font-size:11px;color:#755e62;">Angelina\'s Dormitory</td></tr>'.
        '</table></body></html>';
}
function send_registration_welcome(int $tenantId): void {
    $file=dirname(__DIR__).'/config.local.php'; $cfg=is_file($file)?require $file:[];
    if(empty($cfg['smtp_host'])||empty($cfg['smtp_user'])||empty($cfg['smtp_password'])) return;
    $notifications=rows("SELECT * FROM notifications WHERE tenant_id=? AND type IN ('registration','registration_admin') AND status IN ('queued','failed') ORDER BY id",[$tenantId]);
    foreach($notifications as $notification) {
        try {
            smtp_send($cfg,$notification);
            query("UPDATE notifications SET status='sent',sent_at=?,error=NULL WHERE id=?",[date('Y-m-d H:i:s'),$notification['id']]);
        } catch(Throwable $e) {
            query("UPDATE notifications SET status='failed',error=? WHERE id=?",[$e->getMessage(),$notification['id']]);
        }
    }
}
function send_notifications(): string {
    $file=dirname(__DIR__).'/config.local.php'; $cfg=is_file($file)?require $file:[];
    if(empty($cfg['smtp_host'])||empty($cfg['smtp_user'])||empty($cfg['smtp_password'])) return 'SMTP is not configured. Notifications are safely queued.';
    $sent=0; $failed=0;
    foreach(rows("SELECT * FROM notifications WHERE status IN ('queued','failed') ORDER BY id LIMIT 20") as $n) {
        try { smtp_send($cfg,$n); query("UPDATE notifications SET status='sent',sent_at=?,error=NULL WHERE id=?",[date('Y-m-d H:i:s'),$n['id']]); audit('Sent email notification','notifications',(int)$n['id']); $sent++; }
        catch(Throwable $e) { query("UPDATE notifications SET status='failed',error=? WHERE id=?",[$e->getMessage(),$n['id']]); $failed++; }
    }
    return "$sent sent, $failed failed.";
}
