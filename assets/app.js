const peso=value=>new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'}).format(value/100);
const themeChoices=Array.from(document.querySelectorAll('[data-theme-choice]'));
themeChoices.forEach(button=>button.addEventListener('click',()=>{
 const theme=button.dataset.themeChoice;
 document.documentElement.dataset.theme=theme;
 localStorage.setItem('angelinas-theme',theme);
 document.querySelectorAll('[data-theme-choice]').forEach(choice=>choice.setAttribute('aria-pressed',String(choice.dataset.themeChoice===theme)));
 document.querySelector('meta[name="theme-color"]')?.setAttribute('content',theme==='dark'?'#252629':'#f3f5f2');
}));
themeChoices.forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.themeChoice===document.documentElement.dataset.theme)));
document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(button.dataset.copy);button.textContent='Copied ✓';}catch{button.textContent='Number: '+button.dataset.copy;}}));
document.querySelectorAll('form[data-register-consent]').forEach(form=>{
 const checkbox=form.querySelector('[data-register-consent-checkbox]');
 const fields=Array.from(form.querySelectorAll('input[required]:not([data-register-consent-checkbox])'));
 if(!checkbox||!fields.length)return;
 const update=()=>{
  const ready=fields.every(field=>field.checkValidity());
  if(!ready)checkbox.checked=false;
  checkbox.disabled=!ready;
 };
 form.addEventListener('input',update);
 form.addEventListener('change',update);
 update();
});
document.querySelectorAll('[data-tenant-room]').forEach(roomSelect=>{
 const form=roomSelect.closest('form'),bedSelect=form?.querySelector('[data-tenant-bed]'),status=form?.querySelector('[data-tenant-bed-status]'),submitButton=form?.querySelector('.form-actions button');
 if(!bedSelect||!status)return;
 let requestId=0,preferredBedId=bedSelect.value;
 const refreshBeds=async()=>{
  const currentRequest=++requestId,roomId=roomSelect.value;
  bedSelect.replaceChildren();bedSelect.disabled=true;if(submitButton)submitButton.disabled=true;
  bedSelect.add(new Option('Loading available beds…',''));status.textContent='Checking room…';
  const url=new URL(window.location.href);url.search='';url.searchParams.set('tenant_beds','1');url.searchParams.set('room_id',roomId);
  try{
   const response=await fetch(url,{headers:{Accept:'application/json'},cache:'no-store'}),data=await response.json();
   if(currentRequest!==requestId)return;
   if(!response.ok)throw new Error(data.error||'Unable to load available beds.');
   bedSelect.replaceChildren();
   if(!data.beds.length){bedSelect.add(new Option('No available beds in this room.',''));status.textContent='No beds available.';return;}
   data.beds.forEach(bed=>bedSelect.add(new Option(bed.label,bed.id,false,String(bed.id)===preferredBedId)));
   preferredBedId='';
   bedSelect.disabled=false;if(submitButton)submitButton.disabled=false;status.textContent='Available beds in this room.';
  }catch(error){
   if(currentRequest!==requestId)return;
   bedSelect.replaceChildren(new Option('Unable to load beds.',''));status.textContent=error.message+' Try again.';
  }
 };
 roomSelect.addEventListener('change',refreshBeds);refreshBeds();
});
document.querySelectorAll('[data-assignment-room]').forEach(roomSelect=>{
 const form=roomSelect.closest('form'),bedSelect=form?.querySelector('[data-assignment-bed]'),status=form?.querySelector('[data-assignment-status]');
 if(!bedSelect||!status)return;
 const submitButton=form.querySelector('.form-actions button');
 const options=Array.from(bedSelect.options).filter(option=>option.dataset.room);
 const update=()=>{
  const roomId=roomSelect.value,available=options.filter(option=>option.dataset.room===roomId);
  bedSelect.replaceChildren();
  if(!available.length){
   bedSelect.add(new Option('No available beds in this room.',''));
   bedSelect.disabled=true;if(submitButton)submitButton.disabled=true;status.textContent='No available beds in this room.';return;
  }
  available.forEach(option=>{const clone=option.cloneNode(true);clone.removeAttribute('hidden');bedSelect.add(clone);});
  bedSelect.disabled=false;if(submitButton)submitButton.disabled=false;status.textContent='Available beds in this room.';
 };
 roomSelect.addEventListener('change',update);update();
});
const paymentLimits=document.getElementById('payment-limits');
document.querySelectorAll('[data-payment-statement]').forEach(statementSelect=>{
 const form=statementSelect.closest('form'),tenant=form?.querySelector('[data-payment-tenant]'),room=form?.querySelector('[data-payment-room]');
 if(!tenant||!room)return;
 const update=()=>{const option=statementSelect.selectedOptions[0];tenant.value=option?.dataset.tenant||'';room.value=option?.dataset.room||'';};
 statementSelect.addEventListener('change',update);update();
});
document.querySelectorAll('[data-security-deposit-tenant]').forEach(tenantSelect=>{
 const amount=tenantSelect.closest('form')?.querySelector('[data-security-deposit-amount]');
 if(!amount)return;
 const update=()=>{amount.value=((Number(tenantSelect.selectedOptions[0]?.dataset.rent)||0)/100).toFixed(2);};
 tenantSelect.addEventListener('change',update);update();
});
document.querySelectorAll('[data-initial-advance-tenant]').forEach(tenantSelect=>{
 const form=tenantSelect.closest('form'),payer=form?.querySelector('[data-initial-advance-payer]'),paymentDate=form?.querySelector('[data-initial-advance-date]'),details=form?.querySelector('[data-initial-advance-details]');
 if(!payer||!paymentDate||!details)return;
 const update=()=>{const option=tenantSelect.selectedOptions[0];payer.value=option?.dataset.name||'';paymentDate.min=option?.dataset.start||'';details.querySelector('[data-advance-name]').textContent=option?.dataset.name||'';details.querySelector('[data-advance-room]').textContent=option?.dataset.room||'';details.querySelector('[data-advance-move-in]').textContent=option?.dataset.start||'';details.querySelector('[data-advance-period]').textContent=option?.dataset.period||'';details.querySelector('[data-advance-rent]').textContent=peso(Number(option?.dataset.rent)||0);};
 tenantSelect.addEventListener('change',update);update();
});
document.querySelectorAll('form').forEach(form=>{if(form.querySelector('[name="action"]')?.value!=='review_submission')return;const decision=form.querySelector('[name="decision"]'),note=form.querySelector('[name="review_note"]'),verified=form.querySelector('[name="verified"]');const update=()=>{const approve=decision.value==='approved';verified.required=approve;verified.closest('label').hidden=!approve;note.required=!approve;};decision.addEventListener('change',update);update();});
if(paymentLimits){const form=paymentLimits.closest('form'),limits=JSON.parse(paymentLimits.value),amount=form.querySelector('[name="amount"]');const hint=document.createElement('p');hint.className='submission-hint';form.querySelector('.form-actions').before(hint);const update=()=>{const available=limits[form.querySelector('[name="billing_id"]').value]||0;amount.max=(available/100).toFixed(2);amount.min='0.01';hint.textContent='Available to submit: '+peso(available)+'. Pending submissions do not reduce your balance.';};form.querySelector('[name="billing_id"]').addEventListener('change',()=>{amount.value=((limits[form.querySelector('[name="billing_id"]').value]||0)/100).toFixed(2);update();});update();}
const reportTabs=Array.from(document.querySelectorAll('[data-report-tab]'));
if(reportTabs.length){
 const reportPanels=Array.from(document.querySelectorAll('[data-report-panel]'));
 const activateReportTab=tab=>{
  const active=tab.dataset.reportTab;
  reportTabs.forEach(item=>{const selected=item===tab;item.setAttribute('aria-selected',String(selected));item.setAttribute('aria-current',selected?'page':'false');item.tabIndex=selected?0:-1;});
  reportPanels.forEach(panel=>{panel.hidden=panel.dataset.reportPanel!==active;});
  window.history.replaceState(null,'',tab.href);
 };
 reportTabs.forEach(tab=>tab.addEventListener('click',event=>{event.preventDefault();activateReportTab(tab);}));
}
const initialPaymentTabs=Array.from(document.querySelectorAll('[data-initial-payment-tab]'));
if(initialPaymentTabs.length){
 const initialPaymentPanels=Array.from(document.querySelectorAll('[data-initial-payment-panel]'));
 const activateInitialPaymentTab=tab=>{
  const active=tab.dataset.initialPaymentTab;
  initialPaymentTabs.forEach(item=>{const selected=item===tab;item.setAttribute('aria-selected',String(selected));item.setAttribute('aria-current',selected?'page':'false');item.tabIndex=selected?0:-1;});
  initialPaymentPanels.forEach(panel=>{panel.hidden=panel.dataset.initialPaymentPanel!==active;});
 };
 initialPaymentTabs.forEach((tab,index)=>{
  tab.addEventListener('click',event=>{event.preventDefault();activateInitialPaymentTab(tab);});
  tab.addEventListener('keydown',event=>{
   let nextIndex;
   if(event.key==='ArrowRight'||event.key==='ArrowDown')nextIndex=(index+1)%initialPaymentTabs.length;
   else if(event.key==='ArrowLeft'||event.key==='ArrowUp')nextIndex=(index-1+initialPaymentTabs.length)%initialPaymentTabs.length;
   else if(event.key==='Home')nextIndex=0;
   else if(event.key==='End')nextIndex=initialPaymentTabs.length-1;
   else return;
   event.preventDefault();initialPaymentTabs[nextIndex].focus();activateInitialPaymentTab(initialPaymentTabs[nextIndex]);
  });
 });
}
document.querySelectorAll('.table-wrap table:not(.batch-table)').forEach(table=>{
 const entries=Array.from(table.querySelectorAll('tbody tr')).filter(row=>!row.querySelector('.empty'));
 if(!entries.length)return;
 let page=0,term='',filter='';const pageSize=10;
 const panel=table.closest('.panel'),search=table.id?document.querySelector('[data-search="'+table.id+'"]'):null;
 const pager=document.createElement('div');pager.className='table-pager no-print';
 const label=document.createElement('span');label.className='pager-label';
 const previous=document.createElement('button');previous.type='button';previous.textContent='Previous';
 const next=document.createElement('button');next.type='button';next.textContent='Next';
 const pageLabel=document.createElement('span');pager.append(label,previous,pageLabel,next);table.parentNode.after(pager);
 const update=()=>{const matching=entries.filter(row=>row.textContent.toLowerCase().includes(term)&&(!filter||row.dataset.status===filter));page=Math.max(0,Math.min(page,Math.ceil(matching.length/pageSize)-1));entries.forEach(row=>row.hidden=true);matching.slice(page*pageSize,(page+1)*pageSize).forEach(row=>row.hidden=false);label.textContent=matching.length?(page*pageSize+1)+'–'+Math.min((page+1)*pageSize,matching.length)+' of '+matching.length+' records':'No matching records';pageLabel.textContent=(page+1)+' / '+Math.max(1,Math.ceil(matching.length/pageSize));previous.disabled=page===0;next.disabled=(page+1)*pageSize>=matching.length;};
 if(search){const toolbar=document.createElement('div');toolbar.className='table-toolbar';search.before(toolbar);toolbar.append(search);search.addEventListener('input',()=>{term=search.value.toLowerCase();page=0;update();});if(table.id==='bill-table'){const select=document.createElement('select');select.setAttribute('aria-label','Filter statement status');['All statuses','Unpaid','Partial','Paid','Overdue','Carried'].forEach((text,i)=>{const option=document.createElement('option');option.value=i?text.toLowerCase():'';option.textContent=text;select.append(option);});toolbar.append(select);select.addEventListener('change',()=>{filter=select.value;page=0;update();});}}
 previous.addEventListener('click',()=>{page--;update();});next.addEventListener('click',()=>{page++;update();});update();
});
const menu=document.getElementById('menu-toggle');
if(menu){const close=()=>{document.body.classList.remove('sidebar-open');menu.setAttribute('aria-expanded','false');};menu.addEventListener('click',()=>{const open=document.body.classList.toggle('sidebar-open');menu.setAttribute('aria-expanded',String(open));});document.getElementById('sidebar-scrim').addEventListener('click',close);document.addEventListener('keydown',event=>{if(event.key==='Escape')close();});}
const confirmDialog=message=>new Promise(resolve=>{
  const previous=document.activeElement;
  const overlay=document.createElement('div');
  overlay.className='app-confirm';
  overlay.innerHTML='<div class="app-confirm-backdrop" data-confirm-close></div><div class="app-confirm-dialog" role="dialog" aria-modal="true" aria-label="Confirmation"><div class="app-confirm-body"><div><h2 class="app-confirm-title">Please Confirm</h2><p class="app-confirm-message"></p></div></div><div class="app-confirm-actions"><button type="button" class="button app-confirm-cancel">Cancel</button><button type="button" class="button primary app-confirm-accept">Confirm</button></div></div>';
  overlay.querySelector('.app-confirm-message').textContent=message;
  const dialog=overlay.querySelector('.app-confirm-dialog');
  const cancel=overlay.querySelector('.app-confirm-cancel');
  const accept=overlay.querySelector('.app-confirm-accept');
  const close=value=>{
    overlay.remove();
    document.removeEventListener('keydown',onKey);
    if(previous?.focus)previous.focus();
    resolve(value);
  };
  const onKey=event=>{
    if(event.key==='Escape'){event.preventDefault();close(false);}
    if(event.key==='Tab'){
      const focusable=[cancel,accept];
      const index=focusable.indexOf(document.activeElement);
      if(event.shiftKey){event.preventDefault();focusable[index<=0?focusable.length-1:index-1].focus();}
      else{event.preventDefault();focusable[index===focusable.length-1?0:index+1].focus();}
    }
  };
  overlay.querySelector('[data-confirm-close]').addEventListener('click',()=>close(false));
  cancel.addEventListener('click',()=>close(false));
  accept.addEventListener('click',()=>close(true));
  document.addEventListener('keydown',onKey);
  document.body.append(overlay);
  accept.focus();
});
document.querySelectorAll('[data-confirm]').forEach(button=>button.addEventListener('click',async event=>{
  if(button.dataset.confirmed==='1'){delete button.dataset.confirmed;return;}
  event.preventDefault();
  const ok=await confirmDialog(button.dataset.confirm);
  if(!ok)return;
  button.dataset.confirmed='1';
  if(button.form)button.form.requestSubmit?button.form.requestSubmit(button):button.form.submit();
  else button.click();
}));
document.querySelectorAll('form[data-confirm-checkbox]').forEach(form=>form.addEventListener('submit',async event=>{
  if(form.dataset.confirmed==='1'){delete form.dataset.confirmed;return;}
  const checkbox=form.elements.namedItem(form.dataset.confirmCheckbox);
  if(!checkbox?.checked)return;
  event.preventDefault();
  event.stopImmediatePropagation();
  const ok=await confirmDialog(form.dataset.confirmMessage);
  if(!ok)return;
  form.dataset.confirmed='1';
  form.requestSubmit?form.requestSubmit():form.submit();
}));
const pillNav=document.querySelector('[data-pill-nav]');
if(pillNav){
 const toggle=pillNav.querySelector('[data-pill-nav-toggle]');
 const list=pillNav.querySelector('[data-pill-nav-list]');
 const links=Array.from(pillNav.querySelectorAll('[data-pill-nav-link]'));
 const compact=window.matchMedia('(max-width: 800px)');
 const setMenuOpen=open=>{
  pillNav.toggleAttribute('data-open',open);
  toggle.setAttribute('aria-expanded',String(open));
  toggle.setAttribute('aria-label',open?'Close menu':'Open menu');
  list.hidden=compact.matches&&!open;
 };
 const updateActive=()=>{
  const current=new URL(window.location.href);
  const page=current.searchParams.get('page')||'home';
  const hash=current.hash||'#home';
  const activeIndex=links.findIndex(link=>{
   const target=new URL(link.href,window.location.href);
   return target.searchParams.get('page')===page&&target.hash===hash;
  });
  links.forEach((link,index)=>{
   if(index===activeIndex)link.setAttribute('aria-current','page');
   else link.removeAttribute('aria-current');
  });
  pillNav.toggleAttribute('data-active',activeIndex>=0);
  if(activeIndex>=0&&!compact.matches){
   const item=links[activeIndex].closest('.pill-nav__slot');
   pillNav.style.setProperty('--pn-dot-x',(item.offsetLeft+item.offsetWidth/2)+'px');
  }
 };
 const syncLayout=()=>{
  const collapsed=compact.matches;
  pillNav.toggleAttribute('data-collapsed',collapsed);
  toggle.hidden=!collapsed;
  setMenuOpen(false);
  updateActive();
 };
 toggle.addEventListener('click',()=>setMenuOpen(list.hidden));
 links.forEach(link=>link.addEventListener('click',()=>{if(compact.matches)setMenuOpen(false);}));
 document.addEventListener('pointerdown',event=>{if(compact.matches&&pillNav.hasAttribute('data-open')&&!pillNav.contains(event.target))setMenuOpen(false);});
 document.addEventListener('keydown',event=>{
  if(event.key==='Escape'&&pillNav.hasAttribute('data-open')){setMenuOpen(false);toggle.focus();}
 });
 window.addEventListener('hashchange',updateActive);
 window.addEventListener('resize',updateActive);
 if(compact.addEventListener)compact.addEventListener('change',syncLayout);
 else compact.addListener(syncLayout);
 syncLayout();
}
document.querySelectorAll('[data-print]').forEach(button=>button.addEventListener('click',()=>window.print()));
const passwordPrompt=document.querySelector('[data-password-prompt]');
if(passwordPrompt&&typeof passwordPrompt.showModal==='function'){
 if(passwordPrompt.open)passwordPrompt.close();
 passwordPrompt.showModal();
}
const batchRoom=document.querySelector('[data-batch-room]');
const batch=batchRoom?.closest('form')||null;
if(batch){
 const roomSelect=batch.querySelector('[data-batch-room]'),period=batch.querySelector('[data-batch-period]'),consumptionStart=batch.querySelector('[data-consumption-start]'),consumptionEnd=batch.querySelector('[data-consumption-end]'),rows=batch.querySelector('[data-batch-rows]'),status=batch.querySelector('[data-batch-status]'),all=batch.querySelector('[data-batch-select-all]'),generate=batch.querySelector('.form-actions button'),roomTotal=batch.querySelector('[data-batch-grand-total]'),selectedTotal=batch.querySelector('[data-batch-selected-total]');
 const utilitiesInput=batch.elements.namedItem('room_utilities'),discountInput=batch.elements.namedItem('discount'),discountReasonInput=batch.elements.namedItem('discount_reason'),billingStatusPeriod=batch.querySelector('[data-room-billing-status-period]'),billingStatusRows=batch.querySelector('[data-room-billing-status-rows]');
 let requestId=0,billingStatusRequestId=0,utilityTotalsEdited=false,ready=false,previewStatus='',discountProblem='';
 const applySelectedRoomBillingStatus=()=>{
  billingStatusRows.querySelectorAll('tr[data-room-id]').forEach(row=>{
   row.dataset.billingState=row.dataset.billingStatus==='ALREADY BILLED'?'billed':'unbilled';
  });
 };
 const renderRoomBillingStatuses=(rooms,selectedPeriod)=>{
  billingStatusPeriod.textContent='Billing status by room — '+selectedPeriod;
  const previousRoom=roomSelect.value,availableRooms=rooms.filter(room=>room.room_active&&room.available_for_billing);
  roomSelect.replaceChildren();
  if(!availableRooms.length){
   const option=document.createElement('option');option.value='';option.textContent='No unbilled rooms for '+selectedPeriod;option.disabled=true;option.selected=true;roomSelect.append(option);roomSelect.disabled=true;
  }else{
   availableRooms.forEach(room=>{const option=document.createElement('option');option.value=String(room.id);option.textContent='Room '+room.number;roomSelect.append(option);});
   roomSelect.value=availableRooms.some(room=>String(room.id)===previousRoom)?previousRoom:String(availableRooms[0].id);roomSelect.disabled=false;
  }
  billingStatusRows.replaceChildren();
  if(!rooms.length){const row=document.createElement('tr'),empty=cell(row,'No occupied rooms apply to this billing month.');empty.colSpan=3;empty.className='empty';billingStatusRows.append(row);return;}
  rooms.forEach(room=>{
   const row=document.createElement('tr');row.dataset.roomId=room.id;row.dataset.billingStatus=room.status;row.dataset.billingState=room.billing_state;cell(row,'Room '+room.number);
   const status=cell(row,'');const label=document.createElement('strong');label.textContent=room.status;status.append(label);
   cell(row,room.billed_tenants+' of '+room.applicable_tenants);billingStatusRows.append(row);
  });
  applySelectedRoomBillingStatus();
 };
 const refreshRoomBillingStatuses=async()=>{
  const version=++billingStatusRequestId,selectedPeriod=period.value;
  billingStatusPeriod.textContent='Billing status by room — '+selectedPeriod+' (checking…)';
  const url=new URL(window.location.href);url.search='';url.searchParams.set('room_billing_status','1');url.searchParams.set('period',selectedPeriod);
  try{
   const response=await fetch(url,{headers:{Accept:'application/json'},cache:'no-store'}),data=await response.json();
   if(version!==billingStatusRequestId)return;
   if(!response.ok)throw new Error(data.error||'Unable to load room billing statuses.');
   renderRoomBillingStatuses(data.rooms,selectedPeriod);
   updatePreview();
  }catch(error){
   if(version!==billingStatusRequestId)return;
   billingStatusPeriod.textContent='Billing status by room — '+selectedPeriod+' (update failed)';
   billingStatusRows.replaceChildren();const failed=document.createElement('tr'),message=cell(failed,'Billing status could not be loaded: '+error.message);message.colSpan=3;message.className='empty';billingStatusRows.append(failed);
   roomSelect.replaceChildren();const option=document.createElement('option');option.value='';option.textContent='Available rooms could not be loaded';option.disabled=true;option.selected=true;roomSelect.append(option);roomSelect.disabled=true;updatePreview();
  }
 };
 const updateTotals=()=>{
  let roomCents=0,selectedCents=0,selectedCount=0,invalidDiscount=false;
  batch.querySelectorAll('[data-batch-row]').forEach(row=>{
   const checkbox=row.querySelector('[name="selected[]"]');
   const appliesDiscount=row.dataset.eligible==='1'&&row.dataset.initialAdvance!=='1'&&checkbox.checked;
   const discount=appliesDiscount?Math.round((Number(discountInput.value)||0)*100):0;
   const base=(row.dataset.initialAdvance==='1'?0:Number(row.dataset.rent))+Number(row.dataset.previous)+Number(row.dataset.utilities);
   const total=base-discount;
   if(appliesDiscount&&discount>base)invalidDiscount=true;
   row.querySelector('[data-batch-discount]').textContent=discount?'−'+peso(discount):'—';
   row.querySelector('[data-batch-total]').textContent=peso(total);
   if(row.dataset.eligible==='1'){roomCents+=total;if(checkbox.checked){selectedCents+=total;selectedCount++;}}
  });
  roomTotal.textContent=peso(roomCents);selectedTotal.textContent=peso(selectedCents);
  const checkboxes=Array.from(batch.querySelectorAll('[name="selected[]"]:not(:disabled)'));
  all.checked=checkboxes.length>0&&checkboxes.every(box=>box.checked);
  all.indeterminate=checkboxes.some(box=>box.checked)&&!all.checked;
  discountProblem=invalidDiscount?'Discount cannot exceed the selected tenant’s rent, utilities, and previous balance.':(selectedCount>0&&Number(discountInput.value)>0&&!discountReasonInput.value.trim()?'Enter a discount reason before generating billing.':'');
  generate.disabled=selectedCount===0||!ready||Boolean(discountProblem);
  if(discountProblem)status.textContent=discountProblem+' The discount amount is already shown in the preview.';
  else if(ready)status.textContent=previewStatus;
 };
 const cell=(row,text)=>{const item=document.createElement('td');item.textContent=text;row.append(item);return item;};
 const updatePreview=async()=>{
  const version=++requestId;ready=false;generate.disabled=true;all.checked=true;all.indeterminate=false;
  const previouslySelected=new Set(Array.from(batch.querySelectorAll('[name="selected[]"]:checked')).map(box=>box.value)),hadRows=rows.querySelector('[data-batch-row]')!==null;
  if(!roomSelect.value){
   rows.replaceChildren();const message=document.createElement('tr');const cellMessage=cell(message,'Select a room to load billing details.');cellMessage.colSpan=7;cellMessage.className='empty';rows.append(message);
   status.textContent='Select a room before generating billing.';roomTotal.textContent='—';selectedTotal.textContent='—';return;
  }
  if(!consumptionStart.value||!consumptionEnd.value){
   rows.replaceChildren();const message=document.createElement('tr');const cellMessage=cell(message,'Enter actual meter-reading dates above to calculate shares and enable billing.');cellMessage.colSpan=7;cellMessage.className='empty';rows.append(message);
   status.textContent='Actual utility reading dates are required before billing.';roomTotal.textContent='—';selectedTotal.textContent='—';return;
  }
  status.textContent='Loading billing…';
  rows.replaceChildren();const loading=document.createElement('tr');const loadingCell=cell(loading,'Loading billing details…');loadingCell.colSpan=7;loadingCell.className='empty';rows.append(loading);
  const url=new URL(window.location.href);url.search='';url.searchParams.set('batch_preview','1');url.searchParams.set('room_id',roomSelect.value);url.searchParams.set('period',period.value);url.searchParams.set('consumption_start',consumptionStart.value);url.searchParams.set('consumption_end',consumptionEnd.value);
  if(utilityTotalsEdited&&utilitiesInput.value!=='')url.searchParams.set('room_utilities',utilitiesInput.value);
  try{
   const response=await fetch(url,{headers:{Accept:'application/json'},cache:'no-store'}),data=await response.json();
   if(version!==requestId)return;
   if(!response.ok)throw new Error(data.error||'Unable to load this room’s billing details.');
   if(!utilityTotalsEdited)utilitiesInput.value=(Number(data.room.utilities||0)/100).toFixed(2);
   utilitiesInput.readOnly=data.room.utility_locked;
   rows.replaceChildren();
   if(!data.tenants.length){const empty=document.createElement('tr');const message=cell(empty,'No active tenants in this room.');message.colSpan=7;message.className='empty';rows.append(empty);}
   data.tenants.forEach(tenant=>{
    const row=document.createElement('tr');row.dataset.batchRow='';row.dataset.tenantId=tenant.tenant_id;row.dataset.rent=tenant.rent;row.dataset.previous=tenant.previous;row.dataset.eligible=tenant.eligible?'1':'0';row.dataset.initialAdvance=tenant.initial_advance?'1':'0';
   row.dataset.utilities=Number(tenant.electricity)+Number(tenant.water);
    const selectCell=document.createElement('td'),checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.name='selected[]';checkbox.value=tenant.tenant_id;checkbox.checked=tenant.eligible&&(hadRows?previouslySelected.has(String(tenant.tenant_id)):tenant.eligible);checkbox.disabled=!tenant.eligible;checkbox.setAttribute('aria-label','Bill '+tenant.name);selectCell.append(checkbox);row.append(selectCell);
    const identity=cell(row,'');const name=document.createElement('strong');name.textContent=tenant.name;identity.append(name);const bed=document.createElement('small');bed.textContent='Room '+data.room.number+' / '+tenant.bed;identity.append(bed);
    if(!tenant.eligible){const reason=document.createElement('small');reason.className='muted';reason.textContent=tenant.reason;identity.append(reason);}
    else if(tenant.initial_advance){const note=document.createElement('small');note.className='muted';note.textContent='Initial advance statement; utilities only, no discount.';identity.append(note);}
    if(tenant.historical_backfill){const note=document.createElement('small');note.className='muted';note.textContent='Historical bill; later bills and payments will remain unchanged.';identity.append(note);}
    const rentCell=cell(row,peso(tenant.rent));rentCell.dataset.batchRent='';
    cell(row,peso(row.dataset.utilities));
    cell(row,peso(tenant.previous));const discountCell=cell(row,'—');discountCell.dataset.batchDiscount='';
    const totalCell=document.createElement('td'),amount=document.createElement('strong');amount.dataset.batchTotal='';totalCell.append(amount);row.append(totalCell);rows.append(row);
   });
   ready=true;previewStatus='Room '+data.room.number+' · '+data.tenants.length+' active tenant(s) · '+data.tenants.filter(tenant=>tenant.eligible).length+' eligible for '+data.period+'.';
   if(data.tenants.some(tenant=>tenant.eligible&&tenant.historical_backfill))previewStatus+=' Historical billing will not alter later statements or payments.';
   if(data.room.utility_locked)previewStatus+=' Utility totals are locked because a statement already exists for this room and month.';
   if(data.tenants.length&&!data.tenants.some(tenant=>tenant.eligible))previewStatus+=' All tenants are already billed or otherwise ineligible for this period.';
   updateTotals();
  }catch(error){
   if(version!==requestId)return;
   rows.replaceChildren();const failed=document.createElement('tr');const message=cell(failed,'Billing details could not be loaded: '+error.message);message.colSpan=7;message.className='empty';rows.append(failed);status.textContent='Unable to prepare billing. Check the room and billing month.';generate.disabled=true;roomTotal.textContent='—';selectedTotal.textContent='—';
  }
 };
 all.addEventListener('change',()=>{batch.querySelectorAll('[name="selected[]"]:not(:disabled)').forEach(box=>box.checked=all.checked);updateTotals();});
 const syncBillingDates=()=>{
  const [year,month]=period.value.split('-').map(Number);
  if(!year||!month)return;
  const lastDay=new Date(year,month,0).getDate();
  batch.querySelectorAll('[data-billing-date]').forEach(input=>{
   const day=Math.min(Math.max(Number(input.dataset.defaultDay||1),1),lastDay);
   input.value=period.value+'-'+String(day).padStart(2,'0');
  });
 };
 roomSelect.addEventListener('change',()=>{utilityTotalsEdited=false;applySelectedRoomBillingStatus();updatePreview();});
 period.addEventListener('change',()=>{utilityTotalsEdited=false;consumptionStart.value='';consumptionEnd.value='';syncBillingDates();roomSelect.value='';roomSelect.disabled=true;updatePreview();refreshRoomBillingStatuses();});
 [consumptionStart,consumptionEnd].forEach(input=>input.addEventListener('change',updatePreview));
 utilitiesInput.addEventListener('input',()=>{utilityTotalsEdited=true;updatePreview();});
 discountInput.addEventListener('input',updateTotals);
 discountReasonInput.addEventListener('input',updateTotals);
 batch.addEventListener('change',event=>{if(event.target.name==='selected[]')updateTotals();});
 batch.addEventListener('submit',event=>{if(!ready||discountProblem){event.preventDefault();status.textContent=discountProblem||'Wait for utility allocation to finish.';}});
 applySelectedRoomBillingStatus();
 updatePreview();
}
document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',()=>{const button=form.querySelector('button');if(button){button.disabled=true;setTimeout(()=>button.disabled=false,5000);}}));
document.querySelectorAll('form').forEach(form=>{
 const password=form.querySelector('[name="temporary_password"]'),confirmation=form.querySelector('[name="confirm_password"]');
 if(password&&confirmation){const validate=()=>confirmation.setCustomValidity(confirmation.value&&password.value!==confirmation.value?'The passwords do not match.':'');password.addEventListener('input',validate);confirmation.addEventListener('input',validate);}
});
// Open the office form addressed by a dashboard or directory action.
function revealLinkedPanel(){const id=window.location.hash.slice(1);if(!id)return;const panel=document.getElementById(id);if(panel?.tagName==='DETAILS')panel.open=true;}
window.addEventListener('hashchange',revealLinkedPanel);revealLinkedPanel();
const dormGallery=document.querySelector('.dorm-gallery');
if(dormGallery&&'IntersectionObserver' in window){const galleryObserver=new IntersectionObserver(entries=>{if(entries.some(entry=>entry.isIntersecting)){dormGallery.classList.add('is-entered');galleryObserver.disconnect();}},{threshold:.15});galleryObserver.observe(dormGallery);}
if(dormGallery){
 const galleryItems=Array.from(dormGallery.querySelectorAll('.dorm-gallery-item'));
 const galleryTrack=dormGallery.querySelector('.dorm-gallery-grid');
 const reducedMotion=window.matchMedia('(prefers-reduced-motion: reduce)');
 galleryTrack.classList.add('is-carousel');
 let position=0,target=0,cardSpacing=1,trackWidth=0,trackHeight=0,animationFrame=0,snapTimer=0,drag=null,ignoreClickUntil=0;
 const wrapDistance=(value,length)=>((value+length/2)%length+length)%length-length/2;
 const updateTrackSize=()=>{
  trackWidth=galleryTrack.clientWidth;
  trackHeight=galleryTrack.clientHeight;
  const cardHeight=Math.min(trackHeight*.72,320);
  const cardAspect=window.matchMedia('(max-width: 760px)').matches ? 0.86 : 0.82;
  cardSpacing=Math.min(cardHeight*cardAspect*1.26,trackWidth*.68);
  galleryItems.forEach(item=>{item.style.width=(cardHeight*cardAspect)+'px';item.style.height=cardHeight+'px';});
  drawGallery();
 };
 const drawGallery=()=>{
  animationFrame=0;
  if(!trackWidth||!trackHeight)return;
  position+= (target-position)*(reducedMotion.matches?1:.14);
  if(Math.abs(target-position)<.001)position=target;
  const active=((Math.round(position)%galleryItems.length)+galleryItems.length)%galleryItems.length;
  galleryItems.forEach((item,index)=>{
   const distance=wrapDistance(index-position,galleryItems.length);
   const extent=Math.abs(distance);
   const x=distance*cardSpacing;
   const y=Math.min(trackHeight*.22,extent*extent*trackHeight*.035);
   const angle=Math.max(-18,Math.min(18,-distance*7));
   const scale=1-Math.min(.2,extent*.08);
   item.style.transform=`translate(-50%, -50%) translate3d(${x}px, ${y}px, ${50-extent*18}px) rotate(${angle}deg) scale(${scale})`;
   item.style.opacity=String(Math.max(.12,1-extent*.24));
   item.style.zIndex=String(100-Math.round(extent*10));
   item.tabIndex=index===active?0:-1;
   if(index===active)item.setAttribute('aria-current','true');
   else item.removeAttribute('aria-current');
  });
  if(Math.abs(target-position)>.001)animationFrame=window.requestAnimationFrame(drawGallery);
 };
 const moveGallery=next=>{target=next;if(!animationFrame)animationFrame=window.requestAnimationFrame(drawGallery);};
 const settleGallery=()=>{window.clearTimeout(snapTimer);snapTimer=window.setTimeout(()=>moveGallery(Math.round(target)),150);};
 galleryTrack.addEventListener('pointerdown',event=>{
  if(event.button!==0)return;
  drag={id:event.pointerId,x:event.clientX,y:event.clientY,start:target,moved:false,pointerType:event.pointerType};
 });
 galleryTrack.addEventListener('dragstart',event=>event.preventDefault());
 const moveDrag=(dx,dy,pointerType)=>{
  if(!drag)return;
  if(!drag.moved&&Math.hypot(dx,dy)>6){
   if(pointerType!=='mouse'&&Math.abs(dy)>Math.abs(dx)){drag=null;return;}
   drag.moved=true;
   galleryTrack.setAttribute('data-dragging','');
  }
  if(drag.moved)moveGallery(drag.start-dx/cardSpacing);
 };
 window.addEventListener('pointermove',event=>{
  if(drag?.id===event.pointerId)moveDrag(event.clientX-drag.x,event.clientY-drag.y,event.pointerType);
 });
 window.addEventListener('mousemove',event=>{
  if(drag?.pointerType==='mouse')moveDrag(event.clientX-drag.x,event.clientY-drag.y,'mouse');
 });
 const endDrag=event=>{
  if(!drag||drag.id!==event.pointerId)return;
  if(drag.moved){ignoreClickUntil=performance.now()+350;moveGallery(Math.round(target));}
  drag=null;
  galleryTrack.removeAttribute('data-dragging');
 };
 window.addEventListener('pointerup',endDrag);
 window.addEventListener('pointercancel',event=>{if(event.pointerType!=='mouse')endDrag(event);});
 window.addEventListener('mouseup',()=>{if(drag?.pointerType==='mouse')endDrag({pointerId:drag.id});});
 galleryTrack.addEventListener('wheel',event=>{
  const delta=Math.abs(event.deltaX)>Math.abs(event.deltaY)?event.deltaX:event.deltaY;
  if(!delta)return;
  event.preventDefault();
  moveGallery(target+delta/cardSpacing*2);
  settleGallery();
 },{passive:false});
 galleryTrack.addEventListener('click',event=>{
  if(performance.now()<ignoreClickUntil){event.preventDefault();event.stopPropagation();}
 },true);
 const resizeObserver=new ResizeObserver(updateTrackSize);
 resizeObserver.observe(galleryTrack);
 updateTrackSize();
 const lightbox=dormGallery.querySelector('.dorm-gallery-lightbox');
 if(lightbox&&galleryItems.length){
  const stage=lightbox.querySelector('.dorm-gallery-stage');
  const layers=Array.from(lightbox.querySelectorAll('.dorm-gallery-lightbox-image'));
  const caption=lightbox.querySelector('.dorm-gallery-caption');
  const counter=lightbox.querySelector('.dorm-gallery-count');
  const closeButton=lightbox.querySelector('.dorm-gallery-close');
  let activeLayer=0,currentIndex=0,opener=null,closeTimer=null,switchTimer=null,switching=false;
  const setImage=(index,layerIndex)=>{
   const thumbnail=galleryItems[index].querySelector('img');
   layers[layerIndex].src=thumbnail.currentSrc||thumbnail.src;
   layers[layerIndex].alt=thumbnail.alt;
   caption.textContent=galleryItems[index].querySelector('figcaption').textContent;
   counter.textContent=(index+1)+' / '+galleryItems.length;
  };
  const finishClose=()=>{
   if(closeTimer)window.clearTimeout(closeTimer);
   closeTimer=null;
   lightbox.close();
   lightbox.classList.remove('is-closing');
   if(opener)opener.focus({preventScroll:true});
  };
  const closeLightbox=()=>{
   if(!lightbox.open||lightbox.classList.contains('is-closing'))return;
   if(switchTimer)window.clearTimeout(switchTimer);
   switchTimer=null;
   switching=false;
   stage.classList.remove('is-curtaining-next','is-curtaining-previous');
   if(reducedMotion.matches){finishClose();return;}
   lightbox.classList.add('is-closing');
   closeTimer=window.setTimeout(finishClose,360);
  };
  const openLightbox=item=>{
   if(lightbox.open)return;
   opener=item;
   currentIndex=galleryItems.indexOf(item);
   moveGallery(currentIndex);
   activeLayer=0;
   setImage(currentIndex,activeLayer);
   layers[activeLayer].classList.add('is-active');
   layers[1-activeLayer].classList.remove('is-active');
   layers[1-activeLayer].removeAttribute('src');
   lightbox.showModal();
   closeButton.focus({preventScroll:true});
  };
  const switchImage=direction=>{
   if(!lightbox.open||switching)return;
   switching=true;
   const nextIndex=(currentIndex+direction+galleryItems.length)%galleryItems.length;
   const nextLayer=1-activeLayer;
   const curtainClass=direction>0?'is-curtaining-next':'is-curtaining-previous';
   if(reducedMotion.matches){
    setImage(nextIndex,nextLayer);
    layers[activeLayer].classList.remove('is-active');
    layers[nextLayer].classList.add('is-active');
    activeLayer=nextLayer;
    currentIndex=nextIndex;
    switching=false;
    return;
   }
   stage.classList.add(curtainClass);
   switchTimer=window.setTimeout(()=>{
    setImage(nextIndex,nextLayer);
    layers[activeLayer].classList.remove('is-active');
    layers[nextLayer].classList.add('is-active');
    activeLayer=nextLayer;
    currentIndex=nextIndex;
    stage.classList.remove(curtainClass);
    switchTimer=window.setTimeout(()=>{switching=false;switchTimer=null;},520);
   },270);
  };
  dormGallery.addEventListener('click',event=>{
   const item=event.target.closest('.dorm-gallery-item');
   if(item&&dormGallery.contains(item))openLightbox(item);
  });
  dormGallery.addEventListener('keydown',event=>{
   const item=event.target.closest('.dorm-gallery-item');
   if(item&&(event.key==='ArrowRight'||event.key==='ArrowLeft')){
    event.preventDefault();
    const next=((Math.round(target)+(event.key==='ArrowRight'?1:-1))%galleryItems.length+galleryItems.length)%galleryItems.length;
    moveGallery(next);
    galleryItems[next].focus({preventScroll:true});
    return;
   }
   if(item&&(event.key==='Enter'||event.key===' ')){
    event.preventDefault();
    openLightbox(item);
   }
  });
  closeButton.addEventListener('click',closeLightbox);
  lightbox.querySelector('.dorm-gallery-previous').addEventListener('click',()=>switchImage(-1));
  lightbox.querySelector('.dorm-gallery-next').addEventListener('click',()=>switchImage(1));
  lightbox.addEventListener('click',event=>{if(event.target===lightbox)closeLightbox();});
  lightbox.addEventListener('cancel',event=>{event.preventDefault();closeLightbox();});
  lightbox.addEventListener('keydown',event=>{
   if(event.key==='Escape'){event.preventDefault();closeLightbox();return;}
   if(event.key==='ArrowRight'){event.preventDefault();switchImage(1);}
   if(event.key==='ArrowLeft'){event.preventDefault();switchImage(-1);}
  });
 }
}

// Count-up animation for overview KPI numbers
(() => {
  const els = document.querySelectorAll('.countup[data-countup-target]');
  if (!els.length) return;
  const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fmtMoney = (cents) => '₱' + (cents / 100).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const fmtInt = (n) => Math.round(n).toLocaleString('en-US');
  const fmtPct = (n, d) => Number(n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }) + '%';
  const animate = (el) => {
    const target = Number(el.dataset.countupTarget || 0);
    const format = el.dataset.countupFormat || 'int';
    const decimals = Number(el.dataset.countupDecimals || 0);
    const formatVal = (v) => format === 'money' ? fmtMoney(v) : format === 'percent' ? fmtPct(v, decimals) : fmtInt(v);
    if (reduce || target === 0) { el.textContent = formatVal(target); return; }
    const duration = 1200;
    const start = performance.now();
    const tick = (now) => {
      const p = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = formatVal(target * eased);
      if (p < 1) requestAnimationFrame(tick);
      else el.textContent = formatVal(target);
    };
    el.textContent = formatVal(0);
    requestAnimationFrame(tick);
  };
  const run = () => els.forEach(animate);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
