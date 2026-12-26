// Notification counts refresh without interrupting forms or camera sessions.
const notificationBell=document.querySelector('.notification-bell');
if(notificationBell) setInterval(async()=>{if(document.hidden)return;try{const response=await fetch('?activity_poll=1',{cache:'no-store'});if(!response.ok)return;const data=await response.json(),badge=notificationBell.querySelector('.bell-count');badge.textContent=data.unread;badge.hidden=!data.unread;notificationBell.setAttribute('aria-label',`Notifications, ${data.unread} unread`);}catch{}},30000);
const paymentAvailability=document.querySelector('[data-payment-availability]');
if(paymentAvailability){
 const status=paymentAvailability.querySelector('[data-availability-status]'),enabled=paymentAvailability.querySelector('[data-availability-enabled]'),openState=paymentAvailability.querySelector('[data-availability-open]'),hours=paymentAvailability.querySelector('[data-availability-hours]'),cashControls=document.querySelector('[data-cash-availability-controls]'),cashButton=document.querySelector('[data-cash-proceed]'),cashClosedNotice=document.querySelector('[data-cash-closed-notice]'),toggleValue=document.querySelector('[data-acceptance-toggle-value]'),toggleButton=document.querySelector('[data-acceptance-toggle-button]');
 let refreshing=false;
 const refreshAvailability=async()=>{
  if(document.hidden||refreshing)return;
  refreshing=true;
  try{
   const response=await fetch(paymentAvailability.dataset.endpoint,{cache:'no-store'});
   const data=await response.json();
   if(!response.ok)throw new Error(data.error||'Payment availability could not be refreshed.');
   status.textContent=data.status;if(enabled)enabled.textContent=data.enabled?'ON':'OFF';if(openState)openState.textContent=data.open?'ON':'OFF';hours.textContent=data.hours;
   paymentAvailability.classList.remove('success','error');
   if(data.open)paymentAvailability.classList.add('success');
   else if(!data.enabled)paymentAvailability.classList.add('error');
   if(cashControls)cashControls.disabled=!data.open;
   if(cashButton)cashButton.disabled=!data.open;
   if(cashClosedNotice){cashClosedNotice.hidden=data.open;cashClosedNotice.textContent=data.open?'':data.enabled?`Cash payments are closed outside the scheduled office hours (${data.hours}).`:'Staff has temporarily stopped accepting cash payments.';}
   if(toggleValue)toggleValue.value=data.enabled?'0':'1';
   if(toggleButton)toggleButton.textContent=data.enabled?'Turn Accepting Payments OFF':'Turn Accepting Payments ON';
  }catch(error){
   status.textContent='Availability update failed';if(openState)openState.textContent='Unknown';
   enabled.textContent='Unknown';hours.textContent='Check your connection or reload.';
   paymentAvailability.classList.remove('success');paymentAvailability.classList.add('error');
   if(cashControls)cashControls.disabled=true;
   if(cashButton)cashButton.disabled=true;
   if(cashClosedNotice){cashClosedNotice.hidden=false;cashClosedNotice.textContent='Payment availability could not be verified. Reload before submitting a cash request.';}
   paymentAvailability.setAttribute('aria-label',error.message||'Payment availability could not be refreshed.');
  }finally{refreshing=false;}
 };
 refreshAvailability();setInterval(refreshAvailability,15000);
}
const paymentChoice=document.querySelector('[name="payment_choice"]');
if(paymentChoice){const recipient=document.querySelector('[name="payment_recipient"]');const updatePaymentMethod=()=>{const method=paymentChoice.value,digital=method==='gcash';document.querySelectorAll('[data-payment-panel]').forEach(panel=>panel.hidden=!panel.dataset.paymentPanel.split(' ').includes(method));document.querySelectorAll('[data-qr-panel]').forEach(panel=>panel.hidden=!digital);document.querySelectorAll('[data-digital-submission]').forEach(panel=>{panel.hidden=!digital;panel.querySelectorAll('input,select,textarea,button').forEach(field=>field.disabled=!digital);const channel=panel.querySelector('[name="payment_channel"]');if(channel)channel.value='gcash';});if(recipient){recipient.value=digital?'landlady':'staff';recipient.querySelectorAll('option').forEach(option=>{option.disabled=option.value!==(digital?'landlady':'staff');});}};paymentChoice.addEventListener('change',updatePaymentMethod);updatePaymentMethod();}

(() => {
 const startButton=document.getElementById('tenant-qr-start');
 if(!startButton)return;
 const panel=document.getElementById('tenant-qr-scanner'),video=document.getElementById('tenant-qr-video'),canvas=document.getElementById('tenant-qr-canvas'),stopButton=document.getElementById('tenant-qr-stop'),againButton=document.getElementById('tenant-qr-again'),file=document.getElementById('tenant-qr-file'),status=document.getElementById('tenant-qr-status'),result=document.getElementById('tenant-qr-result');
 let stream=null,running=false,generation=0;
 const stop=()=>{generation++;running=false;stream?.getTracks().forEach(track=>track.stop());stream=null;video.srcObject=null;video.hidden=true;startButton.disabled=false;stopButton.disabled=true;};
 const clear=()=>{result.replaceChildren();result.hidden=true;status.classList.remove('error','success');};
 const decode=image=>{
  const width=image.videoWidth||image.naturalWidth,height=image.videoHeight||image.naturalHeight;
  if(!width||!height)return null;
  if(typeof window.jsQR!=='function')throw new Error('QR scanner is unavailable. Reload the page and try again.');
  const scale=Math.min(1,1800/Math.max(width,height));
  canvas.width=Math.round(width*scale);canvas.height=Math.round(height*scale);
  const context=canvas.getContext('2d',{willReadFrequently:true});
  context.drawImage(image,0,0,canvas.width,canvas.height);
  const pixels=context.getImageData(0,0,canvas.width,canvas.height);
  return window.jsQR(pixels.data,pixels.width,pixels.height,{inversionAttempts:'attemptBoth'})?.data||null;
 };
 const createNativeDetector=async()=>{
  const Detector=window.BarcodeDetector;
  if(typeof Detector!=='function'||typeof Detector.getSupportedFormats!=='function')return null;
  try{return (await Detector.getSupportedFormats()).includes('qr_code')?new Detector({formats:['qr_code']}):null;}
  catch{return null;}
 };
 const addDetail=(list,label,value)=>{
  const wrapper=document.createElement('div'),term=document.createElement('dt'),description=document.createElement('dd');
  term.textContent=label;description.textContent=value;wrapper.append(term,description);list.append(wrapper);
 };
 const renderAccount=data=>{
  const success=document.createElement('p');success.className='notice success qr-scan-success';success.textContent='QR code verified.';result.append(success);
  const heading=document.createElement('h3');heading.textContent='Tenant details';
  const tenantList=document.createElement('dl');tenantList.className='tenant-qr-details';
  addDetail(tenantList,'Name',data.tenant.name);
  addDetail(tenantList,'Tenant ID',String(data.tenant.id));
  addDetail(tenantList,'Status',data.tenant.status||'Active');
  addDetail(tenantList,'Room',data.tenant.room||'Unassigned');
  addDetail(tenantList,'Bed',data.tenant.bed||'Unassigned');
  result.append(heading,tenantList);

  const bill=data.current_bill;
  const billHeading=document.createElement('h3');billHeading.textContent='Current statement';
  result.append(billHeading);
  if(!bill){
   const empty=document.createElement('p');empty.textContent='No current statement.';result.append(empty);
  }else{
   const billList=document.createElement('dl');billList.className='tenant-qr-details';
   addDetail(billList,'Billing Period',bill.period);
   addDetail(billList,'Rent',formatMoney(bill.rent));
   addDetail(billList,'Electricity and Water',formatMoney(Number(bill.electricity||0)+Number(bill.water||0)));
   addDetail(billList,'Other charges',formatMoney(bill.other_charges));
   addDetail(billList,'Previous balance',formatMoney(bill.previous_balance));
   addDetail(billList,'Discounts',formatMoney(bill.discounts));
   addDetail(billList,'Total Amount Due',formatMoney(bill.total_due));
   addDetail(billList,'Total Paid (verified)',formatMoney(bill.total_paid));
   addDetail(billList,'Remaining Balance',formatMoney(bill.remaining_balance));
   addDetail(billList,'Payment Status',bill.payment_status);
   result.append(billList);
  }

  const historyHeading=document.createElement('h3');historyHeading.textContent='Payments';
  result.append(historyHeading);
  if(!data.payment_history.length){
   const empty=document.createElement('p');empty.textContent='No verified payments.';result.append(empty);
   return;
  }
  const table=document.createElement('table'),thead=document.createElement('thead'),headerRow=document.createElement('tr'),tbody=document.createElement('tbody');
  ['Billing Period','Date','Amount','Method'].forEach(label=>{const th=document.createElement('th');th.textContent=label;headerRow.append(th);});
  thead.append(headerRow);
  data.payment_history.forEach(payment=>{
   const row=document.createElement('tr');
   [payment.period,payment.payment_date,formatMoney(payment.amount),payment.method].forEach(value=>{const cell=document.createElement('td');cell.textContent=value;row.append(cell);});
   tbody.append(row);
  });
  table.append(thead,tbody);result.append(table);
 };
 const formatMoney=value=>new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(Number(value||0)/100);
 const scanError=(message,payload='')=>{clear();status.classList.add('error');status.textContent=message;const heading=document.createElement('strong');heading.textContent='QR code not verified';result.append(heading);const explanation=document.createElement('p');explanation.textContent='Check the QR code and try again.';result.append(explanation);if(payload&&!payload.startsWith('ADQR1:')){const label=document.createElement('h3');label.textContent='QR content';const content=document.createElement('pre');content.textContent=payload;result.append(label,content);}result.hidden=false;againButton.hidden=false;};
 const verify=async payload=>{
  stop();clear();againButton.hidden=true;
  if(!payload.startsWith('ADQR1:')){scanError('This is not a registered tenant QR code.',payload);return;}
  status.textContent='Verifying QR code…';
  try{
   const response=await fetch('index.php?tenant_qr_lookup=1',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':panel.dataset.tenantQrCsrf},body:new URLSearchParams({token:payload}),cache:'no-store'});
    let data;try{data=await response.json();}catch{throw new Error('The scanner could not read the server response. Reload the page and try again.');}
   if(!response.ok)throw new Error(data.error||'The QR code could not be verified.');
   renderAccount(data);result.hidden=false;againButton.hidden=false;status.classList.add('success');status.textContent='QR code verified.';
  }catch(error){scanError(error.message||'The QR code could not be verified. Try again.',payload);}
 };
 const start=async()=>{
  stop();clear();const attempt=generation;
  startButton.disabled=true;stopButton.disabled=false;status.textContent='Requesting rear camera access...';
  try{
   if(!window.isSecureContext||!navigator.mediaDevices?.getUserMedia)throw new Error('Camera access needs localhost or HTTPS. Choose a QR image instead.');
   let incoming;
   try{incoming=await navigator.mediaDevices.getUserMedia({audio:false,video:{facingMode:{exact:'environment'},width:{ideal:1280},height:{ideal:720}}});}
   catch(error){if(!['OverconstrainedError','NotFoundError'].includes(error.name))throw error;incoming=await navigator.mediaDevices.getUserMedia({audio:false,video:{facingMode:{ideal:'environment'},width:{ideal:1280},height:{ideal:720}}});}
   if(attempt!==generation){incoming.getTracks().forEach(track=>track.stop());return;}
   stream=incoming;video.srcObject=stream;video.hidden=false;await video.play();
   if(attempt!==generation)return;
   let detector=await createNativeDetector(),nativeFramesSinceFallback=0;
   if(attempt!==generation)return;
   running=true;stream.getTracks().forEach(track=>track.addEventListener('ended',()=>{if(running&&attempt===generation){stop();status.textContent='The camera connection ended. Start the scanner again or choose a QR image.';}}));status.textContent='Show the full tenant QR code to the camera.';
   const scan=async()=>{
    if(!running||attempt!==generation)return;
    try{
     let payload=null;
     if(detector){
      try{payload=(await detector.detect(video))[0]?.rawValue||null;}
      catch{detector=null;}
     }
     if(!detector)payload=decode(video);
     else if(!payload&&++nativeFramesSinceFallback>=2){payload=decode(video);nativeFramesSinceFallback=0;}
     if(payload){void verify(payload);return;}
    }
    catch(error){stop();status.textContent=error.message;return;}
    setTimeout(()=>{void scan();},30);
   };
   void scan();
  }catch(error){
   if(attempt!==generation)return;
   stop();
    status.textContent=error.name==='NotAllowedError'?'Camera permission was denied. Allow camera access in your browser settings, then try again or choose a QR image.':error.name==='NotReadableError'?'The camera is already in use or could not be opened. Close other camera apps and try again.':error.name==='NotFoundError'?'No camera was detected. Connect or enable a camera, or choose a QR image.':error.message||'The camera failed to initialize. Check browser camera permissions and try again.';
  }
 };
 startButton.addEventListener('click',start);
 againButton.addEventListener('click',()=>{againButton.hidden=true;start();});
 stopButton.addEventListener('click',()=>{stop();status.textContent='Camera stopped.';});
 file.addEventListener('change',async()=>{
  stop();clear();const attempt=generation,selected=file.files[0];if(!selected)return;file.value='';
  if(selected.size>5*1024*1024){status.textContent='Choose an image smaller than 5 MB.';return;}
  status.textContent='Reading QR image...';const url=URL.createObjectURL(selected);
  try{
   const image=new Image();image.src=url;await image.decode();
   if(attempt!==generation)return;
   const payload=decode(image);
   if(payload)await verify(payload);
   else scanError('No readable QR code was found in this image. Choose a clear image of the complete QR code.');
  }catch(error){if(attempt===generation)scanError(error.message||'The image could not be scanned. Choose a JPG, PNG, or WebP image.');}
  finally{URL.revokeObjectURL(url);}
 });
 window.addEventListener('pagehide',stop);
 document.addEventListener('visibilitychange',()=>{if(document.hidden&&running){stop();status.textContent='Camera paused. Start the scanner again when ready.';}});
})();
