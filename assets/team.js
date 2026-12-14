(()=>{
'use strict';
const C=window.VLCRM;if(!C?.teamEnabled)return;
const $=s=>document.querySelector(s),esc=v=>String(v??'').replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
let data,latest,ctx,pending=false;
const names={view:'Xem đơn',edit:'Sửa đơn',create:'Tạo đơn',print:'In phiếu',trash:'Xóa vào thùng rác',restore:'Khôi phục',pay:'Xác nhận thu',assign:'Đổi người chốt',ship:'Tạo vận đơn',products:'Quản lý sản phẩm',clients:'Sửa khách hàng',closed:'Sửa đơn hoàn thành',propose:'Đề xuất sản phẩm',cost:'Giá nhập (cần quyền sản phẩm)'};
const prefs={toast:'Thông báo nổi',desktop:'Trên máy tính',sound:'Âm báo đơn mới',money:'Hiện tiền trên thông báo',quiet:'Không làm phiền 18h–8h (giờ Việt Nam)'};
const call=async(op,values={})=>{
 const r=await fetch(C.root+'team',{method:'POST',headers:{'Content-Type':'application/json','X-WP-Nonce':C.nonce},body:JSON.stringify({op,...values})});
 const d=await r.json();if(!r.ok)throw Error(d.message||'Không tải được thông báo');return d;
};
const act=(key,text)=>'<button type="button" class="vc-btn" data-team145="'+key+'">'+text+'</button>';
const badge=()=>{let b=$('#vl-bell b');if(b&&data){let count=data.feed.filter(x=>x.id>data.seen&&!data.read?.includes(x.id)).length;b.textContent=count||''}};
function show(x,test=false){
 const p={toast:true,sound:true,...data.prefs},h=(new Date().getUTCHours()+7)%24;
 if(!test&&p.quiet&&(h<8||h>=18))return;
 const t=x.title+' · '+x.code,body=x.actor+(p.money&&x.total!=null?' · '+Number(x.total).toLocaleString('vi-VN')+' đ':'');
 if(p.toast||test){
 let host=$('#vl-pop');if(!host){host=document.createElement('div');host.id='vl-pop';$('#vlcrm-app').append(host)}
 const b=document.createElement('div');b.className='ui-notice';b.setAttribute('role','status');b.innerHTML='<strong>'+esc(t)+'</strong><p>'+esc(body)+'</p><footer><button type="button" data-notice-view>Xem đơn</button><button type="button" data-notice-read>Đã xem</button></footer>';host.prepend(b);
 const remove=()=>window.VLCRMMotion?window.VLCRMMotion.dismiss(b,()=>b.remove()):b.remove();
 let timer;const start=()=>timer=setTimeout(remove,6500);start();b.onmouseenter=()=>clearTimeout(timer);b.onmouseleave=start;
 b.querySelector('[data-notice-view]').onclick=()=>{remove();if(x.order)openOrder(x.order)};
 b.querySelector('[data-notice-read]').onclick=async()=>{try{if(Number.isInteger(x.id)){data=await call('one',{id:x.id});badge()}remove()}catch(e){b.querySelector('p').textContent=e.message}};

 }
 if(p.desktop&&window.Notification?.permission==='granted'){try{const n=new Notification(t,{body,tag:'vlcrm-'+x.id});n.onclick=()=>{window.focus();if(x.order)openOrder(x.order)}}catch{}}
 if(p.sound&&(test||x.title==='Đơn mới')&&ctx?.state==='running'){const o=ctx.createOscillator(),g=ctx.createGain();g.gain.value=.05;o.connect(g);g.connect(ctx.destination);o.start();o.stop(ctx.currentTime+.17)}
}
document.addEventListener('click',()=>{if(window.AudioContext){ctx=new AudioContext();ctx.resume().catch(()=>{})}},{once:true});
function openOrder(id){
 $('#vl-panel')?.remove();
 const find=()=>$('[data-grid-action="details"][data-id="'+Number(id)+'"]');
 if(!find())$('nav [data-page="orders"]')?.click();
 setTimeout(()=>{const b=find();if(b)b.click();else alert('Đơn chưa có trong trang hiện tại. Tải lại danh sách và tìm theo mã đơn.')},180);
}
async function poll(){
 if(pending)return;pending=true;
 try{
 const response=await call('feed',{cursor:data?.cursor,editing:$('.vs-editor-shell')?.dataset.editing||0});
 data=response.unchanged?{...data,...response}:response;badge();
 if($('#vl-presence'))$('#vl-presence').textContent=response.others.length?response.others.join(', ')+' cũng đang mở đơn này':'';
 const reminders=[];
 for(const o of window.vlReminderOrders?.()||[]){
 const minutes=(Date.now()-Date.parse(o.at?.replace(' ','T')+'Z'))/60000;
 const t=data.times[o.status];
 const title=t&&minutes>=t?(o.status==='pending'?'Đơn mới chưa xử lý':'Chờ xử lý quá hạn'):o.status==='completed'&&o.remaining>0?'Đã hoàn thành, còn phải thu':'';
 if(title)reminders.push({id:'rem'+o.id,order:o.id,code:o.code,title,actor:'Nhắc việc'});
 }
 data.reminders=reminders;
 const hourly='vl-remind:'+C.userId;
 if(reminders.length&&Date.now()-Number(localStorage.getItem(hourly)||0)>3600000){localStorage.setItem(hourly,Date.now());show(reminders[0])}
 
 const last=data.feed[0]?.id||0,key='vl145:'+C.userId;
 const deliver=()=>{const seen=Number(localStorage.getItem(key)||0);if(latest!=null)data.feed.filter(x=>x.id>Math.max(latest,seen,data.seen)).slice(0,3).reverse().forEach(x=>show(x));latest=Math.max(latest||0,last);localStorage.setItem(key,String(Math.max(last,seen)))};
 if(navigator.locks)await navigator.locks.request(key,deliver);else deliver();
 }catch{$('#vl-bell')?.setAttribute('title','Không tải được thông báo')}finally{pending=false}
}
poll();setInterval(poll,15000);
function panel(html){
 $('#vl-panel')?.remove();const d=document.createElement('dialog');d.id='vl-panel';d.innerHTML=act('close','Đóng')+html;$('#vlcrm-app').append(d);d.showModal();d.onclose=()=>d.remove();
}
function notices(){
 panel('<h2>Thông báo</h2>'+act('read','Đọc tất cả')+act('unread','Chưa đọc')+act('prefs','Cài đặt')+(data.reminders||[]).map(x=>act('open:'+x.order,esc(x.title+' · '+x.code))).join('')+'<div>'+ (data.feed.map(x=>'<button class="vl-note" data-seen="'+(x.id<=data.seen||!!data.read?.includes(x.id))+'" data-team145="open:'+x.order+':'+x.id+'">'+esc(x.title+' · '+x.code)+'<small>'+esc(x.actor)+' · '+new Date(x.time.replace(' ','T')+'Z').toLocaleString('vi-VN')+'</small></button>').join('')||'<p>Chưa có thông báo.</p>')+'</div>');
}
async function render(){return window.VLAccounts?.render();}
window.VLTeam={render};
document.addEventListener('click',async e=>{
 const b=e.target.closest('#vl-bell,[data-team145]');if(!b)return;
 const [a,k,eventId]=(b.dataset.team145||'bell').split(':');
 try{
 if(a==='close')return $('#vl-panel').close();
 if(a==='bell'){await poll();if(data)notices()}
 if(a==='read'){data=await call('read',{last:data.feed[0]?.id||0});badge();notices()}
 if(a==='unread')document.querySelectorAll('#vl-panel [data-seen=true]').forEach(n=>n.hidden=!n.hidden);
 if(a==='open'){openOrder(k);if(eventId){data=await call('one',{id:eventId});badge()}}
 if(a==='prefs')panel('<h2>Thông báo cá nhân</h2>'+Object.entries(prefs).map(([key,label])=>'<label>'+label+'<input type="checkbox" id="pref-'+key+'" '+((data.prefs[key]??['toast','sound'].includes(key))?'checked':'')+'></label>').join('')+act('prefsSave','Lưu')+act('test','Gửi thử'));
 if(a==='prefsSave'||a==='test'){
 const p=Object.fromEntries(Object.keys(prefs).map(k=>[k,$('#pref-'+k).checked]));
 if(p.desktop&&(!window.Notification||await Notification.requestPermission()!=='granted'))throw Error('Trình duyệt chưa cho phép thông báo.');
 if(a==='test'){const old=data.prefs;data.prefs=p;show({title:'Thử thông báo',code:'Vua Lốp',actor:C.user},true);data.prefs=old}
 else{data=await call('prefs',{prefs:p});$('#vl-panel').close()}
 }
 }catch(err){alert(err.message)}finally{b.disabled=false}
});
})();
