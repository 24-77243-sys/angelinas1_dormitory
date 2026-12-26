<?php
function landing_icon(string $name): string {
    $paths=match($name){
        'residents'=>'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2m20 0v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/><circle cx="9" cy="7" r="4"/>',
        'rooms'=>'<path d="M3 21V3h12v18m0-12h6v12M7 7h4m-4 4h4m-4 4h4m-1 6v-2m9-6h-1m1 4h-1"/>',
        'billing'=>'<path d="M4 3h16v18l-4-2-4 2-4-2-4 2V3m4 4h8m-8 4h8m-8 4h4"/>',
        'payment'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 10h20m-16 5h4"/>',
        'reports'=>'<path d="M3 3v18h18M7 14v3m5-8v8m5-13v13"/>',
        'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'phone'=>'<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.6a2 2 0 0 1-.5 2.1L8 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.8.3 1.7.6 2.6.7a2 2 0 0 1 2 2.3Z"/>',
        default=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/>'
    };return '<svg class="lucide" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
}
function dashboard_preview(bool $compact=false): void { ?>
<div class="software-preview <?= $compact?'preview-compact':'' ?>" aria-label="Illustrative dashboard preview with sample records">
<div class="preview-window"><span></span><span></span><span></span><small>Angelina's Dormitory / Overview</small><span class="sample-label">SAMPLE PREVIEW</span></div>
<div class="preview-shell"><aside class="preview-sidebar"><b class="preview-monogram">A</b><span class="preview-nav active"><?=landing_icon('reports')?> Overview</span><span class="preview-nav"><?=landing_icon('residents')?> Tenants</span><span class="preview-nav"><?=landing_icon('rooms')?> Rooms</span><span class="preview-nav"><?=landing_icon('billing')?> Billing</span><span class="preview-nav"><?=landing_icon('payment')?> Payments</span></aside><div class="preview-content"><div class="preview-heading"><div><small>DORMITORY WORKSPACE</small><h3>Overview</h3></div><span class="preview-avatar">A</span></div><div class="preview-metrics"><div><span>Total Tenants</span><strong>24</strong><small>Active tenants</small></div><div><span>Monthly Collection</span><strong>&#8369;108,000</strong><small>Confirmed payments</small></div><div><span>Outstanding Balance</span><strong>&#8369;12,500</strong><small>Current statements</small></div><div><span>Available Rooms</span><strong>3</strong><small>Rooms with vacancies</small></div></div><div class="preview-table"><h4>Recent Payments <span>October 2026</span></h4><table><thead><tr><th>Tenant</th><th>Amount</th><th>Status</th></tr></thead><tbody><tr><td>Sample Tenant A<small>Room 101</small></td><td>&#8369;4,849.93</td><td><span class="preview-paid">Paid</span></td></tr><tr><td>Sample Tenant B<small>Room 102</small></td><td>&#8369;4,750.00</td><td><span class="preview-paid">Paid</span></td></tr><tr><td>Sample Tenant C<small>Room 103</small></td><td>&#8369;4,500.00</td><td><span class="preview-paid">Paid</span></td></tr></tbody></table></div></div></div></div>
<?php } ?>
<div class="commercial-site"><header class="site-header"><div class="site-container site-header-inner"><a class="site-brand" href="?page=home"><span class="site-mark">A</span><span>ANGELINA'S<small>DORMITORY</small></span></a><nav class="site-nav pill-nav" data-pill-nav aria-label="Main navigation">
<button class="pill-nav__toggle" data-pill-nav-toggle type="button" aria-expanded="false" aria-controls="primary-site-navigation" aria-label="Open menu" hidden><span class="pill-nav__burger" aria-hidden="true"><span class="pill-nav__line pill-nav__line--top"></span><span class="pill-nav__line pill-nav__line--bottom"></span></span></button>
<ul class="pill-nav__list" id="primary-site-navigation" data-pill-nav-list>
<?php foreach([['Home','?page=home#home'],['About','?page=home#about'],['Gallery','?page=home#gallery'],['Features','?page=home#features'],['Contact','?page=home#contact']] as [$label,$href]): ?><li class="pill-nav__slot"><a class="pill-nav__item" data-pill-nav-link href="<?=e($href)?>"><span class="pill-nav__fill" aria-hidden="true"></span><span class="pill-nav__face"><?=e($label)?></span><span class="pill-nav__face-alt" aria-hidden="true"><?=e($label)?></span></a></li><?php endforeach; ?>
<span class="pill-nav__dot" aria-hidden="true"></span></ul><span class="pill-nav__rim" aria-hidden="true"></span></nav><div class="site-header-actions"><div class="theme-switch" role="group" aria-label="Color theme"><button type="button" class="theme-option" data-theme-choice="light" aria-label="Light mode" aria-pressed="false"><svg class="theme-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg></button><button type="button" class="theme-option" data-theme-choice="dark" aria-label="Dark mode" aria-pressed="false"><svg class="theme-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/></svg></button></div><a class="site-signin" href="?page=login">Sign In</a><a class="site-button" href="?page=register">Get Started</a></div></div></header>
<?php if(in_array($page,['privacy','terms'],true)): ?>
<main class="site-container policy-content"><a href="?page=home" class="auth-back">Back to home</a><span class="site-eyebrow">ANGELINA'S DORMITORY</span><h1><?=$page==='privacy'?'Privacy Policy':'Terms and Conditions'?></h1>
<?php if($page==='privacy'): ?><p>This portal stores tenant contact details, room assignments, billing statements, payment records, and messages to support dormitory management.</p><h2>Who can access your records</h2><p>Tenants can access their own account records. The Landlady and Staff can access the information needed for their assigned tasks. Account activity and financial changes are logged.</p><h2>Contact messages</h2><p>The contact form stores your name, email address, and message for the Landlady to review. Do not include passwords or sensitive payment credentials.</p><h2>Account security</h2><p>The system uses session cookies to maintain your sign-in. Keep your password private and sign out on shared devices. Contact the dormitory office for corrections or questions about your information.</p><?php else: ?>
<p><strong>Last updated:</strong> <?=date('F j, Y')?></p>
<p>These Terms and Conditions govern your access to and use of the Angelina's Dormitory web portal, including tenant accounts, room assignments, billing, payments, deposits, move-out requests, notices, and related services. By creating an account, signing in, or using this portal, you agree to these Terms.</p>

<h2>1. Acceptance of Terms</h2>
<p>By accessing or using the Angelina's Dormitory system, you confirm that you have read, understood, and agreed to be bound by these Terms and Conditions and our <a href="?page=privacy">Privacy Policy</a>. If you do not agree, please do not use the portal.</p>

<h2>2. Eligibility and Accounts</h2>
<p>The portal is intended for authorized tenants, staff, and the landlady/administrator of Angelina's Dormitory. You must provide accurate, current, and complete information when registering or updating your account. You are responsible for maintaining the confidentiality of your username, password, and account activity.</p>
<ul>
<li>Use only your own account and credentials.</li>
<li>Do not share your password or allow others to access your account.</li>
<li>Notify the dormitory office immediately if you suspect unauthorized access.</li>
<li>The dormitory may suspend or disable accounts for misuse, fraud, or violation of these Terms.</li>
</ul>

<h2>3. Registration and Room Assignment</h2>
<p>Creating a tenant account does not reserve a room, bed, or confirm admission. Room and bed assignments are managed by the Landlady/authorized staff based on availability and dormitory policies. Assignment details shown in the portal are subject to official dormitory records and administrative confirmation.</p>

<h2>4. Billing and Payments</h2>
<p>The portal may display billing statements, due dates, balances, payment instructions, and payment history. You are responsible for reviewing your statement carefully before making payment.</p>
<ul>
<li>All amounts, due dates, and charges shown in the portal are subject to verification by the dormitory office.</li>
<li>Submitting payment details or proof of payment does not automatically confirm payment. Payments are confirmed only after verification by authorized staff/admin.</li>
<li>A QR code scan does not transfer money automatically unless you complete the payment through your chosen payment app and it is verified.</li>
<li>Late, partial, unpaid, or disputed payments may result in overdue status, penalties where applicable, or restrictions on certain requests.</li>
<li>You must not submit false, duplicate, altered, or fraudulent payment records.</li>
</ul>

<h2>5. Security Deposits</h2>
<p>Security deposits are recorded separately from monthly rent and utility bills. For a move-out processed under the current workflow, the full deposit is refunded after all final statements have been paid and an Admin confirms and records the refund.</p>
<ul>
<li>The deposit cannot be used to pay rent or utility charges during the move-out process.</li>
<li>All final rent and utility statements must be fully paid before move-out confirmation.</li>
<li>An Admin confirms that the refund was made; the system records the full refund amount and date, and marks the deposit as already refunded.</li>
<li>The bed is released for reassignment only after the Admin confirms the move-out and records the refund.</li>
<li>Historical deposit applications remain reflected in their original billing and payment records.</li>
</ul>

<h2>6. Move-Out Requests</h2>
<p>Tenants may submit move-out requests through the portal when available. Move-out requests are subject to review, approval, billing validation, deposit rules, and dormitory policies.</p>
<ul>
<li>You must settle outstanding bills and meet eligibility requirements before a move-out request can be approved or processed.</li>
<li>Submitting a move-out request does not immediately release your room/bed unless the request is approved and processed according to system rules.</li>
<li>After the approved date, an Admin must confirm the actual move-out and record the full security deposit refund; the bed is released only after all checks succeed.</li>
<li>The dormitory may reject or delay move-out processing for unpaid balances, incomplete records, or policy violations.</li>
</ul>

<h2>7. User Responsibilities</h2>
<p>You agree to use the portal responsibly and only for legitimate dormitory-related purposes. You are responsible for ensuring that information you submit is accurate and lawful.</p>
<ul>
<li>Review your bills, receipts, notices, and account details regularly.</li>
<li>Report incorrect information or suspected errors to the dormitory office promptly.</li>
<li>Keep your contact details up to date.</li>
<li>Use the portal in compliance with applicable laws and dormitory policies.</li>
</ul>

<h2>8. Prohibited Conduct</h2>
<p>You must not:</p>
<ul>
<li>Access, attempt to access, or interfere with another user's account or data.</li>
<li>Submit false payment proofs, fake receipts, or misleading information.</li>
<li>Upload malicious files, attempt to exploit vulnerabilities, or disrupt system operations.</li>
<li>Use the portal for harassment, spam, illegal activity, or unauthorized commercial purposes.</li>
<li>Reverse engineer, tamper with, or misuse system records, notifications, or audit trails.</li>
</ul>

<h2>9. Communications and Notifications</h2>
<p>By using the portal, you agree that the dormitory may send you important notices through the system, email, or other contact details you provided. These may include billing reminders, payment confirmations, move-out updates, account notices, and administrative messages. You are responsible for checking your notifications and keeping your email/contact information accurate.</p>

<h2>10. Privacy and Data</h2>
<p>Your use of the portal is also governed by our <a href="?page=privacy">Privacy Policy</a>. The system stores and processes information necessary for dormitory operations, including account details, room assignments, billing, payments, deposits, requests, and audit records.</p>

<h2>11. System Availability and Changes</h2>
<p>We aim to keep the portal available and accurate, but we do not guarantee uninterrupted or error-free service. The dormitory may update, suspend, or modify features, schedules, billing rules, or portal content as needed. Maintenance, updates, or technical issues may temporarily affect access.</p>

<h2>12. Limitation of Liability</h2>
<p>To the extent permitted by applicable law, Angelina's Dormitory and its authorized personnel are not liable for indirect, incidental, special, or consequential damages arising from your use of or inability to use the portal. Users are responsible for verifying important payment, billing, and account information with the dormitory office when needed.</p>

<h2>13. Changes to These Terms</h2>
<p>We may update these Terms and Conditions from time to time. Changes take effect when posted on this page unless otherwise stated. Continued use of the portal after updates means you accept the revised Terms.</p>

<h2>14. Contact</h2>
<p>For questions, concerns, or disputes regarding these Terms, billing, deposits, or account records, contact the dormitory office through the <a href="?page=home#contact">Contact Us</a> section or the official dormitory contact channels.</p>
<?php endif; ?></main>
<?php else: ?>
<main><div class="site-hero-background"><section class="site-hero site-container" id="home"><div class="hero-copy reveal"><h1>Angelina's Dormitory: <span>A Web-Based Billing and Fee Management System</span></h1><p>Manage tenants, rooms, billing, and payments in one system.</p><div class="hero-buttons"><a class="site-button" href="?page=register">Get Started</a><a class="site-button secondary" href="#about">Learn More</a></div></div></section></div>
<section class="site-about" id="about"><div class="site-container about-grid"><div class="about-preview reveal reveal-left"><img class="about-dorm-image" src="assets/dorm.jpg" alt="Exterior of Angelina's Dormitory" loading="lazy"></div><div class="about-copy reveal reveal-right"><span class="site-eyebrow">ABOUT THE SYSTEM</span><h2>Everything in One Place.</h2><p>Manage tenant records, room assignments, bills, and payments in one place.</p><a class="site-text-link" href="#features">Explore the features</a></div></div></section>
<section class="dorm-gallery" id="gallery"><div class="site-container"><div class="section-intro reveal"><span class="site-eyebrow">DORMITORY GALLERY</span><h2>A Look Around the Dormitory</h2></div><div class="dorm-gallery-grid" role="region" aria-label="Dormitory photos. Drag or scroll to browse; use the arrow keys to navigate."><?php foreach([['dorm.jpg',"Exterior of Angelina's Dormitory"],['interior.jpg','Dormitory interior'],['room.jpg','Dorm room entrance'],['hallway.jpg','Dormitory hallway'],['sink.jpg','Shared sink area']] as [$image,$caption]): ?><figure class="dorm-gallery-item" tabindex="0" role="button" aria-haspopup="dialog" aria-label="View <?=e($caption)?>"><img src="<?=e('assets/'.$image)?>" alt="<?=e($caption)?>" draggable="false" loading="lazy" decoding="async"><figcaption><?=e($caption)?></figcaption></figure><?php endforeach; ?></div></div><dialog class="dorm-gallery-lightbox" aria-label="Dormitory photo gallery"><div class="dorm-gallery-lightbox-inner"><button class="dorm-gallery-close" type="button" aria-label="Close gallery">&times;</button><button class="dorm-gallery-previous" type="button" aria-label="Previous image">&lsaquo;</button><figure class="dorm-gallery-viewer"><div class="dorm-gallery-stage"><img class="dorm-gallery-lightbox-image is-active" alt=""><img class="dorm-gallery-lightbox-image" alt=""></div><figcaption><span class="dorm-gallery-caption"></span><span class="dorm-gallery-count" aria-live="polite"></span></figcaption></figure><button class="dorm-gallery-next" type="button" aria-label="Next image">&rsaquo;</button></div></dialog></section>
<section class="site-features site-container" id="features"><div class="section-intro reveal"><span class="site-eyebrow">BUILT FOR EVERYDAY MANAGEMENT</span><h2>Simple Tools for Dormitory Management</h2></div><div class="feature-cards reveal-stagger"><?php foreach([['residents','Tenant Management','Manage tenant information and room assignments.'],['rooms','Room Management','Monitor occupied and available rooms and beds.'],['billing','Billing','Create and manage monthly dormitory bills.'],['payment','Payment Tracking','Record payments and monitor unpaid balances.'],['reports','Reports','View important billing, payment, and occupancy records.']] as [$key,$title,$description]): ?><article><span class="feature-symbol"><?=landing_icon($key)?></span><h3><?=e($title)?></h3><p><?=e($description)?></p></article><?php endforeach; ?></div></section>
<section class="site-steps site-container"><div class="section-intro reveal"><h2>How It Works</h2></div><div class="steps-grid reveal-stagger"><?php foreach([['01','Add Tenants','Register tenants and assign their rooms.'],['02','Manage Billing','Create monthly bills and record payments.'],['03','Monitor Records','Check balances, occupancy, and reports.']] as [$number,$title,$description]): ?><article><span class="step-number"><?=e($number)?></span><div><h3><?=e($title)?></h3><p><?=e($description)?></p></div></article><?php endforeach; ?></div></section>
<section class="site-faq site-container" id="faq">
<div class="section-intro reveal"><span class="site-eyebrow">QUICK ANSWERS</span><h2>Frequently Asked Questions</h2></div>
<div class="faq-list reveal-stagger">
<details><summary>Does creating an account reserve a room?</summary><p>No. Registration creates your portal account, but room and bed assignments are handled by the dormitory office.</p></details>
<details><summary>How do I pay my bill, and when is it confirmed?</summary><p>Follow the dormitory payment instructions and submit your payment details through the portal. Staff verifies the payment before updating your balance.</p></details>
<details><summary>Where can I see my bills and payment history?</summary><p>Sign in to your tenant account to review your billing statements and recorded payments.</p></details>
</div></section>
<section class="site-billing"><div class="site-container billing-grid"><div class="reveal reveal-left"><span class="site-eyebrow">BILLING AT A GLANCE</span><h2>Clear and Organized Billing</h2><p>Tenants can review amounts due; the Landlady can manage billing records.</p></div><article class="sample-bill reveal reveal-right"><div class="sample-bill-heading"><div><small>SAMPLE MONTHLY STATEMENT</small><h3>October 2026</h3></div><span class="preview-paid">PAID</span></div><dl><div><dt>Room Rent</dt><dd>&#8369;4,500.00</dd></div><div><dt>Electricity and Water</dt><dd>&#8369;349.93</dd></div><div class="bill-total"><dt>Total</dt><dd>&#8369;4,849.93</dd></div></dl></article></div></section>
<section class="site-cta site-container reveal"><div><h2>Manage your dormitory in one system.</h2><p></p></div><a class="site-button light" href="?page=register">Get Started</a></section>
<section class="site-contact site-container" id="contact"><div class="reveal reveal-left"><span class="site-eyebrow">CONTACT US</span><h2>Have Questions?</h2><p>Send us a message or email us.</p><ul class="contact-details"><li><?=landing_icon('mail')?><div><span>Email</span><a href="mailto:riveraangelina622@gmail.com">riveraangelina622@gmail.com</a></div></li><li><?=landing_icon('phone')?><div><span>Phone</span><strong><?=e(setting('business_contact')?:'0917 433 2187')?></strong></div></li><li><?=landing_icon('location')?><div><span>Location</span><strong>Johndel Gate 1, Bucana, Nasugbu, Batangas, Philippines</strong></div></li></ul></div><div class="contact-form-card reveal reveal-right"><?php show_flash(); ?><form method="post" action="?page=home#contact"><?=csrf()?><input type="hidden" name="action" value="public_contact"><input type="hidden" name="return_page" value="home"><div class="contact-inputs"><label>Name<input name="name" autocomplete="name" maxlength="200" required placeholder="Your name"></label><label>Email<input name="email" type="email" autocomplete="email" maxlength="254" required placeholder="you@example.com"></label></div><label>Message<textarea name="message" maxlength="1000" rows="4" required placeholder="How can we help?"></textarea></label><label class="contact-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><p class="contact-note">Messages go to the dormitory office. Please do not include passwords or payment credentials.</p><button class="site-button" type="submit">Send Message</button></form></div></section></main>
<section class="tenant-chatbot" id="dorm-chat" aria-label="Dormitory help chatbot">
<button class="tenant-chatbot-launcher" type="button" aria-expanded="false" aria-controls="dorm-chat-panel">
<img src="assets/system-logo.png" alt="">
<span class="tenant-chatbot-launcher-copy"><strong>Chat with us</strong><small>Angelina’s Assistant</small></span>
<span class="tenant-chatbot-online" aria-hidden="true"></span>
</button>
<section class="tenant-chatbot-panel" id="dorm-chat-panel" role="dialog" aria-labelledby="dorm-chat-title" aria-hidden="true" inert>
<header class="tenant-chatbot-header">
<img class="tenant-chatbot-logo" src="assets/system-logo.png" alt="Angelina’s Dormitory logo">
<div class="tenant-chatbot-heading"><h2 id="dorm-chat-title">Angelina’s Dormitory Assistant</h2><p><span class="tenant-chatbot-online" aria-hidden="true"></span> Online <span class="tenant-chatbot-heading-separator">·</span> How can I help you?</p></div>
<div class="tenant-chatbot-controls"><button class="tenant-chatbot-icon-button" type="button" aria-label="Close chat" title="Close chat"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"></path></svg></button></div>
</header>
<div class="tenant-chatbot-log" id="dorm-chat-messages" role="log" aria-live="polite" aria-relevant="additions text" aria-label="Chat conversation">
<div class="tenant-chatbot-quick-actions" id="dorm-chat-questions" aria-label="Choose a question"></div>
</div>
</section>
</section>
<?php endif; ?>
<footer class="site-footer"><div class="site-container"><div class="footer-top"><div><a class="site-brand" href="?page=home"><span class="site-mark">A</span><span>ANGELINA'S<small>DORMITORY</small></span></a><p></p></div><nav aria-label="Footer navigation"><a href="?page=home#home">Home</a><a href="?page=home#about">About</a><a href="?page=home#gallery">Gallery</a><a href="?page=home#features">Features</a><a href="?page=home#contact">Contact</a><a href="?page=privacy">Privacy Policy</a><a href="?page=terms">Terms</a></nav></div><div class="footer-bottom">&copy; <?=date('Y')?> Angelina's Dormitory. All rights reserved.</div></div></footer></div>
