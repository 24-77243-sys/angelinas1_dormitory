<?php
require __DIR__.'/app/bootstrap.php';
require __DIR__.'/app/seed.php';
require __DIR__.'/app/utilities.php';
require __DIR__.'/app/features.php';
require __DIR__.'/app/qr_management.php';
require __DIR__.'/app/report_charts.php';
require __DIR__.'/app/tenant_portal.php';
require __DIR__.'/app/activity.php';
require __DIR__.'/app/reminders.php';
require __DIR__.'/app/departure.php';
require __DIR__.'/app/move_out_requests.php';
require __DIR__.'/app/password_reset.php';
require __DIR__.'/app/tenant_chatbot.php';
require __DIR__.'/app/admin_chatbot.php';
require __DIR__.'/app/actions.php';
initial_billing_activation_baseline();
if(isset($_GET['tenant_qr_lookup'])) qr_management_tenant_lookup_response();
if(isset($_GET['tenant_chatbot'])) tenant_chatbot_endpoint();
if(isset($_GET['admin_chatbot'])) admin_chatbot_endpoint();
handle_action();
$u=user(); $page=(string)($_GET['page']??($u?'dashboard':'home'));
if(isset($_GET['payment_availability'])) {
    header('Content-Type: application/json; charset=utf-8');
    if(!$u||!in_array($u['role'],['admin','staff','tenant'],true)||password_change_required($u)) { http_response_code(403); echo json_encode(['error'=>'You do not have access to payment availability.']); exit; }
    $availability=office_payment_availability();
    echo json_encode(['open'=>$availability['open'],'enabled'=>$availability['enabled'],'status'=>$availability['status'],'hours'=>$availability['hours']]);
    exit;
}
if(isset($_GET['tenant_qr_image'])) qr_management_image_response();
if(isset($_GET['tenant_qr_download'])) qr_management_image_response(true);
if(isset($_GET['tenant_beds'])) {
    header('Content-Type: application/json; charset=utf-8');
    if(!$u || $u['role']!=='admin' || password_change_required($u)) { http_response_code(403); echo json_encode(['error'=>'You do not have access to room availability.']); exit; }
    $roomId=filter_var($_GET['room_id']??null,FILTER_VALIDATE_INT);
    if(!$roomId || !one("SELECT id FROM rooms WHERE id=? AND status='active'",[$roomId])) { http_response_code(404); echo json_encode(['error'=>'Room not found or inactive.']); exit; }
    echo json_encode(['beds'=>available_room_beds((int)$roomId)]);
    exit;
}
if($u) queue_due_reminders();
$publicPages=['home','login','register','privacy','terms','forgot_password','verify_reset_otp','reset_password'];
if(!$u && !in_array($page,$publicPages,true)) redirect('login');
if($u && in_array($page,$publicPages,true)) redirect('dashboard');
if(isset($_GET['proof'])) { if(!$u) redirect('login'); show_payment_proof($u); }
if(isset($_GET['activity_poll'])) { if(!$u || password_change_required($u)) { http_response_code(403); exit; } header('Content-Type: application/json'); $items=activity_feed($u); echo json_encode(['unread'=>activity_unread($u,$items),'latest'=>$items[0]['id']??0]); exit; }
if(isset($_GET['payment_qr'])) { if(!$u) redirect('login'); show_payment_qr($u); }
if(isset($_GET['export'])) { if(!$u) redirect('login'); try { export_report($u); } catch(RuntimeException $error) { http_response_code(403); exit(e($error->getMessage())); } }
if(isset($_GET['batch_preview'])) { if(!$u || password_change_required($u) || $u['role']!=='admin') { http_response_code(403); exit; } monthly_batch_preview_response(); }
if(isset($_GET['room_billing_status'])) { if(!$u || password_change_required($u) || $u['role']!=='admin') { http_response_code(403); exit; } monthly_room_billing_status_response(); }
if(isset($_GET['utility_preview'])) { if(!$u || password_change_required($u) || $u['role']!=='admin') { http_response_code(403); exit; } utility_preview_response(); }
$access=['dashboard'=>['admin','staff','tenant'],'tenants'=>['admin'],'rooms'=>['admin'],'billing'=>['admin','staff','tenant'],'payments'=>['admin','staff','tenant'],'deposits'=>['admin','tenant'],'qr_management'=>['admin'],'qr_scanner'=>['staff'],'notifications'=>['admin'],'audit'=>['admin'],'accounts'=>['admin'],'account'=>['admin','staff','tenant'],'receipt'=>['admin','staff','tenant'],'statement'=>['admin','staff','tenant'],'batch'=>['admin'],'new_tenant_billing'=>['admin'],'reports'=>['admin'],'requests'=>['admin','tenant'],'announcements'=>['admin','staff','tenant'],'settings'=>['admin'],'ledger'=>['admin','tenant']];
$access['departure']=['admin','tenant'];
$access+=['pay'=>['tenant'],'inbox'=>['admin','staff','tenant'],'profile'=>['tenant'],'support'=>['admin','staff','tenant']];
$access['verification']=['admin','staff'];
if($u && (!isset($access[$page]) || !in_array($u['role'],$access[$page],true))) { http_response_code(403); $page='forbidden'; }
if($u && password_change_required($u) && $page!=='account') redirect('account');
// Set the response status before the HTML layout can flush its output buffer.
if($u && in_array($page,['statement','receipt'],true)) {
    $table=$page==='statement'?'billing':'payments';
    $record=one('SELECT tenant_id FROM '.$table.' WHERE id=?',[(int)($_GET['id']??0)]);
    if(!$record || ($u['role']==='tenant' && (int)$record['tenant_id']!==(int)$u['tenant_id'])) http_response_code(404);
}
$titles=['dashboard'=>'Overview','tenants'=>'Tenants','rooms'=>'Rooms & bed spaces','billing'=>'Billing statements','payments'=>'Payments','deposits'=>'Initial Payments','qr_management'=>'QR Code Management','qr_scanner'=>'QR Code Scanner','notifications'=>'Email notifications','audit'=>'Audit trail','accounts'=>'User accounts','account'=>'My account','receipt'=>'Payment receipt','statement'=>'Billing statement','forbidden'=>'Access restricted'];
$titles+=['batch'=>'Billing by room','reports'=>'Financial reports','requests'=>'Maintenance requests','announcements'=>'Notice board','settings'=>'Dormitory settings','ledger'=>'Account ledger'];
$titles['new_tenant_billing']='New Tenant Billing';
$titles['departure']='Move Out';
$titles['register']='Create tenant account';
$titles+=['home'=>"Angelina's Dormitory",'privacy'=>'Privacy Policy','terms'=>'Terms','forgot_password'=>'Forgot password','verify_reset_otp'=>'Verify code','reset_password'=>'Reset password'];
$titles+=['pay'=>'Make a payment','inbox'=>'Notifications','profile'=>'My profile','support'=>'Help & inquiries'];
$titles['verification']='Tenant payment verification';
$nav=['dashboard'=>['dashboard','Overview'],'tenants'=>['tenants','Tenants'],'rooms'=>['rooms','Rooms & Beds'],'billing'=>['billing','Billing Statements'],'payments'=>['payments','Payments'],'deposits'=>['deposits','Initial Payments'],'qr_management'=>['qr_management','QR Code Management'],'requests'=>['requests','Maintenance'],'announcements'=>['announcements','Notice Board'],'reports'=>['reports','Financial Reports'],'accounts'=>['accounts','User Accounts'],'audit'=>['audit','Audit Trail'],'settings'=>['settings','Settings']];
require __DIR__.'/app/views.php';
if($u && $u['role']==='staff') $nav=['dashboard'=>['dashboard','Overview'],'billing'=>['billing','Billing Statements'],'payments'=>['payments','Payments'],'qr_scanner'=>['qr_scanner','QR Code Scanner'],'announcements'=>['announcements','Notice Board']];
if($u && $u['role']==='tenant') {
    $nav=['dashboard'=>['dashboard','My Home'],'billing'=>['billing','My bills'],'payments'=>['payments','Payments & receipts'],'deposits'=>['deposits','My deposit'],'requests'=>['requests','Maintenance'],'departure'=>['dashboard','Move Out'],'support'=>['notifications','Help & inquiries'],'announcements'=>['announcements','Notice board'],'profile'=>['accounts','My profile']];
    $titles['dashboard']='My Home'; $titles['billing']='My bills'; $titles['payments']='Payments & receipts'; $titles['deposits']='My deposit';
}
$activeSection=match($page){'batch','new_tenant_billing','statement'=>'billing','departure'=>$u['role']==='tenant'?'departure':'billing','ledger'=>'reports','notifications'=>'settings','receipt','pay','verification'=>'payments',default=>$page};
require __DIR__.'/app/feature_views.php';
require __DIR__.'/app/tenant_views.php';
require __DIR__.'/app/operations_views.php';
require __DIR__.'/app/tenant_home.php';
require __DIR__.'/app/admin_workspace.php';
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#f3f5f2"><script>const theme=localStorage.getItem('angelinas-theme')==='dark'?'dark':'light';document.documentElement.dataset.theme=theme;document.querySelector('meta[name="theme-color"]').content=theme==='dark'?'#252629':'#f3f5f2';</script><title><?=e($titles[$page]??'Sign in')?> · Angelina’s Dormitory</title><link rel="stylesheet" href="assets/style.css"><link rel="stylesheet" href="assets/redesign.css"><link rel="stylesheet" href="assets/registration.css?v=<?=filemtime(__DIR__.'/assets/registration.css')?>"><link rel="stylesheet" href="assets/tenant.css?v=<?=filemtime(__DIR__.'/assets/tenant.css')?>"><link rel="stylesheet" href="assets/operations.css"><link rel="stylesheet" href="assets/public.css?v=<?=filemtime(__DIR__.'/assets/public.css')?>"><?php if(!$u && $page==='home'): ?><link rel="stylesheet" href="assets/public-assistant.css?v=<?=filemtime(__DIR__.'/assets/public-assistant.css')?>"><?php endif; ?><link rel="stylesheet" href="assets/burgundy-theme.css?v=<?=filemtime(__DIR__.'/assets/burgundy-theme.css')?>"><?php if($u && $page==='qr_management'): ?><link rel="stylesheet" href="assets/qr-management.css?v=<?=filemtime(__DIR__.'/assets/qr-management.css')?>"><?php endif; ?><link rel="stylesheet" href="assets/theme.css?v=<?=filemtime(__DIR__.'/assets/theme.css')?>"><?php if($u && $u['role']==='admin' && $page==='dashboard'): ?><link rel="stylesheet" href="assets/assistant.css?v=<?=filemtime(__DIR__.'/assets/assistant.css')?>"><?php endif; ?></head><body><?php if($u): ?><a class="skip-link" href="#main-content">Skip to main content</a><?php endif; ?>
<?php if(!$u): ?>
<?php if(in_array($page,['login','register','forgot_password','verify_reset_otp','reset_password'],true)) require __DIR__.'/app/public_auth.php'; else require __DIR__.'/app/public_entry.php'; ?>
<?php else: ?>
<aside class="sidebar" id="sidebar"><a class="brand" href="index.php"><span class="brand-icon">A</span><span>ANGELINA’S<small>DORMITORY</small></span></a><span class="nav-heading">MANAGE YOUR HOME</span><nav><?php foreach($nav as $key=>$item): if(!in_array($u['role'],$access[$key],true)) continue; ?><a title="<?=e($item[1])?>" class="<?=$activeSection===$key?'selected':''?>" href="?page=<?=e($key)?>"><span><?=icon($item[0])?></span><b><?=e($item[1])?></b></a><?php endforeach; ?></nav><div class="sidebar-bottom"><?php if($u['role']!=='tenant'): ?><a class="sidebar-help" href="?page=support">Help & Inquiries</a><?php endif; ?><a class="profile" href="?page=account"><span class="avatar"><?=e(strtoupper(substr($u['name'],0,1)))?></span><span><strong><?=e($u['name'])?></strong><small><?=e(role_label($u['role']))?> account</small></span></a><form method="post"><?=csrf()?><input type="hidden" name="action" value="logout"><button class="logout" data-confirm="Are you sure you want to sign out?">Sign out</button></form></div></aside><button type="button" class="sidebar-scrim" id="sidebar-scrim" aria-label="Close navigation"></button>
<div class="workspace"><header class="topbar"><div class="top-left"><button type="button" class="menu-toggle" id="menu-toggle" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false"><?=icon('menu')?></button><span class="breadcrumb">Workspace <span>/</span> <strong><?=e($titles[$page]??'')?></strong></span></div><div class="top-right"><?php activity_bell($u); ?><div class="theme-switch" role="group" aria-label="Color theme"><button type="button" class="theme-option" data-theme-choice="light" aria-label="Light mode" aria-pressed="false"><svg class="theme-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg></button><button type="button" class="theme-option" data-theme-choice="dark" aria-label="Dark mode" aria-pressed="false"><svg class="theme-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/></svg></button></div><span class="date-label"><?=date('l, M d, Y')?></span><a class="header-avatar" href="?page=account" aria-label="My account"><?=e(strtoupper(substr($u['name'],0,1)))?></a></div></header><main class="content" id="main-content" tabindex="-1"><div class="page-heading"><div><?php workspace_back_link($page,$u); ?><span class="eyebrow">YOUR DORMITORY WORKSPACE</span><h1><?=e($titles[$page]??'')?></h1><?php if($subtitle=page_subtitle($page,$u['role'])): ?><p class="muted"><?=e($subtitle)?></p><?php endif; ?></div><div class="heading-actions"><?php if($u['role']==='admin' && in_array($page,['dashboard','billing'],true)): ?><a class="button primary" href="?page=batch"><?=icon('batch')?> Create monthly billing</a><?php elseif($u['role']==='staff' && $page==='dashboard'): ?><a class="button primary" href="?page=payments">Receive payment</a><?php endif; ?><span class="role-label"><?=e(role_label($u['role']))?></span></div></div><?php show_flash(); try { admin_section_tabs($page,$u); render_page($page,$u); } catch(RuntimeException $error) { echo '<div class="notice error">'.e($error->getMessage()).'</div>'; } ?><footer class="content-footer"><?=e(setting('business_name','Angelina’s Dormitory'))?><span>A home, well managed. · <?=date('Y')?></span></footer></main></div>
<?php if($page==='dashboard' && !empty($_SESSION['password_prompt_pending'])): ?>
<dialog open class="app-confirm-dialog" data-password-prompt aria-labelledby="password-prompt-title">
    <div class="app-confirm-body">
        <h2 class="app-confirm-title" id="password-prompt-title">Would you like to change your password?</h2>
        <p class="app-confirm-message">You can update it now or continue to your dashboard and change it later.</p>
        <div class="app-confirm-actions password-prompt-actions">
            <a class="button primary" href="?page=account">Change Password</a>
            <form method="post" class="inline-form">
                <?=csrf()?>
                <input type="hidden" name="action" value="skip_password_prompt">
                <button class="button" type="submit">Skip for Now</button>
            </form>
        </div>
    </div>
</dialog>
<?php endif; ?>
<?php endif; ?><script src="assets/app.js?v=<?=filemtime(__DIR__.'/assets/app.js')?>" defer></script><script src="assets/portal.js?v=<?=filemtime(__DIR__.'/assets/portal.js')?>" defer></script><?php if($u && $page==='qr_management'): ?><script src="assets/qr-management.js?v=<?=filemtime(__DIR__.'/assets/qr-management.js')?>" defer></script><?php endif; ?><?php if(!$u && $page==='home'): ?><script src="assets/home-assistant.js?v=<?=filemtime(__DIR__.'/assets/home-assistant.js')?>" defer></script><script src="assets/scroll-reveal.js?v=<?=filemtime(__DIR__.'/assets/scroll-reveal.js')?>" defer></script><?php endif; ?><?php if($u && $u['role']==='admin' && $page==='dashboard'): ?><script src="assets/assistant.js?v=<?=filemtime(__DIR__.'/assets/assistant.js')?>" defer></script><?php endif; ?></body></html>
