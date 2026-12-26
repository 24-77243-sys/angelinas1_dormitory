<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli') { http_response_code(403); exit; }
require dirname(__DIR__).'/app/config.php';
$cfg=database_config(); $db=mysql_connection(false);
$db->exec('CREATE DATABASE IF NOT EXISTS `'.$cfg['database'].'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$db->exec('USE `'.$cfg['database'].'`'); $db->exec(file_get_contents(__DIR__.'/schema.sql'));
$paymentMethod=$db->query("SHOW COLUMNS FROM payments LIKE 'method'")->fetch(PDO::FETCH_ASSOC);
if($paymentMethod && (strpos($paymentMethod['Type'],"'Cash'")===false || strpos($paymentMethod['Type'],"'Deposit'")===false)) $db->exec("ALTER TABLE payments MODIFY method ENUM('GCash','Cash','Personal Payment','Deposit') NOT NULL");
$paymentBillingId=$db->query("SHOW COLUMNS FROM payments LIKE 'billing_id'")->fetch(PDO::FETCH_ASSOC);
if($paymentBillingId && strtoupper($paymentBillingId['Null'])!=='YES') $db->exec('ALTER TABLE payments MODIFY billing_id INT UNSIGNED NULL');
// Remove the retired Expenses feature and its records from existing installations.
$db->exec('DROP TABLE IF EXISTS expenses');
$legacy=dirname(__DIR__).'/storage/dormitory.sqlite';
if(in_array('--migrate-sqlite',$argv,true) && is_file($legacy)) {
    if((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()) throw new RuntimeException('Migration refused: the destination contains accounts. Existing MySQL records were not changed.');
    $source=new PDO('sqlite:'.$legacy,null,null,[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $tables=['tenants','users','rooms','bed_spaces','tenant_assignments','billing','billing_adjustments','utility_charges','payments','deposits','occupancy_scans','notifications','audit_logs','login_attempts','settings'];
    $db->beginTransaction(); $carry=[]; $counts=[];
    try {
        foreach($tables as $table) {
            $data=$source->query('SELECT * FROM `'.$table.'`')->fetchAll();
            foreach($data as $row) {
                if($table==='billing' && $row['carried_to']) { $carry[$row['id']]=$row['carried_to']; $row['carried_to']=null; }
                $columns=array_keys($row); $sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$columns).'`) VALUES ('.implode(',',array_fill(0,count($columns),'?')).')';
                $db->prepare($sql)->execute(array_values($row));
            } $counts[$table]=count($data);
        }
        foreach($carry as $id=>$to) $db->prepare('UPDATE billing SET carried_to=? WHERE id=?')->execute([$to,$id]);
        $db->commit(); echo 'Migrated records: '.json_encode($counts).PHP_EOL;
    } catch(Throwable $e) { $db->rollBack(); throw $e; }
}
// Add email sign-in to existing accounts without changing their credentials or roles.
$check=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');$check->execute([$cfg['database'],'users','email']);
if(!(int)$check->fetchColumn()) $db->exec('ALTER TABLE users ADD COLUMN email VARCHAR(254) NULL AFTER username');
$usedEmails=[];
foreach($db->query('SELECT email FROM users WHERE email IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) as $email) $usedEmails[strtolower(trim($email))]=true;
$tenantEmails=[];
foreach($db->query("SELECT u.id,t.email FROM users u JOIN tenants t ON t.id=u.tenant_id WHERE u.email IS NULL AND t.email<>''")->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $key=strtolower(trim($row['email']));
    if($key!=='') $tenantEmails[$key][]=$row;
}
foreach($tenantEmails as $key=>$accounts) {
    if(count($accounts)===1 && !isset($usedEmails[$key])) {
        $db->prepare('UPDATE users SET email=? WHERE id=?')->execute([$accounts[0]['email'],$accounts[0]['id']]);
        $usedEmails[$key]=true;
    }
}
foreach([['admin','admin','admin@angelinasdormitory.test'],['staff','staff','staff@angelinasdormitory.test']] as [$username,$role,$email]) {
    $key=strtolower($email);
    if(!isset($usedEmails[$key])) {
        $update=$db->prepare('UPDATE users SET email=? WHERE username=? AND role=? AND email IS NULL');
        $update->execute([$email,$username,$role]);
        if($update->rowCount()) $usedEmails[$key]=true;
    }
}
$db->exec("UPDATE users SET name='Angelina • Landlady' WHERE username='admin' AND role='admin' AND name='Angelina • Administrator'");
$db->exec("UPDATE users SET name='Staff' WHERE username='staff' AND role='staff' AND name='Payment Staff'");
$check=$db->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME='users' AND INDEX_NAME='uq_users_email'");$check->execute([$cfg['database']]);
if(!(int)$check->fetchColumn()) $db->exec('ALTER TABLE users ADD UNIQUE KEY uq_users_email (email)');
$defaults=['seeded'=>'1','business_name'=>"Angelina’s Dormitory",'business_contact'=>'','business_address'=>'','cutoff_day'=>'15','due_day'=>'28','gcash_name'=>'Angelina','gcash_number'=>'','payment_instructions'=>'','office_payments_enabled'=>'1'];
foreach($defaults as $key=>$value) $db->prepare('INSERT INTO settings(`key`,value) VALUES(?,?) ON DUPLICATE KEY UPDATE `key`=VALUES(`key`)')->execute([$key,$value]);
$columnCheck=$db->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');
foreach([
    ['tenants','final_covered_period','CHAR(7) NULL'],
    ['billing','deposit_credit','BIGINT NOT NULL DEFAULT 0 CHECK(deposit_credit>=0)'],
    ['billing','advance_credit','BIGINT NOT NULL DEFAULT 0 CHECK(advance_credit>=0)'],
    ['deposits','applied_billing_id','INT UNSIGNED NULL'],
    ['deposits','applied_amount','BIGINT NOT NULL DEFAULT 0 CHECK(applied_amount>=0)'],
    ['deposits','applied_at','DATETIME NULL'],
] as [$table,$column,$definition]) {
    $columnCheck->execute([$cfg['database'],$table,$column]);
    if(!(int)$columnCheck->fetchColumn()) $db->exec('ALTER TABLE `'.$table.'` ADD COLUMN `'.$column.'` '.$definition);
}
$duplicateAdvance=$db->query('SELECT billing_id FROM advance_applications GROUP BY billing_id HAVING COUNT(*)>1 LIMIT 1')->fetchColumn();
if($duplicateAdvance!==false) throw new RuntimeException('Duplicate advance applications exist for one billing statement; review them before completing setup.');
$advanceIndexCheck=$db->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME='advance_applications' AND INDEX_NAME='uq_advance_application_bill'");
$advanceIndexCheck->execute([$cfg['database']]);
if(!(int)$advanceIndexCheck->fetchColumn()) $db->exec('ALTER TABLE advance_applications ADD UNIQUE KEY uq_advance_application_bill (billing_id)');
$db->exec("INSERT IGNORE INTO advance_applications(advance_payment_id,tenant_id,billing_id,amount,applied_at,applied_by)
    SELECT p.id,p.tenant_id,p.billing_id,p.amount,p.created_at,p.received_by
    FROM payments p JOIN billing b ON b.id=p.billing_id AND b.tenant_id=p.tenant_id
    WHERE p.reference=CONCAT('INITIAL-ADVANCE:',b.period) AND p.voided_at IS NULL");
$db->exec("UPDATE billing b
    JOIN (SELECT billing_id,SUM(amount) amount FROM advance_applications WHERE voided_at IS NULL GROUP BY billing_id) a ON a.billing_id=b.id
    SET b.advance_credit=a.amount WHERE b.advance_credit<>a.amount");
$indexCheck=$db->prepare("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=? AND TABLE_NAME='deposits' AND INDEX_NAME='uq_deposits_applied_billing_id'");
$indexCheck->execute([$cfg['database']]);
if(!(int)$indexCheck->fetchColumn()) $db->exec('ALTER TABLE deposits ADD UNIQUE KEY uq_deposits_applied_billing_id (applied_billing_id)');
$constraintCheck=$db->prepare("SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=? AND TABLE_NAME='deposits' AND CONSTRAINT_NAME='fk_deposits_applied_billing'");
$constraintCheck->execute([$cfg['database']]);
if(!(int)$constraintCheck->fetchColumn()) $db->exec('ALTER TABLE deposits ADD CONSTRAINT fk_deposits_applied_billing FOREIGN KEY (applied_billing_id) REFERENCES billing(id)');
require __DIR__.'/fixed_utilities.php';
migrate_fixed_utilities($db,$cfg['database']);
// Bootstrap and seed only after all schema and migration steps finish.
require dirname(__DIR__).'/app/bootstrap.php'; require dirname(__DIR__).'/app/seed.php';
echo 'MySQL database ready: '.$cfg['database'].PHP_EOL;
