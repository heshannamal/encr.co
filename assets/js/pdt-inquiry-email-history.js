(()=>{
 const panel=document.querySelector('[data-inquiry-email-history]');if(!panel)return;const url=panel.dataset.emailUrl,timeline=panel.querySelector('[data-email-timeline]'),status=panel.querySelector('[data-email-history-status]'),older=panel.querySelector('[data-email-history-older]'),view=document.getElementById('inquiryEmailView'),compose=document.getElementById('inquiryEmailCompose');let first=null,thread=false,requestId=null,loading=false,shareDesigns=false;
 const compactBody=value=>(value||'').replace(/\r\n?/g,'\n').replace(/^[ \t\u00a0]+|[ \t\u00a0]+$/gm,'').replace(/\n[ \t\u00a0]*\n(?:[ \t\u00a0]*\n)+/g,'\n\n').trim();
 const text=(tag,value)=>{const node=document.createElement(tag);node.textContent=value||'';return node;};
 function latestMessage(value){
  const original=compactBody(value),lines=original.split('\n');let stop=lines.length;
  for(let i=0;i<lines.length;i++){
   if(/^\s*>/.test(lines[i]) || /^\s*On\s.+wrote:\s*$/i.test(lines[i]) || /^\s*-{2,}\s*(Original Message|Forwarded message)/i.test(lines[i]) || (/^\s*From:\s/i.test(lines[i]) && lines.slice(i+1,i+6).some(line=>/^\s*(Sent|Date|To|Subject):/i.test(line)))){stop=i;break;}
  }
  return lines.slice(0,stop).join('\n').trim()||original;
 }
 let activeEmail=null,originalHtml=null,htmlMode=false,imagesAllowed=false;
 const htmlFrame=view.querySelector('[data-email-html-frame]'),htmlTools=view.querySelector('[data-email-html-tools]');
 function renderHtml(){
  htmlFrame.removeAttribute('srcdoc');
  view.querySelector('[data-email-html-status]').textContent='Loading original email…';
  htmlFrame.src=url+'/'+activeEmail+'/html?render=1'+(imagesAllowed?'&images=1':'');
 }
 htmlFrame.addEventListener('load',()=>{if(htmlMode)view.querySelector('[data-email-html-status]').textContent='';});
 htmlFrame.addEventListener('error',()=>{view.querySelector('[data-email-html-status]').textContent='Preview unavailable. Use Message to read this email.';});
 function displayMode(){
  htmlMode=htmlMode&&!!originalHtml;view.dataset.emailView=htmlMode?'original':'message';
  htmlFrame.hidden=!htmlMode;view.querySelector('[data-email-view-body]').hidden=htmlMode;
  view.querySelector('[data-email-full]').hidden=htmlMode||!view.querySelector('[data-email-full]').dataset.quoted;
  view.querySelector('[data-email-message-view]').setAttribute('aria-pressed',String(!htmlMode));
  view.querySelector('[data-email-original-view]').setAttribute('aria-pressed',String(htmlMode));
  view.querySelector('[data-email-load-images]').hidden=!htmlMode||imagesAllowed;
 }
 view.querySelector('[data-email-message-view]').onclick=()=>{htmlMode=false;displayMode();};
 view.querySelector('[data-email-original-view]').onclick=()=>{if(!originalHtml)return;htmlMode=true;renderHtml();displayMode();};
 view.querySelector('[data-email-load-images]').onclick=()=>{if(!originalHtml)return;imagesAllowed=true;renderHtml();displayMode();};
 async function showEmail(email){
  activeEmail=email.id;originalHtml=null;htmlMode=false;imagesAllowed=false;htmlFrame.hidden=true;htmlFrame.removeAttribute('srcdoc');htmlFrame.src='about:blank';htmlTools.hidden=true;view.dataset.emailView='message';view.querySelector('[data-email-original-view]').disabled=true;view.querySelector('[data-email-load-images]').hidden=true;view.querySelector('[data-email-view-body]').hidden=false;
  const full=email.body||email.error||'No message body recorded.',clean=latestMessage(full);
  view.querySelector('h2').textContent=email.subject||'Email activity';
  const meta=view.querySelector('[data-email-view-meta]');meta.replaceChildren();
  meta.append(text('strong',email.from||email.author||'Encore Custom'),text('time',email.date));
  view.querySelector('[data-email-view-body]').textContent=compactBody(clean);view.dataset.direction=email.direction;view.querySelector('[data-email-view-label]').textContent=email.direction==='inbound'?'Customer message':'Email to customer';
  const details=view.querySelector('[data-email-full]');details.dataset.quoted=compactBody(clean)===compactBody(full)?'':'yes';details.hidden=!details.dataset.quoted;details.open=false;details.querySelector('pre').textContent=full;
  const reply=view.querySelector('[data-email-view-reply]');reply.hidden=!compose||email.direction!=='inbound';reply.onclick=()=>{view.close();document.querySelector('[data-compose-inquiry-email]').click();};
  displayMode();view.showModal();
  if(email.has_html){originalHtml=true;htmlTools.hidden=false;view.querySelector('[data-email-original-view]').disabled=false;view.querySelector('[data-email-html-status]').textContent='';htmlMode=email.direction!=='inbound';displayMode();if(htmlMode)renderHtml();}

 }
 function event(email){
  const inbound=email.direction==='inbound',li=document.createElement('li');li.className='inquiry-email-item '+(inbound?'is-inbound ':'is-outbound ')+(email.status==='sent'||email.status==='received'?'is-done':'');
  const dot=text('span',inbound?'↙':'✉');dot.className='intake-timeline-dot';dot.setAttribute('aria-hidden','true');
  const body=document.createElement('div');body.className='inquiry-email-card';
  const header=document.createElement('div');header.className='inquiry-email-card-header';
  const heading=document.createElement('div'),button=text('button',inbound?'Customer replied':(email.channel==='sales'?'Sales notification':'Email to customer'));button.type='button';button.className='inquiry-email-event';
  button.onclick=()=>showEmail(email);
  heading.append(button,text('time',email.date));header.append(heading);
  if(inbound&&compose){const reply=text('button','Reply');reply.type='button';reply.className='inquiry-email-reply';reply.setAttribute('aria-label','Reply to customer email: '+(email.subject||email.date));reply.onclick=()=>document.querySelector('[data-compose-inquiry-email]').click();header.append(reply);}
  const subject=text('p',email.subject||email.error||'Email event');subject.className='inquiry-email-subject';
  const preview=text('p',latestMessage(email.body||email.error||'No message body recorded.').replace(/\s+/g,' ').trim().slice(0,280));preview.className='inquiry-email-preview';
  const state=text('small',email.status);state.className='inquiry-email-state';body.append(header,subject,preview,state);li.append(dot,body);li.dataset.emailId=email.id;li.dataset.timestamp=email.timestamp||0;return li;
 }

 async function load(previous=false){if(loading)return;loading=true;status.textContent='Loading email history…';try{const response=await fetch(url+(previous?'?before='+first:''),{headers:{Accept:'application/json'}});const result=await response.json();if(!response.ok)throw Error(result.message||'Email history could not be loaded.');const mailbox=panel.querySelector('[data-email-mailbox-status]');if(mailbox&&result.mailbox){mailbox.textContent=result.mailbox.message+(result.mailbox.last_success_at?' Last sync: '+new Date(result.mailbox.last_success_at).toLocaleString():'');mailbox.dataset.state=result.mailbox.state;}thread=result.has_thread;if(!previous)timeline.replaceChildren();result.messages.forEach(email=>timeline.append(event(email)));if(!previous&&result.forwarding){const item=result.forwarding,li=document.createElement('li');li.className='inquiry-email-item is-done is-forwarded';li.dataset.timestamp=item.timestamp||0;const dot=text('span','✓');dot.className='intake-timeline-dot';const card=document.createElement('div');card.className='inquiry-email-card';const title=text('h3',item.title),date=text('time',item.date),description=text('p','Design request #'+item.request_id+(item.author?' · Sent by '+item.author:'')),link=text('a','View design request →');link.href=item.url;card.append(title,date,description,link);li.append(dot,card);timeline.append(li);}if(!previous){(result.events||[]).forEach(item=>{const li=document.createElement('li');li.className='inquiry-email-item is-done is-stage';li.dataset.timestamp=item.timestamp||0;const dot=text('span','✓');dot.className='intake-timeline-dot';const card=document.createElement('div');card.className='inquiry-email-card';card.append(text('h3',item.title),text('time',item.date||'Exact transition time unavailable'),text('p',[item.description,item.author?'By '+item.author:''].filter(Boolean).join(' · ')));li.append(dot,card);timeline.append(li);});}Array.from(timeline.children).sort((a,b)=>Number(b.dataset.timestamp)-Number(a.dataset.timestamp)).forEach(node=>timeline.append(node));first=result.messages.at(-1)?.id||first;older.hidden=!result.has_more;status.textContent='Inquiry received '+result.received_at+(timeline.children.length?'':'. No email activity has been recorded yet.');}catch(error){status.textContent=error.message;}finally{loading=false;}}
 panel.querySelector('[data-refresh-inquiry-emails]').onclick=()=>load();older.onclick=()=>load(true);view.querySelector('[data-close-email-view]').onclick=()=>view.close();
 if(compose){const form=compose.querySelector('form'),message=form.elements.message,notice=form.querySelector('[data-email-compose-status]'),send=form.querySelector('[type=submit]');document.querySelector('[data-compose-inquiry-email]').onclick=()=>{shareDesigns=false;requestId=crypto.randomUUID();notice.hidden=true;send.disabled=false;form.querySelector('[data-email-thread-note]').textContent=thread?'Your message will reply in the customer confirmation thread.':'No customer email thread exists yet. Send the configured receipt confirmation to establish it.';message.required=thread;message.hidden=!thread;form.querySelector('label').hidden=!thread;send.textContent=thread?'Send email':'Send confirmation';compose.showModal();};compose.querySelector('[data-close-email-compose]').onclick=()=>compose.close();form.onsubmit=async event=>{event.preventDefault();if(send.disabled)return;send.disabled=true;notice.hidden=false;notice.textContent='Sending…';try{const response=await fetch(url,{method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content||document.querySelector('input[name=_token]')?.value},body:JSON.stringify({request_id:requestId,confirmation:!thread,share_designs:shareDesigns,message:thread?message.value:'Send customer confirmation'})});const result=await response.json();if(!response.ok)throw Error(result.errors?Object.values(result.errors).flat().join(' '):result.message||'Email could not be sent.');compose.close();message.value='';await load();}catch(error){notice.textContent=error.message;send.disabled=false;load();}};}
 const designsModal=document.getElementById('intakeAddedDesigns');document.querySelector('[data-view-added-designs]')?.addEventListener('click',()=>designsModal.showModal());document.querySelector('[data-close-added-designs]')?.addEventListener('click',()=>designsModal.close());
 document.querySelector('[data-notify-customer-designs]')?.addEventListener('click',()=>{document.querySelector('[data-compose-inquiry-email]').click();if(!thread)return;shareDesigns=true;compose.querySelector('textarea').value='Your team designs are ready to review. Please view your designs using the link below and reply with your feedback.';compose.querySelector('[data-email-thread-note]').textContent='A secure PDT link to all added designs will be included when you send this email. The link is valid for 30 days.';});
 document.addEventListener('visibilitychange',()=>{if(!document.hidden&&!compose?.open&&!view.open)load();});setInterval(()=>{if(!document.hidden&&!compose?.open&&!view.open&&older.hidden)load();},60000);
 load();
})();
