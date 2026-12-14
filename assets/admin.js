(function(){'use strict';
const C=window.VLCRM, root=document.getElementById('vlcrm-app');if(!root)return;
const state={products:[],logs:[],attention:[],attention_total:0,attentionStatus:'pending',attentionSource:'',attentionQuery:'',attentionField:'',woo:{sites:[],revision:''},wooSite:'',wooPreviews:[],wooResults:[],queueOpen:false,manualLinks:{},settings:{},terms:[],sources:[],config_revision:'',category:'',selected:[],fileSource:'',page:'overview',query:'',filter:'all',brand:'',limit:30,pageNo:1,preview:null,modal:null,busy:false,workbook:null,err:''};
const esc=v=>String(v??'').replace(/[&<>"']/g,x=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[x]));
const money=v=>v===null||v===undefined?'Chưa có giá':Number(v).toLocaleString('vi-VN')+' ₫';
let ordersMenuOpen=false,sidebarCollapsed=false;
try{sidebarCollapsed=localStorage.getItem('vlcrm-sidebar-collapsed')==='1';}catch{}
const menuPaths={overview:'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',orders:'<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',customers:'<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M16 5a3 3 0 0 1 0 6M21 21v-3a6 6 0 0 0-4-5"/>',products:'<path d="m12 2 9 5v10l-9 5-9-5V7l9-5ZM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5"/>',reports:'<path d="M4 3v18h17M8 16v-5M13 16V7M18 16v-9"/>',carriers:'<path d="M2 5h12v12H2zM14 9h4l4 4v4h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>',channels:'<path d="m3 10 13-6v16L3 14v-4ZM16 9h4v6h-4M5 15l2 6h4l-2-5"/>',salespeople:'<circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',print_design:'<path d="M6 9V3h12v6M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M6 14h12v7H6z"/>',sheets:'<path d="M4 3h11l5 5v13H4V3ZM15 3v5h5M4 12h16M4 16h16M10 12v9"/>',woo:'<path d="M3 7h15l-3-3M21 17H6l3 3M18 7l-3 3M6 17l3-3"/>',settings:'<path d="M4 7h16M4 17h16"/><circle cx="9" cy="7" r="3"/><circle cx="15" cy="17" r="3"/>',order_import:'<path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/>'};
menuPaths.team=menuPaths.salespeople;
const menuIcon=k=>`<svg class="vc-menu-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${menuPaths[k]||menuPaths.settings}</svg>`;
function sidebarToggleContent(){return `<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="${sidebarCollapsed?'m9 5 7 7-7 7':'m15 5-7 7 7 7'}"/></svg><span>${sidebarCollapsed?'Mở rộng menu':'Thu gọn menu'}</span>`;}
function toggleSidebar(){sidebarCollapsed=!sidebarCollapsed;try{localStorage.setItem('vlcrm-sidebar-collapsed',sidebarCollapsed?'1':'0');}catch{}const shell=root.querySelector('.vc-shell'),toggle=root.querySelector('[data-action="sidebar-toggle"]');shell?.classList.toggle('vc-sidebar-collapsed',sidebarCollapsed);if(toggle){toggle.innerHTML=sidebarToggleContent();toggle.setAttribute('aria-expanded',String(!sidebarCollapsed));toggle.setAttribute('aria-label',sidebarCollapsed?'Mở rộng menu':'Thu gọn menu');toggle.title=sidebarCollapsed?'Mở rộng menu':'Thu gọn menu';}window.dispatchEvent(new Event('resize'));}

const orderSubpages=['order_import'];
const menuGroups=[['overview','orders','customers','products','reports'],['carriers','channels','team','print_design'],['store_profile','sheets','woo','settings']];
const labels={team:'Tài khoản',store_profile:'Cửa hàng',reports:'Báo cáo',print_design:'In đơn PDF',sheets:'Google Sheets',overview:'Tổng quan',products:'Sản phẩm',orders:'Đơn hàng',customers:'Khách hàng',carriers:'Vận chuyển',channels:'Nguồn chốt',salespeople:'Người chốt',tags:'Nhãn',order_import:'Import đơn hàng',import:'Nhập dữ liệu',attention:'Cần chú ý',history:'Lịch sử thay đổi',woo:'WooCommerce',catalog:'Danh mục & thương hiệu',settings:'Cài đặt'};
const icons={overview:'▦',products:'▣',orders:'▤',order_import:'↓',customers:'♙',carriers:'▱',channels:'◉',salespeople:'♙',tags:'◇',import:'↓',attention:'!',history:'◷',woo:'⇄',catalog:'▧',settings:'⚙'};
const stock=p=>p.stock_mode==='out'||p.stock_mode==='quantity'&&Number(p.qty)===0?'Hết hàng':p.stock_mode==='quantity'?'Còn '+p.qty+' sản phẩm':p.stock_mode==='available'?'Còn hàng':'Chưa xác định';
const badge=p=>`<span class="vc-badge ${stock(p)==='Hết hàng'?'orange':stock(p)==='Chưa xác định'?'gray':'green'}"><i></i>${esc(stock(p))}</span>`;
const fieldLabels={cost:'Giá nhập',category:'Danh mục',category_id:'Danh mục',brand_id:'Thương hiệu',primary_source_id:'Nguồn chính',application_ref:'Ứng dụng tham khảo',application_override:'Ứng dụng chỉnh riêng',sku:'SKU',name:'Tên sản phẩm',brand:'Hãng',size:'Size',tread:'Mã gai',pr:'PR',load:'Chỉ số tải',speed:'Tốc độ',origin:'Xuất xứ',dealer_price:'Giá đại lý',retail_price:'Giá Freeship',stock_mode:'Kiểu tồn kho',qty:'Số tồn',active:'Kinh doanh',note:'Ghi chú',weight_mode:'Nguồn cân nặng',dimensions_mode:'Nguồn kích thước',weight:'Cân nặng',length:'Dài',width:'Rộng',height:'Cao',price_override:'Giữ giá riêng',stock_override:'Giữ kho riêng'};
const btn=(text,action,primary=false,extra='')=>`<button type="button" class="vc-btn ${primary?'primary':''}" data-action="${action}" ${extra}>${text}</button>`;
function toast(s,error=false){const t=document.createElement('div');t.className='vc-toast '+(error?'error':'');t.setAttribute('role','status');t.textContent=s;root.append(t);setTimeout(()=>t.remove(),6500);}
async function api(path,body){
 const writing=body!=null,controller=new AbortController(),timer=setTimeout(()=>controller.abort(),90000);
 const uncertain=writing?' Yêu cầu có thể đã được xử lý; kiểm tra dữ liệu trước khi gửi lại.':'';
 try{
   let r;try{r=await fetch(C.root+path,{method:writing?'POST':'GET',credentials:'same-origin',signal:controller.signal,headers:{'X-WP-Nonce':C.nonce,'Content-Type':'application/json'},...(writing?{body:JSON.stringify(body)}:{})});}
   catch(e){throw Error((controller.signal.aborted?'Máy chủ phản hồi quá lâu.':'Không kết nối được CRM. Kiểm tra mạng và thử tải lại.')+uncertain);}
   const nonce=r.headers?.get('X-WP-Nonce');if(nonce)C.nonce=nonce;
   let d;try{d=await r.json();}catch(e){throw Error((controller.signal.aborted?'Máy chủ phản hồi quá lâu.':r.status===401||r.status===403?'Không được cấp quyền truy cập CRM. Kiểm tra phiên đăng nhập.':`Máy chủ trả phản hồi không hợp lệ${r.status?' (HTTP '+r.status+')':''}.`)+uncertain);}
   if(d?.code==='rest_cookie_invalid_nonce')throw Error('Phiên CRM đã hết hạn. Sao lưu nội dung đang nhập nếu cần, rồi tải lại trang để tiếp tục.');
   if(!r.ok&&path==='orders/save'&&d?.message==='Cần nhập lý do sửa đơn hoàn thành.'&&!body.edit_reason){
     const reason=prompt(d.message)?.trim();if(reason)return api(path,{...body,edit_reason:reason});
   }
   if(!r.ok)throw Error((d?.message||'Máy chủ từ chối yêu cầu'+(r.status?' (HTTP '+r.status+')':'')+'.')+(r.status>=500?uncertain:''));
   if(!d||typeof d!=='object')throw Error('Máy chủ trả dữ liệu CRM không hợp lệ.'+uncertain);
   return d;
 }finally{clearTimeout(timer);}
}
async function load(){root.classList.add('loading135');try{const d=await api('state');
while(d.truncated){
 const before=d.products.at(-1)?.id;
 if(!before)throw Error('Không xác định được trang sản phẩm.');
 const page=await api('state?before='+before);
 if(page.config_revision!==d.config_revision||page.products.some(p=>+p.id>=+before))throw Error('Danh mục đã thay đổi. Hãy tải lại.');
 d.products.push(...page.products);
 for(const k of ['specs','pics','costs','costLocks','linkMap'])if(page[k])d[k]={...d[k],...page[k]};
 d.truncated=page.truncated
}
Object.assign(state,d);scan();if(window.VLCRMOrders)await window.VLCRMOrders.load();const loadedIds=new Set(state.products.map(p=>p.id));state.selected=state.selected.filter(id=>loadedIds.has(id));state.woo={sites:[],revision:'',...await api('woo')};state.err='';}catch(e){state.err=e.message;shell();throw e;}finally{root.classList.remove('loading135')}}
function download(name,text){const u=URL.createObjectURL(new Blob(['\uFEFF'+text],{type:'text/csv;charset=utf-8'}));const a=document.createElement('a');a.href=u;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(u),500);}
function csv(rows){return rows.map(r=>r.map(v=>'"'+String(v??'').replace(/^[=+@\-]/,"'$&").replace(/"/g,'""')+'"').join(',')).join('\r\n');}
let section='category',currentCat='';
const svg=(path,fill='none')=>'<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" fill="'+fill+'"><path d="'+path+'"/></svg>';
const star=on=>svg('M12 2l3 6.4 7 1-5 5 1.2 7-6.2-3.3-6.2 3.3 1.2-7-5-5 7-1z',on?'#ffbd24':'none');
const kicons={all:'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5M12 12v10',available:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M7 12l3 3 7-7',out:'M3 7l9-5 9 5v8M3 7v10l9 5M3 7l9 5 9-5M12 12v10M16 16l6 6M22 16l-6 6',review:'M12 3L2 21h20zM12 9v5m0 3v.1',clock:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0M12 6v6l4 2'};
const fallback=()=>'<span class="no-photo">'+svg('M3 4h18v16H3zM3 16l5-5 4 4 3-3 6 6M17 8a1 1 0 1 1-2 0 1 1 0 1 1 2 0')+'</span>';
root.addEventListener('error',e=>{if(e.target.matches?.('.nv-pic img'))e.target.outerHTML=fallback()},true);
function profile(id){
 if(state.profiles?.[id])return state.profiles[id];
 const n=termName(id)||'';
 const list=/ắc quy/i.test(n)?['capacity_ah:Dung lượng:Ah','voltage:Điện áp:V','model:Model','pole:Vị trí cọc','technology:Công nghệ']:/dầu/i.test(n)?['volume_l:Dung tích:L','viscosity:Độ nhớt','series:Dòng sản phẩm','standard:Tiêu chuẩn']:/săm|yếm/i.test(n)?['size:Kích thước','rim:Vành:inch','construction:Loại bố',...(/săm/i.test(n)?['valve:Mã van']:[])]:/lốp/i.test(n)?['size:Kích thước','rim:Vành:inch','tread:Mã gai','pr:Số lớp bố','load:Chỉ số tải','speed:Tốc độ','features:Đặc tính']:[];
 const fields=[...list,'origin:Xuất xứ'].map(s=>{const [key,name,unit='']=s.split(':');return {key,name,unit,type:unit?'number':'text',filter:true,choices:[]}});
 return {fields,brands:[],main:list.length?fields[0].key:''};
}
const nativeKeys=['size','tread','pr','origin','speed','load'];
function specValue(p,f){
 const v=rawSpec(p,f.key)|| (f.key==='rim'?String(p.size).match(/(?:R|-)(\d{2})/i)?.[1]:'');
 return v?String(v)+(f.unit?' '+f.unit:''):'';
}
function summarySpec(p){
 const a=profile(p.category_id),f=a.fields.find(x=>x.key===a.main);if(f&&!a.fields.some(x=>x.key==='size'))return esc(specValue(p,f)||'—')+'<small>'+esc(a.fields.filter(x=>x.key!==a.main).map(x=>specValue(p,x)).filter(Boolean).slice(0,2).join(' · '))+'</small>';
 return esc((f&&specValue(p,f))||p.size||'—')+'<small>'+esc([p.tread,p.pr?String(p.pr).replace(/PR$/i,'')+'PR':''].filter(Boolean).join(' · '))+'</small>';
}
function specForm(p,id){
 const a=profile(id);
 if(!id)return '';
 return a.fields.filter(f=>!nativeKeys.includes(f.key)).map(f=>{
 const v=p._draft?.[id]?.[f.key]??(p.category_id===id?p["attr_"+f.key]:null)??state.specs?.[p.id]?.[id]?.[f.key]??dims(p.size)[f.key]??'';
 return '<label class="vc-field"><span>'+esc(f.name+' '+f.unit)+'</span>'+(f.type==='select'?'<select name="attr_'+esc(f.key)+'">'+opt('','Chưa chọn',v)+f.choices.map(c=>opt(c,c,v)).join('')+'</select>':'<input name="attr_'+esc(f.key)+'" type="'+(f.type==='number'?'number" step="any':'text')+'" value="'+esc(v)+'">')+'</label>';
 }).join('');
}
function bindSpecs(){
 const f=root.querySelector('#vc-product-form');if(!f)return;
 const cat=f.elements.category_id,brand=f.elements.brand_id,p=state.modal.product;
 function apply(){
 const a=profile(cat.value),keys=a.fields.map(x=>x.key);
 for(const key of nativeKeys){
 const el=f.elements.namedItem(key),wrap=el.closest('label');
 wrap.hidden=!!cat.value&&!keys.includes(key);
 const field=a.fields.find(x=>x.key===key);if(field)wrap.querySelector('span').textContent=field.name;
 }
 f.querySelector('.nv-tire-help').hidden=!!cat.value&&!keys.includes('tread');
 f.querySelector('[data-action=suggest]').textContent='Gợi ý SKU';
 f.querySelector('[data-action=suggest]').nextElementSibling.hidden=!keys.includes('tread');
 if(cat.value!==p.category_id&&a.brands.length&&!a.brands.includes(brand.value))brand.value='';
 
 for(const o of brand.options)o.hidden=!!(o.value&&a.brands.length&&!a.brands.includes(o.value)&&!o.selected);
 f.querySelector('.nv-fields').innerHTML=specForm(p,cat.value);
 const hints={name:'Michelin 205/55R16 Primacy 4',sku:'MC-20555R16-PRIMACY4',size:'205/55R16',tread:'ES31, KC53',pr:'8, 10, 12',load:'91, 104/101',speed:'T, H, V, W',origin:'Việt Nam, Thái Lan',rim:'16',ratio:'55',width_mm:'205',capacity_ah:'60',voltage:'12',volume_l:'4',viscosity:'5W-30',private_cost:'1200000',dealer_price:'1300000',retail_price:'1450000',qty:'12'};
 for(const el of f.querySelectorAll('input[name]:not([type=checkbox])')){
 const key=el.name.replace(/^attr_/,''),field=a.fields.find(x=>x.key===key),hint=field?.example||hints[key];
 if(hint)el.placeholder='VD: '+hint;else if(field)el.placeholder='Nhập '+field.name.toLowerCase()
 }
 }
 f.elements.size.addEventListener('input',()=>{const d=dims(f.elements.size.value);for(const k of ['rim','ratio','width_mm']){const el=f.elements.namedItem('attr_'+k);if(el)el.value=d[k]||''}});
 let prev=cat.value;
 cat.addEventListener('change',()=>{p._draft??={};p._draft[prev]=Object.fromEntries(Array.from(f.querySelectorAll('[name^=attr_]'),x=>[x.name.slice(5),x.value]));prev=cat.value;apply()});apply()
}
function fieldRow(f={}){
 const fixed=nativeKeys.includes(f.key);
 return `<div class="spec-row"><input type="radio" title="Quy cách chính" name="main" ${f.main?'checked':''}><input required placeholder="Tên thuộc tính" aria-label="Tên" value="${esc(f.name||'')}"><input required pattern="[a-z][a-z0-9_]{0,39}" placeholder="ma_thuoc_tinh" aria-label="Mã" ${f.key?'readonly':''} value="${esc(f.key||'')}"><select aria-label="Kiểu" ${fixed?'disabled':''}>${['text','number','select'].map((t,i)=>opt(t,['Văn bản','Số','Danh sách'][i],f.type)).join('')}</select><input aria-label="Đơn vị" placeholder="Đơn vị" value="${esc(f.unit||'')}"><input aria-label="Giá trị" class="spec-choices" ${f.type==='select'?'':'disabled'} placeholder="${f.type==='select'?'A; B; C':'—'}" value="${esc((f.choices||[]).join('; '))}"><input placeholder="Mã cha" aria-label="Mã cha" value="${esc(f.parent||'')}"><input type="checkbox" title="Cho phép lọc" ${f.filter!==false?'checked':''}><button type="button" data-up title="Đưa lên">↑</button><button type="button" data-remove title="Bỏ khỏi bộ">×</button><input class="example134" aria-label="Ví dụ nhập liệu" placeholder="Ví dụ nhập liệu" value="${esc(f.example||'')}"></div>`
}
function profiles(){
 const cats=state.terms.filter(t=>t.type==='category');
 if(!cats.length)return empty('Chưa có danh mục','Thêm danh mục trước.');
 if(!cats.some(t=>t.id===currentCat))currentCat=cats[0].id;
 const a=profile(currentCat);
 return `<article class="vc-card vc-pad"><h2>Bộ thuộc tính</h2><select id="spec-cat" aria-label="Chọn danh mục">${cats.map(t=>opt(t.id,t.name,currentCat)).join('')}</select><p>${state.profiles?.[currentCat]&&!a.template?'Đã cấu hình':'Bộ mẫu đang áp dụng · Lưu để tùy chỉnh.'}</p><form id="spec-config"><fieldset ${C.canEdit?'':'disabled'}><legend>Thương hiệu · Không chọn để dùng tất cả</legend>${state.terms.filter(t=>t.type==='brand').map(t=>'<label><input type="checkbox" name="brand" value="'+esc(t.id)+'" '+(a.brands.includes(t.id)?'checked':'')+'>'+esc(t.name)+'</label>').join(' ')}<p><select id="copySpec"><option value="">Sao chép bộ thuộc tính từ…</option>${cats.filter(t=>t.id!==currentCat).map(t=>opt(t.id,t.name,'')).join('')}</select> <button type="button" class="vc-btn" data-clone>Nạp bản sao</button></p><p>Chọn ô tròn để đặt Quy cách chính. Dùng dấu ; để tách các giá trị danh sách. Ô vuông cho phép lọc.</p><div class="spec-wrap"><div class="spec-row"><span></span><b>Tên</b><b>Mã cố định</b><b>Kiểu</b><b>Đơn vị</b><b>Giá trị</b><b>Phụ thuộc</b><b>Lọc</b></div><div id="spec-list">${a.fields.map(f=>fieldRow({...f,main:f.key===a.main})).join('')}</div></div><p><button type="button" class="vc-btn" data-add-spec>+ Thuộc tính</button> <button class="vc-btn primary">Lưu bộ thuộc tính</button></p></fieldset></form></article>`
}
root.addEventListener('change',e=>{if(e.target.matches('.spec-row select')){const x=e.target.closest('.spec-row').querySelector('.spec-choices');x.disabled=e.target.value!=='select';x.placeholder=x.disabled?'—':'A; B; C'}
 if(e.target.id==='spec-cat'){currentCat=e.target.value;shell()}});
root.addEventListener('click',e=>{
 const b=e.target,r=b.closest('.spec-row');
 if(b.matches('[data-clone]')){const id=root.querySelector('#copySpec').value;if(id&&confirm('Thay bản đang sửa bằng bộ mẫu đã chọn? Chưa ghi vào CRM.')){const a=profile(id);root.querySelector('#spec-list').innerHTML=a.fields.map(f=>fieldRow({...f,main:a.main===f.key})).join('')}}
 if(b.matches('[data-add-spec]'))root.querySelector('#spec-list').insertAdjacentHTML('beforeend',fieldRow());
 if(b.matches('[data-remove]'))r.remove();
 if(b.matches('[data-up]')&&r.previousElementSibling)r.parentNode.insertBefore(r,r.previousElementSibling);
});
root.addEventListener('submit',e=>{
 if(e.target.id!=='spec-config')return;
 e.preventDefault();const form=e.target;
 let main='';
 const fields=[...form.querySelectorAll('#spec-list .spec-row')].map(r=>{
 const [radio,n,k,t,u,v,parent,l]=r.querySelectorAll('input,select');
 if(radio.checked)main=k.value;
 return {parent:parent.value.trim(),name:n.value,example:r.querySelector('.example134').value,key:k.value,type:t.value,unit:u.value,choices:v.value.split(';').map(s=>s.trim()).filter(Boolean),filter:l.checked}
 });
 task(async()=>{const res=await api('profiles',{category:currentCat,revision:state.config_revision,brands:new FormData(form).getAll('brand'),fields,main});Object.assign(state,res);shell();toast('Đã lưu bộ thuộc tính')})
});

function dims(size){
 const m=String(size||'').toUpperCase().replace(/\s/g,'').match(/^(?:LT)?(?:(\d{3})\/(\d{2})|\d{3}|\d{1,2}\.\d{2})(?:ZR|R|-)(\d{2})(?:C|LT)?$/);
 return m?{rim:m[3],width_mm:m[1]||'',ratio:m[2]||''}:{}
}
function rawSpec(p,key){
 return nativeKeys.includes(key)?String(p[key]??''):String(state.specs?.[p.id]?.[p.category_id]?.[key]||dims(p.size)[key]||'')
}
function issues(p){
 const a=[],cost=state.costs?.[p.id];
 if(p.retail_price==null||C.canEdit&&p.dealer_price==null)a.push('Thiếu giá');
 if(C.canEdit&&p.dealer_price!=null&&p.retail_price!=null&&p.dealer_price>p.retail_price)a.push('Đại lý cao hơn bán lẻ');
 if(cost!=null&&p.retail_price!=null&&cost>p.retail_price)a.push('Giá nhập cao hơn bán lẻ');
 if(!p.category_id)a.push('Chưa phân loại');
 if(!p.primary_source_id)a.push('Thiếu nguồn');
 if(p.stock_mode==='unknown')a.push('Chưa rõ kho');
 if(!p.sku||dupes.has(p.sku.trim().toUpperCase()))a.push('Kiểm tra SKU');
 return a;
}
let dupes=new Set();
function scan(){
 const seen=new Set();dupes.clear();
 for(const p of state.products){const k=String(p.sku||'').trim().toUpperCase();if(seen.has(k))dupes.add(k);seen.add(k)}
}
function infer133(){
 const list=[];
 for(const p of filtered()){
 const fields=profile(p.category_id).fields;
 const out=Object.entries(dims(p.size)).filter(([k,v])=>v&&fields.some(f=>f.key===k)&&!(state.specs?.[p.id]?.[p.category_id]?.[k]??'').toString());
 if(out.length)list.push({p,label:out.map(([k,v])=>({width_mm:'Rộng (mm)',ratio:'Tỷ lệ (%)',rim:'Vành (inch)'})[k]+': '+v).join(' · ')});
 if(list.length===100)break;
 }
 if(!list.length)return toast('Không có trường trống phù hợp trong kết quả lọc.');
 nvDialog('Bổ sung thông số theo size','<p>Chỉ điền trường trống. Tối đa 100 sản phẩm mỗi lần.</p><div class="infer133">'+list.map(({p,label})=>'<label><input type="checkbox" name="pick" checked value="'+p.id+'"><span>'+esc(p.sku)+' · '+esc(p.size)+'<small>'+esc(label)+'</small></span></label>').join('')+'</div>',async v=>{
 const items=list.filter(({p})=>v.getAll('pick').includes(String(p.id))).map(({p})=>({id:p.id,version:p.version}));
 if(!items.length)throw Error('Chọn sản phẩm cần cập nhật.');
 const r=await api('specs/fill',{items,revision:state.config_revision,confirm:true});await load();invalidateSync();toast('Đã bổ sung '+r.count+' sản phẩm')
 });
}
function auditPanel(){
 const counts=new Map();
 for(const p of state.products)for(const n of issues(p))counts.set(n,(counts.get(n)||0)+1);
 return '<details class="audit133"><summary>Kiểm tra dữ liệu · '+state.products.filter(needsReview).length+' sản phẩm</summary><p>'+[...counts].map(([n,v])=>nv('issue',esc(n)+' · '+v,n,extra.issue===n)).join(' ')+(C.canEdit?nv('infer','Xem trước bổ sung thông số'):'')+'</p><small>Mỗi sản phẩm có thể có nhiều cảnh báo. Chọn một nhóm để xem danh sách.</small></details>'
}
function cascades(f){
 const box=f.querySelector('.facets'),cat=f.elements.facCat;
 let picked=structuredClone(extra.facets||{});
 const queries=new Map();
 const group=(title,els,open=false)=>{
 const d=document.createElement('details');d.className='group135';d.open=open;
 const summary=document.createElement('summary');summary.textContent=title;d.append(summary);
 els[0].before(d);d.append(...els)
 };
 const wrap=k=>f.elements.namedItem(k).closest('label');
 group('Thuộc tính sản phẩm',[box],true);
 group('Kho và kinh doanh',[wrap('active'),wrap('mode')],!!(extra.active||extra.mode));
 group('Nguồn và WooCommerce',[wrap('source'),wrap('link')],!!(extra.source||extra.link));
 const prices=Array.from(f.querySelectorAll('input[type=number]'));
 group('Khoảng giá (₫)',prices.map(el=>el.closest('label')),prices.some(el=>el.value));
 const count=f.querySelector('.fac-count');count.setAttribute('aria-live','polite');f.querySelector('footer').prepend(count);
 const narrow=(input)=>{queries.set(input.dataset.find,input.value);for(const el of input.parentElement.querySelectorAll('.choice135'))el.hidden=!el.textContent.toLowerCase().includes(input.value.toLowerCase().trim())};
 box.oninput=e=>{if(e.target.hasAttribute('data-find'))narrow(e.target)};
 
 function draw(){
 const list=filtered({...extra,...Object.fromEntries(new FormData(f)),categories:[],brand:[],facets:{},sort:''},cat.value);
 const opened=new Set([...box.querySelectorAll('details[open]')].map(d=>d.dataset.field));
 const scrolls=new Map([...box.querySelectorAll('.choices135')].map(d=>[d.parentElement.dataset.field,d.scrollTop]));
 const defs=[...new Map((cat.value?profile(cat.value).fields:[...state.terms.filter(t=>t.type==='category').flatMap(t=>profile(t.id).fields),...nativeKeys.map((key,i)=>({key,name:['Kích thước','Mã gai','PR','Xuất xứ','Tốc độ','Chỉ số tải'][i],filter:true})).filter(x=>!state.terms.some(t=>t.type==='category'&&profile(t.id).fields.some(y=>y.key===x.key)))]).filter(x=>x.filter!==false).map(x=>[x.key,x])).values()];
 const keys=new Set(defs.map(x=>x.key));
 const sorted=[],done=new Set();
 function add(x){if(!x||done.has(x.key))return;done.add(x.key);if(keys.has(x.parent))add(defs.find(y=>y.key===x.parent));sorted.push(x)}
 defs.filter(x=>x.key==='rim').forEach(add);defs.forEach(add);
 for(const k of Object.keys(picked))if(!keys.has(k))delete picked[k];
 const brands=f.querySelector('.nv-brands');
 const chosen=Array.from(brands.querySelectorAll(':checked'),el=>el.value);
 const fits=(p,skip)=>Object.entries(picked).every(([k,v])=>k===skip||!v||[].concat(v).includes(rawSpec(p,k)));
 const allowed=new Set(list.filter(p=>fits(p)).map(p=>p.brand));
 for(const el of brands.querySelectorAll('.brand-row')){
 const input=el.querySelector('input');el.querySelector('small').textContent=' ('+list.filter(p=>p.brand===input.value&&fits(p)).length+')';
 el.hidden=(!allowed.has(input.value)&&!input.checked&&(Object.keys(picked).length>0||cat.value&&!profile(cat.value).brands.some(id=>termName(id)===input.value)))||!input.value.toLowerCase().includes(f.querySelector('[type=search]').value.toLowerCase())
 }
 const rows=list.filter(p=>!chosen.length||chosen.includes(p.brand));
 box.innerHTML=sorted.map(x=>{
 const opts=new Map();
 for(const p of rows)if(fits(p,x.key)){const val=rawSpec(p,x.key);if(val)opts.set(val,(opts.get(val)||0)+1)}
 const selected=[].concat(picked[x.key]||[]);
 for(const v of selected)if(!opts.has(v))opts.set(v,0);
 const key=esc(x.key),name=esc(x.name);
 const options=[...opts].sort(([a],[b])=>a.localeCompare(b,'vi',{numeric:true})).map(([v,n])=>
 '<div class="choice135"><input type="checkbox" data-facet="'+key+'" value="'+esc(v)+'" aria-label="'+name+': '+esc(v)+'" '+(selected.includes(v)?'checked':'')+'><span>'+esc(v)+(x.unit?' '+esc(x.unit):'')+'</span><small>'+n+'</small></div>').join('');
 if(!opts.size)return '<div class="empty135" data-empty="'+key+'">'+name+' · Chưa có dữ liệu</div>';
 return '<details class="facet135" data-field="'+key+'" '+(opened.has(x.key)?'open':'')+'><summary>'+name+'<small>'+esc(selected.join(', ')||'Tất cả')+'</small></summary><input type="search" data-find="'+key+'" placeholder="Tìm '+name+'" value="'+esc(queries.get(x.key)||'')+'"><div class="choices135">'+options+'</div></details>'
 }).join('');
 for(const input of box.querySelectorAll('[data-find]')){if(input.value)narrow(input);input.nextElementSibling.scrollTop=scrolls.get(input.dataset.find)||0}
 count.textContent=rows.filter(p=>fits(p)).length+' sản phẩm';
  f.readPicked=()=>({...picked});
 }
 f.addEventListener('change',e=>{
 if(e.target===cat){queries.clear();f.querySelector('[type=search]').value='';picked={};f.querySelectorAll('[name=brand]').forEach(i=>i.checked=false)}
 else if(e.target.dataset.facet){
 const k=e.target.dataset.facet,values=new Set([].concat(picked[k]||[]));
 if(e.target.checked)values.add(e.target.value);else values.delete(e.target.value);
 if(values.size)picked[k]=[...values];else delete picked[k]
 }else if(e.target.type==='search')return;
 draw()
 });
 f.querySelector('[type=search]').oninput=draw;
 for(const el of prices)el.oninput=draw;
  f.querySelector('[data-clear-spec]').onclick=()=>{picked={};queries.clear();cat.value='';f.querySelector('[type=search]').value='';f.querySelectorAll('[name=brand]').forEach(i=>i.checked=false);draw()};
 draw()
}
function mapDialog(kind){
 const woo=kind==='woo',targets=woo?state.woo.sites:state.sources;
 if(!targets.length)return toast('Hãy tạo nguồn hoặc kết nối trước.',true);
 const cats=state.terms.filter(t=>t.type==='category');
 if(!cats.length)return toast('Cần tạo danh mục trước.',true);
 const f=nvDialog(woo?'Ánh xạ WooCommerce':'Ánh xạ Excel / Google Sheets',
 '<label>'+(woo?'Website':'Nguồn')+'<select name="target">'+targets.map(t=>opt(t.id,t.name,state.wooSite)).join('')+'</select></label><label>Danh mục<select name="cat">'+cats.map(t=>opt(t.id,t.name,currentCat)).join('')+'</select></label><p>'+(woo?'Điền tên thuộc tính riêng trên web. Bỏ trống để không ánh xạ. Với cấu hình có ánh xạ, chỉ gửi các trường đã chọn, giữ thuộc tính toàn cục và biến thể. ID danh mục đặt trong cấu hình website.':'Nhập đúng tiêu đề cột. Trường cơ bản để trống sẽ nhận diện tự động. Một nguồn dùng một bộ ánh xạ theo danh mục mặc định. Xóa nội dung và áp dụng để bỏ ánh xạ.')+'</p><div class="map133"></div>',
 async data=>{
 const map=Object.fromEntries([...data].filter(([k])=>k.startsWith('col:')).map(([k,v])=>[k.slice(4),v.trim()]));
 const result=await api('mapping',{channel:kind,id:data.get('target'),category:data.get('cat'),map,revision:state.config_revision});
 Object.assign(state,result);state.preview=null;invalidateSync();toast('Đã lưu ánh xạ. Xem trước lại trước khi đồng bộ.')
 });
 f.parentElement.classList.add('nv-drawer');
 const target=f.elements.target,cat=f.elements.cat;
 function render(){
 const entries=woo?{brand:'Thương hiệu'}:{sku:'SKU',name:'Tên sản phẩm',brand:'Hãng',category:'Danh mục',dealer_price:'Giá đại lý',retail_price:'Giá Freeship',...(C.canCost?{cost:'Giá nhập'}:{}),qty:'Số lượng tồn',status:'Tình trạng',note:'Ghi chú',application_ref:'Ứng dụng tham khảo'};
 for(const a of profile(cat.value).fields)entries[nativeKeys.includes(a.key)?a.key:'attr_'+a.key]=a.name;
 const saved=state.connections?.[kind]?.[target.value]?.[cat.value]||{};
 f.querySelector('.map133').innerHTML=Object.entries(entries).map(([k,n])=>'<label>'+esc(n)+'<input name="col:'+esc(k)+'" placeholder="'+esc(woo?'Tên trên web':n)+'" value="'+esc(saved[k]||'')+'"></label>').join('')
 }
 target.onchange=()=>{if(!woo){const c=targets.find(t=>t.id===target.value)?.default_category_id||Object.keys(state.connections?.source?.[target.value]||{})[0];if(c)cat.value=c}render()};cat.onchange=render;target.onchange()
}
function skuSuggestion(){
 const f=root.querySelector('#vc-product-form'),e=f.elements,cat=termName(e.category_id.value)||'';
 const brand=state.terms.find(t=>t.id===e.brand_id.value);
 const clean=s=>String(s||'').toUpperCase().replace(/[^A-Z0-9]/g,'');
 const size=clean(e.size.value.toUpperCase().replace(/ZR/g,'R')),code=brand?.code||({MICHELIN:'MC',BRIDGESTONE:'BST'})[brand?.name.toUpperCase()];
 const a=profile(e.category_id.value);
 const main=e.namedItem('attr_'+a.main)?.value;
 const tail=/săm/i.test(cat)?'SAM':/yếm/i.test(cat)?'YEM':clean(e.tread.value);
 const model=clean(e.namedItem('attr_model')?.value||e.namedItem('attr_series')?.value);
 const parts=a.fields.some(x=>x.key==='size')?[size,tail]:[model||clean(main),model&&main!==e.namedItem('attr_model')?.value?clean(main):''].filter(Boolean);
 if(!code||!parts.length||parts.some(x=>!x))return toast('Chọn thương hiệu có tiền tố và điền đủ quy cách, mã gai hoặc model.',true);
 let sku=[code,...parts].join('-');
 const used=()=>state.products.some(x=>x.id!==state.modal.product.id&&x.sku===sku);
 if(used()&&/\d/.test(e.pr.value)&&/lốp/i.test(cat))sku+='-'+e.pr.value.replace(/[^0-9]/g,'');
 if(used())return toast('SKU đã có. Kiểm tra quy cách trước khi tạo thêm.',true);
 e.sku.value=sku
}

const prefKey='vlcrm131:'+C.root+':'+C.userId;
let prefs={favorites:[],hidden:[],grid:false},extra={};
try{Object.assign(prefs,JSON.parse(localStorage.getItem(prefKey)||'{}'))}catch{}
function remember(){try{localStorage.setItem(prefKey,JSON.stringify(prefs))}catch{toast('Không lưu được tùy chọn trình duyệt.',true)}}
const nv=(a,t,id='',on=false)=>`<button type="button" class="nv-btn${on?' on':''}" data-nv="${a}" data-key="${esc(String(id))}">${t}</button>`;
function nvTabs(){
 if(!['products','catalog','import'].includes(state.page))return '';
 return '<nav class="nv-tabs">'+nv('list','Danh sách','',state.page==='products'&&!proposalState.open)+(C.canEdit?nv('pending','Chờ duyệt','',state.page==='products'&&proposalState.open):'')+[['category','Danh mục'],['brand','Thương hiệu'],['profile','Thuộc tính']].map(([id,n])=>nv('catalog',n,id,state.page==='catalog'&&section===id)).join('')+(C.canImport?nv('import','Nhập dữ liệu','',state.page==='import'):'')+'</nav>'
}
const linksFor=p=>(state.linkMap?.[p.id]||[]).filter(l=>state.woo.sites.some(s=>s.id===l.site_id));
function linkStatus(p){const ls=linksFor(p);return ls.some(l=>l.status!=='linked')?'Cần kiểm tra':ls.length?'Đã liên kết':'Chưa liên kết'}
function filtered(x=extra,category=state.category){
 let rows=baseFiltered(category);if(state.page!=='products')return rows;
 const within=(v,l,h)=>(!l&&!h)||(v!=null&&v!==''&&(!l||+v>=+l)&&(!h||+v<=+h));rows=rows.filter(p=>within(state.costs?.[p.id],x.costMin,x.costMax)&&within(p.dealer_price,x.dealerMin,x.dealerMax)&&(!x.issue||issues(p).includes(x.issue))&&Object.entries(x.facets||{}).every(([k,v])=>[].concat(v).includes(rawSpec(p,k)))&&(!x.categories?.length||x.categories.includes(p.category_id))&&(!x.star||prefs.favorites.includes(p.id))&&(!x.brand?.length||x.brand.includes(p.brand))&&(!x.source||x.source===(p.primary_source_id||'-'))&&(!x.mode||p.stock_mode===x.mode)&&(!x.active||!!p.active===(x.active==='yes'))&&(!x.from||p.retail_price!=null&&p.retail_price>=+x.from)&&(!x.to||p.retail_price!=null&&p.retail_price<=+x.to)&&(!x.link||linkStatus(p)===x.link)&&['size','pr','tread'].every(k=>!x[k]||String(p[k]||'').toUpperCase().includes(x[k].trim().toUpperCase())));
 if(x.sort==='name')rows.sort((a,b)=>a.name.localeCompare(b.name,'vi',{numeric:true}));
 if(['asc','desc'].includes(x.sort))rows.sort((a,b)=>a.retail_price==null?Number(b.retail_price!=null):b.retail_price==null?-1:(a.retail_price-b.retail_price)*(x.sort==='asc'?1:-1));
 return rows
}
const cols=['Sản phẩm / SKU','Quy cách','Giá đại lý','Giá Freeship','Tồn kho','Nguồn chính','WooCommerce',...(C.canCost?['Giá nhập']:[])];
const visible=i=>(i!==7||C.canCost&&prefs.costVisible)&&(i!==2||C.canEdit)&&!prefs.hidden.includes(i);
const opt=(v,t,x)=>`<option value="${esc(String(v))}" ${x===v?'selected':''}>${esc(t)}</option>`;
function navyList(){
 const rows=filtered(),max=Math.max(1,Math.ceil(rows.length/state.limit));state.pageNo=Math.min(state.pageNo,max);
 const slice=rows.slice((state.pageNo-1)*state.limit,state.pageNo*state.limit);
 const groups=[['','Tất cả'],...state.terms.filter(t=>t.type==='category').map(t=>[t.id,t.name]),['__none','Chưa phân loại']];
 const categories=groups.map(([id,n])=>nv('cat',esc(n)+' · '+state.products.filter(p=>!id||(id==='__none'?!p.category_id:p.category_id===id)).length,id,!id?!state.category:id===state.category)).join('');
 const cards=slice.map(p=>{
 const price=k=>`${p[k]==null?'—':money(p[k])}${p.price_override?' 🔒':''}${C.canEdit?nv(k,'✎',p.id):''}`;
 const pic=state.pics?.[p.id];
 const photo=pic?`<img loading="lazy" src="${esc(pic)}" alt="">`:fallback();
 const ls=linksFor(p);
 const cells=[`<div class="nv-line">${(C.canEdit||C.canOrders)?`<input type="checkbox" aria-label="Chọn ${esc(p.sku)}" data-select-product="${p.id}" ${state.selected.includes(p.id)?'checked':''}>`:''}<button class="nv-pic" type="button" data-nv="photo" data-key="${p.id}" title="Ảnh sản phẩm">${photo}</button><div><button class="nv-name" data-action="edit" data-id="${p.id}">${esc(p.name)}</button><small>${esc(p.sku)} ${nv('copy','⧉',p.id)} ${nv('fav',star(prefs.favorites.includes(p.id)),p.id,prefs.favorites.includes(p.id))}</small><small>${esc(p.brand)} · ${esc(termName(p.category_id)||'Chưa phân loại')}${p.active?'':' · Ngừng bán'} ${nv('quote','Báo giá',p.id)}</small></div></div>`,summarySpec(p),C.canEdit?price('dealer_price'):'','<b>'+price('retail_price')+'</b>',badge(p)+(p.stock_override?' 🔒':'')+(C.canEdit?nv('stock','✎',p.id):''),esc(sourceName(p.primary_source_id)||'Chưa gán')+(p.price_override||p.stock_override||p.application_override?'<small>Chỉnh riêng</small>':''),nv('links',linkStatus(p)+(ls.length?' · '+ls.length:''),p.id),...(C.canCost?[state.costs?.[p.id]==null?'—':money(state.costs[p.id])]:[])];
 return '<tr class="'+(state.selected.includes(p.id)?'vc-selected-row':'')+'">'+cells.map((v,i)=>visible(i)?'<td data-label="'+cols[i]+'">'+v+'</td>':'').join('')+'</tr>';
 }).join('');
 const grid=prefs.grid;
 const labels={team:'Tài khoản',costMin:'Nhập từ',costMax:'Nhập đến',dealerMin:'Đại lý từ',dealerMax:'Đại lý đến',issue:'Kiểm tra',categories:'Danh mục',source:'Nguồn',brand:'Hãng',mode:'Kho',active:'Kinh doanh',from:'Từ',to:'Đến',link:'Woo',size:'Size',tread:'Gai',pr:'PR'};
 return `<article class="vc-card navy">${auditPanel()}<div class="nv-cats">${categories}</div>
 <div class="nv-tools"><input type="search" id="vc-query" aria-label="Tìm sản phẩm" placeholder="Tìm SKU, tên, size, mã gai…" value="${esc(state.query)}">
 <select id="vc-filter" aria-label="Trạng thái">${[['all','Tất cả trạng thái'],['review','Cần chú ý'],['available','Còn hàng'],['out','Hết hàng'],['missing_price','Chưa đủ giá'],['override','Có chỉnh riêng'],['unknown','Chưa xác định kho'],['no_source','Chưa gán nguồn']].map(([k,t])=>opt(k,t,state.filter)).join('')}</select>
 ${nv('filter','Bộ lọc +')}${nv('presets','Bộ lọc đã lưu')}${nv('stars','★ Yêu thích','',extra.star)}
 <select id="nv-sort" aria-label="Sắp xếp">${[['','Mới thêm'],['name','Tên A–Z'],['asc','Giá tăng'],['desc','Giá giảm']].map(([k,t])=>opt(k,t,extra.sort)).join('')}</select>
 ${nv('columns','Chọn cột')}${nv('grid',grid?'☰ Bảng':'▦ Thẻ')}${btn('Xuất CSV','export')}${nv('reset','Xóa lọc')}</div>
 <div>${Object.entries(extra.facets||{}).flatMap(([k,v])=>[].concat(v).map((val,i)=>nv('clearfacet',esc((profile(state.category).fields.find(x=>x.key===k)?.name||state.terms.filter(t=>t.type==='category').flatMap(t=>profile(t.id).fields).find(x=>x.key===k)?.name||k)+': '+val)+' ×',k+':'+i,true))).join('')}${(extra.brand||[]).map((v,i)=>nv('removebrand','Hãng: '+esc(v)+' ×',String(i),true)).join('')}${Object.keys(labels).filter(k=>k!=='brand'&&extra[k]?.length).map(k=>nv('unset',labels[k]+': '+esc(String(k==='categories'?extra.categories.map(termName).join(', '):k==='source'?sourceName(extra[k])||'Chưa gán':extra[k]))+' ×',k,true)).join('')}</div>
 ${state.selected.length?`<div class="nv-selected"><strong>Đã chọn ${state.selected.length}</strong>${C.canOrders?nv('order','+ Tạo đơn'):''}${C.canEdit?'<details><summary>Gán dữ liệu</summary>'+bulkToolbar()+'</details>':''}${C.canImport?syncToolbar():btn('Bỏ chọn','clear-selection')}</div>`:''}
 <div id="vc-product-result" class="${grid?'nv-grid':''}">${rows.length?`<table><thead><tr>${cols.map((c,i)=>visible(i)?'<th>'+(i===0&&(C.canEdit||C.canOrders)?'<input type="checkbox" id="vc-select-page" aria-label="Chọn trang"> ':'')+c+'</th>':'').join('')}</tr></thead><tbody>${cards}</tbody></table>`:empty('Không có sản phẩm','Thử xóa bộ lọc.')}</div>
 <div class="vc-table-footer">${rows.length} sản phẩm · Trang ${state.pageNo}/${max}<div>${btn('←','prev',false,state.pageNo===1?'disabled':'')}${btn('→','next',false,state.pageNo>=max?'disabled':'')}</div></div></article>`
}
function nvDialog(title,body,save){
 const d=document.createElement('dialog');d.className='nv-dialog';d.setAttribute('aria-label',title);root.append(d);
 d.innerHTML=`<form><h2>${esc(title)}</h2>${body}<p role="alert"></p><footer><button type="button" class="vc-btn">Đóng</button>${save?'<button class="vc-btn primary" type="submit">Áp dụng</button>':''}</footer></form>`;
 const f=d.querySelector('form');let saving=false;
 f.querySelector('footer button').onclick=()=>{if(!saving)d.close()};
 d.oncancel=e=>{if(saving)e.preventDefault()};d.onclose=()=>d.remove();
 f.onsubmit=async e=>{e.preventDefault();if(!save||saving)return;saving=true;try{await save(new FormData(f));d.close();shell()}catch(err){f.querySelector('[role=alert]').textContent=err.message}finally{saving=false}};
 d.showModal();return f
}
async function nvSave(p,patch){
 const r=await api('products',{product:{id:p.id,version:p.version,...patch}});
 if(!r.product)throw Error('Không nhận được sản phẩm đã lưu.');
 Object.assign(p,r.product);invalidateSync();toast('Đã lưu '+p.sku);
}
root.addEventListener('change',e=>{if(e.target.id==='nv-sort'){extra.sort=e.target.value;state.pageNo=1;shell()}});
root.addEventListener('click',async e=>{
 const b=e.target.closest('[data-nv]');if(!b||state.busy)return;
 const a=b.dataset.nv,k=b.dataset.key,p=state.products.find(i=>i.id===+k);
 if(a==='list'||a==='pending'){if(state.page!=='products')go('products');if(state.page!=='products')return;if(a==='pending')return task(()=>proposalLoad('pending',1));proposalState.open=false;shell();return}
 if(a==='catalog')section=k||'category';if(a==='import'||a==='catalog')return go(a);
 if(a==='infer'&&C.canEdit)return infer133();if(a==='map')return mapDialog(k);
 if(a==='issue'){extra={issue:k};state.category=state.query=state.brand='';state.filter='all'}
 if(a==='clearfacet'){
 const [field,index]=k.split(':');const values=[].concat(extra.facets[field]||[]);values.splice(+index,1);
 if(values.length)extra.facets[field]=values;else delete extra.facets[field]
 }
 if(a==='presets'){
 const saved=prefs.saved135||[];
 const form=nvDialog('Bộ lọc của tôi','<p>Lưu điều kiện đang áp dụng trên trình duyệt này.</p><input maxlength="60" placeholder="Tên bộ lọc"><button type="button" class="vc-btn primary" data-store>Lưu hiện tại</button>'+saved.map((x,i)=>'<p><button class="vc-btn" type="button" data-use="'+i+'">'+esc(x.name)+'</button> <button type="button" class="vc-btn" data-drop="'+i+'">Xóa</button></p>').join(''));
 form.onclick=e=>{
 const d=e.target.dataset;
 if('store' in d){
 const name=form.querySelector('input').value.trim();
 if(!name||saved.some(x=>x.name===name)){form.querySelector('[role=alert]').textContent='Nhập tên mới, không trùng.';return}
 prefs.saved135=[...saved,{name,query:state.query,category:state.category,filter:state.filter,extra:structuredClone(extra)}];remember()
 }else if('drop' in d){prefs.saved135=saved.filter((_,i)=>i!==+d.drop);remember()}
 else if('use' in d){
 const x=saved[d.use];extra=structuredClone(x.extra);
 if(!C.canCost){delete extra.costMin;delete extra.costMax}
 if(!C.canEdit){delete extra.dealerMin;delete extra.dealerMax}
 Object.assign(state,{query:x.query,category:x.category,filter:x.filter,pageNo:1,brand:''})
 }else return;
 form.parentElement.close();shell()
 };return
 }
 if(a==='filter'){
 const select=(key,t,choices)=>'<label>'+t+'<select name="'+key+'">'+opt('','Tất cả',extra[key])+choices.map(([v,n])=>opt(v,n,extra[key])).join('')+'</select></label>';
 const brands=[...new Set([...state.products.map(p=>p.brand),...state.terms.filter(t=>t.type==='brand'&&t.active).map(t=>t.name)].filter(Boolean))].sort();
 const f=nvDialog('Lọc sản phẩm',`<label>Danh mục<select name="facCat">${opt('','Tất cả',state.category)}${opt('__none','Chưa phân loại',state.category)}${state.terms.filter(t=>t.type==='category').map(t=>opt(t.id,t.name,state.category)).join('')}</select></label><input type="search" placeholder="Tìm thương hiệu"><div class="nv-brands">${brands.map(n=>'<div class="brand-row"><input type="checkbox" aria-label="'+esc(n)+'" name="brand" value="'+esc(n)+'" '+(extra.brand?.includes(n)?'checked':'')+'>'+esc(n)+'<small></small></div>').join('')}</div>
 <div class="facets"></div><p class="fac-count"></p><button type="button" class="vc-btn" data-clear-spec>Đặt lại thuộc tính</button>
 ${select('source','Nguồn chính',[['-','Chưa gán'],...state.sources.map(s=>[s.id,s.name])])}
 ${select('active','Kinh doanh',[['yes','Đang bán'],['no','Ngừng bán']])}
 ${select('mode','Quản lý kho',[['available','Còn, chưa rõ SL'],['quantity','Theo số lượng'],['out','Hết hàng'],['unknown','Chưa xác định']])}
 ${select('link','WooCommerce',['Đã liên kết','Chưa liên kết','Cần kiểm tra'].map(x=>[x,x]))}
 ${Object.entries({...(C.canCost?{costMin:'Giá nhập từ',costMax:'Đến'}:{}),...(C.canEdit?{dealerMin:'Giá đại lý từ',dealerMax:'Đến'}:{}),from:'Giá Freeship từ',to:'Đến'}).map(([k,n])=>'<label>'+n+'<input name="'+k+'" '+('type="number" min="0"')+' value="'+esc(extra[k]||'')+'"></label>').join('')}`,v=>{
 for(const [lo,hi] of [['from','to'],['dealerMin','dealerMax'],['costMin','costMax']])if(v.get(lo)&&v.get(hi)&&+v.get(lo)>+v.get(hi))throw Error('Khoảng giá không hợp lệ.');
 state.category=v.get('facCat');Object.assign(extra,Object.fromEntries(v),{categories:[],facets:f.readPicked(),brand:v.getAll('brand')});state.pageNo=1});
 f.parentElement.classList.add('nv-drawer');cascades(f);return
 }
 if(a==='columns')return nvDialog('Cột hiển thị',cols.map((n,i)=>i===2&&!C.canEdit?'':`<label><input type="checkbox" name="c" value="${i}" ${visible(i)?'checked':''} ${i?'':'disabled'}>${n}</label>`).join(''),v=>{prefs.costVisible=v.getAll('c').includes('7');prefs.hidden=cols.map((_,i)=>i).filter(i=>i&& !v.getAll('c').includes(String(i)));remember()});
 if(a==='order'&&C.canOrders){
 const items=state.selected.map(id=>state.products.find(p=>p.id===id));
 if(!items.length||items.some(p=>!p?.active||stock(p)==='Hết hàng'))return toast('Bỏ chọn sản phẩm hết hàng hoặc ngừng bán trước khi tạo đơn.',true);
 const ids=new Set(filtered().map(p=>p.id));if(!confirm('Tạo đơn với '+items.length+' sản phẩm, trong đó '+items.filter(p=>!ids.has(p.id)).length+' ngoài bộ lọc?'))return;
 go('orders');if(state.page==='orders')window.VLCRMSales.newOrder(items.map(p=>({line_id:'',sku:p.sku,description:p.name,qty:1,unit_price:p.retail_price??null,reference_price:p.retail_price??null})));return}
 if(p){
 if(a==='copy'||a==='quote'){
 const txt=a==='copy'?p.sku:[C.storeProfile?.name||'VUA LỐP HƯNG THỊNH','','- Sản phẩm: '+p.name,'- Thương hiệu: '+p.brand,'- Tình trạng: '+(p.active?stock(p):'Ngừng bán'),'- Giá bán: '+(p.retail_price==null?'Liên hệ':money(p.retail_price)),'','MUA LỐP – CHỌN VUA LỐP'].join('\n');
 try{await navigator.clipboard.writeText(txt);toast('Đã sao chép')}catch{nvDialog('Sao chép', '<textarea rows="9" readonly>'+esc(txt)+'</textarea>').querySelector('textarea').select()}return}
 if(a==='links')return nvDialog(p.sku,state.woo.sites.map(s=>{const l=linksFor(p).find(l=>l.site_id===s.id);return '<p>'+esc(s.name)+' · '+(!l?'Chưa liên kết':l.status==='linked'?'Đã liên kết':'Cần kiểm tra')+'</p>'}).join('')||'Chưa cấu hình website.');
 if(a==='photo'){
 if(!C.canEdit||!C.canPickLogo||!window.wp?.media)return root.querySelector('[data-action="edit"][data-id="'+p.id+'"]')?.click();
 const media=wp.media({title:'Ảnh sản phẩm',library:{type:'image'},multiple:false});media.on('select',()=>task(async()=>{const img=media.state().get('selection').first().toJSON();await nvSave(p,{catalog_image_id:img.id});state.pics??={};state.pics[p.id]=img.sizes?.medium?.url||img.url;shell()}));media.open();return}
 if(C.canEdit&&['dealer_price','retail_price','stock'].includes(a)){
 const isStock=a==='stock';
 const f=nvDialog(p.name,(isStock?'<label>Tình trạng<select name="mode">'+[['available','Còn hàng'],['out','Hết hàng'],['quantity','Số lượng chính xác'],['unknown','Chưa xác định']].map(([v,n])=>opt(v,n,p.stock_mode)).join('')+'</select></label>':'')+'<label class="nv-number">'+(isStock?'Số lượng':a==='retail_price'?'Giá Freeship (đ)':'Giá đại lý (đ)')+'<input name="amount" type="number" min="0" step="1" required value="'+esc(String(p[isStock?'qty':a]??''))+'"></label><small>Lưu sẽ khóa '+(isStock?'tồn kho':'cả hai giá')+' khi nhập nguồn. Mở Sửa sản phẩm để bỏ khóa.</small>',v=>nvSave(p,isStock?{stock_mode:v.get('mode'),qty:v.get('mode')==='quantity'?+v.get('amount'):null,stock_override:true}:{[a]:+v.get('amount'),price_override:true}));
 if(isStock){const m=f.elements.mode;m.onchange=()=>{f.elements.amount.disabled=f.querySelector('.nv-number').hidden=m.value!=='quantity'};m.onchange()}return}
 if(a==='fav'){requestAnimationFrame(()=>{const el=root.querySelector('[data-nv=fav][data-key="'+p.id+'"] svg');if(el&&!matchMedia('(prefers-reduced-motion: reduce)').matches)el.style.animation='nvPop .25s'});prefs.favorites=prefs.favorites.includes(p.id)?prefs.favorites.filter(i=>i!==p.id):[...prefs.favorites,p.id];remember()}
 }
 if(a==='stars')extra.star=!extra.star;
 if(a==='grid'){prefs.grid=!prefs.grid;remember()}
 if(a==='cat'){delete extra.categories;delete extra.facets;delete extra.brand;state.category=k}
 if(a==='unset')delete extra[k];
 if(a==='removebrand')extra.brand.splice(+k,1);
 if(a==='reset'){extra={};state.filter='all';state.query=state.brand=state.category=''}
 if(!['grid','fav'].includes(a))state.pageNo=1;shell()
});

function needsReview(p){return issues(p).length>0}
function baseFiltered(category=state.category){const search=window.VLCRMSearch.query(state.query);return state.products.filter(p=>search.matches(window.VLCRMSearch.product(p),[p.sku,p.size])&&(!state.brand||p.brand===state.brand)&&(!category||category==='__none'&&!p.category_id||p.category_id===category)&&(state.filter==='all'||state.filter==='review'&&needsReview(p)||state.filter==='missing_price'&&((C.canEdit&&p.dealer_price==null)||p.retail_price==null)||state.filter==='unknown'&&p.stock_mode==='unknown'||state.filter==='no_source'&&!p.primary_source_id||state.filter==='out'&&stock(p)==='Hết hàng'||state.filter==='available'&&stock(p).startsWith('Còn')||state.filter==='override'&&(p.price_override||p.stock_override||p.application_override)));}
let renderedPage;
function shell(){const moved=renderedPage!==state.page,oldTable=root.querySelector('.navy #vc-product-result'),pos=oldTable?[oldTable.scrollLeft,oldTable.scrollTop]:[0,0];const scroll=renderedPage===state.page?(root.querySelector('.vc-main')?.scrollTop||0):0;renderedPage=state.page;const html=`<div class="vc-shell ${sidebarCollapsed?'vc-sidebar-collapsed':''}"><aside class="vc-sidebar" aria-label="Menu CRM"><div class="vc-brand"><img alt="Vua Lốp" src="${esc(C.storeProfile?.logo_url||C.assetBase+'assets/print-logo.png')}"><b>CRM</b></div><nav id="vc-crm-navigation" aria-label="Điều hướng CRM">${menuGroups.map(group=>`<div class="vc-menu-group">${group.filter(k=>(k!=='order_import'||C.canImport)&&(!orderSubpages.includes(k)||ordersMenuOpen)).map(k=>`<button type="button" data-page="${k}" title="${labels[k]}" aria-label="${labels[k]}" ${k==='order_import'?'data-order-submenu':''} ${state.page===k?'aria-current="page"':''} class="${state.page===k?'active':''} ${k==='order_import'?'vc-nav-sub':''}">${menuIcon(k)}<span class="vc-menu-text">${labels[k]}</span>${k==='orders'&&window.VLCRMOrders.newCount()?`<em>${window.VLCRMOrders.newCount()}</em>`:''}</button>`).join('')}</div>`).join('')}</nav><div class="vc-side-bottom"><span class="vc-avatar">${esc(C.user.slice(0,1))}</span><div>${esc(C.user)}<small>${C.canSettings?'Quản trị viên':C.canEdit?'Quản lý':C.canOrders?'Chốt đơn':'Nhân viên · Chỉ xem'}</small></div><span class="vc-online"></span></div><button type="button" class="vc-sidebar-toggle" data-action="sidebar-toggle" aria-controls="vc-crm-navigation" aria-expanded="${!sidebarCollapsed}" aria-label="${sidebarCollapsed?'Mở rộng menu':'Thu gọn menu'}" title="${sidebarCollapsed?'Mở rộng menu':'Thu gọn menu'}">${sidebarToggleContent()}</button></aside><main class="vc-main"><header class="vc-topbar">${nvTabs()||'<b>'+labels[state.page]+'</b>'}<div class="vc-top-actions"><button type="button" class="vc-btn" id="vl-bell" aria-label="Thông báo"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><b></b></button><div class="vc-top-shortcuts">${btn('↻ Tải lại','reload')}${C.canEdit&&state.page==='products'?btn('+ Thêm sản phẩm','new',true):''}</div><span class="vc-pill">● &nbsp; CRM · V${esc(C.version)}</span><details class="vc-account"><summary aria-label="Tài khoản CRM">${C.avatar?`<img class="ac-mini-avatar" src="${esc(C.avatar)}" alt="">`:`<span class="ac-mini-avatar ac-initial">${esc(C.user.slice(0,1))}</span>`}${esc(C.user)} <span aria-hidden="true">⌄</span></summary><div><button type="button" data-personal="profile">Hồ sơ cá nhân</button><button type="button" data-personal="avatar">Ảnh đại diện</button><button type="button" data-personal="password">Đổi mật khẩu</button><button type="button" data-personal="orders">Đơn hàng của tôi</button><button type="button" data-personal="sales">Doanh số của tôi</button><button type="button" data-personal="logout">Đăng xuất</button></div></details></div></header><div class="vc-content">${state.err?`<div class="vc-alert error">${esc(state.err)}</div>`:''}${state.truncated?'<div class="vc-alert">Đang hiển thị tối đa 5.000 sản phẩm. Liên hệ phát triển để nâng giới hạn trước khi mở rộng danh mục.</div>':''}<section id="vc-page">${pageContent()}</section><footer class="vc-footer"><span>Vua Lốp CRM <b>V${esc(C.version)}</b> · Quản lý bán hàng</span><span>Dữ liệu lưu trên WordPress của bạn</span></footer></div></main></div><div id="vc-modal-host"></div>`;const current=root.querySelector('.vc-shell');
if(!current){root.innerHTML=html;}else{
 const t=document.createElement('template');t.innerHTML=html;const next=t.content;
 current.className=next.querySelector('.vc-shell').className;
 const sidebar=current.querySelector('.vc-sidebar'),nextSide=next.querySelector('.vc-sidebar');
 if(sidebar.innerHTML!==nextSide.innerHTML)sidebar.replaceChildren(...nextSide.childNodes);
 current.querySelector('.vc-topbar').replaceChildren(...next.querySelector('.vc-topbar').childNodes);
 current.querySelector('.vc-content').replaceChildren(...next.querySelector('.vc-content').childNodes);
 root.querySelector('#vc-modal-host').replaceChildren();
}
window.VLCRMMotion?.decorate(root);
const table=root.querySelector('.navy #vc-product-result');if(oldTable&&moved)state.table135=pos;
if(table){const coords=moved?state.table135:pos;if(coords){table.scrollLeft=coords[0];table.scrollTop=coords[1]}}if(moved)window.VLCRMMotion?.enter(root.querySelector('#vc-page'));if(state.modal){renderModal();}syncSelectionControls();setBusy(state.busy);root.querySelector('.vc-main').scrollTop=scroll;if(state.page==='print_design')window.VLCRMSales.refreshDesignPreview();}
function kpi(label,value,sub,color='blue',action='',filter=''){return `<${action?'button type="button"':'article'} class="vc-kpi" ${action?`data-action="${action}" data-filter="${filter}"`:''}><div>${label}<span class="${color}">${svg(kicons[filter]||kicons.clock)}</span></div><strong>${value}</strong><small>${sub}</small></${action?'button':'article'}>`;}
function productKpis(){const ps=state.products;return `<p class="vc-scope">${state.truncated?`Thống kê ${ps.length} sản phẩm đang tải / ${state.product_total??'?'} sản phẩm trong CRM`:'Thống kê toàn bộ sản phẩm CRM'}</p><div class="vc-kpis vc-product-kpis">${kpi('Tổng sản phẩm',ps.length,ps.some(p=>p.stock_mode==='unknown')?ps.filter(p=>p.stock_mode==='unknown').length+' chưa rõ tồn kho':'SKU trong phạm vi thống kê','blue','product-filter','all')}${kpi('Còn hàng',ps.filter(p=>stock(p).startsWith('Còn')).length,'Có hàng để bán','green','product-filter','available')}${kpi('Hết hàng',ps.filter(p=>stock(p)==='Hết hàng').length,'Không có tồn khả dụng','orange','product-filter','out')}${C.canEdit?kpi('Chờ duyệt',state.pending_count||0,'Đề xuất sản phẩm mới','purple','proposal-tab'):kpi('Chưa xác định kho',ps.filter(p=>p.stock_mode==='unknown').length,'Kiểm tra nguồn','gray','product-filter','unknown')}${kpi('Cần chú ý',ps.filter(needsReview).length,'Giá, kho, phân loại hoặc nguồn','orange','product-filter','review')}</div>`;}
function overview(){
 if(!window.VLCRMDashboard)return legacyOverview147();
 const dashboard=window.VLCRMDashboard.markup();
 if(!C.isAdmin&&!C.isManager)return dashboard;
 return dashboard+`<div class="ov-grid"><article class="vc-card vc-pad"><h2>Dữ liệu & sản phẩm</h2><div class="vc-source-row"><span>${state.attention_total||0} mục cần chú ý</span>${btn('Kiểm tra','attention')}</div><div class="vc-source-row"><span>${state.product_total??state.products.length} sản phẩm</span><button class="vc-btn" data-page="products">Sản phẩm</button></div></article><article class="vc-card vc-pad"><h2>Kết nối & đội ngũ</h2><div class="vc-actions"><button class="vc-btn" data-page="team">Quản lý nhân sự</button><button class="vc-btn" data-page="carriers">Vận chuyển</button><button class="vc-btn" data-page="sheets">Nguồn dữ liệu</button></div></article></div>`;
}
function legacyOverview147(){
 const sources=state.sources.filter(s=>s.active).length,sites=state.woo.sites,success=sites.filter(s=>s.last_test?.success).length,logs=state.logs.slice(0,7);
 const orderSummary=window.VLCRMOrderGrid?.dashboard?.()||{count:window.VLCRMOrders?.count()||0,open:0,completed:0,days:[]};
 return `<div class="ov-welcome"><div><small>KHÔNG GIAN ĐIỀU HÀNH</small><h1>Chào ${esc(C.user)}</h1><p>Theo dõi công việc, đội ngũ và dữ liệu bán hàng.</p></div><span>${new Intl.DateTimeFormat('vi-VN',{dateStyle:'full',timeZone:'Asia/Ho_Chi_Minh'}).format(new Date())}</span></div><div class="vc-kpis ov-kpis">${kpi('Đơn hàng CRM',orderSummary.count,'Đơn bạn có quyền xem')}${kpi('Sản phẩm CRM',state.product_total??state.products.length,'SKU đã lưu')}${kpi('Nguồn đang dùng',sources,'Excel / Google Sheets','green')}${kpi('Cần chú ý',state.attention_total||0,'Mục chờ kiểm tra','orange')}</div><div class="ov-grid"><article class="vc-card vc-pad ov-work"><div class="ov-section-heading"><h2>Công việc cần xử lý</h2><span class="vc-pill">Đang vận hành</span></div><div class="ov-focus"><div><small>Đơn đang mở</small><strong>${orderSummary.open}</strong></div><div><small>Đơn hoàn thành</small><strong>${orderSummary.completed}</strong></div></div><div class="vc-actions"><button class="vc-btn primary" data-page="orders">Quản lý đơn hàng →</button><button class="vc-btn" data-page="carriers">Danh bạ vận chuyển</button></div><small>Số đơn trong dữ liệu đã tải và theo phạm vi tài khoản.</small></article><article class="vc-card vc-pad"><h2>Chất lượng dữ liệu</h2><div class="vc-source-row"><span>${state.attention_total||0} mục cần chú ý</span>${btn('Kiểm tra','attention')}</div><div class="vc-source-row"><span>${state.products.filter(p=>(C.canEdit&&p.dealer_price==null)||p.retail_price==null).length} sản phẩm chưa đủ giá</span>${btn('Xem','product-filter',false,'data-filter="missing_price"')}</div><div class="vc-source-row"><span>${state.products.filter(p=>!p.primary_source_id).length} sản phẩm chưa gán nguồn</span>${btn('Đối chiếu','product-filter',false,'data-filter="no_source"')}</div><small>${state.truncated?'Thống kê theo sản phẩm đang tải.':'Theo dữ liệu hiện có trong CRM.'}</small></article><article class="vc-card vc-pad"><h2>Kết nối dữ liệu</h2><div class="ov-connection"><span>Google Sheets / Excel</span><strong>${sources} nguồn đang dùng</strong></div><div class="ov-connection"><span>WooCommerce</span><strong>${sites.length} website · ${success} kiểm tra thành công</strong></div><p>Trạng thái theo lần kiểm tra API gần nhất.</p><div class="vc-actions">${btn('Nguồn dữ liệu','sheets')}${btn('WooCommerce','woo')}</div></article><article class="vc-card vc-pad"><div class="ov-section-heading"><h2>Hoạt động gần đây</h2><button class="vc-btn" data-page="team">Xem đội ngũ</button></div><ol class="ov-timeline">${logs.map(l=>`<li><div><strong>${esc(window.VLAccounts?.actionLabel(l.action)||'Hoạt động CRM')}</strong><small>${esc(l.actor_name||'CRM')} · ${esc(window.VLAccounts?.time(l.created_at)||new Intl.DateTimeFormat('vi-VN',{dateStyle:'short',timeStyle:'short',timeZone:'Asia/Ho_Chi_Minh'}).format(new Date(l.created_at.replace(' ','T')+'Z')))}</small></div></li>`).join('')||'<li>Chưa có hoạt động.</li>'}</ol></article></div>`;
}
function empty(title,sub){return `<div class="vc-empty"><span>▤</span><h3>${title}</h3><p>${sub}</p></div>`;}
function productTable(list){return `<div class="vc-table-scroll"><table><thead><tr>${C.canEdit?'<th><input type="checkbox" id="vc-select-page" aria-label="Chọn sản phẩm trên trang"></th>':''}<th>Sản phẩm / SKU</th><th>Size · Mã gai</th><th>Giá đại lý</th><th>Giá Freeship</th><th>Tình trạng</th><th>Nguồn dữ liệu</th><th></th></tr></thead><tbody>${list.map(p=>`<tr class="${state.selected.includes(p.id)?'vc-selected-row':''}">${C.canEdit?`<td><input type="checkbox" data-select-product="${p.id}" ${state.selected.includes(p.id)?'checked':''} aria-label="Chọn ${esc(p.sku)}"></td>`:''}<td><b>${esc(p.name)}</b><small class="vc-mono">${esc(p.sku)}</small><small>${esc(termName(p.category_id)||'Chưa phân loại')} · ${esc(p.brand||'Chưa có hãng')}</small>${p.active?'':'<span class="vc-badge gray">Ngừng kinh doanh</span>'}</td><td>${esc(p.size)}<small>${esc(p.tread)}${p.pr?' · '+esc(p.pr)+(/^\d+$/.test(String(p.pr))?'PR':''):''}</small></td><td class="vc-money">${money(p.dealer_price)}</td><td class="vc-money"><b>${money(p.retail_price)}</b></td><td>${badge(p)}${p.stock_mode==='available'?'<small>Chưa rõ số lượng</small>':''}</td><td><span class="vc-badge ${p.price_override||p.stock_override?'purple':'blue'}">${p.price_override||p.stock_override?'Chỉnh riêng':'Theo nguồn'}</span><small>${esc(sourceName(p.primary_source_id)||'Chưa gán nguồn chính')}</small></td><td>${btn(C.canEdit?'Sửa':'Xem','edit',false,`data-id="${p.id}"`)}</td></tr>`).join('')}</tbody></table></div>`;}
function productListing(){const rows=filtered(),max=Math.max(1,Math.ceil(rows.length/state.limit));state.pageNo=Math.min(state.pageNo,max);return `<article class="vc-card"><div class="vc-toolbar"><input id="vc-query" placeholder="Tìm SKU, tên, size, mã gai…" aria-label="Tìm sản phẩm" value="${esc(state.query)}"><select id="vc-brand" aria-label="Lọc hãng"><option value="">Tất cả thương hiệu</option>${[...new Set(state.products.map(p=>p.brand))].sort().map(b=>`<option ${state.brand===b?'selected':''}>${esc(b)}</option>`).join('')}</select><select id="vc-category" aria-label="Lọc danh mục"><option value="">Tất cả danh mục</option><option value="__none" ${state.category==='__none'?'selected':''}>Chưa phân loại</option>${state.terms.filter(t=>t.type==='category').map(t=>`<option value="${esc(t.id)}" ${state.category===t.id?'selected':''}>${esc(t.name)}</option>`).join('')}</select><select id="vc-filter" aria-label="Lọc tồn kho">${[['all','Tất cả trạng thái'],['available','Còn hàng'],['out','Hết hàng'],['override','Có chỉnh riêng'],['missing_price','Chưa đủ giá'],['no_source','Chưa gán nguồn chính'],['unknown','Chưa xác định kho']].map(([v,t])=>`<option value="${v}" ${state.filter===v?'selected':''}>${t}</option>`).join('')}</select>${btn('↓ Xuất CSV','export')}</div>${bulkToolbar()}${syncToolbar()}<div id="vc-product-result">${rows.length?productTable(rows.slice((state.pageNo-1)*state.limit,state.pageNo*state.limit)):empty('Không có sản phẩm','Thử bộ lọc khác hoặc nhập danh mục mới.')}</div><div class="vc-table-footer"><span>${rows.length} sản phẩm · Trang ${state.pageNo}/${max}</span><div>${btn('←','prev',false,state.pageNo===1?'disabled':'')}${btn('→','next',false,state.pageNo>=max?'disabled':'')}</div></div></article>`;}
const proposalTabs={pending:'Chờ duyệt',approved:'Đã duyệt',linked:'Đã ghép mã',rejected:'Đã từ chối'};
const proposalState={open:false,status:'pending',page:1,items:[],more:false,selected:null,related:null,action:'approve'};
function proposalTerm(type,selected=''){
 return `<option value="">Chưa phân loại</option>${state.terms.filter(t=>t.type===type&&t.active).map(t=>`<option value="${esc(t.id)}" ${t.id===selected?'selected':''}>${esc(t.name)}</option>`).join('')}`;
}
function proposalsPanel(){
 const s=proposalState, entry=s.selected&&s.items.find(x=>x.id===s.selected),p=entry?.product;
 return `<article class="vc-card vc-proposals"><div class="vc-card-head"><div><h2>Đề xuất sản phẩm</h2><p>Sản phẩm nhân viên đã đề xuất khi tạo hoặc sửa đơn.</p></div></div><div class="vc-pad">
 <div class="vc-actions" role="group" aria-label="Trạng thái đề xuất">${Object.entries(proposalTabs).map(([k,t])=>btn(t,'proposal-status',s.status===k,`data-value="${k}" aria-pressed="${s.status===k}"`)).join('')}</div>
 <div class="vc-table-scroll"><table><thead><tr><th>Sản phẩm</th><th>Thông tin đề xuất</th><th>Người tạo</th><th></th></tr></thead><tbody>
 ${s.items.map(x=>`<tr><td><b>${esc(x.product.name)}</b><small>${esc(x.product.sku||'Chưa có SKU')}</small></td><td>${[x.product.brand,x.product.size,x.product.tread].filter(Boolean).map(esc).join(' · ')}${x.reason?`<small>${esc(x.reason)}</small>`:''}</td><td>${esc(x.actor_name)}<small>${esc(window.VLCRMSales.dateTime(x.created_at))}</small></td><td>${btn(x.status==='pending'?'Đối chiếu / Duyệt':'Xem đơn liên quan','proposal-open',false,`data-id="${esc(x.id)}"`)}</td></tr>`).join('')||'<tr><td colspan="4">Không có đề xuất ở trạng thái này.</td></tr>'}</tbody></table></div>
 ${s.page>1||s.more?`<div class="vc-actions">${s.page>1?btn('Trang trước','proposal-page',false,'data-step="-1"'):''}<span>Trang ${s.page}</span>${s.more?btn('Trang sau','proposal-page',false,'data-step="1"'):''}</div>`:''}
 ${entry?`<section id="vc-proposal-current"><h3>${esc(p.name)}</h3><p><b>Đơn liên quan:</b> ${s.related?.orders.map(o=>esc(o.code)).join(' · ')||'Chưa có đơn đã lưu.'} ${s.related?.next_before?btn('Xem thêm','proposal-orders-more'):''}</p>
 ${entry.product_id?`<p>Đã liên kết danh mục: <b>${esc(state.products.find(p=>p.id===entry.product_id)?.sku||'#'+entry.product_id)}</b></p>`:''}
 ${entry.status==='pending'?`<form id="vc-proposal-review"><label class="vc-field"><span>Thao tác</span><select id="vc-proposal-action" name="action">${Object.entries({approve:'Duyệt và tạo sản phẩm',link:'Ghép với SKU hiện có',reject:'Từ chối đề xuất'}).map(([k,l])=>`<option value="${k}" ${s.action===k?'selected':''}>${l}</option>`).join('')}</select></label>
 ${s.action==='approve'&&p._rev?'':s.action==='approve'?`<div class="vc-form-grid">${input('Tên sản phẩm','name',p.name)}${input('SKU chính thức','sku',p.sku)}${input('Size','size',p.size)}${input('Mã gai / mẫu','tread',p.tread)}<label class="vc-field"><span>Thương hiệu ${p.brand?'(đề xuất: '+esc(p.brand)+')':''}</span><select name="brand_id">${proposalTerm('brand',state.terms.find(t=>t.type==='brand'&&t.name.toLowerCase()===p.brand.toLowerCase())?.id)}</select></label><label class="vc-field"><span>Danh mục</span><select name="category_id">${proposalTerm('category')}</select></label></div><p>Sản phẩm mới chưa có giá danh mục và chưa xác định tồn kho.</p>`:s.action==='link'?`<label class="vc-field"><span>SKU chính thức của sản phẩm đã có</span><input name="sku" list="vc-proposal-skus" value="${esc(p.sku)}" placeholder="Nhập SKU chính xác" required></label><datalist id="vc-proposal-skus">${state.products.map(x=>`<option value="${esc(x.sku)}">${esc(x.name)}</option>`).join('')}</datalist>`: '<label class="vc-field"><span>Lý do từ chối</span><textarea name="reason" maxlength="500" required></textarea></label>'}
 <button type="submit" class="vc-btn primary">${p._rev&&s.action==='approve'?'Mở bản nháp để sửa / duyệt':'Lưu kết quả duyệt'}</button></form>`:''}</section>`:''}</div></article>`;
}
async function proposalLoad(status='pending',page=1){
 const r=await api('product-proposals?status='+status+'&pg='+page);
 Object.assign(proposalState,{open:true,status,page,items:r.items,more:r.more,selected:null,related:null,action:'approve'});shell();
}
function products(){return (C.canEdit&&proposalState.open?proposalsPanel():productKpis()+navyList()+(state.queueOpen?syncWorkbench():''));}
function imports(){return `${C.canSettings?nv('map','Ánh xạ cột nguồn','source'):''}<div class="vc-import-grid"><article class="vc-card vc-upload"><span class="vc-feature-icon">⇧</span><h2>Nhập Excel / CSV</h2><p>Chọn nguồn file cố định trước khi nhập để nhận diện quyền cập nhật. Chọn tab, tự nhận hàng tiêu đề có SKU.</p><label class="vc-field"><span>Nguồn nhập file</span><select id="vc-file-source"><option value="">Chọn nguồn đã cấu hình</option>${state.sources.filter(s=>s.type==='file'&&s.active).map(s=>`<option value="${esc(s.id)}" ${state.fileSource===s.id?'selected':''}>${esc(s.name)}</option>`).join('')}</select></label><label class="vc-file">Chọn file .xlsx, .xls hoặc .csv<input id="vc-file" type="file" accept=".xlsx,.xls,.csv"></label><small>Tối đa 5 MB/file, 5.000 dòng. Chỉ xem trước; chưa tạo sản phẩm.</small><div id="vc-workbook">${state.workbook?workbookSelect():''}</div>${btn('↓ File Excel mẫu (.xlsx)','template')}</article><article class="vc-card vc-upload"><div class="vc-card-head"><h2>Nguồn Google Sheets</h2>${C.canSettings?btn('+ Thêm nguồn','new-source'):''}</div>${sourceList('sheet')}<small>Đọc từng nguồn → xem trước → áp dụng. Không tự chạy hoặc ghi ngược lên Sheet.</small>${btn('Quản lý nguồn →','sheets')}</article></div><div class="vc-alert">Giá Freeship là giá bán lẻ cuối cùng. Giá thiếu/sai được bỏ qua, không thành 0. SKU trùng nguồn được tạm giữ. Giá/kho chỉnh riêng và số liệu thực tế được giữ. Khác nguồn chính sẽ được đối chiếu riêng.</div>${state.preview?previewContent():''}`;}
function workbookSelect(){return `<label class="vc-field"><span>Tab dữ liệu</span><select id="vc-sheet-select">${state.workbook.SheetNames.map((s,i)=>`<option value="${i}" ${s==='KUMHO Full 08_2026'?'selected':''}>${esc(s)}</option>`).join('')}</select></label>${btn('Phân tích và xem trước','parse-file',true)}`;}
function valueText(k,v){if(v===null||v===undefined||v==='')return '—';if(k.includes('price'))return money(v);if(k==='stock_mode')return ({available:'Còn hàng · chưa rõ số lượng',out:'Hết hàng',quantity:'Theo số lượng',unknown:'Chưa xác định'})[v]||v;if(['category_id','brand_id'].includes(k))return termName(v)||v;if(k==='primary_source_id')return sourceName(v)||v;return typeof v==='boolean'?(v?'Có':'Không'):String(v);}
function previewContent(){const p=state.preview,warnings=p.warnings||[],rejected=p.errors||[],affected=new Set([...warnings,...rejected].map(x=>x.row));return `<article class="vc-card"><div class="vc-card-head"><div><h2>Xem trước dữ liệu</h2><p>${esc(p.source)} · Tiêu đề dòng ${p.header_row}</p></div><span class="vc-badge blue">Chưa áp dụng</span></div><div class="vc-preview-counts">${[['create','Tạo mới'],['update','Cập nhật'],['unchanged','Không đổi'],['blocked','Tạm giữ cả dòng'],['skipped','Dòng phân nhóm']].map(([k,t])=>`<span><b>${p.summary[k]}</b> ${t}</span>`).join('')}<span><b>${affected.size}</b> Dòng cần chú ý</span></div>${p.proposed_terms?.length?`<div class="vc-alert"><label><input id="vc-confirm-terms" type="checkbox"> Xác nhận tạo mới: ${p.proposed_terms.map(t=>esc((t.type==='brand'?'Thương hiệu: ':'Danh mục: ')+t.name)).join(', ')}</label></div>`:''}${conflictPreview(p)}${warnings.length?`<details class="vc-attention-box" open><summary>${warnings.length} ô bị bỏ qua hoặc cần kiểm tra — sản phẩm vẫn được nhập</summary>${issuePreview(warnings)}</details>`:''}${rejected.length?`<details class="vc-attention-box held" open><summary>${rejected.length} dòng tạm giữ — không nhập các dòng này</summary>${issuePreview(rejected)}</details>`:''}<div class="vc-table-scroll"><table><thead><tr><th>Dòng</th><th>SKU</th><th>Thao tác</th><th>Thay đổi (cũ → mới)</th><th>Giữ riêng</th></tr></thead><tbody>${p.entries.slice(0,300).map(e=>`<tr><td>${e.row}</td><td class="vc-mono">${esc(e.product.sku)}</td><td><span class="vc-badge ${e.kind==='create'?'green':e.kind==='update'?'blue':'gray'}">${{create:'Tạo mới',update:'Cập nhật',unchanged:'Không đổi'}[e.kind]}</span>${warnings.some(x=>x.row===e.row)?'<small>Có mục cần chú ý</small>':''}</td><td>${Object.entries(e.changes).map(([k,v])=>`<div class="vc-diff"><small>${esc(fieldLabels[k]||k)}</small><del>${esc(valueText(k,v.before))}</del> → <b>${esc(valueText(k,v.after))}</b></div>`).join('')||'—'}</td><td>${esc(e.protected.join(', '))||'—'}</td></tr>`).join('')}</tbody></table></div>${p.entries.length>300?'<p class="vc-pad">Hiển thị 300 dòng đầu; toàn bộ dòng hợp lệ trong bản xem trước sẽ được áp dụng.</p>':''}<div class="vc-card-foot"><small>Ô giá bị bỏ qua không xóa giá cũ. Bản xem trước có hiệu lực 60 phút.</small>${btn(p.entries.length?'Áp dụng '+p.entries.length+' sản phẩm hợp lệ':'Lưu '+(warnings.length+rejected.length)+' mục Cần chú ý','apply',true)}</div></article>`;}
function issuePreview(issues){return `<div class="vc-table-scroll"><table><thead><tr><th>Dòng / SKU</th><th>Trường</th><th>Giá trị nguồn</th><th>Cách xử lý</th></tr></thead><tbody>${issues.slice(0,300).map(x=>`<tr><td>${x.row}<small>${esc(x.sku||'Chưa có SKU')}</small></td><td>${esc(fieldLabels[x.field]||x.field||'Sản phẩm')}</td><td><span class="vc-raw">${esc(x.raw||'Trống')}</span></td><td class="vc-wrap">${esc(x.message)}</td></tr>`).join('')}</tbody></table></div>${issues.length>300?'<p class="vc-pad">Hiển thị 300 mục đầu. Toàn bộ mục được lưu khi áp dụng.</p>':''}`;}
function attention(){const list=state.attention||[],items=list.filter(x=>(!state.attentionStatus||x.status===state.attentionStatus)&&(!state.attentionSource||x.source===state.attentionSource)&&(!state.attentionField||x.field_name===state.attentionField)&&(!state.attentionQuery||[x.sku,x.message,x.raw_value].join(' ').toLowerCase().includes(state.attentionQuery.toLowerCase())));return `<article class="vc-card"><div class="vc-card-head"><div><h2>${state.attention_total||0} mục chưa xử lý</h2><p>Giá trị hợp lệ đã nhập; những ô hoặc dòng dưới đây cần kiểm tra riêng.</p></div></div><div class="vc-toolbar"><input id="vc-attention-query" value="${esc(state.attentionQuery)}" placeholder="Tìm SKU, nội dung…" aria-label="Tìm mục chú ý"><select id="vc-attention-status" aria-label="Trạng thái chú ý">${[['pending','Chưa xử lý'],['reviewed','Đã kiểm tra'],['resolved','Đã khắc phục'],['','Tất cả trạng thái']].map(([v,t])=>`<option value="${v}" ${state.attentionStatus===v?'selected':''}>${t}</option>`).join('')}</select><select id="vc-attention-source" aria-label="Nguồn chú ý"><option value="">Tất cả nguồn</option>${[...new Set(list.map(x=>x.source))].map(v=>`<option value="${esc(v)}" ${state.attentionSource===v?'selected':''}>${esc(v)}</option>`).join('')}</select><select id="vc-attention-field" aria-label="Trường chú ý"><option value="">Tất cả trường</option>${[...new Set(list.map(x=>x.field_name))].map(v=>`<option value="${esc(v)}" ${state.attentionField===v?'selected':''}>${esc(fieldLabels[v]||v)}</option>`).join('')}</select></div>${items.length?`<div class="vc-table-scroll"><table><thead><tr><th>SKU / Nguồn</th><th>Trường / Giá trị nguồn</th><th>Lý do và xử lý</th><th>Trạng thái</th><th></th></tr></thead><tbody>${items.slice(0,300).map(x=>{const product=state.products.find(p=>p.sku===x.sku);return `<tr><td><b class="vc-mono">${esc(x.sku||'Chưa có SKU')}</b><small>${esc(x.source)} · Dòng ${x.source_row}</small><small>${esc(x.updated_at)} UTC</small></td><td>${esc(fieldLabels[x.field_name]||x.field_name)}<small class="vc-raw">${esc(x.raw_value||'Trống')}</small></td><td class="vc-wrap">${esc(x.message)}<small>${x.severity==='row'?'Tạm giữ cả dòng':'Sản phẩm vẫn nhập'}</small></td><td><span class="vc-badge ${x.status==='resolved'?'green':x.status==='reviewed'?'blue':'orange'}">${{pending:'Chưa xử lý',reviewed:'Đã kiểm tra',resolved:'Đã khắc phục'}[x.status]}</span></td><td><div class="vc-actions">${product?btn(C.canEdit?'Mở sản phẩm':'Xem sản phẩm','edit',false,`data-id="${product.id}"`):''}${C.canEdit&&x.status!=='resolved'?btn(x.status==='pending'?'Đã kiểm tra':'Mở lại','review-attention',false,`data-id="${x.id}" data-status="${x.status==='pending'?'reviewed':'pending'}"`):''}</div></td></tr>`;}).join('')}</tbody></table></div>`:empty('Không có mục phù hợp','Các mục chú ý được lưu sau khi áp dụng đợt nhập.')}<div class="vc-table-footer">${items.length} mục phù hợp · Hiển thị tối đa 300 mục mỗi bộ lọc, tải 1.000 mục gần nhất.</div></article>`;}
function historyRows(logs){if(!logs.length)return empty('Chưa có hoạt động','Lịch sử sẽ xuất hiện khi lưu sản phẩm hoặc nhập bảng giá.');return `<div class="vc-table-scroll"><table><thead><tr><th>Thời điểm</th><th>Người thực hiện</th><th>Hoạt động</th><th>Sản phẩm / Nguồn</th><th></th></tr></thead><tbody>${logs.map(l=>`<tr><td>${esc(l.created_at)} UTC</td><td>${esc(l.actor_name)}</td><td>${esc({'order.save':'Lưu đơn hàng','order.import':'Nhập đơn hàng','order.import.apply':'Áp dụng đơn hàng','order.payment':'Ghi nhận thu / hoàn tiền','order.unlock':'Cho nguồn cập nhật đơn','order.source.save':'Lưu nguồn đơn hàng','product.save':'Lưu sản phẩm','import.product':'Nhập sản phẩm','import.apply':'Áp dụng bảng giá','woo.resolve':'Đối chiếu lần tạo WooCommerce','woo.connection':'Kết nối WooCommerce','woo.start':'Bắt đầu đồng bộ website','woo.sending':'Gửi sang website','woo.result':'Kết quả đồng bộ website','source.save':'Lưu nguồn dữ liệu','catalog.save':'Lưu danh mục / thương hiệu','product.assign':'Gán thông tin hàng loạt','settings.source':'Cấu hình nguồn','attention.reviewed':'Đánh dấu đã kiểm tra','attention.pending':'Mở lại mục chú ý'}[l.action]||l.action)}</td><td>${esc(l.detail.order_code||l.detail.after?.sku||l.detail.after?.name||l.detail.source||l.detail.spreadsheet_id||'—')}</td><td>${btn('Chi tiết','log',false,`data-id="${l.id}"`)}</td></tr>`).join('')}</tbody></table></div>`;}
function invalidateSync(){state.wooPreviews=[];state.wooResults=[];}
function currentSite(){return state.woo.sites.find(s=>s.id===state.wooSite)||state.woo.sites[0]||{};}
function siteSelect(){const site=currentSite();state.wooSite=site.id||'';return `<label class="vc-field"><span>Website đích</span><select id="vc-woo-site" aria-label="Website đồng bộ"><option value="">Chọn website</option>${state.woo.sites.map(s=>`<option value="${esc(s.id)}" ${site.id===s.id?'selected':''}>${esc(s.name)} · ${esc(s.url)}${s.active?'':' · Tạm ngưng'}</option>`).join('')}</select></label>`;}
function syncToolbar(){if(!C.canImport)return '';const filteredIds=new Set(filtered().map(p=>p.id)),pageIds=new Set(filtered().slice((state.pageNo-1)*state.limit,state.pageNo*state.limit).map(p=>p.id));return `<div class="vc-toolbar vc-sync-toolbar"><div><b>Danh sách đồng bộ: ${state.selected.length} sản phẩm</b><small>${state.selected.filter(id=>!pageIds.has(id)).length} ngoài trang · ${state.selected.filter(id=>!filteredIds.has(id)).length} ngoài bộ lọc</small></div>${state.page==='products'?siteSelect():''}${btn('Danh sách đồng bộ ('+state.selected.length+')','sync-open',true)}${btn('Bỏ chọn toàn bộ','clear-selection')}</div>`;}
function updateManualLink(el){state.manualLinks[el.dataset.manualLink]=el.value;invalidateSync();root.querySelector('#vc-sync-feedback')?.replaceChildren();root.querySelectorAll('[data-sync-read]').forEach(x=>x.textContent='Website: Chưa đối chiếu');}
function syncWorkbench(){if(!C.canImport)return '';const site=currentSite(),chosen=state.products.filter(p=>state.selected.includes(p.id));state.wooSite=site.id||'';return `<article class="vc-card" id="vc-sync-workbench"><div class="vc-card-head"><div><h2>Danh sách đồng bộ</h2><p>${esc(site.name||'Chưa chọn website')} · ${esc(site.url||'')} · ${chosen.length} sản phẩm. Tối đa 10 sản phẩm mỗi đợt.</p></div>${btn('Xóa toàn bộ','clear-selection')}</div><div class="vc-pad">${chosen.length?chosen.map(p=>`<div class="vc-source-row"><div><b>${esc(p.sku)}</b><small>${esc(p.name)} · ${money(p.retail_price)} · ${esc(stock(p))}</small><small data-sync-read>Website: ${state.wooPreviews.some(v=>v.entries.some(e=>e.id===p.id&&!e.error))?'Đã đối chiếu, xem chi tiết bên dưới':'Chưa đối chiếu'}</small><details><summary>Liên kết sản phẩm cũ / SKU trống</summary><label class="vc-field"><span>ID sản phẩm có sẵn trên website (tùy chọn)</span><input type="number" min="1" step="1" data-manual-link="${p.id}" value="${esc(state.manualLinks[p.id]||'')}" placeholder="Không nhập nếu muốn tạo mới khi chưa có SKU"></label><small>Nhập đúng ID để xem trước gán SKU vào sản phẩm cũ. Không tự ghép theo tên.</small></details></div>${btn('Bỏ khỏi danh sách','queue-remove',false,`data-id="${p.id}"`)}</div>`).join(''):empty('Chưa chọn sản phẩm','Tìm kiếm/lọc rồi tích chọn sản phẩm từ danh sách phía trên.')}<div class="vc-actions">${btn('Đối chiếu và xem trước','woo-preview',true,!chosen.length||chosen.length>10||!site.active?'disabled':'')}</div><div id="vc-woo-progress" role="status"></div><div class="vc-alert">Có SKU khớp: cập nhật giá/kho, giữ tiêu đề và SEO. Chưa có SKU: tự tạo từ CRM sau xác nhận, ${site.create_mode==='publish'?'đăng ngay khi đủ giá/kho, nếu thiếu sẽ giữ nháp':'mặc định Bản nháp'}. Sản phẩm cũ đang trống SKU có thể liên kết theo ID ở trên. Không đoán theo tên và không gửi Giá Đại Lý/Ghi chú nội bộ.</div></div></article><div id="vc-sync-feedback">${syncPreview()}${syncResults()}</div>`;}
function wooValue(k,v){if(v===null||v===undefined)return 'Trống';if(k==='status')return {draft:'Bản nháp',publish:'Đăng công khai'}[v]||String(v);if(k==='attributes')return v.map(a=>a.name+': '+a.options.join(', ')).join(' · ');if(k==='categories')return v.map(c=>'ID '+c.id).join(', ');if(k==='dimensions')return ['length','width','height'].map(x=>v[x]).join(' × ');return String(v);}
function syncPreview(){if(!state.wooPreviews.length)return '';const site=currentSite();return `<article class="vc-card"><div class="vc-card-head"><h2>Xem trước đồng bộ · ${esc(site.name)}</h2><span class="vc-badge blue">Chưa gửi</span></div><div class="vc-pad">${state.wooPreviews.map(p=>p.entries.map(e=>`<div class="vc-source-row"><div><b>${esc(e.sku)}</b> <span class="vc-badge ${e.error?'orange':e.action==='create'?'green':'blue'}">${e.error?'Cần chú ý':e.action==='create'?'Tạo mới':Object.keys(e.changes||{}).length?'Cập nhật':'Không đổi / liên kết'}</span><small>${esc(e.website_name||'Chưa có sản phẩm website được đối chiếu')}</small>${e.error?`<p>${esc(e.error)}</p>${e.can_resolve?btn('Đối chiếu lần tạo trước','woo-resolve',false,`data-id="${e.id}"`):''}`:Object.entries(e.changes||{}).map(([k,v])=>`<p>${esc(wooLabels[k]||k)}: ${esc(wooValue(k,v.before))} → <b>${esc(wooValue(k,v.after))}</b></p>`).join('')||'<p>Không có thay đổi giá/kho.</p>'}${(e.notes||[]).map(n=>`<small>${esc(n)}</small>`).join('')}</div></div>`).join('')).join('')}<label class="vc-check"><input id="vc-woo-confirm" type="checkbox"> Xác nhận tạo/cập nhật ${state.wooPreviews.length} sản phẩm được đối chiếu cho ${esc(site.name)} (${esc(site.url)}) theo các dòng trên</label>${btn('Đồng bộ sang website','woo-apply',true)}<p>Hiệu lực 15 phút. Ghi kết quả từng sản phẩm; không tự gửi lại khi lỗi mạng.</p></div></article>`;}
function syncResults(){return state.wooResults.length?`<article class="vc-card vc-pad"><h2>Kết quả đồng bộ</h2>${state.wooResults.map(r=>`<p><b>${esc(r.sku)}</b> · ${esc({success:'Thành công',skipped:'Bỏ qua',blocked:'Đã chặn',uncertain:'Cần đối chiếu website'}[r.status]||r.status)}: ${esc(r.message)}${r.remote_id?' · ID website '+esc(r.remote_id):''}</p>`).join('')}</article>`:'';}
function woo(){const site=currentSite();state.wooSite=site.id||'';return `<article class="vc-card"><div class="vc-card-head"><div><h2>Website bán hàng</h2>${C.canSettings?nv('map','Ánh xạ thuộc tính','woo'):''}<p>Tìm/lọc sản phẩm CRM → danh sách đồng bộ → xem trước → tạo mới hoặc cập nhật.</p></div>${C.canSettings?btn('+ Thêm website','woo-new'):''}</div><div class="vc-pad">${siteSelect()}<div class="vc-actions">${site.id&&C.canSettings?btn('Cấu hình','woo-edit'):''}${site.id&&C.canImport?btn('Kiểm tra kết nối','woo-test'):''}</div><p>${site.active?'Đã bật cấu hình':'Chưa bật cấu hình'} · ${site.price?'Đồng bộ Giá Freeship':'Giữ giá website'} · ${site.stock?'Đồng bộ kho':'Giữ kho website'}</p><small>${site.last_test?`${site.last_test.success?'Đọc API thành công':'Lần kiểm tra thất bại'} · ${esc(site.last_test.at)} UTC`:'Chưa kiểm tra API'}. Đây là kết quả kiểm tra gần nhất, không phải cam kết quyền ghi hoặc trạng thái hiện tại.</small></div></article>${productListing()}${syncWorkbench()}`;}
const wooLabels={regular_price:'Giá bán lẻ',manage_stock:'Quản lý theo số lượng',stock_quantity:'Số tồn',stock_status:'Trạng thái kho',backorders:'Cho đặt khi hết hàng',sku:'SKU',name:'Tên khởi tạo',type:'Loại sản phẩm',status:'Xuất bản',attributes:'Thông tin tham khảo',categories:'Danh mục website',weight:'Cân nặng theo đơn vị website',dimensions:'Kích thước theo đơn vị website'};
function wooModal(){const s=state.modal.item;document.getElementById('vc-modal-host').innerHTML=`<div class="vc-backdrop"><section class="vc-modal" role="dialog" aria-modal="true" aria-labelledby="vc-dialog-title"><form id="vc-woo-form"><div class="vc-modal-head"><h2 id="vc-dialog-title">Kết nối WooCommerce</h2>${btn('×','close')}</div><div class="vc-modal-body vc-form-grid">${input('Tên website','name',s.name||'Vua Lốp')}${input('URL website bán hàng (HTTPS)','url',s.url||'https://vualop.com.vn')}<label class="vc-field wide"><span>Khi tạo mới sản phẩm</span><select name="create_mode"><option value="draft" ${s.create_mode!=='publish'?'selected':''}>Bản nháp để kiểm tra</option><option value="publish" ${s.create_mode==='publish'?'selected':''}>Đăng ngay khi đủ giá và kho</option></select></label><details class="wide"><summary>Ánh xạ danh mục khi tạo mới (tùy chọn)</summary>${state.terms.filter(t=>t.type==='category'&&t.active).map(t=>input(esc(t.name)+' → ID danh mục WooCommerce','category_map['+t.id+']',s.category_map?.[t.id]||'','number')).join('')}<small>Chỉ điền ID danh mục đã có trên đúng website. Để trống sẽ bỏ qua danh mục, không tự tạo taxonomy.</small></details><label class="vc-field"><span>Consumer Key (để trống giữ khóa cũ)</span><input name="key" type="password" autocomplete="new-password"></label><label class="vc-field"><span>Consumer Secret</span><input name="secret" type="password" autocomplete="new-password"></label><label class="vc-check"><input name="active" type="checkbox" ${s.active?'checked':''}> Bật kết nối</label><label class="vc-check"><input name="price" type="checkbox" ${s.price?'checked':''}> Đồng bộ Giá Freeship</label><label class="vc-check"><input name="stock" type="checkbox" ${s.stock?'checked':''}> Đồng bộ tồn kho</label><label class="vc-check"><input name="clear_credentials" type="checkbox"> Xóa khóa đã lưu</label><div class="vc-alert wide">Trên website bán hàng: WooCommerce → Cài đặt → Nâng cao → REST API → Thêm khóa, quyền Read/Write. Nhập khóa trực tiếp tại đây. Khóa mã hóa trên máy chủ và không hiển thị lại.<br>Khi bật kho, số tồn CRM sẽ cập nhật sang website và tắt đặt hàng khi hết hàng. Nếu website phát sinh đơn, cần đối chiếu tồn trước khi cập nhật số lượng; bản này chưa nhận đơn về CRM.</div></div><div class="vc-modal-foot"><button class="vc-btn primary" type="submit">Lưu kết nối</button></div></form></section></div>`;}
function settings(){return `<article class="vc-card"><div class="vc-card-head"><div><h2>Nguồn dữ liệu</h2><p>Mỗi file/tab là một nguồn cố định. Đổi tên giữ nguyên ID. Tạm ngưng không xóa sản phẩm.</p></div>${C.canSettings?btn('+ Thêm nguồn','new-source',true):''}${C.canImport?btn('Nguồn nhập đơn','order_import'):''}</div><div class="vc-pad">${sourceList()}<p>Quản lý được nhập và sửa sản phẩm. Chỉ quản trị viên cấu hình nguồn và khóa kết nối. Nhân viên chỉ xem và xuất dữ liệu.</p><p>Bản này chưa đồng bộ WooCommerce hoặc quản lý đơn hàng.</p></div></article>`;}
function termName(id){return state.terms.find(t=>t.id===id)?.name||'';}
function sourceName(id){return state.sources.find(s=>s.id===id)?.name||'';}
function termSelect(name,type,value='',blank='Chưa chọn'){return `<select name="${name}"><option value="">${blank}</option>${state.terms.filter(t=>t.type===type&&(t.active||t.id===value)).map(t=>`<option value="${esc(t.id)}" ${t.id===value?'selected':''}>${esc(t.name)}${t.active?'':' (ngừng sử dụng)'}</option>`).join('')}</select>`;}
function sourceSelect(name,value='',fileOnly=false){return `<select name="${name}"><option value="">Chưa gán nguồn chính</option>${state.sources.filter(s=>(s.active||s.id===value)&&(!fileOnly||s.type==='file')).map(s=>`<option value="${esc(s.id)}" ${s.id===value?'selected':''}>${esc(s.name)}</option>`).join('')}</select>`;}
function sourceList(type){const sources=state.sources.filter(s=>!type||s.type===type);return sources.length?sources.map(s=>`<div class="vc-source-row"><div><b>${esc(s.name)}</b> <span class="vc-badge ${s.active?'green':'gray'}">${s.active?'Đang dùng':'Tạm ngưng'}</span><small>${s.type==='sheet'?'Google Sheets · '+esc(s.tab)+' · GID '+esc(s.gid):'Excel / CSV'} · ${esc(termName(s.default_category_id)||'Chưa đặt danh mục')} · ${esc(termName(s.default_brand_id)||'Chưa đặt hãng')}</small><small>Lần đọc: ${esc(s.last_read?.at||'Chưa đọc')} · Áp dụng: ${esc(s.last_apply?.at||'Chưa áp dụng')} (UTC)</small>${s.last_apply?`<small>Kết quả: ${s.last_apply.summary.create} mới · ${s.last_apply.summary.update} cập nhật · ${s.last_apply.summary.attention} chú ý</small>`:''}</div><div class="vc-actions">${C.canImport&&s.type==='sheet'&&s.active?btn('Đọc và xem trước','read-sheet',true,`data-id="${esc(s.id)}"`):''}${C.canSettings?btn('Cấu hình','edit-source',false,`data-id="${esc(s.id)}"`):''}</div></div>`).join(''):empty('Chưa có nguồn','Quản trị viên có thể thêm Google Sheets hoặc nguồn nhập file.');}
function catalog(){if(section==='profile')return profiles();return `<div>${[section].map(type=>`<article class="vc-card"><div class="vc-card-head"><h2>${type==='brand'?'Thương hiệu':'Danh mục sản phẩm'}</h2>${C.canEdit?btn('+ Thêm','new-term',true,`data-type="${type}"`):''}</div><div class="vc-pad">${state.terms.filter(t=>t.type===type).map(t=>`<div class="vc-source-row"><div>${t.logo?'<img width="38" height="32" style="object-fit:contain" alt="" src="'+esc(t.logo)+'"> ':''}<b>${esc(t.name)}</b><small>${esc(t.code)} · ${t.active?'Đang sử dụng':'Ngừng sử dụng'} · ${state.products.filter(p=>p[type+'_id']===t.id).length} sản phẩm</small></div>${C.canEdit?btn('Sửa','edit-term',false,`data-id="${esc(t.id)}"`):''}</div>`).join('')||'<p>Chưa có mục nào.</p>'}</div></article>`).join('')}</div>`;}
function bulkToolbar(){if(!C.canEdit)return '';return `<form id="vc-bulk-form" class="vc-toolbar"><b>Đã chọn ${state.selected.length}</b><select name="field"><option value="category_id">Gán danh mục</option><option value="brand_id">Gán thương hiệu</option><option value="primary_source_id">Gán nguồn chính</option><option value="active">Trạng thái kinh doanh</option></select><select name="value"><option value="" disabled selected>Chọn giá trị</option><option data-kind="active" value="yes">Đang bán</option><option data-kind="active" value="no">Ngừng bán</option><option value="">Bỏ gán</option>${state.terms.filter(t=>t.active).map(t=>`<option data-kind="${t.type}_id" value="${esc(t.id)}">${t.type==='brand'?'Thương hiệu':'Danh mục'}: ${esc(t.name)}</option>`).join('')}${state.sources.filter(s=>s.active).map(s=>`<option data-kind="primary_source_id" value="${esc(s.id)}">Nguồn: ${esc(s.name)}</option>`).join('')}</select><label><input type="checkbox" name="confirmed"> Xác nhận gán cho ${state.selected.length} sản phẩm</label><button class="vc-btn" type="submit">Áp dụng gán</button></form>`;}
function conflictPreview(p){const entries=p.entries.filter(e=>Object.keys(e.conflicts||{}).length);if(!entries.length)return '';return `<details class="vc-attention-box" open><summary>Đối chiếu khác nguồn chính — cho phép theo từng sản phẩm/trường</summary><div class="vc-pad">${entries.map(e=>`<div class="vc-source-row"><div><b>${esc(e.product.sku)}</b><small>Nguồn chính: ${esc(sourceName(e.before?.primary_source_id)||'Chưa gán')} · Đang nhập: ${esc(sourceName(p.source_id))}</small>${Object.entries(e.conflicts).map(([k,v])=>`<label class="vc-check"><input class="vc-grant" type="checkbox" data-sku="${esc(e.product.sku)}" value="${esc(k)}" ${e.approved?.includes(k)?'checked':''}> ${esc(fieldLabels[k]||k)}: ${esc(valueText(k,v.before))} → ${esc(valueText(k,v.after))}</label>`).join('')}<small>Quyền một lần không đổi nguồn chính, không bỏ Chỉnh riêng. Kho phải chọn đủ các trường xung đột.</small></div></div>`).join('')}${btn('Cho phép cập nhật lần này · Xem trước lại','revise-preview',true)}</div></details>`;}
function configModal(){const host=document.getElementById('vc-modal-host'),m=state.modal;if(m.type==='term'){const t=m.item;host.innerHTML=`<div class="vc-backdrop"><section class="vc-modal" role="dialog" aria-modal="true" aria-labelledby="vc-dialog-title"><form id="vc-term-form"><div class="vc-modal-head"><h2 id="vc-dialog-title">${t.type==='brand'?'Thương hiệu':'Danh mục sản phẩm'}</h2>${btn('×','close')}</div><div class="vc-modal-body vc-form-grid">${input('Tên','name',t.name)}${t.type==='brand'?input('Mã gợi ý SKU (tùy chọn)','code',t.code)+input('Logo · URL HTTPS','logo',t.logo,'url'):''}<label class="vc-check"><input name="active" type="checkbox" ${t.active?'checked':''}> Đang sử dụng</label><p>Ngừng sử dụng giữ liên kết cũ. Đổi tên không tự đổi SKU.</p></div><div class="vc-modal-foot"><button class="vc-btn primary" type="submit">Lưu</button></div></form></section></div>`;return;}
const s=m.item;host.innerHTML=`<div class="vc-backdrop"><section class="vc-modal" role="dialog" aria-modal="true" aria-labelledby="vc-dialog-title"><form id="vc-source-form"><div class="vc-modal-head"><h2 id="vc-dialog-title">${s.id?'Cấu hình nguồn':'Thêm nguồn dữ liệu'}</h2>${btn('×','close')}</div><div class="vc-modal-body vc-form-grid">${input('Tên nguồn','name',s.name,'text',true)}<label class="vc-field"><span>Loại nguồn</span><select name="type" ${s.id?'disabled':''}><option value="sheet" ${s.type==='sheet'?'selected':''}>Google Sheets</option><option value="file" ${s.type==='file'?'selected':''}>Excel / CSV</option></select></label><label class="vc-check"><input name="active" type="checkbox" ${s.active?'checked':''}> Đang sử dụng (bỏ chọn để tạm ngưng)</label><label class="vc-field"><span>Danh mục mặc định cho sản phẩm mới</span>${termSelect('default_category_id','category',s.default_category_id)}</label><label class="vc-field"><span>Thương hiệu mặc định cho sản phẩm mới</span>${termSelect('default_brand_id','brand',s.default_brand_id)}</label><div id="vc-sheet-fields" class="wide vc-form-grid" ${s.type==='file'?'hidden':''}>${input('Link hoặc ID Google Sheet','spreadsheet_id',s.spreadsheet_id||'','text',true)}${input('GID tab (cố định)','gid',s.gid||'0')}${input('Tên tab hiển thị','tab',s.tab||'')}<label class="vc-field"><span>Cách truy cập</span><select name="auth_mode"><option value="public" ${s.auth_mode==='public'?'selected':''}>CSV công khai</option><option value="service" ${s.auth_mode==='service'?'selected':''}>Service Account</option></select></label><p>${esc(s.service_email||'Chưa có Service Account')} ${s.has_credentials?'· Đã lưu khóa':''}</p><label class="vc-field wide"><span>JSON Service Account (để trống giữ khóa cũ)</span><textarea name="service_json" autocomplete="off" spellcheck="false"></textarea></label><label class="vc-check wide"><input type="checkbox" name="clear_credentials"> Xóa khóa đã lưu</label><small class="wide">Bảng riêng tư: cấp quyền Người xem cho Service Account. Có thể dùng cùng tài khoản cho nhiều nguồn. File/tab đã tạo không đổi định danh; muốn đổi hãy thêm nguồn mới.</small></div><div class="wide"><b>Khi nguồn này là nguồn phụ, cho phép bổ sung:</b>${['application_ref','note'].map(k=>`<label class="vc-check"><input type="checkbox" name="allowed_fields" value="${k}" ${s.allowed_fields?.includes(k)?'checked':''}> ${fieldLabels[k]}</label>`).join('')}<small>Giá/kho từ nguồn phụ luôn phải đối chiếu và cho phép theo từng lần.</small></div></div><div class="vc-modal-foot"><button class="vc-btn primary" type="submit">Lưu nguồn</button></div></form></section></div>`;}
function configLinks(){return `<article class="vc-card vc-pad"><div class="vc-actions">${[['catalog','Danh mục & thương hiệu'],['tags','Nhãn'],['history','Lịch sử thay đổi'],['attention','Cần chú ý'],['sheets','Nguồn dữ liệu'],].map(([k,n])=>`<button class="vc-btn" data-page="${k}">${n}</button>`).join('')}</div></article>`;}
let reportPeriod={from:'',to:''};
function reports(){const records=window.VLCRMOrders.records(),list=records.filter(o=>(!reportPeriod.from||o.date>=reportPeriod.from)&&(!reportPeriod.to||o.date<=reportPeriod.to)&&!['cancelled','failed','refunded'].includes(o.status));const value=os=>os.reduce((n,o)=>n+Number(o.total||0),0);const net=records.filter(o=>!['cancelled','failed'].includes(o.status)).flatMap(o=>o.payments||[]).filter(p=>(!reportPeriod.from||p.date>=reportPeriod.from)&&(!reportPeriod.to||p.date<=reportPeriod.to)).reduce((n,p)=>n+(p.direction==='refund'?-1:1)*Number(p.amount||0),0);const groups=(key,title)=>{const map=new Map();list.forEach(o=>{const label=o[key]||'Chưa khai báo';if(!map.has(label))map.set(label,[]);map.get(label).push(o);});return `<h3>${title}</h3><table><thead><tr><th>Nhóm</th><th>Số đơn</th><th>Giá trị đơn</th></tr></thead><tbody>${[...map].sort((a,b)=>value(b[1])-value(a[1])).map(([n,os])=>`<tr><td>${esc(n)}</td><td>${os.length}</td><td>${money(value(os))}</td></tr>`).join('')}</tbody></table>`;};return `<article class="vc-card vc-pad"><div class="vc-actions"><label>Từ ngày <input type="date" data-report-date="from" value="${reportPeriod.from}"></label><label>Đến ngày <input type="date" data-report-date="to" value="${reportPeriod.to}"></label></div><p><b>${list.length} đơn · ${money(value(list))} giá trị đơn</b></p><p>Thực thu ròng theo ngày giao dịch: <b>${money(net)}</b></p><p>Giá trị đơn loại trừ đơn hủy, thất bại và đã hoàn tiền. Báo cáo theo ${records.length} đơn đã tải trên ${window.VLCRMOrders.count()} đơn.</p>${groups('page','Theo nguồn chốt')}${groups('salesperson','Theo người chốt')}</article>`;}
root.addEventListener('change',e=>{if(e.target.id==='vc-vtp-env'){vtpLaunch.env=e.target.value;vtpLaunch.warehouses=[];vtpLaunch.selected='';vtpDevToken='';const panel=document.getElementById('vc-vtp-panel');if(panel)panel.outerHTML=vtpPanel();return;}if(e.target.id==='vc-proposal-action'){proposalState.action=e.target.value;shell();document.getElementById('vc-proposal-action')?.focus();return;}const k=e.target.dataset.reportDate;if(k){reportPeriod[k]=e.target.value;shell();}});
const vtpLaunch={env:'production',warehouses:[],selected:'',row:''};
function vtpLaunchPanel(){
 const s=state.viettel_shipping||{};
 const started=s.start?new Date(s.start).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh'}):'';
 return `<div class="vc-vtp-launch"><h3>Bật tạo vận đơn</h3>
 ${s.active?`<p><b>${s.env==='production'?'Đang bật · Đơn thật':'Đang bật · Môi trường thử'}</b> · Kho ${esc(s.warehouse)} · Bật lúc ${esc(started)} (giờ Việt Nam)</p>`:'<p>Chưa bật tạo vận đơn. Nên thử trên Development trước.</p>'}
 <form id="vc-vtp-launch">
 <label class="vc-field"><span>Môi trường</span><select name="env" id="vc-vtp-env"><option value="development">Development · Đơn thử</option><option value="production" ${vtpLaunch.env==='production'?'selected':''}>Production · Đơn thật</option></select></label>
 ${vtpLaunch.env==='development'?`<label class="vc-field"><span>Token Partner của môi trường thử</span><input type="password" name="token" maxlength="4096" autocomplete="off" spellcheck="false" placeholder="Nhập token Development khi bật hoặc đổi tài khoản"></label>`:'<p>Dùng token thật đã xác thực ở trên.</p>'}
 <div class="vc-actions">${btn('Đọc danh sách kho','vtp-warehouses')}</div>
 ${vtpLaunch.warehouses.length?`<label class="vc-field"><span>Kho lấy hàng</span><select name="warehouse" required><option value="">Chọn kho Viettel Post</option>${vtpLaunch.warehouses.map(w=>`<option value="${esc(w.id)}" ${String(w.id)===vtpLaunch.selected?'selected':''}>${esc(w.name)} · ${esc(w.address)}</option>`).join('')}</select></label>
 ${vtpLaunch.env==='production'?'<label class="vc-check"><input name="live" type="checkbox" required> Cho phép tạo vận đơn thật từ các đơn đủ điều kiện</label>':''}
 <button type="submit" class="vc-btn primary">Bật vận chuyển</button>`:''}
 ${s.active?btn('Tắt tạo vận đơn','vtp-ship-disable'):''}
 </form><p class="vc-vtp-note">Dùng cho đơn mới hoặc đang chờ xử lý, chưa có vận đơn. Mỗi lần tạo cần xác nhận gửi.</p></div>`;
}
let vtpDevToken='';
function rememberVtpLaunch(form){
 if(!form)return;
 const token=form.elements.namedItem('token')?.value.trim();if(token)vtpDevToken=token;
 vtpLaunch.selected=form.elements.namedItem('warehouse')?.value||'';
}
async function vtpLaunchAction(action){
 const form=document.getElementById('vc-vtp-launch');
 rememberVtpLaunch(form);
 const live=form?.elements.namedItem('live')?.checked===true;
 await task(async()=>{
   const data={action,env:vtpLaunch.env,warehouse_id:vtpLaunch.selected,live};
   if(action!=='disable'&&vtpLaunch.env==='development'&&vtpDevToken)data.token=vtpDevToken;
   const r=await api('shipping/viettel-post/launch',data);
   if(action==='warehouses'){
     vtpLaunch.warehouses=r.warehouses||[];vtpLaunch.selected='';
     if(!vtpLaunch.warehouses.length)toast('Không tìm thấy kho hợp lệ trong tài khoản Viettel Post.',true);
     else if(data.token)toast('Đã đọc kho thử. Chọn kho và bấm Bật vận chuyển.');
     const panel=document.getElementById('vc-vtp-panel');if(panel)panel.outerHTML=vtpPanel();
     return;
   }
   vtpDevToken='';vtpLaunch.warehouses=[];state.viettel_shipping=r.settings;
   await load();shell();toast(r.message);
 });
}
function vtpPanel(){
 if(state.page!=='carriers'||!C.canSettings||!vtpLaunch.row)return '';
 const connection=state.viettel_post||{},test=connection.last_test,configured=connection.configured===true;
 const label=!configured?'Chưa kết nối':!test?'Đã lưu token':test.success?'Đã xác thực':'Cần kiểm tra lại';
 const color=!configured||!test?'gray':test.success?'green':'orange';
 const checked=test?.checked_at?new Date(test.checked_at).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh'}):'';
 return `<div class="vc-vtp" id="vc-vtp-panel" aria-labelledby="vc-vtp-title">
 <div class="vc-card-head"><div><h3 id="vc-vtp-title" tabindex="-1">Kết nối API Viettel Post</h3><p>Xác thực tài khoản gửi hàng Viettel Post đang sử dụng.</p></div><span class="vc-badge ${color}">${label}</span></div>
 <div class="vc-pad">
 ${test?`<p class="vc-vtp-status">${esc(test.message)} <small>Kiểm tra lúc ${esc(checked)} (giờ Việt Nam)</small></p>`:''}
 ${state.viettel_post_attempt?`<p class="vc-alert error" role="alert">${esc(state.viettel_post_attempt)}</p>`:''}
 <form id="vc-vtp-form" autocomplete="off">
 <label class="vc-field"><span>${configured?'Token Viettel Post mới':'Token Viettel Post'}</span>
 <input type="password" name="vtp_token" aria-describedby="vc-vtp-help" placeholder="Dán token Kết nối CRM" autocomplete="off" spellcheck="false" maxlength="2048" required></label>
 <p id="vc-vtp-help">Sao chép token <b>Kết nối CRM</b> từ <a href="https://viettelpost.vn/cau-hinh-tai-khoan" target="_blank" rel="noopener noreferrer">Cấu hình tài khoản Viettel Post</a>. CRM mã hóa và chỉ lưu token sau khi xác thực thành công.</p>
 <div class="vc-actions"><button type="submit" class="vc-btn primary">${configured?'Xác thực và thay token':'Xác thực và lưu token'}</button>
 ${configured?btn('Kiểm tra lại','vtp-test')+btn('Ngắt kết nối','vtp-disconnect'):''}</div>
 </form><p class="vc-vtp-note">Kiểm tra kết nối không tạo vận đơn và không thay đổi đơn hàng.</p>${vtpLaunchPanel()}
 </div></div>`;
}
async function vtpSetup(action,token){
 await task(async()=>{
   const result=await api('shipping/viettel-post/setup',{action,...(action==='connect'?{token}:{})});
   state.viettel_post=result.connection;
   if(state.viettel_shipping?.env==='production'&&(action==='disconnect'||(action==='connect'&&result.attempt?.success)))state.viettel_shipping.active=false;
   state.viettel_post_attempt=action==='connect'&&result.attempt?.success===false?result.attempt.message:'';
   shell();
   root.querySelector(action==='test'?'[data-action="vtp-test"]':'#vc-vtp-form [name="vtp_token"]')?.focus();
   toast(result.attempt?.message||result.message,result.attempt?.success===false);
 });
}
function vtpCarrierAction(v){
 if(!C.canSettings)return '';
 const open=vtpLaunch.row===v.id;
 const buttonHtml=btn(open?'Đóng kết nối API':'Kết nối API','vtp-row-toggle',false,`data-key="${esc(v.id)}" aria-expanded="${open}"`+(open?' aria-controls="vc-vtp-panel"':''));
 const settings=state.viettel_shipping||{};
 const status=settings.active?(settings.env==='production'?'Đơn thật':'Đơn thử'):'Chưa bật';
 return `<span class="vc-carrier-api">${buttonHtml} <span class="vc-badge ${settings.active?'green':'gray'}">${status}</span></span>`;
}
function pageContent(){if(state.page==='team'){setTimeout(()=>window.VLTeam?.render(),0);return '<article class="vc-card vc-pad" id="vl-team">Đang tải tài khoản…</article>';}return ({overview,products,reports,print_design:()=>window.VLCRMSales.design(),store_profile:()=>window.VLCRMSales.storePage(),sheets:settings,orders:()=>window.VLCRMOrders.render(state.products,'orders'),order_import:()=>window.VLCRMOrders.render(state.products,'order_import'),customers:()=>window.VLCRMOrders.render(state.products,'customers'),carriers:()=>window.VLCRMOrders.render(state.products,'carriers'),channels:()=>window.VLCRMOrders.render(state.products,'channels'),salespeople:()=>window.VLCRMOrders.render(state.products,'salespeople'),tags:()=>window.VLCRMOrders.render(state.products,'tags'),import:imports,history:()=>`<article class="vc-card"><div class="vc-card-head"><h2>100 hoạt động gần nhất</h2></div>${historyRows(state.logs)}</article>`,settings:configLinks,catalog,woo,attention})[state.page]();}
function input(label,name,value,type='text',wide=false){return `<label class="vc-field ${wide?'wide':''}"><span>${label}</span><input name="${name}" type="${type}" value="${esc(value)}" ${type==='number'?'min="0" step="any"':''}></label>`;}
function renderModal(){const host=document.getElementById('vc-modal-host');if(state.modal.type==='woo'){wooModal();return;}if(['term','source'].includes(state.modal.type)){configModal();return;}if(state.modal.type==='log'){const l=state.logs.find(l=>String(l.id)===String(state.modal.id));host.innerHTML=`<div class="vc-backdrop"><section class="vc-modal" role="dialog" aria-modal="true" aria-labelledby="vc-dialog-title"><div class="vc-modal-head"><h2 id="vc-dialog-title">Chi tiết thay đổi</h2>${btn('×','close')}</div><div class="vc-modal-body"><p>${esc(l.actor_name)} · ${esc(l.created_at)} UTC</p><pre>${esc(JSON.stringify(l.detail,null,2))}</pre></div></section></div>`;return;}
const p=state.modal.product,m=p.measurements||{};
host.innerHTML=`<div class="vc-backdrop"><section class="vc-modal" role="dialog" aria-modal="true" aria-labelledby="vc-dialog-title"><form id="vc-product-form"><div class="vc-modal-head"><div><p class="vc-eyebrow">DANH MỤC SẢN PHẨM</p><h2 id="vc-dialog-title">${p.id?'Thông tin sản phẩm':'Thêm sản phẩm'}</h2></div>${btn('×','close')}</div><div class="vc-modal-body">${p.source_spec?`<div class="vc-alert">Quy cách nguồn: <b>${esc(p.source_spec)}</b></div>`:''}<div class="vc-form-grid">${input('Tên sản phẩm','name',p.name,'text',true)}${input('SKU (cố định sau khi liên kết)','sku',p.sku)}<label class="vc-field"><span>Danh mục</span>${termSelect('category_id','category',p.category_id)}</label><label class="vc-field"><span>Thương hiệu</span>${termSelect('brand_id','brand',p.brand_id)}</label><div class="wide vc-inline">${C.canEdit?btn('Thêm danh mục / hãng nhanh','quick-term'):''}</div><label class="vc-field wide"><span>Nguồn chính</span>${sourceSelect('primary_source_id',p.primary_source_id)}</label><label class="vc-check wide"><input type="checkbox" name="confirm_source_change"> Xác nhận nếu thay đổi nguồn chính (xóa bộ nhớ nguồn cũ, giữ giá trị đang dùng)</label>${input('Size','size',p.size)}${input('Mã gai','tread',p.tread)}<div class="wide vc-inline">${btn('Gợi ý SKU theo hãng / size / gai','suggest')}<small>ZR → R. Không tự gộp hai sản phẩm có thông số khác nhau.</small></div>${input('PR','pr',p.pr)}${input('Chỉ số tải','load',p.load)}${input('Ký hiệu tốc độ','speed',p.speed)}${input('Xuất xứ','origin',p.origin)}<div class="nv-fields wide"></div><h3 class="wide">Giá</h3>${C.canCost&&state.specs_ready?input('Giá nhập (₫) · Nội bộ','private_cost',p.private_cost??state.costs?.[p.id]??'','number')+'<label class="vc-check"><input id="costLock" type="checkbox" '+((p._lock??state.costLocks?.[p.id])?'checked':'')+'> Khóa giá nhập khi nhập nguồn</label>':''}${input('Giá đại lý (₫, nhập số thuần)','dealer_price',p.dealer_price,'number')}${input('Giá Freeship cuối cùng (₫, nhập số thuần)','retail_price',p.retail_price,'number')}<label class="vc-check wide"><input name="price_override" type="checkbox" ${p.price_override?'checked':''}> Giữ giá chỉnh riêng, không ghi đè khi nhập nguồn</label>${p.price_override?`<div class="wide">${btn('Dùng lại giá nguồn','reset-price')}<small>Lần nguồn gần nhất: đại lý ${money(p.source_values?.dealer_price)} · Freeship ${money(p.source_values?.retail_price)}</small></div>`:''}<h3 class="wide">Tình trạng & tồn kho</h3><label class="vc-field"><span>Cách quản lý tồn</span><select name="stock_mode">${[['available','Còn hàng · chưa rõ số lượng'],['out','Hết hàng'],['quantity','Theo số lượng thực'],['unknown','Chưa xác định']].map(([v,t])=>`<option value="${v}" ${p.stock_mode===v?'selected':''}>${t}</option>`).join('')}</select></label>${input('Số lượng (chỉ khi biết chính xác)','qty',p.qty,'number')}<label class="vc-check wide"><input name="stock_override" type="checkbox" ${p.stock_override?'checked':''}> Giữ tồn kho chỉnh riêng, không ghi đè khi nhập nguồn</label>${p.stock_override?`<div class="wide">${btn('Dùng lại kho nguồn','reset-stock')}</div>`:''}<label class="vc-check wide"><input name="active" type="checkbox" ${p.active?'checked':''}> Đang kinh doanh</label><h3 class="wide">Cân nặng & kích thước vận chuyển</h3><div class="vc-alert wide nv-tire-help">Auto kế thừa bộ tính Shopee của Vua Lốp, tính cho 1 lốp chưa bao bì. Sửa ô số đo để chuyển sang Số liệu thực tế. Size thiếu tỷ lệ hông chưa được tự ước tính.</div><label class="vc-field"><span>Cân nặng (kg) <em id="vc-weight-label" class="vc-source-label">${p.weight_mode==='actual'?'Số liệu thực tế':'Auto'}</em></span><input name="weight" type="number" min="0.01" step="0.01" value="${esc(m.weight??'')}" placeholder="Chưa đủ thông tin"><small>${esc(m.weight_source||'Chưa đủ thông tin')}</small>${btn('Dùng lại Auto','auto-weight')}</label><div class="vc-field"><span>Dài × Rộng × Cao (cm) <em id="vc-dim-label" class="vc-source-label">${p.dimensions_mode==='actual'?'Số liệu thực tế':'Auto'}</em></span><div class="vc-dims">${['length','width','height'].map((k,i)=>`<input aria-label="${['Dài','Rộng','Cao'][i]}" name="${k}" type="number" min="0.01" step="0.01" value="${esc(m[k]??'')}" placeholder="—">`).join('')}</div><small>${esc(m.dimensions_source||'Chưa đủ thông tin')}</small>${btn('Dùng lại Auto','auto-dim')}</div><label class="vc-field wide"><span>Ứng dụng tham khảo</span><textarea name="application_ref">${esc(p.application_ref)}</textarea></label><label class="vc-check wide"><input type="checkbox" name="application_override" ${p.application_override?'checked':''}> Giữ ứng dụng chỉnh riêng</label>${p.application_override?btn('Dùng lại ứng dụng nguồn','reset-application'): ""}<label class="vc-field wide"><span>Ghi chú nội bộ</span><textarea name="note">${esc(p.note)}</textarea></label></div></div><div class="vc-modal-foot"><small>${p.id?'ID #'+p.id+' · Phiên bản '+p.version:'Chưa lưu vào danh mục'}</small>${btn('Đóng','close')}${C.canEdit?'<button type="submit" class="vc-btn primary">Lưu sản phẩm</button>':''}</div></form></section></div>`;
bindSpecs();if(C.canEdit)enhance134(host.querySelector('form'),p);if(!C.canEdit)host.querySelectorAll('input,select,textarea,button[data-action]:not([data-action="close"])').forEach(el=>el.disabled=true);host.querySelector('input')?.focus();}
function syncSelectionControls(){root.querySelectorAll('[data-nv]').forEach(b=>{const t={photo:'Ảnh sản phẩm',quote:'Sao chép báo giá',copy:'Sao chép SKU',fav:'Đánh dấu yêu thích',stock:'Sửa tồn kho',dealer_price:'Sửa giá đại lý',retail_price:'Sửa giá Freeship'}[b.dataset.nv];if(t){b.title=t;b.setAttribute('aria-label',t)}});const master=root.querySelector('#vc-select-page');if(!master)return;const boxes=[...root.querySelectorAll('[data-select-product]')],chosen=boxes.filter(x=>x.checked).length;master.checked=boxes.length>0&&chosen===boxes.length;master.indeterminate=chosen>0&&chosen<boxes.length;master.disabled=boxes.length===0;}
function setBusy(b){state.busy=b;root.classList.toggle('vc-is-busy',b);root.setAttribute('aria-busy',String(b));root.querySelectorAll('.vc-btn,#vc-vtp-env,#vc-woo-site,[data-select-product],#vc-select-page,[data-manual-link],#vc-query,#vc-brand,#vc-category,#vc-filter').forEach(e=>{if(b){if(!e.disabled){e.dataset.busyDisabled='1';e.disabled=true;}}else if(e.dataset.busyDisabled){delete e.dataset.busyDisabled;e.disabled=false;}});}
if(window.VLCRMOrders)window.VLCRMOrders.configure({config:C,api,toast,terms:()=>state.terms,viettelStatus:()=>state.viettel_post||{},vtpCarrierAction,vtpCarrierDetails:v=>vtpLaunch.row===v.id?vtpPanel():'',refresh:async()=>{await load();shell();}});
document.addEventListener('vlcrm-create-order',()=>{go('orders');queueMicrotask(()=>root.querySelector('[data-grid-action="new"]')?.click())});
document.addEventListener('vlcrm-open-object',e=>{if(window.VLCRMOrders?.canLeave&&!window.VLCRMOrders.canLeave()){toast('Lưu hoặc bỏ thay đổi trước khi xem đối tượng.',true);return;}const o=e.detail;if(o.type==='product'){go('products');state.query=o.label;shell();return;}if(o.type==='order'){go('orders');setTimeout(()=>{root.querySelector('[data-grid-action=reset]')?.click();const input=root.querySelector('#og-query');if(!input)return;input.value=o.label||'';input.dispatchEvent(new Event('input',{bubbles:true}));setTimeout(()=>{root.querySelector('[data-grid-action="details"]')?.click()},250)},0)}});
document.addEventListener('vlcrm-personal-orders',()=>{go('orders');setTimeout(()=>{if(root.querySelector('[data-grid-action=mine]')?.textContent?.startsWith('✓'))return;root.querySelector('[data-grid-action=mine]')?.click()},0)});
function go(page){if(window.VLCRMOrders?.canLeave&&!window.VLCRMOrders.canLeave()){toast('Lưu hoặc bỏ thay đổi đơn/khách trước khi chuyển trang.',true);return;}if(page==='orders')ordersMenuOpen=state.page==='orders'?!ordersMenuOpen:true;else if(!orderSubpages.includes(page))ordersMenuOpen=false;if(page!=='carriers'){vtpDevToken='';vtpLaunch.warehouses=[];vtpLaunch.selected='';vtpLaunch.row='';}if(state.page==='products')state.return134={query:state.query,pageNo:state.pageNo};
state.page=page;if(page==='products')proposalState.open=false;state.query='';state.pageNo=1;if(page==='products'&&state.return134)Object.assign(state,state.return134);shell();}
async function task(fn){if(state.busy)return;setBusy(true);try{await fn();}catch(e){toast(e.message,true);}finally{setBusy(false);}}
function dirty134(){return root.querySelector('#vc-product-form')?.dataset.dirty==='1'}
window.addEventListener('beforeunload',e=>{if(dirty134()){e.preventDefault();e.returnValue=''}});
function enhance134(f,p){
 const error=(el,msg)=>{
 let tip=el.parentElement.querySelector('.error135');
 if(!tip){tip=document.createElement('small');tip.className='error135';tip.setAttribute('role','alert');el.after(tip)}
 tip.textContent=msg;el.setCustomValidity(msg);el.setAttribute('aria-invalid',String(!!msg))
 };
 for(const k of ['dealer_price','retail_price','private_cost']){
 const el=f.elements.namedItem(k);if(!el)continue;
 el.type='text';el.inputMode='numeric';el.dataset.vnd='1';
 function format(){
 const old=el.value,raw=old.replaceAll('.','').trim(),caret=el.selectionStart??old.length;
 if(old.trim()&&(!/^\d+$/.test(raw)||!Number.isSafeInteger(Number(raw))||old.includes('.')&&!/^\d{1,3}(\.\d{3})+$/.test(old)&&!el.dataset.typing)){
 error(el,'Nhập số tiền nguyên, ví dụ 1.250.000');return
 }
 error(el,'');const right=old.slice(caret).replace(/\D/g,'').length;
 el.value=raw?Number(raw).toLocaleString('vi-VN'):'';
 let i=el.value.length,n=right;while(i&&n)if(/\d/.test(el.value[--i]))n--;
 el.setSelectionRange(i,i)
 }
 el.addEventListener('beforeinput',e=>{
 if(e.inputType==='insertText'&&e.data&&!/^\d+$/.test(e.data)){
 e.preventDefault();error(el,'Chỉ nhập chữ số. Dấu phân cách sẽ tự thêm.');return
 }
 if(e.inputType==='deleteContentBackward'&&el.selectionStart===el.selectionEnd&&el.value[el.selectionStart-1]==='.')el.setSelectionRange(Math.max(0,el.selectionStart-2),el.selectionEnd)
 });
 el.addEventListener('input',e=>{el.dataset.typing=(e.inputType?.startsWith('delete')||e.inputType==='insertText'&&!el.validity.customError&&/^\d$/.test(e.data))?'1':'';format()});format()
 }
 const name=f.elements.namedItem('name');
 name.oninput=()=>error(name,name.value.trim()?'':'Nhập tên sản phẩm.');
 f.addEventListener('keydown',e=>{
 if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='s'){
 e.preventDefault();if(e.repeat||state.busy)return;
 if(!p.id)f.querySelector('[data-draft135]').click();else f.requestSubmit(submit)
 }
 });
 
 const sku=f.elements.namedItem('sku'),submit=f.querySelector('[type=submit]'),note=document.createElement('small');
 note.setAttribute('role','status');note.style.color='#ac3214';sku.after(note);
 function check(){const value=sku.value.trim().toUpperCase();note.textContent=value&&state.products.some(x=>x.id!==p.id&&x.sku.toUpperCase()===value)?'SKU đã tồn tại. Hãy đổi mã.':'';submit.disabled=!!note.textContent}
 f.oninput=f.onchange=()=>{f.dataset.dirty='1';check()};check();
 const action=(name,fn)=>{const b=document.createElement('button');b.type='button';b.textContent=name;if(name==='Lưu nháp')b.dataset.draft135='1';b.className='vc-btn';b.onclick=fn;submit.before(b)};
 if(!p.id){
 if(p._rev)submit.textContent='Duyệt và lưu sản phẩm';
 action('Lưu nháp',()=>task(async()=>{
 if(!f.reportValidity())return;const product={...p,...formObject(),_lock:!!f.querySelector('#costLock')?.checked};
 delete product._draft;
 for(const key of Object.keys(product))if(key.startsWith('attr_')&&!f.elements.namedItem(key))delete product[key];
 product.brand=termName(product.brand_id);
 if(note.textContent)throw Error(note.textContent);
 if(!product.name.trim()){error(name,'Nhập tên sản phẩm.');name.focus();return}
 await api('catalog-draft',{product,id:p._qid,rev:p._rev});
 state.modal=null;f.remove();await load();await proposalLoad();toast('Đã lưu vào Chờ duyệt.')
 }));
 }else{
 action('Nhân bản',()=>{
 if(dirty134()&&!confirm('Bỏ thay đổi và nhân bản bản đã lưu?'))return;
 const copy={...p,sku:'',id:0,version:0,primary_source_id:'',source_values:{},field_sources:{},stock_mode:'unknown',qty:null,active:false,price_override:false,stock_override:false,application_override:false};
 for(const [k,v] of Object.entries(state.specs?.[p.id]?.[p.category_id]||{}))copy['attr_'+k]=v;
 state.modal={type:'product',product:copy};renderModal();root.querySelector('#vc-product-form [name=sku]').focus()
 });
 action('Lịch sử',()=>task(async()=>{
 const r=await api('product-history?id='+p.id);
 const names={dealer_price:'Giá đại lý',retail_price:'Giá Freeship',active:'Kinh doanh',name:'Tên',stock_mode:'Kho',qty:'Số lượng',brand_id:'Hãng',category_id:'Danh mục'};
 nvDialog('Lịch sử · '+p.sku,r.items.map(x=>'<p><b>'+esc(x.actor_name)+' · '+esc(x.created_at)+' UTC</b><br>'+esc(x.action)+'<br>'+Object.entries(x.changes||{}).map(([k,[a,b]])=>esc((names[k]||k)+': '+(a??'—')+' → '+(b??'—'))).join('<br>')+'</p>').join('')||'Chưa có thay đổi.')
 }))
 }
}
function formObject(){const f=document.getElementById('vc-product-form'),o=Object.fromEntries(new FormData(f));for(const el of f.querySelectorAll('[data-vnd]'))o[el.name]=el.value.replaceAll('.','');['price_override','stock_override','application_override','active','confirm_source_change'].forEach(k=>o[k]=f.elements.namedItem(k).checked);return o;}
function autoMeasure(size){const s=String(size||'').toUpperCase().replace(/ZR/g,'R'),m=s.match(/^(?:LT)?(\d{3})\s*[\/\-]\s*(\d{2})\s*R\s*(\d{2})(?:C|LT)?$/);if(!m)return null;const w=+m[1],a=+m[2],rim=+m[3];if(w<100||w>450||a<20||a>95||rim<10||rim>30)return null;const dia=(rim*25.4+2*w*a/100)/10,refs={'175/80R14':7.5,'185/55R15':7.5,'205/55R17':9,'205/60R16':8,'235/50R19':12},key=`${w}/${a}R${rim}`;let kg=refs[key];if(kg===undefined){const xs=Object.entries(refs).map(([k,v])=>{const r=k.match(/(\d+)\/(\d+)R(\d+)/),rw=+r[1],ra=+r[2],rr=+r[3],rd=(rr*25.4+2*rw*ra/100)/10;return {d:Math.max(.15,Math.hypot((w-rw)/30,(a-ra)/15,(rim-rr)/3)),kg:v*Math.sqrt(Math.max(1,w/10*dia)/(rw/10*rd))};}).sort((a,b)=>a.d-b.d).slice(0,3);kg=Math.round(Math.max(4,Math.min(25,xs.reduce((n,x)=>n+x.kg/x.d**2,0)/xs.reduce((n,x)=>n+1/x.d**2,0)))*2)/2;}return {weight:kg,length:Math.floor(dia),width:Math.floor(dia),height:Math.floor(w/10)};}
function refreshAuto(){const f=document.getElementById('vc-product-form');if(!f)return;const m=autoMeasure(f.elements.namedItem('size').value)||{},p=state.modal.product;if(p.weight_mode==='auto'){f.elements.namedItem('weight').value=m.weight??'';f.elements.namedItem('weight').closest('.vc-field').querySelector('small').textContent=m.weight!==undefined?'Auto · Tham chiếu/ước tính theo size':'Chưa đủ thông tin';}if(p.dimensions_mode==='auto'){['length','width','height'].forEach(k=>f.elements.namedItem(k).value=m[k]??'');f.elements.namedItem('height').closest('.vc-field').querySelector('small').textContent=m.length!==undefined?'Auto · Một lốp, chưa bao bì':'Chưa đủ thông tin';}}
root.addEventListener('click',e=>{const el=e.target.closest('[data-action],[data-page]');if(!el||el.disabled||state.busy)return;if(el.dataset.page){go(el.dataset.page);return;}const a=el.dataset.action;if(a==='vtp-row-toggle'&&C.canSettings){
 const key=el.dataset.key,opening=vtpLaunch.row!==key;
 vtpDevToken='';vtpLaunch.warehouses=[];vtpLaunch.selected='';
 vtpLaunch.row=opening?key:'';
 if(opening)vtpLaunch.env=state.viettel_shipping?.env||'production';
 shell();
 const focused=opening?document.getElementById('vc-vtp-title'):[...root.querySelectorAll('[data-action="vtp-row-toggle"]')].find(b=>b.dataset.key===key);
 if(focused){focused.focus();focused.scrollIntoView?.({block:'nearest'});}
 return;
}if(a==='vtp-warehouses'&&C.canSettings){vtpLaunchAction('warehouses');return;}if(a==='vtp-ship-disable'&&C.canSettings){if(confirm('Tắt tạo vận đơn Viettel Post?'))vtpLaunchAction('disable');return;}if(a==='vtp-test'&&C.canSettings){vtpSetup('test');return;}if(a==='vtp-disconnect'&&C.canSettings){if(window.confirm('Xóa token Viettel Post khỏi CRM?'))vtpSetup('disconnect');return;}if(a==='sidebar-toggle'){toggleSidebar();return;}if(a==='reload'&&window.VLCRMOrders?.canLeave&&!window.VLCRMOrders.canLeave()){toast('Lưu hoặc bỏ thay đổi trước khi tải lại.',true);return;}if(a==='close'){if(dirty134()&&!confirm('Bỏ các thay đổi chưa lưu?'))return;state.modal=null;document.getElementById('vc-modal-host').innerHTML='';return;}if(labels[a]){go(a);return;}
if(a.startsWith('proposal-')&&C.canEdit){
 if(a==='proposal-catalog'){proposalState.open=false;shell();return;}
 if(a==='proposal-tab'||a==='proposal-status'||a==='proposal-page'){task(()=>proposalLoad(el.dataset.value|| (a==='proposal-tab'?'pending':proposalState.status),a==='proposal-page'?proposalState.page+Number(el.dataset.step):1));return;}
 if(a==='proposal-open'||a==='proposal-orders-more'){
   task(async()=>{
     const more=a==='proposal-orders-more',id=more?proposalState.selected:el.dataset.id;
     const r=await api('product-proposals/'+id+'/orders'+(more?'?before='+proposalState.related.next_before:''));
     if(more)r.orders=[...proposalState.related.orders,...r.orders];else proposalState.action='approve';
     proposalState.selected=id;proposalState.related=r;shell();document.getElementById('vc-proposal-current')?.scrollIntoView?.({block:'nearest'});
   });return;
 }
}
if(a==='product-filter'){extra={};proposalState.open=false;state.page='products';state.query='';state.brand='';state.category='';state.filter=el.dataset.filter||'all';state.pageNo=1;shell();return;}
if(a==='sync-open'){state.queueOpen=true;shell();document.getElementById('vc-sync-workbench')?.scrollIntoView?.({block:'start',behavior:'smooth'});return;}
if(a==='clear-selection'){state.selected=[];state.manualLinks={};invalidateSync();shell();return;}
if(a==='queue-remove'){state.selected=state.selected.filter(id=>id!==+el.dataset.id);delete state.manualLinks[el.dataset.id];invalidateSync();shell();return;}
if(a==='woo-new'||a==='woo-edit'){state.modal={type:'woo',item:a==='woo-edit'?structuredClone(state.woo.sites.find(s=>s.id===state.wooSite)):{price:true,stock:true,active:true}};renderModal();return;}
if(a==='new-source'||a==='edit-source'){state.modal={type:'source',item:a==='edit-source'?structuredClone(state.sources.find(s=>s.id===el.dataset.id)):{type:'sheet',name:'',active:true,auth_mode:'public',allowed_fields:[]}};renderModal();return;}
if(a==='new-term'||a==='edit-term'){state.modal={type:'term',item:a==='edit-term'?structuredClone(state.terms.find(t=>t.id===el.dataset.id)):{type:el.dataset.type,name:'',code:'',active:true}};renderModal();return;}
if(a==='quick-term'){state.modal.product={...state.modal.product,...formObject()};state.returnProduct=state.modal.product;state.modal={type:'term',item:{type:'category',name:'',code:'',active:true},quick:true};renderModal();document.querySelector('#vc-term-form .vc-modal-body').insertAdjacentHTML('afterbegin','<label class="vc-field"><span>Loại</span><select name="type"><option value="category">Danh mục</option><option value="brand">Thương hiệu</option></select></label>');return;}
if(a==='new'){state.modal={type:'product',product:{sku:'',name:'',brand:'',brand_id:'',category_id:state.category==='__none'?'':state.category,primary_source_id:'',application_ref:'',application_override:false,size:'',tread:'',pr:'',origin:'',load:'',speed:'',dealer_price:null,retail_price:null,stock_mode:'available',qty:null,active:true,weight_mode:'auto',dimensions_mode:'auto',note:''}};renderModal();return;}
if(a==='edit'){state.modal={type:'product',product:structuredClone(state.products.find(p=>p.id===+el.dataset.id))};renderModal();return;}
if(a==='log'){state.modal={type:'log',id:el.dataset.id};renderModal();return;}
if(a==='next'||a==='prev'){state.pageNo+=a==='next'?1:-1;shell();return;}
if(a==='template'){const url=C.templateUrl||'../examples/Vua-Lop-CRM-Mau-nhap-san-pham.xlsx';const link=document.createElement('a');link.href=url;link.download='Vua-Lop-CRM-Mau-nhap-san-pham.xlsx';link.click();return;}
if(a==='export'){download('vualop-crm-san-pham.csv',csv([['SKU','Tên sản phẩm','Hãng','Size','Mã gai','PR','Giá Đại Lý','Giá Freeship','Tình trạng hàng chuẩn','Tồn kho','Danh mục sản phẩm','Ứng dụng tham khảo','Ghi chú'],...filtered().map(p=>[p.sku,p.name,p.brand,p.size,p.tread,p.pr,C.canEdit?p.dealer_price:null,p.retail_price,p.stock_mode==='quantity'?(p.qty>0?'Còn hàng':'Hết hàng'):stock(p),p.qty,termName(p.category_id),p.application_ref,p.note])]));return;}
if(a==='suggest')return skuSuggestion();
if(a==='auto-weight'||a==='auto-dim'){if(a==='auto-weight'){state.modal.product.weight_mode='auto';document.getElementById('vc-weight-label').textContent='Auto';}else{state.modal.product.dimensions_mode='auto';document.getElementById('vc-dim-label').textContent='Auto';}refreshAuto();return;}
if(a==='reset-application'){const f=document.getElementById('vc-product-form'),p=state.modal.product;if(!('application_ref' in (p.source_values||{}))){toast('Chưa có ứng dụng nguồn.',true);return;}f.elements.application_ref.value=p.source_values.application_ref;f.elements.application_override.checked=false;return;}
if(a==='reset-price'||a==='reset-stock'){const f=document.getElementById('vc-product-form'),p=state.modal.product,fields=a==='reset-price'?['dealer_price','retail_price']:['stock_mode','qty'];if(!p.source_values||!fields.some(k=>k in p.source_values)){toast('Chưa có giá trị nguồn. Hãy đọc và áp dụng nguồn trước.',true);return;}fields.forEach(k=>{if(k in p.source_values)f.elements.namedItem(k).value=p.source_values[k]??'';});f.elements.namedItem(a==='reset-price'?'price_override':'stock_override').checked=false;toast('Sẽ dùng lại nguồn khi lưu sản phẩm.');return;}
task(async()=>{if(a==='woo-test'){const r=await api('woo/test',{site_id:state.wooSite});await load();shell();toast(r.message);}else if(a==='woo-resolve'){const r=await api('woo/resolve',{site_id:state.wooSite,product_id:+el.dataset.id,confirmed:true});invalidateSync();shell();toast(r.message);}else if(a==='woo-preview'){if(!state.selected.length||state.selected.length>10)throw Error('Chọn 1–10 sản phẩm tại mục Sản phẩm.');state.wooPreviews=[];state.wooResults=[];const siteId=state.wooSite;for(const id of [...state.selected]){document.getElementById('vc-woo-progress').textContent='Đang đối chiếu '+(state.wooPreviews.length+1)+'/'+state.selected.length;state.wooPreviews.push(await api('woo/preview',{site_id:siteId,ids:[id],remote_id:Number(state.manualLinks[id]||0)}));}shell();}else if(a==='woo-apply'){if(!document.getElementById('vc-woo-confirm')?.checked)throw Error('Chọn xác nhận gửi thay đổi.');const previews=[...state.wooPreviews];state.wooPreviews=[];state.wooResults=[];for(const p of previews){try{const r=await api('woo/apply',{id:p.id,confirmed:true});state.wooResults.push(...r.results);}catch(e){state.wooResults.push({sku:p.entries[0]?.sku,status:'uncertain',message:e.message+' Đọc lại website trước khi gửi đợt mới.'});}shell();}await load();shell();}else if(a==='review-attention'){await api('attention/'+el.dataset.id,{status:el.dataset.status});await load();shell();toast('Đã lưu trạng thái kiểm tra.');}else if(a==='reload'){await load();shell();toast('Đã tải dữ liệu mới nhất.');}else if(a==='read-sheet'){state.preview=await api('sheet',{source_id:el.dataset.id});await load();shell();toast('Đã đọc nguồn. Chưa áp dụng thay đổi.');}else if(a==='parse-file'){const idx=+document.getElementById('vc-sheet-select').value,name=state.workbook.SheetNames[idx];const matrix=XLSX.utils.sheet_to_json(state.workbook.Sheets[name],{header:1,defval:'',raw:true});state.preview=await api('preview',{matrix,source:state.fileName+' · '+name,source_id:state.fileSource});shell();}else if(a==='revise-preview'){const grants={};root.querySelectorAll('.vc-grant:checked').forEach(x=>(grants[x.dataset.sku]??=[]).push(x.value));state.preview=await api('preview-revise',{id:state.preview.id,grants});await load();shell();toast('Đã xem trước lại quyền cập nhật một lần.');}else if(a==='apply'){const result=await api('apply',{id:state.preview.id,confirm_terms:!!document.getElementById('vc-confirm-terms')?.checked});state.preview=null;await load();shell();toast('Đã áp dụng: '+result.summary.create+' mới, '+result.summary.update+' cập nhật; '+result.summary.blocked+' dòng tạm giữ, '+(result.summary.attention||0)+' mục chú ý.');}});
});
root.addEventListener('input',e=>{if(e.target.matches('[data-manual-link]')){updateManualLink(e.target);return;}if(e.target.id==='vc-query'){const input=e.target,pos=input.selectionStart;state.query=input.value;state.pageNo=1;document.getElementById('vc-page').innerHTML=state.page==='woo'?woo():products();syncSelectionControls();const n=document.getElementById('vc-query');n.focus();n.setSelectionRange(pos,pos);return;}const f=e.target.closest('#vc-product-form');if(!f)return;const k=e.target.name;if(k==='application_ref')f.elements.application_override.checked=true;if(['dealer_price','retail_price'].includes(k))f.elements.namedItem('price_override').checked=true;if(['stock_mode','qty'].includes(k))f.elements.namedItem('stock_override').checked=true;if(k==='weight'){state.modal.product.weight_mode='actual';document.getElementById('vc-weight-label').textContent='Số liệu thực tế';}if(['length','width','height'].includes(k)){state.modal.product.dimensions_mode='actual';document.getElementById('vc-dim-label').textContent='Số liệu thực tế';}if(k==='size')refreshAuto();});
root.addEventListener('change',e=>{if(e.target.matches('[data-manual-link]')){updateManualLink(e.target);return;}if(e.target.id==='vc-woo-site'){state.wooSite=e.target.value;state.manualLinks={};invalidateSync();shell();return;}if(e.target.matches('[data-select-product]')){invalidateSync();const id=+e.target.dataset.selectProduct;state.selected=e.target.checked?[...new Set([...state.selected,id])]:state.selected.filter(x=>x!==id);shell();root.querySelector('[data-select-product="'+id+'"]')?.focus({preventScroll:true});return;}if(e.target.id==='vc-select-page'){invalidateSync();const ids=[...root.querySelectorAll('[data-select-product]')].map(x=>+x.dataset.selectProduct);state.selected=e.target.checked?[...new Set([...state.selected,...ids])]:state.selected.filter(x=>!ids.includes(x));shell();root.querySelector('#vc-select-page')?.focus({preventScroll:true});return;}if(e.target.id==='vc-file-source'){state.fileSource=e.target.value;state.preview=null;return;}if(e.target.id==='vc-category'){state.category=e.target.value;state.pageNo=1;shell();return;}if(e.target.closest('#vc-source-form')&&e.target.name==='type'){document.getElementById('vc-sheet-fields').hidden=e.target.value==='file';return;}const am={'vc-attention-query':'attentionQuery','vc-attention-status':'attentionStatus','vc-attention-source':'attentionSource','vc-attention-field':'attentionField'};if(am[e.target.id]){state[am[e.target.id]]=e.target.value;shell();return;}if(e.target.id==='vc-brand'||e.target.id==='vc-filter'){state[e.target.id==='vc-brand'?'brand':'filter']=e.target.value;state.pageNo=1;shell();}if(e.target.id==='vc-file')task(async()=>{const f=e.target.files[0];if(!f)return;if(f.size>5*1024*1024)throw Error('File vượt giới hạn 5 MB.');if(!/\.(xlsx|xls|csv)$/i.test(f.name))throw Error('Chỉ hỗ trợ Excel hoặc CSV.');if(!window.XLSX)throw Error('Không tải được bộ đọc Excel. Hãy tải lại trang.');state.workbook=XLSX.read(await f.arrayBuffer(),{type:'array',sheetRows:5001});state.fileName=f.name;state.preview=null;document.getElementById('vc-workbook').innerHTML=workbookSelect();toast('Đã đọc file. Chọn tab và bấm Phân tích.');});});
root.addEventListener('submit',e=>{e.preventDefault();if(e.target.id==='vc-proposal-review'){
 if(!C.canEdit||state.busy||!proposalState.selected)return;
 const v=Object.fromEntries(new FormData(e.target)),id=proposalState.selected;
 const draft=proposalState.items.find(x=>x.id===id)?.product;
 if(v.action==='approve'&&draft?._rev){state.modal={type:'product',product:{...draft,_qid:id}};renderModal();return}
 task(async()=>{await api('product-proposals/review',{id,action:v.action,product:{name:v.name,sku:v.sku,size:v.size,tread:v.tread,brand_id:v.brand_id,category_id:v.category_id},sku:v.sku,reason:v.reason});await load();await proposalLoad(proposalState.status,1);toast('Đã lưu kết quả duyệt sản phẩm.');});return;
}if(e.target.id==='vc-vtp-launch'){if(!state.busy&&C.canSettings)vtpLaunchAction('enable');return;}if(e.target.id==='vc-vtp-form'){if(state.busy)return;const input=e.target.elements.namedItem('vtp_token'),token=input.value.trim();if(!token){input.focus();toast('Hãy dán token Viettel Post.',true);return;}input.value='';vtpSetup('connect',token);return;}if(e.target.id==='vc-woo-form')task(async()=>{const f=e.target,b=Object.fromEntries(new FormData(f));b.category_map={};f.querySelectorAll('input[name]').forEach(x=>{if(!x.name.startsWith('category_map['))return;const id=x.name.slice(13,-1);b.category_map[id]=x.value;delete b[x.name];});['active','price','stock','clear_credentials'].forEach(k=>b[k]=f.elements.namedItem(k).checked);const r=await api('woo/settings',{...b,id:state.modal.item.id||'',revision:state.woo.revision});state.modal=null;state.wooSite=r.id;state.wooPreviews=[];state.wooResults=[];state.manualLinks={};await load();shell();toast('Đã lưu kết nối; bấm Kiểm tra kết nối.');});if(e.target.id==='vc-product-form')task(async()=>{const p={...state.modal.product,...formObject()};delete p._draft;for(const k of Object.keys(p))if(k.startsWith('attr_')&&!e.target.elements.namedItem(k))delete p[k];if(!p.name.trim()){e.target.elements.namedItem('name').dispatchEvent(new Event('input'));return}
if(!p.sku.trim()){const el=e.target.elements.namedItem('sku');el.nextElementSibling.textContent='Nhập SKU hoặc chọn Lưu nháp.';el.focus();return}
const data={product:p,confirm_source_change:p.confirm_source_change};
if('private_cost' in p){data.cost=p.private_cost;data.cost_lock=!!e.target.querySelector('#costLock')?.checked;delete p.private_cost}
for(const key of Object.keys(p))if(key.startsWith('attr_')){(data.specs??={})[key.slice(5)]=p[key];delete p[key];data.revision=state.config_revision}
if(!p.id&&!p.sku.trim())throw Error('Nhập SKU hoặc chọn Lưu nháp.');if(p._qid){data.draft_id=p._qid;data.draft_rev=p._rev}
await api('products',data);state.modal=null;await load();if(data.draft_id)await proposalLoad();else shell();toast('Đã lưu sản phẩm.');});if(e.target.id==='vc-term-form')task(async()=>{const f=e.target,b=Object.fromEntries(new FormData(f)),quick=state.modal.quick;b.active=f.elements.active.checked;b.type=b.type||state.modal.item.type;const result=await api('catalog',{...state.modal.item,...b,revision:state.config_revision});state.modal=null;await load();if(quick){state.returnProduct[b.type+'_id']=result.id;state.modal={type:'product',product:state.returnProduct};state.returnProduct=null;}shell();toast('Đã lưu danh mục/thương hiệu.');});if(e.target.id==='vc-source-form')task(async()=>{const f=e.target,b=Object.fromEntries(new FormData(f));b.active=f.elements.active.checked;b.clear_credentials=f.elements.clear_credentials.checked;b.allowed_fields=[...f.querySelectorAll('[name="allowed_fields"]:checked')].map(x=>x.value);await api('sources',{...state.modal.item,...b,revision:state.config_revision});state.modal=null;await load();shell();toast('Đã lưu nguồn.');});if(e.target.id==='vc-bulk-form')task(async()=>{const f=e.target,b=Object.fromEntries(new FormData(f)),option=f.elements.value.selectedOptions[0];if(!option||option.disabled)throw Error('Chọn giá trị cần gán.');if(b.value&&option.dataset.kind!==b.field)throw Error('Chọn giá trị đúng loại cần gán.');const items=state.products.filter(p=>state.selected.includes(p.id)).map(p=>({id:p.id,version:p.version}));await api('bulk',{...b,confirmed:f.elements.confirmed.checked,items,revision:state.config_revision});state.selected=[];await load();shell();toast('Đã gán '+items.length+' sản phẩm.');});});
root.addEventListener('keydown',e=>{if(e.key==='Escape'&&state.modal&&!state.busy&&!root.querySelector('dialog[open]')){if(dirty134()&&!confirm('Bỏ các thay đổi chưa lưu?'))return;state.modal=null;document.getElementById('vc-modal-host').innerHTML='';}if(e.key==='Tab'&&state.modal){const els=[...root.querySelectorAll('.vc-modal button:not(:disabled),.vc-modal input:not(:disabled),.vc-modal select:not(:disabled),.vc-modal textarea:not(:disabled)')];if(e.shiftKey&&document.activeElement===els[0]){e.preventDefault();els.at(-1)?.focus();}else if(!e.shiftKey&&document.activeElement===els.at(-1)){e.preventDefault();els[0]?.focus();}}});
task(async()=>{await load();shell();}).catch(()=>{});shell();
})();
