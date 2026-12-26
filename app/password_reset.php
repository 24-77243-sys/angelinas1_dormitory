<?php
function ensure_password_reset_otps_table(): void {
    static $ready=false;
    if($ready) return;
    db()->exec("CREATE TABLE IF NOT EXISTS password_reset_otps (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL,
 email VARCHAR(254) NOT NULL,
 otp_hash VARCHAR(255) NOT NULL,
 expires_at DATETIME NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 max_attempts TINYINT UNSIGNED NOT NULL DEFAULT 5,
 resend_available_at DATETIME NOT NULL,
 verified_at DATETIME NULL,
 used_at DATETIME NULL,
 request_ip_hash CHAR(64) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_password_reset_otps_user (user_id,created_at),
 KEY ix_password_reset_otps_email (email,created_at),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready=true;
}

function password_reset_ip_hash(): string {
    return hash('sha256',($_SERVER['REMOTE_ADDR']??'local').'|password-reset');
}

function password_reset_cleanup(): void {
    query('DELETE FROM password_reset_otps WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
}

function password_reset_rate_limited(string $email): bool {
    $ip=password_reset_ip_hash();
    $emailCount=(int)query('SELECT COUNT(*) FROM password_reset_otps WHERE email=? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)',[$email])->fetchColumn();
    $ipCount=(int)query('SELECT COUNT(*) FROM password_reset_otps WHERE request_ip_hash=? AND created_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)',[$ip])->fetchColumn();
    return $emailCount>=3 || $ipCount>=8;
}

function password_reset_latest(string $email): ?array {
    return one('SELECT * FROM password_reset_otps WHERE email=? AND used_at IS NULL ORDER BY id DESC LIMIT 1',[$email]);
}

function password_reset_send_email(string $email, string $otp): void {
    require_once __DIR__.'/mailer.php';
    $cfgFile=dirname(__DIR__).'/config.local.php';
    $cfg=is_file($cfgFile)?require $cfgFile:[];
    if(empty($cfg['smtp_host'])||empty($cfg['smtp_user'])||empty($cfg['smtp_password'])) throw new RuntimeException('Unable to send verification code right now. Please try again later.');
    $subject="Angelina's Dormitory password reset code";
    $message="Your password reset verification code is: $otp\n\nThis code expires in 5 minutes. If you did not request a password reset, you can ignore this email.";
    smtp_send($cfg,['email'=>$email,'subject'=>$subject,'message'=>$message]);
}

function password_reset_request_action(): void {
    ensure_password_reset_otps_table();
    password_reset_cleanup();
    $email=trim((string)($_POST['email']??''));
    $_SESSION['pwd_reset_email']=$email;
    $generic='If that email is registered, a verification code has been sent.';
    if(strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
        flash('Enter a valid email address.','error'); redirect('forgot_password');
    }
    $email=strtolower($email);
    $_SESSION['pwd_reset_email']=$email;
    if(password_reset_rate_limited($email)) {
        flash('Too many password reset requests. Please try again in 15 minutes.','error'); redirect('forgot_password');
    }
    $user=one("SELECT id,email FROM users WHERE LOWER(email)=? AND active=1 ORDER BY id ASC LIMIT 1",[$email]);
    if($user) {
        $latest=password_reset_latest($user['email']);
        if($latest && strtotime((string)$latest['resend_available_at']) > time() && empty($latest['verified_at'])) {
            // cooldown active - still show generic message to avoid revealing existence/timing details
            flash($generic); redirect('verify_reset_otp');
        }
        $otp=(string)random_int(100000,999999);
        $hash=password_hash($otp,PASSWORD_DEFAULT);
        $now=time();
        $expires=date('Y-m-d H:i:s', $now+300);
        $resendAt=date('Y-m-d H:i:s', $now+60);
        // invalidate previous unused OTPs for this user
        query('UPDATE password_reset_otps SET used_at=? WHERE user_id=? AND used_at IS NULL AND verified_at IS NULL',[date('Y-m-d H:i:s',$now),$user['id']]);
        query('INSERT INTO password_reset_otps(user_id,email,otp_hash,expires_at,attempts,max_attempts,resend_available_at,request_ip_hash) VALUES(?,?,?,?,0,5,?,?)',[$user['id'],$user['email'],$hash,$expires,$resendAt,password_reset_ip_hash()]);
        try {
            password_reset_send_email($user['email'],$otp);
            audit('Requested password reset OTP','users',(int)$user['id']);
        } catch(Throwable $e) {
            error_log('Password reset email failed: '.$e->getMessage());
            query('UPDATE password_reset_otps SET used_at=? WHERE user_id=? AND verified_at IS NULL AND used_at IS NULL',[date('Y-m-d H:i:s'),$user['id']]);
            flash('Unable to send verification code right now. Please try again later.','error'); redirect('forgot_password');
        }
    }
    unset($_SESSION['pwd_reset_verified_id'],$_SESSION['pwd_reset_user_id'],$_SESSION['pwd_reset_otp_id']);
    flash($generic); redirect('verify_reset_otp');
}

function password_reset_resend_action(): void {
    ensure_password_reset_otps_table();
    $email=strtolower(trim((string)($_SESSION['pwd_reset_email']??'')));
    $generic='If that email is registered, a verification code has been sent.';
    if($email==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) { flash('Start the password reset process again.','error'); redirect('forgot_password'); }
    if(password_reset_rate_limited($email)) { flash('Too many password reset requests. Please try again in 15 minutes.','error'); redirect('forgot_password'); }
    $user=one("SELECT id,email FROM users WHERE LOWER(email)=? AND active=1 ORDER BY id ASC LIMIT 1",[$email]);
    if($user) {
        $latest=password_reset_latest($user['email']);
        if($latest && strtotime((string)$latest['resend_available_at']) > time() && empty($latest['verified_at'])) {
            flash($generic); redirect('verify_reset_otp');
        }
        $otp=(string)random_int(100000,999999);
        $hash=password_hash($otp,PASSWORD_DEFAULT);
        $now=time();
        query('UPDATE password_reset_otps SET used_at=? WHERE user_id=? AND used_at IS NULL AND verified_at IS NULL',[date('Y-m-d H:i:s',$now),$user['id']]);
        query('INSERT INTO password_reset_otps(user_id,email,otp_hash,expires_at,attempts,max_attempts,resend_available_at,request_ip_hash) VALUES(?,?,?,?,0,5,?,?)',[$user['id'],$user['email'],$hash,date('Y-m-d H:i:s',$now+300),date('Y-m-d H:i:s',$now+60),password_reset_ip_hash()]);
        try { password_reset_send_email($user['email'],$otp); audit('Resent password reset OTP','users',(int)$user['id']); }
        catch(Throwable $e) { error_log('Password reset resend failed: '.$e->getMessage()); query('UPDATE password_reset_otps SET used_at=? WHERE user_id=? AND verified_at IS NULL AND used_at IS NULL',[date('Y-m-d H:i:s'),$user['id']]); flash('Unable to send verification code right now. Please try again later.','error'); redirect('verify_reset_otp'); }
    }
    flash($generic); redirect('verify_reset_otp');
}

function password_reset_verify_action(): void {
    ensure_password_reset_otps_table();
    $email=strtolower(trim((string)($_SESSION['pwd_reset_email']??'')));
    $otp=trim((string)($_POST['otp']??''));
    if($email==='' || !filter_var($email,FILTER_VALIDATE_EMAIL)) { flash('Start the password reset process again.','error'); redirect('forgot_password'); }
    if(!preg_match('/^\d{6}$/',$otp)) { flash('Enter the 6-digit verification code.','error'); redirect('verify_reset_otp'); }
    $row=one('SELECT * FROM password_reset_otps WHERE email=? AND used_at IS NULL AND verified_at IS NULL ORDER BY id DESC LIMIT 1',[$email]);
    if(!$row) { flash('Invalid or expired verification code.','error'); redirect('verify_reset_otp'); }
    if(strtotime((string)$row['expires_at']) < time()) { query('UPDATE password_reset_otps SET used_at=? WHERE id=?',[date('Y-m-d H:i:s'),$row['id']]); flash('Invalid or expired verification code.','error'); redirect('verify_reset_otp'); }
    if((int)$row['attempts'] >= (int)$row['max_attempts']) { query('UPDATE password_reset_otps SET used_at=? WHERE id=?',[date('Y-m-d H:i:s'),$row['id']]); flash('Invalid or expired verification code.','error'); redirect('verify_reset_otp'); }
    if(!password_verify($otp,$row['otp_hash'])) {
        $attempts=(int)$row['attempts']+1;
        $used=$attempts >= (int)$row['max_attempts'] ? date('Y-m-d H:i:s') : null;
        query('UPDATE password_reset_otps SET attempts=?, used_at=COALESCE(used_at,?) WHERE id=?',[$attempts,$used,$row['id']]);
        flash('Invalid or expired verification code.','error'); redirect('verify_reset_otp');
    }
    query('UPDATE password_reset_otps SET verified_at=?, attempts=attempts+1 WHERE id=? AND used_at IS NULL',[date('Y-m-d H:i:s'),$row['id']]);
    session_regenerate_id(true);
    $_SESSION['pwd_reset_verified_id']=(int)$row['id'];
    $_SESSION['pwd_reset_user_id']=(int)$row['user_id'];
    $_SESSION['pwd_reset_email']=$email;
    flash('Code verified. Set your new password.'); redirect('reset_password');
}

function password_reset_confirm_action(): void {
    ensure_password_reset_otps_table();
    $resetId=(int)($_SESSION['pwd_reset_verified_id']??0);
    $userId=(int)($_SESSION['pwd_reset_user_id']??0);
    $email=strtolower(trim((string)($_SESSION['pwd_reset_email']??'')));
    if($resetId<=0 || $userId<=0 || $email==='') { flash('Start the password reset process again.','error'); redirect('forgot_password'); }
    $row=one('SELECT * FROM password_reset_otps WHERE id=? AND user_id=? AND email=? AND used_at IS NULL AND verified_at IS NOT NULL LIMIT 1',[$resetId,$userId,$email]);
    if(!$row) { flash('Your reset session expired. Start again.','error'); redirect('forgot_password'); }
    if(strtotime((string)$row['expires_at']) < time()) { query('UPDATE password_reset_otps SET used_at=? WHERE id=?',[date('Y-m-d H:i:s'),$row['id']]); flash('Your reset session expired. Start again.','error'); redirect('forgot_password'); }
    $pw=(string)($_POST['new_password']??'');
    $confirm=(string)($_POST['confirm_password']??'');
    if(strlen($pw)<10 || strlen($pw)>72) { flash('Password must be between 10 and 72 characters.','error'); redirect('reset_password'); }
    if($pw!==$confirm) { flash('The passwords do not match.','error'); redirect('reset_password'); }
    $user=one('SELECT id,password_hash,role,active FROM users WHERE id=? AND active=1',[$userId]);
    if(!$user) { flash('Account not found. Start again.','error'); redirect('forgot_password'); }
    if(password_verify($pw,$user['password_hash'])) { flash('Use a different password from your old password.','error'); redirect('reset_password'); }
    db()->beginTransaction();
    query("SELECT value FROM settings WHERE `key`='seeded' FOR UPDATE");
    $current=one('SELECT * FROM password_reset_otps WHERE id=? AND user_id=? AND used_at IS NULL AND verified_at IS NOT NULL LIMIT 1 FOR UPDATE',[$resetId,$userId]);
    if(!$current || strtotime((string)$current['expires_at']) < time()) { db()->rollBack(); flash('Your reset session expired. Start again.','error'); redirect('forgot_password'); }
    query('UPDATE users SET password_hash=?,must_change=0 WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$userId]);
    $now=date('Y-m-d H:i:s');
    query('UPDATE password_reset_otps SET used_at=? WHERE id=?',[$now,$resetId]);
    query('UPDATE password_reset_otps SET used_at=? WHERE user_id=? AND used_at IS NULL',[$now,$userId]);
    audit('Reset password via email OTP','users',$userId);
    db()->commit();
    unset($_SESSION['pwd_reset_verified_id'],$_SESSION['pwd_reset_user_id'],$_SESSION['pwd_reset_email'],$_SESSION['pwd_reset_otp_id']);
    session_regenerate_id(true);
    flash('Password updated successfully. You can now sign in with your new password.'); redirect('login');
}

function password_reset_action(string $action): bool {
    switch($action) {
    case 'forgot_password_request':
        password_reset_request_action(); return true;
    case 'resend_reset_otp':
        password_reset_resend_action(); return true;
    case 'verify_reset_otp':
        password_reset_verify_action(); return true;
    case 'reset_password_confirm':
        password_reset_confirm_action(); return true;
    default:
        return false;
    }
}
