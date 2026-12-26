// Native Edge/CDP visual and interaction checks, using an isolated MySQL database.
import {spawn,spawnSync} from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import {fileURLToPath} from 'node:url';
const __dirname=path.dirname(fileURLToPath(import.meta.url));
const root=path.resolve(__dirname,'..'),php='C:\\xampp\\php\\php.exe';
const chatbotOnly=process.argv.includes('--admin-chatbot-only');
const billingStatusOnly=process.argv.includes('--billing-status-only');
const dbname='angelinas_test_'+crypto.randomBytes(6).toString('hex'),env={...process.env,DORMITORY_DB_NAME:dbname};
const directory=path.join(root,'storage','previews');fs.mkdirSync(directory,{recursive:true});
const setup=spawnSync(php,['database/setup.php'],{cwd:root,env,encoding:'utf8'});if(setup.status!==0)throw new Error(setup.stderr||setup.stdout);
if(billingStatusOnly){
 const fixtureCode=`require '${root.replace(/\\/g,'/')}/app/bootstrap.php';$room=one("SELECT r.id,MIN(bs.id) bed_id FROM rooms r JOIN bed_spaces bs ON bs.room_id=r.id WHERE r.status='active' AND r.number<>'102' GROUP BY r.id ORDER BY r.number LIMIT 1");if(!$room)throw new RuntimeException('A second active room is required for this visual test.');query('INSERT INTO tenants(name,email,contact,move_in) VALUES(?,?,?,?)',['Visual Billing Status Tenant','visual-billing-status@example.test','09170000002',date('Y-m-01')]);$tenant=(int)db()->lastInsertId();query('INSERT INTO tenant_assignments(tenant_id,bed_id,start_date) VALUES(?,?,?)',[$tenant,$room['bed_id'],date('Y-m-01')]);`;
 const fixture=spawnSync(php,['-r',fixtureCode],{cwd:root,env,encoding:'utf8'});if(fixture.status!==0)throw new Error(fixture.stderr||fixture.stdout);
}
const server=spawn(php,['-S','localhost:8082','router.php'],{cwd:root,env,windowsHide:true,stdio:'ignore'});
const edge=spawn('C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',['--headless=new','--disable-gpu','--no-first-run','--no-default-browser-check','--remote-debugging-port=9223','--user-data-dir='+path.join(directory,'edge-profile'),'about:blank'],{windowsHide:true,stdio:'ignore'});
const pause=ms=>new Promise(resolve=>setTimeout(resolve,ms));
let socket,sequence=0;const pending=new Map(),errors=[];
const send=(method,params={})=>new Promise((resolve,reject)=>{const id=++sequence;pending.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));});
const evaluate=async expression=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.text+': '+expression);return r.result.value;};
const waitFor=async expression=>{for(let i=0;i<100;i++){if(await evaluate(expression))return;await pause(100);}throw new Error('Timed out: '+expression);};
const navigate=async page=>{await send('Page.navigate',{url:'http://localhost:8082/'+page});await waitFor("document.readyState==='complete'");await pause(250);};
const screenshot=async name=>{await evaluate('document.fonts.ready.then(()=>true)');const result=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync(path.join(directory,name+'.png'),Buffer.from(result.data,'base64'));};
async function main(){
 try{
  let adminSecret;
  let tab;
  for(let i=0;i<80;i++){try{const tabs=await (await fetch('http://localhost:9223/json/list')).json();tab=tabs.find(t=>t.type==='page');if(tab)break;}catch{}await pause(100);}
  if(!tab)throw new Error('Headless Edge did not become ready.');
  socket=new WebSocket(tab.webSocketDebuggerUrl);await new Promise((resolve,reject)=>{socket.onopen=resolve;socket.onerror=reject;});
  socket.onmessage=event=>{const data=JSON.parse(event.data);if(data.id){const p=pending.get(data.id);pending.delete(data.id);if(data.error)p?.reject(new Error(data.error.message));else p?.resolve(data.result);}if(data.method==='Runtime.exceptionThrown')errors.push(data.params.exceptionDetails.exception?.description||JSON.stringify(data.params.exceptionDetails));};
  await send('Page.enable');await send('Runtime.enable');await send('Network.enable');await send('Network.setCacheDisabled',{cacheDisabled:true});await send('Network.clearBrowserCookies');await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});
  await navigate('');await waitFor("document.querySelector('.site-hero')!==null");await waitFor("document.querySelector('.about-dorm-image')?.complete && document.querySelector('.about-dorm-image').naturalWidth>0");
  if(!(await evaluate("document.querySelectorAll('[data-pill-nav-link]').length===5 && document.querySelector('[data-pill-nav-link][aria-current=page] .pill-nav__face')?.textContent.trim()==='Home'")))throw new Error('Pill navigation should expose all links and mark the current section.');
  await screenshot('landing-desktop');
  const homePoint=await evaluate("const r=document.querySelector('[data-pill-nav-link][href$=\"#home\"]').getBoundingClientRect();({x:r.left+r.width/2,y:r.top+r.height/2})");
  await send('Input.dispatchMouseEvent',{type:'mouseMoved',x:homePoint.x,y:homePoint.y});await evaluate("new Promise(resolve=>setTimeout(resolve,650))");
  if(!(await evaluate("const a=document.querySelector('[data-pill-nav-link][href$=\"#home\"]'),front=a.querySelector('.pill-nav__face').getBoundingClientRect(),back=a.querySelector('.pill-nav__face-alt').getBoundingClientRect(),box=a.getBoundingClientRect();!(front.right>box.left&&front.left<box.right&&front.bottom>box.top&&front.top<box.bottom)&&back.top>=box.top&&back.bottom<=box.bottom")))throw new Error('Pill navigation hover should show only one label.');
  await evaluate("location.hash='#features';true");await waitFor("location.hash==='#features' && document.querySelector('[data-pill-nav-link][aria-current=page] .pill-nav__face')?.textContent.trim()==='Features'");
  await evaluate("location.hash='#home';true");await waitFor("location.hash==='#home' && document.querySelector('[data-pill-nav-link][aria-current=page] .pill-nav__face')?.textContent.trim()==='Home'");
  await evaluate("document.documentElement.style.scrollBehavior='auto';window.scrollTo({top:700,behavior:'instant'});true");await waitFor("document.querySelector('.site-header').getBoundingClientRect().top===0");
  if(!(await evaluate("getComputedStyle(document.querySelector('.site-header')).position==='sticky' && document.querySelector('.site-header').getBoundingClientRect().bottom>0")))throw new Error('Public header should remain visible while scrolling.');
  if(await evaluate("document.querySelector('.site-header').getBoundingClientRect().height>80"))throw new Error('Desktop public header should stay compact.');
  await evaluate("window.scrollTo({top:0,behavior:'instant'});true");
  if((await evaluate("document.querySelectorAll('.feature-cards article').length"))!==5)throw new Error('Expected exactly five landing features.');
  if(await evaluate("document.querySelector('[name=password]')!==null"))throw new Error('Landing should direct users to the separate sign-in page.');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await screenshot('landing-mobile');
  if(await evaluate("document.querySelector('.site-header').getBoundingClientRect().height>126"))throw new Error('Mobile public header should stay compact.');
  await waitFor("document.querySelector('[data-pill-nav-toggle]')?.hidden===false && document.querySelector('[data-pill-nav-list]').hidden");
  await evaluate("document.querySelector('[data-pill-nav-toggle]').click();true");await waitFor("document.querySelector('[data-pill-nav-toggle]').getAttribute('aria-expanded')==='true' && !document.querySelector('[data-pill-nav-list]').hidden");
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Opened pill navigation overflows the mobile viewport.');
  await evaluate("document.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',bubbles:true}));true");await waitFor("document.querySelector('[data-pill-nav-toggle]').getAttribute('aria-expanded')==='false' && document.querySelector('[data-pill-nav-list]').hidden");
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Public landing page overflows mobile.');
  await evaluate("document.querySelector('#gallery').scrollIntoView();true");await waitFor("document.querySelector('.dorm-gallery').classList.contains('is-entered')");await evaluate("new Promise(resolve=>setTimeout(resolve,850))");
  if(!(await evaluate("document.querySelectorAll('.dorm-gallery-item').length===5 && parseFloat(getComputedStyle(document.querySelector('.dorm-gallery-item[aria-current=true]')).opacity)>parseFloat(getComputedStyle(document.querySelectorAll('.dorm-gallery-item')[1]).opacity)")))throw new Error('Circular gallery must show five cards and fade cards away from the center.');
  await evaluate("document.querySelector('.dorm-gallery-grid').dispatchEvent(new WheelEvent('wheel',{deltaY:200,bubbles:true,cancelable:true}));true");await waitFor("document.querySelector('.dorm-gallery-item[aria-current=true] figcaption').textContent==='Dorm room entrance'");
  await evaluate("document.querySelector('.dorm-gallery-item[aria-current=true]').click();true");await waitFor("document.querySelector('.dorm-gallery-lightbox[open]')!==null");
  if(!(await evaluate("document.querySelector('.dorm-gallery-lightbox-image.is-active').alt==='Dorm room entrance'")))throw new Error('Opening a centered gallery card should show its full image.');
  await evaluate("document.querySelector('.dorm-gallery-close').click();true");await waitFor("!document.querySelector('.dorm-gallery-lightbox').open");
  await evaluate("document.querySelector('.site-signin').click();true");await waitFor("document.querySelector('[name=username]')!==null");await screenshot('login-mobile');
  if(await evaluate("document.querySelector('[name=role]')!==null"))throw new Error('Shared sign-in must not prompt for a role.');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Public sign-in overflows mobile.');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});await screenshot('login-desktop');
  await navigate('index.php?page=register');await waitFor("document.querySelector('[name=action][value=register]')!==null");
  if(!(await evaluate("document.querySelector('[name=username]').value='tenant.demo-name';document.querySelector('[name=username]').checkValidity()")))throw new Error('Valid registration username rejected.');
  if(await evaluate("document.querySelector('[name=role]')!==null"))throw new Error('Public registration exposes role selection.');
  await screenshot('registration-desktop');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await screenshot('registration-mobile');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Registration overflows the mobile viewport.');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});await evaluate("localStorage.setItem('angelinas-theme','light');true");await navigate('index.php?page=login');
  await evaluate("document.querySelector('[name=username]').value='admin';document.querySelector('[name=password]').value='incorrect';const consent=document.querySelector('[name=terms_agreed]');if(consent)consent.checked=true;document.querySelector('form').requestSubmit();true");
  await waitFor("document.querySelector('.auth-page .notice.error')?.textContent.includes('incorrect') && getComputedStyle(document.querySelector('.auth-page .notice.error')).backgroundColor==='rgb(255, 240, 239)'");
  await evaluate("document.querySelector('[name=username]').value='admin';document.querySelector('[name=password]').value='Admin@12345';const consent=document.querySelector('[name=terms_agreed]');if(consent)consent.checked=true;document.querySelector('form').requestSubmit();true");
  await waitFor("document.querySelector('[name=new_password]')!==null || document.querySelector('[value=skip_password_prompt]')!==null || document.querySelector('.overview-kpis')!==null");
  if(await evaluate("document.querySelector('[value=skip_password_prompt]')!==null")){
   await evaluate("document.querySelector('[value=skip_password_prompt]').form.requestSubmit();true");
   await waitFor("!document.querySelector('dialog[open]')");
  }
  if(await evaluate("document.querySelector('[name=new_password]')!==null")){
   await evaluate("document.querySelector('[name=current_password]').value='Admin@12345';document.querySelector('[name=new_password]').value='VisualTesting@2026';document.querySelector('[name=confirm_password]').value='VisualTesting@2026';document.querySelector('main form').requestSubmit();true");
   await waitFor("document.querySelector('.notice')?.textContent.includes('Saved successfully')");
  }
  await navigate('index.php?page=dashboard');await waitFor("document.querySelector('.overview-kpis')!==null");await screenshot('dashboard-desktop');
  await waitFor("document.querySelector('[data-admin-chatbot]')!==null");
  if(!(await evaluate("!!document.querySelector('link[href*=\"assistant.css\"]') && !!document.querySelector('script[src*=\"assistant.js\"]')")))throw new Error('Admin chatbot assets should load on the Admin dashboard.');
  await evaluate("document.querySelector('[data-admin-chat-open]').click();true");await waitFor("!document.querySelector('[data-admin-chat-panel]').hidden");
  await evaluate("document.querySelectorAll('[data-admin-chat-suggestion]')[2].click();true");
  await waitFor("document.querySelector('[data-admin-chat-messages] .admin-chatbot-table tbody tr')!==null || !document.querySelector('[data-admin-chat-error]').hidden");
  if(!(await evaluate("document.querySelector('[data-admin-chat-error]').hidden")))throw new Error('Admin chatbot request failed: '+await evaluate("document.querySelector('[data-admin-chat-error]').textContent"));
  await waitFor("!document.querySelector('[data-admin-chat-form] button[type=submit]').disabled");
  if(!(await evaluate("document.querySelector('[data-admin-chat-error]').hidden && document.querySelector('[data-admin-chat-messages] .admin-chatbot-table th')?.textContent==='Period' && document.querySelector('[data-admin-chat-suggestions]').hidden")))throw new Error('Admin chatbot should render a live database answer and hide suggestions after asking.');
  await screenshot('admin-chatbot-desktop');
  await evaluate("document.querySelector('[data-admin-chat-clear]').click();true");
  await waitFor("!document.querySelector('[data-admin-chat-suggestions]').hidden && document.querySelector('[data-admin-chat-suggestions]').isConnected");
  if(!(await evaluate("document.querySelectorAll('[data-admin-chat-messages] .admin-chatbot-message').length===1 && document.querySelector('[data-admin-chat-error]').hidden")))throw new Error('Clear should restore the welcome message and suggested questions.');
  await evaluate("const input=document.querySelector('[data-admin-chat-form] [name=question]');input.value='How many tenants are active?';document.querySelector('[data-admin-chat-form] button[type=submit]').click();true");
  await waitFor("document.querySelector('[data-admin-chat-messages] .admin-chatbot-table tbody tr')!==null || !document.querySelector('[data-admin-chat-error]').hidden");
  const freeFormResult=await evaluate("({errorHidden:document.querySelector('[data-admin-chat-error]')?.hidden,headers:Array.from(document.querySelectorAll('[data-admin-chat-messages] .admin-chatbot-table th')).map(cell=>cell.textContent),messages:document.querySelector('[data-admin-chat-messages]')?.innerText})");
  if(!freeFormResult.errorHidden||freeFormResult.headers[0]!=='Active tenants')throw new Error('Admin chatbot should submit free-form questions: '+JSON.stringify(freeFormResult));
  await evaluate("document.querySelector('[data-admin-chat-panel]').dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',bubbles:true}));true");await waitFor("document.querySelector('[data-admin-chat-panel]').hidden");
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate('index.php?page=dashboard');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Admin dashboard overflows the mobile viewport.');
  await evaluate("document.querySelector('[data-admin-chat-open]').click();true");await waitFor("!document.querySelector('[data-admin-chat-panel]').hidden");
  if(!(await evaluate("const r=document.querySelector('[data-admin-chat-panel]').getBoundingClientRect();r.width<=window.innerWidth&&r.left>=0&&r.right<=window.innerWidth&&document.documentElement.scrollWidth<=window.innerWidth")))throw new Error('Admin chatbot panel should fit the mobile viewport.');
  await screenshot('admin-chatbot-mobile');
  await evaluate("document.querySelector('[data-admin-chat-panel]').dispatchEvent(new KeyboardEvent('keydown',{key:'Escape',bubbles:true}));true");await waitFor("document.querySelector('[data-admin-chat-panel]').hidden");
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});await navigate('index.php?page=dashboard');
  if(chatbotOnly){console.log('PASS: Admin chatbot dashboard visibility, suggestion and free-form answers, clear, keyboard controls, and mobile fit. Screenshots: storage/previews/.');return;}
  if(billingStatusOnly){
   await navigate('index.php?page=batch');
   const initialBillingStatus=await evaluate("({room:document.querySelector('[data-batch-room]').value,firstOption:document.querySelector('[data-batch-room] option')?.value,placeholder:!!document.querySelector('[data-batch-room] option[value=\"\"]'),headerColor:getComputedStyle(document.querySelector('.billing-status-table thead th')).backgroundColor,rows:Array.from(document.querySelectorAll('[data-room-billing-status-rows] tr[data-room-id]')).map(row=>({id:row.dataset.roomId,state:row.dataset.billingState,color:getComputedStyle(row).backgroundColor,status:row.dataset.billingStatus,roomCellColor:getComputedStyle(row.querySelector('th')).backgroundColor}))})");
   if(initialBillingStatus.room===''||initialBillingStatus.room!==initialBillingStatus.firstOption||initialBillingStatus.placeholder||initialBillingStatus.headerColor!=='rgb(255, 255, 255)'||initialBillingStatus.rows.some(row=>{const expected=row.status==='ALREADY BILLED'?{state:'billed',color:'rgb(229, 243, 232)'}:{state:'unbilled',color:'rgb(249, 232, 231)'};return row.state!==expected.state||row.color!==expected.color||row.roomCellColor!=='rgba(0, 0, 0, 0)'}))throw new Error('Every room status should be green when billed and red otherwise: '+JSON.stringify(initialBillingStatus));
   if(initialBillingStatus.rows.length<2)throw new Error('Billing status visual test requires at least two occupied rooms.');
   for(const target of initialBillingStatus.rows.slice(0,2)){
    await evaluate("(()=>{const select=document.querySelector('[data-batch-room]');select.value='"+target.id+"';select.dispatchEvent(new Event('change',{bubbles:true}));return true})()");
    await waitFor("(()=>{const row=document.querySelector('[data-room-billing-status-rows] tr[data-room-id=\""+target.id+"\"]');return !!row&&row.dataset.billingState!=='neutral'})()");
    const selectedBillingStatus=await evaluate("(()=>{const target=document.querySelector('[data-room-billing-status-rows] tr[data-room-id=\""+target.id+"\"]'),rows=Array.from(document.querySelectorAll('[data-room-billing-status-rows] tr[data-room-id]'));return {state:target?.dataset.billingState,color:getComputedStyle(target).backgroundColor,allMatchStatus:rows.every(row=>row.dataset.billingState===(row.dataset.billingStatus==='ALREADY BILLED'?'billed':'unbilled')),rowCount:rows.length,noLoading:!document.querySelector('[data-room-billing-status-rows]').textContent.includes('Checking actual billing records')}})()");
    const expected=target.status==='ALREADY BILLED'?{state:'billed',color:'rgb(229, 243, 232)'}:{state:'unbilled',color:'rgb(249, 232, 231)'};
    if(selectedBillingStatus.state!==expected.state||selectedBillingStatus.color!==expected.color||!selectedBillingStatus.allMatchStatus||selectedBillingStatus.rowCount!==initialBillingStatus.rows.length||!selectedBillingStatus.noLoading)throw new Error('All room colors should follow the latest billing status without replacing or flashing the table: '+JSON.stringify(selectedBillingStatus));
   }
   const assertSelectedRoomColor=async()=>{
    const actual=await evaluate("(()=>{const select=document.querySelector('[data-batch-room]'),row=document.querySelector('[data-room-billing-status-rows] tr[data-room-id=\"'+select.value+'\"]');return row?{status:row.dataset.billingStatus,state:row.dataset.billingState,color:getComputedStyle(row).backgroundColor}:null})()");
    const expected=actual?.status==='ALREADY BILLED'?{state:'billed',color:'rgb(229, 243, 232)'}:{state:'unbilled',color:'rgb(249, 232, 231)'};
    if(!actual||actual.state!==expected.state||actual.color!==expected.color)throw new Error('Selected room color should match the newly selected billing period: '+JSON.stringify(actual));
   };
   const current=await evaluate("document.querySelector('[data-batch-period]').value"),next=await evaluate("(()=>{const d=new Date(document.querySelector('[data-batch-period]').value+'-01');d.setMonth(d.getMonth()+1);return d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')})()");
   await evaluate("(()=>{const p=document.querySelector('[data-batch-period]');p.value='"+next+"';p.dispatchEvent(new Event('change',{bubbles:true}));return true})()");
   await waitFor("document.querySelector('[data-room-billing-status-period]')?.textContent.endsWith('"+next+"') && !document.querySelector('[data-room-billing-status-rows]').textContent.includes('Checking actual billing records') && /(?:ALREADY BILLED|NOT YET BILLED|PARTIALLY BILLED)/.test(document.querySelector('[data-room-billing-status-rows]').textContent)");
   await assertSelectedRoomColor();
   const nextStatuses=await evaluate("document.querySelector('[data-room-billing-status-rows]').innerText");
   if(nextStatuses.includes('Checking actual billing records'))throw new Error('Room statuses did not refresh after changing the billing month.');
   await evaluate("(()=>{const p=document.querySelector('[data-batch-period]');p.value='"+current+"';p.dispatchEvent(new Event('change',{bubbles:true}));return true})()");
   await waitFor("document.querySelector('[data-room-billing-status-period]')?.textContent.endsWith('"+current+"') && !document.querySelector('[data-room-billing-status-rows]').textContent.includes('Checking actual billing records') && /(?:ALREADY BILLED|NOT YET BILLED|PARTIALLY BILLED)/.test(document.querySelector('[data-room-billing-status-rows]').textContent)");
   await assertSelectedRoomColor();
   console.log('PASS: Billing status rows are green when billed, red otherwise, and refresh after period changes.');
   return;
  }
  await navigate('index.php?page=batch');await evaluate("document.querySelector('.workspace-back').click();true");await waitFor("location.search==='?page=billing' && document.readyState==='complete'");
  await navigate('index.php?page=dashboard');

  if((await evaluate("document.querySelectorAll('.sidebar nav a').length"))!==13)throw new Error('Admin navigation should contain thirteen sections.');
  if((await evaluate("document.querySelectorAll('.overview-kpis .overview-kpi').length"))!==3)throw new Error('Admin overview should show three system KPIs.');
  await navigate('index.php?page=billing');await waitFor("document.querySelector('#bill-table')!==null");
  if(!(await evaluate("!document.querySelector('[name=action][value=bill]') && !document.getElementById('statement-preview')")))throw new Error('Statements should no longer create monthly bills.');
  await screenshot('billing-desktop');
  await navigate('index.php?page=batch');await evaluate("const format=d=>d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0')+'-'+String(d.getDate()).padStart(2,'0'),end=new Date(),start=new Date(end.getFullYear(),end.getMonth(),1),a=document.querySelector('[name=consumption_start]'),b=document.querySelector('[name=consumption_end]');a.value=format(start);b.value=format(end);a.dispatchEvent(new Event('change',{bubbles:true}));true");await waitFor("document.querySelector('[data-batch-grand-total]')?.textContent!=='—'");
  await evaluate("const p=document.querySelector('[name=period]');const d=new Date();d.setMonth(d.getMonth()+1);p.value=d.getFullYear()+'-'+String(d.getMonth()+1).padStart(2,'0');p.dispatchEvent(new Event('change',{bubbles:true}));const format=x=>x.getFullYear()+'-'+String(x.getMonth()+1).padStart(2,'0')+'-'+String(x.getDate()).padStart(2,'0'),end=new Date(),start=new Date(end.getFullYear(),end.getMonth(),1),a=document.querySelector('[name=consumption_start]'),b=document.querySelector('[name=consumption_end]');a.value=format(start);b.value=format(end);a.dispatchEvent(new Event('change',{bubbles:true}));true");
  await waitFor("document.querySelector('[data-batch-status]').textContent.includes('eligible for') && !document.querySelector('[name=room_utilities]').readOnly");
  if(!(await evaluate("const input=document.querySelector('[name=room_utilities]');if(!input)return false;window.__batchBefore=document.querySelector('[data-batch-grand-total]').textContent;input.value=(Number(input.value)+50).toFixed(2);input.dispatchEvent(new Event('input',{bubbles:true}));true")))throw new Error('Room utilities total should be editable.');
  await waitFor("document.querySelector('[data-batch-status]').textContent.includes('eligible for') && document.querySelector('[data-batch-grand-total]').textContent!==window.__batchBefore");
  if(!(await evaluate("const eligible=Array.from(document.querySelectorAll('[data-batch-row]')).filter(item=>item.dataset.eligible==='1'),discount=document.querySelector('[name=discount]');if(eligible.length<2||!discount)return false;eligible.forEach(row=>row.querySelector('[name=\"selected[]\"]').checked=false);const selected=eligible[0];selected.querySelector('[name=\"selected[]\"]').checked=true;selected.querySelector('[name=\"selected[]\"]').dispatchEvent(new Event('change',{bubbles:true}));const cents=row=>Number(row.querySelector('[data-batch-total]').textContent.replace(/[^\\d.-]/g,''));const before=eligible.slice(1).map(cents);discount.value='100';discount.dispatchEvent(new Event('input',{bubbles:true}));return cents(selected)===Number(selected.dataset.rent)+Number(selected.dataset.previous)+Number(selected.dataset.utilities)-10000&&eligible.slice(1).every((row,index)=>cents(row)===before[index])")))throw new Error('Discount should reduce only the checked tenant estimate.');
  await evaluate("document.querySelector('[data-batch-select-all]').click();true");
  if(!(await evaluate("document.querySelector('[data-batch-grand-total]').textContent!=='—'")))throw new Error('Batch selection did not recalculate.');
  await screenshot('batch-desktop');
  await navigate('index.php?page=reports');if((await evaluate("document.querySelectorAll('.report-chart').length"))!==5)throw new Error('Expected five financial report charts.');
  await evaluate("window.__reportTabMarker=true;document.querySelector('[data-report-tab=collections]').click();true");
  if(!(await evaluate("window.__reportTabMarker&&document.querySelector('[data-report-panel=collections]').hidden===false&&document.querySelector('[data-report-panel=unpaid]').hidden===true")))throw new Error('Financial report tabs should switch without reloading.');
  await evaluate("document.querySelector('[data-report-tab=unpaid]').click();true");await screenshot('reports-desktop');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await navigate('index.php?page=dashboard');await screenshot('dashboard-mobile');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Dashboard overflows the mobile viewport.');
  await evaluate("document.getElementById('menu-toggle').click();true");if(!(await evaluate("document.body.classList.contains('sidebar-open')")))throw new Error('Mobile menu did not open.');
  await screenshot('navigation-mobile');await evaluate("document.getElementById('sidebar-scrim').click();true");
  await evaluate("document.querySelector('.sidebar form').requestSubmit();true");await waitFor("document.querySelector('[name=password]')!==null");
  await evaluate("document.querySelector('[name=username]').value='tenant';document.querySelector('[name=password]').value='Tenant@12345';document.querySelector('form').requestSubmit();true");
  await waitFor("document.querySelector('.tenant-home-grid')!==null");
  await navigate('index.php?page=profile');await waitFor("document.querySelector('a[href=\"?page=account\"]')?.textContent.includes('Change password')");
  await evaluate("document.querySelector('a[href=\"?page=account\"]').click();true");await waitFor("document.querySelector('[name=new_password]')!==null");
  await evaluate("document.querySelector('[name=current_password]').value='Tenant@12345';document.querySelector('[name=new_password]').value='TenantVisual@2026';document.querySelector('[name=confirm_password]').value='TenantVisual@2026';document.querySelector('main form').requestSubmit();true");
  await waitFor("document.querySelector('.notice')?.textContent.includes('Saved successfully')");
  await navigate('index.php?page=dashboard');await waitFor("document.querySelector('.tenant-home-grid')!==null");if(!(await evaluate("!document.getElementById('tenant-qr-scanner') && !document.querySelector('a[href=\"?page=qr_scanner\"]')")))throw new Error('Tenant accounts must not have access to the Staff QR scanner.');await screenshot('tenant-dashboard-mobile');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Tenant dashboard overflows mobile.');
  await evaluate("document.querySelector('.sidebar form').requestSubmit();true");await waitFor("document.querySelector('[name=username]')!==null");
  await evaluate("document.querySelector('[name=username]').value='staff';document.querySelector('[name=password]').value='Staff@12345';document.querySelector('form').requestSubmit();true");
  await waitFor("document.querySelector('[name=new_password]')!==null || document.querySelector('[value=skip_password_prompt]')!==null || document.querySelector('.stats')!==null");
  if(await evaluate("document.querySelector('[value=skip_password_prompt]')!==null")){await evaluate("document.querySelector('[value=skip_password_prompt]').form.requestSubmit();true");await waitFor("!document.querySelector('dialog[open]')");}
  if(await evaluate("document.querySelector('[name=new_password]')!==null")){await evaluate("document.querySelector('[name=current_password]').value='Staff@12345';document.querySelector('[name=new_password]').value='StaffVisual@2026';document.querySelector('[name=confirm_password]').value='StaffVisual@2026';document.querySelector('main form').requestSubmit();true");await waitFor("document.querySelector('.notice')?.textContent.includes('Saved successfully')");}
  await navigate('index.php?page=dashboard');if(!(await evaluate("!!document.querySelector('a[href=\"?page=qr_scanner\"]') && !document.getElementById('tenant-qr-scanner')")))throw new Error('Staff should have the QR scanner in the sidebar, not embedded in the dashboard.');
  await navigate('index.php?page=qr_scanner');await waitFor("document.getElementById('tenant-qr-start')!==null");if(!(await evaluate("typeof window.jsQR==='function' && document.getElementById('tenant-qr-again') && document.querySelector('.sidebar a.selected[href=\"?page=qr_scanner\"]')")))throw new Error('Dedicated QR scanner page, decoder, Scan Another button, or active sidebar state is missing.');
  await evaluate(fs.readFileSync(path.join(root,'tests/vendor/qrcode.js'),'utf8'));
  await evaluate("window.__tenantQrLookupCount=0;window.__tenantScannerFetch=window.fetch.bind(window);window.fetch=(input,init)=>{if(!String(input).includes('tenant_qr_lookup=1'))return window.__tenantScannerFetch(input,init);window.__tenantQrLookupCount++;return Promise.resolve(new Response(JSON.stringify({tenant:{id:123,name:'Scanner Test Tenant',room:'101',bed:'A'},current_bill:{period:'2026-11',rent:450000,water:14993,electricity:20000,other_charges:0,previous_balance:0,discounts:0,total_due:484993,total_paid:0,remaining_balance:484993,payment_status:'Unpaid'},payment_history:[]}),{status:200,headers:{'Content-Type':'application/json'}}));};true");
  await evaluate(`window.tenantQrFixture=document.createElement('canvas');const qr=qrcode(0,'L');qr.addData('ADQR1:'+'a'.repeat(64));qr.make();const cells=qr.getModuleCount(),scale=8;tenantQrFixture.width=tenantQrFixture.height=(cells+8)*scale;const context=tenantQrFixture.getContext('2d');context.fillStyle='white';context.fillRect(0,0,tenantQrFixture.width,tenantQrFixture.height);context.fillStyle='black';for(let row=0;row<cells;row++)for(let col=0;col<cells;col++)if(qr.isDark(row,col))context.fillRect((col+4)*scale,(row+4)*scale,scale,scale);new Promise(resolve=>tenantQrFixture.toBlob(blob=>{const transfer=new DataTransfer();window.tenantQrImageFile=new File([blob],'tenant-qr.png',{type:'image/png'});transfer.items.add(tenantQrImageFile);const input=document.getElementById('tenant-qr-file');input.files=transfer.files;input.dispatchEvent(new Event('change',{bubbles:true}));resolve(true);}));`);
  await waitFor("!document.getElementById('tenant-qr-result').hidden && document.getElementById('tenant-qr-result').textContent.includes('Scanner Test Tenant')");
  if(!(await evaluate("const details=[...document.querySelectorAll('.tenant-qr-details dt')];const combined=details.find(term=>term.textContent==='Electricity and Water');document.getElementById('tenant-qr-result').textContent.includes('101') && document.getElementById('tenant-qr-result').textContent.includes('QR code verified.') && document.getElementById('tenant-qr-status').textContent==='QR code verified.' && !document.getElementById('tenant-qr-again').hidden && document.getElementById('tenant-qr-file').value==='' && window.__tenantQrLookupCount===1 && combined?.nextElementSibling.textContent.includes('349.93') && !details.some(term=>['Electricity','Water'].includes(term.textContent))")))throw new Error('Scanning a tenant QR should show account details and Scan Another.');
  await evaluate("const transfer=new DataTransfer();transfer.items.add(window.tenantQrImageFile);const input=document.getElementById('tenant-qr-file');input.files=transfer.files;input.dispatchEvent(new Event('change',{bubbles:true}));true");
  await waitFor("window.__tenantQrLookupCount===2 && document.getElementById('tenant-qr-result').textContent.includes('Scanner Test Tenant')");
  await evaluate("window.__tenantQrLookupCount=0;window.__tenantGetUserMedia=navigator.mediaDevices.getUserMedia.bind(navigator.mediaDevices);window.__tenantCameraConstraints=[];window.__tenantCameraRequestCount=0;window.__tenantNativeDetectCalls=0;window.__tenantOriginalBarcodeDescriptor=Object.getOwnPropertyDescriptor(window,'BarcodeDetector');Object.defineProperty(window,'BarcodeDetector',{configurable:true,writable:true,value:class{static getSupportedFormats(){return Promise.resolve(['qr_code']);}async detect(){window.__tenantNativeDetectCalls++;return [{rawValue:'ADQR1:'+'a'.repeat(64)}];}}});navigator.mediaDevices.getUserMedia=constraints=>{window.__tenantCameraConstraints.push(constraints);if(window.__tenantCameraRequestCount++===0)return Promise.reject(new DOMException('unsupported','OverconstrainedError'));window.tenantScannerStream=tenantQrFixture.captureStream(4);window.tenantFramePump=setInterval(()=>tenantQrFixture.getContext('2d').drawImage(tenantQrFixture,0,0),100);return Promise.resolve(tenantScannerStream);};document.getElementById('tenant-qr-start').click();true");
  await waitFor("window.__tenantQrLookupCount===1 && document.getElementById('tenant-qr-status').textContent.includes('QR code verified.')");
  if(!(await evaluate("window.__tenantNativeDetectCalls>0 && window.__tenantCameraConstraints[0].video.facingMode.exact==='environment' && window.__tenantCameraConstraints[1].video.facingMode.ideal==='environment' && getComputedStyle(document.getElementById('tenant-qr-video')).transform==='none' && !document.getElementById('tenant-qr-camera')")))throw new Error('Staff scanner should use fast QR detection and request an unmirrored rear camera, including its fallback.');
  await evaluate("clearInterval(tenantFramePump);navigator.mediaDevices.getUserMedia=window.__tenantGetUserMedia;if(window.__tenantOriginalBarcodeDescriptor)Object.defineProperty(window,'BarcodeDetector',window.__tenantOriginalBarcodeDescriptor);else delete window.BarcodeDetector;true");
  await evaluate("navigator.mediaDevices.getUserMedia=()=>Promise.reject(new DOMException('denied','NotAllowedError'));document.getElementById('tenant-qr-start').click();true");await waitFor("document.getElementById('tenant-qr-status').textContent.includes('Camera permission was denied')");
  await evaluate("navigator.mediaDevices.getUserMedia=()=>Promise.reject(new DOMException('busy','NotReadableError'));document.getElementById('tenant-qr-start').click();true");await waitFor("document.getElementById('tenant-qr-status').textContent.includes('already in use')");
  await evaluate("navigator.mediaDevices.getUserMedia=()=>Promise.reject(new DOMException('missing','NotFoundError'));document.getElementById('tenant-qr-start').click();true");await waitFor("document.getElementById('tenant-qr-status').textContent.includes('No camera was detected')");
  await evaluate("navigator.mediaDevices.getUserMedia=window.__tenantGetUserMedia;true");
  await evaluate("window.fetch=window.__tenantScannerFetch;true");
  await evaluate("document.querySelector('.sidebar form').requestSubmit();true");await waitFor("document.querySelector('[name=username]')!==null");
  await evaluate("document.querySelector('[name=username]').value='tenant';document.querySelector('[name=password]').value='TenantVisual@2026';document.querySelector('form').requestSubmit();true");await waitFor("document.querySelector('.tenant-home-grid')!==null");
  await navigate('index.php?page=pay');await screenshot('tenant-pay-mobile');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Payment guide overflows mobile.');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1050,deviceScaleFactor:1,mobile:false});
  await navigate('index.php?page=dashboard');await screenshot('tenant-dashboard-desktop');
  await navigate('index.php?page=pay');if(!(await evaluate("Number(document.querySelector('[name=amount]').value)>0")))throw new Error('Tenant payment amount was not prepared.');await screenshot('tenant-pay-desktop');
  if(!(await evaluate("document.querySelector('[name=payment_choice]').options.length===2 && !document.querySelector('[name=payment_choice]').querySelector('option[value=\"\"]') && document.querySelector('.qr-scanner')===null && !document.body.textContent.includes('Payment QR not configured. Contact the office.') && !document.querySelector('[data-digital-submission]').hidden && document.querySelector('[name=reference]').maxLength===13 && document.querySelector('.payment-recipient') && document.querySelector('[name=payment_recipient]').value==='landlady'")))throw new Error('GCash payment details should appear without a payment QR scanner or missing-QR notice, and the reference must be limited to 13 characters.');
  await evaluate("document.querySelector('[name=payment_choice]').value='cash';document.querySelector('[name=payment_choice]').dispatchEvent(new Event('change'));true");
  if(!(await evaluate("!document.getElementById('office-payment-panel').hidden && document.querySelector('[data-digital-submission]').hidden && document.querySelector('[name=amount]').disabled && document.querySelector('[name=payment_recipient]').value==='staff'")))throw new Error('Cash should go to Staff and show office instructions without a digital submission.');
  await evaluate("document.querySelector('[name=payment_choice]').value='gcash';document.querySelector('[name=payment_choice]').dispatchEvent(new Event('change'));true");
  if(!(await evaluate("document.querySelector('.qr-scanner')===null && !document.querySelector('[data-digital-submission]').hidden && document.querySelector('.payment-recipient') && document.querySelector('[name=payment_recipient]').value==='landlady'")))throw new Error('GCash should show payment details without the payment QR scanner.');

  if(!(await evaluate("document.querySelector('.notification-bell')!==null && document.getElementById('qr-start')===null")))throw new Error('The payment page should not render a payment QR scanner.');

  if(!(await evaluate("document.querySelector('[name=amount]').max==='6100.00'")))throw new Error('Payment amount limit is incorrect.');
  await evaluate("document.querySelector('[name=amount]').value='1000';document.querySelector('[name=reference]').value='VISUAL-GCASH';document.querySelector('form input[value=submit_payment]').closest('form').requestSubmit();true");
  await waitFor("document.querySelector('.notice')?.textContent.includes('Payment submitted for verification')");
  await navigate('index.php?page=payments');await screenshot('tenant-submissions-desktop');
  if(!(await evaluate("document.body.textContent.includes('Pending')")))throw new Error('Submission status did not appear.');
  await evaluate("document.querySelector('.sidebar form').requestSubmit();true");await waitFor("document.querySelector('[name=password]')!==null");
  await evaluate("document.querySelector('[name=username]').value='admin';document.querySelector('[name=password]').value='VisualTesting@2026';document.querySelector('form').requestSubmit();true");
  await waitFor("document.querySelector('.sidebar')!==null");await navigate('index.php?page=verification');
  await evaluate("document.querySelector('form input[value=review_submission]').closest('details').querySelector('summary').click();true");await screenshot('verification-desktop');
  if(!(await evaluate("document.querySelector('[name=verified]').required")))throw new Error('Review checkbox must be required for approval.');
  await evaluate("document.querySelector('[name=verified]').checked=true;document.querySelector('form input[value=review_submission]').closest('form').requestSubmit();true");
  await waitFor("document.querySelector('.notice')?.textContent.includes('Payment verified')");
  await navigate('index.php?page=tenants');await screenshot('residents-desktop');
  await navigate('index.php?page=rooms&bed_id=2');if(!(await evaluate("document.querySelector('.bed-selection')!==null && document.querySelectorAll('a.bed-link').length>0")))throw new Error('Clickable bed selection is missing.');await screenshot('rooms-desktop');
  await navigate('index.php?page=statement&id=1');await screenshot('statement-desktop');
  await send('Emulation.setEmulatedMedia',{media:'print'});if(!(await evaluate("getComputedStyle(document.querySelector('.business-document')).display!=='none' && getComputedStyle(document.querySelector('.topbar')).display==='none'")))throw new Error('Print statement includes application chrome.');
  let pdf=await send('Page.printToPDF',{printBackground:true,preferCSSPageSize:true});const statementPdf=Buffer.from(pdf.data,'base64');if((statementPdf.toString('latin1').match(/\/Type\s*\/Page\b/g)||[]).length!==1)throw new Error('A standard statement must fit on one A4 page.');fs.writeFileSync(path.join(directory,'sample-statement.pdf'),statementPdf);await send('Emulation.setEmulatedMedia',{media:''});
  await navigate('index.php?page=receipt&id=1');await screenshot('receipt-desktop');pdf=await send('Page.printToPDF',{printBackground:true,preferCSSPageSize:true});fs.writeFileSync(path.join(directory,'sample-receipt.pdf'),Buffer.from(pdf.data,'base64'));
  await navigate('index.php?page=reports');await screenshot('reports-desktop');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});await navigate('index.php?page=reports');if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Report charts overflow the mobile viewport.');await screenshot('reports-mobile');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
  await navigate('index.php?page=departure');
  if(!(await evaluate("document.body.textContent.includes('Pending move-out requests') && document.body.textContent.includes('Move-out history')")))throw new Error('Admin move-out requests/history view is missing.');
  await screenshot('departure-desktop');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await navigate('index.php?page=departure');
  if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Departure review overflows mobile viewport.');
  await screenshot('departure-mobile');
  await navigate('index.php?page=rooms');await evaluate("document.querySelector('.room-card details').open=true;true");if(await evaluate('document.documentElement.scrollWidth>window.innerWidth'))throw new Error('Room utility settings overflow mobile.');await screenshot('room-utilities-mobile');
  if(errors.length)throw new Error('Browser exceptions: '+errors.join(', '));
  console.log('PASS: desktop/mobile rendering, tenant dashboard and payment guide, submission and approval flow, amount limits, bill calculator, responsive navigation, and no JavaScript exceptions. Screenshots: storage/previews/.');
 }finally{
  if(socket?.readyState===WebSocket.OPEN){try{await send('Browser.close');}catch{}socket.close();}
  server.kill();edge.kill();await pause(500);
  const cleanup=spawnSync(php,['tests/db.php','--drop-test-database'],{cwd:root,env,encoding:'utf8'});if(cleanup.status!==0)console.error(cleanup.stderr);
 }
}
main().catch(error=>{console.error(error.message);process.exitCode=1;});
