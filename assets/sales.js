(function(){'use strict';
let ctx,C={},edit=null,dirty=false,busy=false,picker=null,remoteDrafts=[],matches=[],validation=null,phone2=false,copyText=null,prints=null,printStarted=false,requestId='',matchTimer=null,matchSequence=0,detail=false;
const clone=v=>structuredClone(v),esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),money=v=>v==null?'Chưa có giá':Number(v).toLocaleString('vi-VN')+' ₫',n=v=>v===''||v==null?null:Number(v);
const receiptLabels=Object.freeze({cash:'Tiền mặt',coach:'Qua nhà xe',carrier:'Qua đơn vị vận chuyển',bank:'Chuyển khoản'});
const paymentLabels={unpaid:'Chưa thu',partial:'Thu một phần',paid:'Đã thu tiền',refunded:'Đã hoàn',inactive:'Không thu',unknown:'Chưa rõ số cần thu'};
function receiptOptions(current,blank='Chưa ghi cách nhận tiền'){return `<option value="">${blank}</option>`+Object.entries(receiptLabels).map(([key,label])=>`<option value="${key}" ${key===current?'selected':''}>${label}</option>`).join('');}
function receiptMethods(o){
 const methods=(o.payments||[]).filter(p=>p.direction==='receive'&&Object.hasOwn(receiptLabels,p.method)).map(p=>p.method);
 return [...new Set([...(Object.hasOwn(receiptLabels,o.receipt_method)?[o.receipt_method]:[]),...methods])];
}
function paymentInfo(o){
 const payments=o.payments||[],hasEntries=o.has_payments??payments.length>0;
 const received=o.net_received??payments.reduce((sum,p)=>sum+(p.direction==='refund'?-1:1)*Number(p.amount||0),0);
 const total=o.total==null?null:Number(o.total);
 const state=o.status==='refunded'?'refunded':['cancelled','failed'].includes(o.status)?'inactive':o.paid_source||(total!=null&&received>0&&received>=total)?'paid':received>0?'partial':total==null?'unknown':total===0?'inactive':'unpaid';
 const remaining=['unpaid','partial'].includes(state)&&total!=null?Math.max(0,total-received):null;
 const methods=receiptMethods(o),method=methods.length>1?'Nhiều cách thu':receiptLabels[methods[0]]||'';
 return {state,label:paymentLabels[state],received,remaining,hasEntries,methods,method};
}
const uid=()=>crypto.randomUUID(),today=()=>{const p=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Ho_Chi_Minh',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());return ['year','month','day'].map(k=>p.find(x=>x.type===k).value).join('-');};
const btn=(t,a,extra='',primary=false)=>`<button type="button" class="vc-btn ${primary?'primary':''}" data-vs="${a}" ${extra} ${busy?'disabled':''}>${t}</button>`;
const field=(title,key,value,type='text')=>`<label class="vs-field"><span>${title}</span><input name="${key}" type="${type}" value="${esc(value)}" ${type==='number'?'min="0" step="1"':''}></label>`;
const dateTime=v=>{const d=new Date(String(v).replace(' ','T')+'Z');return Number.isNaN(d.getTime())?String(v):d.toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh'});};
const lists=f=>Object.values(ctx.data().lookups?.[f]||{}),customers=()=>ctx.customers(),canEdit=()=>!!(C.canOrders??C.canEdit);
function colorStyle(f,value){const item=lists(f).find(x=>x.name===value),c=f==='carrier'?((window.VLCRM.carrierGroups||{})[item?.type]||item?.color):item?.color;return /^#[0-9a-f]{6}$/i.test(c||'')?`style="background:${c};color:${(parseInt(c.slice(1,3),16)*299+parseInt(c.slice(3,5),16)*587+parseInt(c.slice(5,7),16)*114)/1000>145?'#14243b':'#fff'}"`:'';}
const pencil='<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path d="m15 5 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 6Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
function selectStyle(f,value){const style=colorStyle(f,value),width=`width:${Math.max(12,Math.min(38,[...String(value||'Chưa chọn')].length+6))}ch;max-width:100%`;return style?style.replace('style="','style="'+width+';'):`style="${width}"`;}
function refreshSelect(el){if(!el.matches('.vs-lookup-select'))return;el.setAttribute('style',selectStyle(el.name,el.value).slice(7,-1));el.title=el.value||'Chưa chọn';}
function select(f,title,value){const vals=lists(f).filter(x=>x.active);return `<label class="vs-field"><span>${title}</span><select class="vs-lookup-select" name="${f}" title="${esc(value||'Chưa chọn')}" ${selectStyle(f,value)}><option value="">Chưa chọn</option>${value&&!vals.some(x=>x.name===value)?`<option selected value="${esc(value)}">${esc(value)} (đã lưu)</option>`:''}${vals.map(x=>`<option value="${esc(x.name)}" ${colorStyle(f,x.name)} ${value===x.name?'selected':''}>${esc(x.name)}</option>`).join('')}</select></label>`;}
function tagsField(){const selected=String(edit.tags||'').split(/[,;\n]/).map(x=>x.trim()).filter(Boolean),names=[...new Set([...lists('tags').filter(x=>x.active).map(x=>x.name),...selected])];return `<details class="vs-tags"><summary>Nhãn (${selected.length})</summary>${names.map(name=>`<label ${colorStyle('tags',name)}><input type="checkbox" data-tag="${esc(name)}" ${selected.includes(name)?'checked':''}> ${esc(name)}</label>`).join('')||'<small>Chưa có nhãn; quản trị viên khai báo tại menu Nhãn.</small>'}</details>`;}
function total(o){return !o.items.length||o.items.some(l=>l.unit_price==null)?null:o.items.reduce((s,l)=>s+Number(l.qty||0)*Number(l.unit_price),0)+Number(o.shipping||0)-Number(o.order_discount||0);}
function price(l){return l.reference_price!=null&&l.unit_price!=null&&Number(l.reference_price)!==Number(l.unit_price)?`<small class="vs-original"><s>${money(l.reference_price)}</s></small>`:'';}
function capture(){const f=document.getElementById('vs-editor');if(!f||!edit)return;for(const el of f.querySelectorAll('input[name],select[name],textarea[name]')){if(el.type==='checkbox'||el.type==='radio')continue;edit[el.name]=el.name==='shipping'?n(el.value):el.value;}edit.lead_source=edit.page||'';edit.create_customer=!!f.elements.create_customer?.checked;edit.paid_source=!!f.elements.paid_source?.checked;}
function clearMatches(){clearTimeout(matchTimer);matchSequence++;matches=[];}
let sideEditor=false;
function drawerNav(o){const list=window.VLCRMOrderGrid.filtered(),i=list.findIndex(x=>x.id===o.id);return `<div class="vs-drawer-nav">${btn('← Trước','drawer-step',i>0?`data-id="${list[i-1].id}"`:'disabled')}${btn('Sau →','drawer-step',i>=0&&i+1<list.length?`data-id="${list[i+1].id}"`:'disabled')}</div>`;}
let autosaveTimer,savingDraft=false;
function queueDraft(){
 clearTimeout(autosaveTimer);
 if(!edit||edit.id||!canEdit()||!dirty)return;
 const target=edit;
 autosaveTimer=setTimeout(async()=>{
 if(target!==edit||!dirty)return;
 if(busy||picker||savingDraft){queueDraft();return;}
 if(!document.getElementById('vs-editor'))return;
 capture();
 if(!edit.items.length&&!edit.phone1&&!edit.customer_name&&!edit.address)return;
 savingDraft=true;
 const note=document.getElementById('crm-auto');
 if(note)note.textContent='Đang lưu nháp…';
 try{
 const r=await ctx.api('sales/drafts/save',{order:target,draft_id:target.draft_id,draft_version:target.draft_version});
 Object.assign(target,r);
 if(edit===target){const n=document.getElementById('crm-auto');if(n)n.textContent='Đã lưu nháp · '+new Date().toLocaleTimeString('vi-VN');}
 await load();
 }catch{ctx.toast('Chưa xác nhận lưu nháp. Kiểm tra bản nháp trước khi tiếp tục.',true);if(note)note.textContent='Chưa xác nhận';}
 finally{savingDraft=false;}
 },3500);
}
function open(o,mode='modal'){sideEditor=mode==='drawer';clearMatches();copyText=prints=picker=null;edit=clone(o);edit.page=edit.page||edit.lead_source||'';edit.items??=[];edit.order_discount??=0;edit.shipping??=0;edit.date??=today();edit.status??='pending';edit.phone1??='';edit.phone2??='';phone2=!!edit.phone2;detail=mode==='detail';dirty=false;validation=null;requestId=uid();paint();document.querySelector('#vs-editor input')?.focus();}
function newOrder(items=[],client=null){open({code:'',date:today(),status:'pending',source_abbr:'CZ',customer_id:0,items,shipping:0,order_discount:0,salesperson:lists('salesperson').find(v=>v.id===ctx.data().salesperson_id)?.name||'',paid_source:false,create_customer:true,...(client?{customer_id:client.id,customer_name:client.name,phone1:client.phone1,phone2:client.phone2,province:client.province,address:client.address,create_customer:false}:{})});}
function close(){if(busy)return;if(savingDraft)return;if(dirty&&!confirm(edit?.draft_id?'Đóng đơn? Bản nháp gần nhất vẫn được giữ.':'Bỏ thay đổi chưa lưu?'))return;const current=edit;const finish=()=>{if(edit!==current)return;clearMatches();edit=picker=prints=copyText=null;dirty=false;detail=false;validation=null;paint();};const box=document.querySelector('.vs-dialog');if(box&&window.VLCRMMotion)window.VLCRMMotion.dismiss(box,finish);else finish();}
function paint(){ctx.repaint();queueMicrotask(()=>{if(typeof document==='undefined'||!document.documentElement)return;const box=document.querySelector('.vs-overlay .vs-dialog');if(box&&!box.contains(document.activeElement))box.querySelector('input:not(:disabled),textarea:not(:disabled),select:not(:disabled),button:not(:disabled)')?.focus();});}
async function run(fn){if(busy)return;busy=true;paint();try{await fn();}catch(e){ctx.toast(e.message,true);}finally{busy=false;paint();}}
function pickCustomer(id){const c=matches.find(c=>c.id===Number(id))||customers().find(c=>c.id===Number(id));if(!c)return;capture();edit.customer_id=c.id;edit.customer_name=c.name;for(const k of ['phone1','phone2','province','address'])edit[k]=c[k]||'';edit.create_customer=false;phone2=!!edit.phone2;matches=[];dirty=true;queueDraft();validation=null;paint();}
function scheduleMatch(){clearTimeout(matchTimer);const token=++matchSequence,phones=[edit.phone1,edit.phone2].filter(Boolean);if(!phones.some(p=>p.replace(/\D/g,'').length>=6)){matches=[];document.getElementById('vs-matches')?.replaceChildren();return;}matchTimer=setTimeout(async()=>{try{const r=await ctx.api('sales/match',{phone1:edit.phone1,phone2:edit.phone2});if(token!==matchSequence||!edit)return;matches=r.customers;const el=document.getElementById('vs-matches');if(el)el.innerHTML=matchUI();}catch(e){if(token===matchSequence)ctx.toast(e.message,true);}},300);}
function matchUI(){return matches.length?`<b>Khách khớp SĐT — chọn để dùng thông tin</b>${matches.map(c=>`<button type="button" data-vs="customer" data-id="${c.id}"><b>${esc(c.name)}</b> · ${esc(c.phone1)} ${esc(c.phone2)}<small>${esc(c.province)} · ${esc(c.address)}</small></button>`).join('')}`:'';}
function repeat(o){const id=Number(o.customer_id||0);return id&&ctx.data().orders.some(p=>p.id!==o.id&&p.customer_id===id&&p.status==='completed'&&(p.date<o.date||(p.date===o.date&&(!o.id||p.id<o.id))));}
function lines(items,area='edit'){return `<div class="vs-lines">${items.map((l,i)=>`<div class="vs-line"><div><b>${esc(l.description||l.sku)}</b><small>${esc(l.catalog_sku||l.sku||(l.proposal_id?'SKU chưa được cấp':'SKU chưa khớp'))}</small>${l.proposal_id&&!l.product_id?`<span class="og-proposal-tag">${l.proposal_status==='rejected'?'Cần đối chiếu':'Chờ duyệt'}</span>`:''}</div><label>SL<input type="number" min="1" step="1" data-vs-line="${i}" data-vs-area="${area}" data-vs-field="qty" value="${esc(l.qty)}" ${!canEdit()||busy?'disabled':''}></label><label>Giá bán thực tế<input type="number" min="0" step="1" data-vs-line="${i}" data-vs-area="${area}" data-vs-field="unit_price" value="${esc(l.unit_price)}" ${!canEdit()||busy?'disabled':''}>${price(l)}</label><div><strong data-vs-line-total="${i}">${money(l.unit_price==null?null:l.qty*l.unit_price)}</strong>${canEdit()?btn('×','remove',`data-index="${i}" data-area="${area}" aria-label="Bỏ sản phẩm ${i+1}"`):''}</div></div>`).join('')||'<p class="vs-empty">Chưa chọn sản phẩm. Bấm Thêm sản phẩm để tìm và chọn nhiều mã.</p>'}</div>`;}
function validationUI(){if(!validation)return '';return `<div class="vs-validation">${validation.errors.map(x=>`<p class="vs-error">${esc(x)}</p>`).join('')}${validation.warnings.map(x=>`<p>${esc(x)}</p>`).join('')}${validation.duplicates.length?`<b>Có thể trùng đơn — kiểm tra trước khi lưu</b>${validation.duplicates.map(o=>`<p>${esc(o.code)} · ${esc(o.date)} · ${esc(ctx.data().statuses[o.status])}</p>`).join('')}`:''}${!validation.errors.length&&(validation.warnings.length||validation.duplicates.length)?btn('Đã kiểm tra — tiếp tục lưu','save-confirm','',true):''}</div>`;}
const historyActions={'order.save':'Cập nhật đơn','order.import':'Cập nhật từ file / Sheet','order.customer.link':'Liên kết hồ sơ khách','order.payment':'Ghi nhận thu / hoàn tiền','order.print.confirm':'Xác nhận in phiếu','order.unlock':'Cho nguồn cập nhật'};
function historyUI(id){return `<details class="vs-history" data-vs-history="${id}"><summary>Lịch sử đơn hàng</summary><div aria-live="polite" class="vs-history-content"><ol class="vs-history-list"></ol><div class="vs-history-status"></div></div></details>`;}
async function loadHistory(box,before=0){
 const list=box.querySelector('.vs-history-list'),status=box.querySelector('.vs-history-status');
 if(box.dataset.loading)return;box.dataset.loading='1';status.textContent='Đang tải lịch sử…';
 try{
  const result=await ctx.api('orders/'+Number(box.dataset.vsHistory)+'/history'+(before?'?before='+before:''));
  if(!box.isConnected)return;
  list.insertAdjacentHTML('beforeend',result.events.map(v=>{
   const title=v.created?(v.action==='order.import'?'Tạo đơn từ file / Sheet':'Tạo đơn'):historyActions[v.action]||'Cập nhật đơn';
   return `<li><strong>${esc(title)}</strong><small>${esc(v.actor)} · ${esc(dateTime(v.at))}</small>${v.changes.length?`<ul>${v.changes.map(c=>`<li><b>${esc(c.label)}:</b> ${esc(c.before)} → ${esc(c.after)}</li>`).join('')}</ul>`:''}</li>`;
  }).join(''));
  box.dataset.loaded='1';
  status.innerHTML=result.next_before?`<button type="button" class="vc-btn" data-history-before="${Number(result.next_before)}">Xem lịch sử cũ hơn</button>`:list.children.length?'':'Chưa có nhật ký cho đơn này.';
 }catch(e){if(box.isConnected)status.innerHTML=`<p>${esc(e.message||'Không tải được lịch sử.')}</p><button type="button" class="vc-btn" data-history-before="${before}">Thử lại</button>`;}
 finally{delete box.dataset.loading;}
}
document.addEventListener('toggle',e=>{const box=e.target;if(box.matches?.('[data-vs-history]')&&box.open&&!box.dataset.loaded)loadHistory(box);},true);
document.addEventListener('click',e=>{const button=e.target.closest?.('[data-history-before]');if(button)loadHistory(button.closest('[data-vs-history]'),Number(button.dataset.historyBefore));});
function editor(){const o=edit;return `<div class="vs-editor-shell" data-editing="${Number(o.id)||0}"><header><strong role="status" id="vl-presence"></strong><h2>${o.id?'Chỉnh sửa · '+esc(o.code):o.draft_id?'Tiếp tục bản nháp':'Tạo đơn hàng'}</h2>${!o.id?'<small id="crm-auto">Nháp tự lưu sau 3,5 giây</small>':''}${sideEditor?drawerNav(o):''}${btn('×','close','aria-label="Đóng đơn"')}</header><div class="vs-body">${picker?pickerUI():`<form id="vs-editor"><fieldset ${!canEdit()||busy?'disabled':''}><div class="vs-top"><section><h3>Khách hàng ${repeat(o)?'<span class="vs-repeat">Mua lại</span>':''}</h3><div class="vs-form-grid">${field('Tên khách','customer_name',o.customer_name)}${field('SĐT 1','phone1',o.phone1,'tel')}${field('Số điện thoại 2','phone2',o.phone2,'tel')}${field('Tỉnh/thành','province',o.province)}<label class="vs-field vs-wide"><span>Địa chỉ nhận hàng</span><textarea name="address">${esc(o.address)}</textarea></label></div><div id="vs-matches">${matchUI()}</div>${!o.id?`<label class="vc-check"><input name="create_customer" type="checkbox" ${o.create_customer!==false?'checked':''}> Lưu hồ sơ khách nếu chưa chọn</label>`:''}</section><section><h3>Đơn hàng & giao nhận</h3><div class="vs-form-grid">${field('Ngày đơn','date',o.date,'date')}<label class="vs-field"><span>Trạng thái</span><select name="status">${Object.entries(ctx.data().statuses).map(([k,v])=>`<option value="${k}" ${o.status===k?'selected':''}>${esc(v)}</option>`).join('')}</select></label>${select('carrier','Vận chuyển',o.carrier)}${select('page','Nguồn chốt',o.page)}${select('salesperson','Người chốt',o.salesperson)}</div>${tagsField()}</section></div><section class="vs-products"><h3>Sản phẩm ${canEdit()?btn('+ Thêm / Chọn sửa sản phẩm','pick','',true):''}</h3>${lines(o.items)}</section><details class="vs-more"><summary>Ghi chú & thông tin bổ sung</summary>${o.manual_lock?'<small>Đơn đã sửa trong CRM: đang bảo vệ khỏi ghi đè từ file/Sheet.</small>':''}<div class="vs-form-grid">${!o.id?field('Mã nguồn cho mã đơn tự động','source_abbr',o.source_abbr||'CZ'):''}${field('Mã vận đơn','tracking',o.tracking)}${field('Tiến độ giao hàng','delivery_status',o.delivery_status)}${field('Phí ship khách trả','shipping',o.shipping,'number')}<label class="vs-field"><span>Ghi chú nội bộ</span><textarea name="notes">${esc(o.notes)}</textarea></label><label class="vs-field"><span>Cách nhận tiền</span><select name="receipt_method">${receiptOptions(o.receipt_method)}</select></label><label class="vs-field"><span>Lưu ý giao hàng (in trên phiếu)</span><textarea name="delivery_note" maxlength="2000">${esc(o.delivery_note)}</textarea></label><label class="vc-check"><input name="paid_source" type="checkbox" ${o.paid_source?'checked':''}> Xác nhận đã thu (không tự tạo giao dịch)</label></div>${Number(o.order_discount)>0?'<p>Đơn có điều chỉnh tổng tiền lịch sử; giá trị đã lưu được giữ khi sửa.</p>':''}</details></fieldset></form>${validationUI()}${o.id?`${historyUI(o.id)}<div class="vs-secondary">${btn('Sao chép nội dung','copy')}${btn('In phiếu','print')}${canEdit()?btn('Nhân bản đơn','duplicate'):''}${C.canPayments?btn('Ghi nhận thu / hoàn tiền','payment'):''}${C.canImport&&o.manual_lock?btn('Cho nguồn cập nhật','unlock'):''}</div>`:`<div class="vs-secondary">${btn('Sao chép bản nhập','copy')}</div>`}`}</div><footer> ${picker?pickerFooter():`<strong>Tổng đơn: <span id="vs-total">${money(total(o))}</span></strong>${btn('Hủy / Đóng','close')}${canEdit()&&!o.id?btn('Lưu nháp','draft-save'):''}${canEdit()?btn(busy?'Đang xử lý…':'Lưu đơn hàng','save','',true):''}`}</footer></div>`;}
function normalize(v){return String(v||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/đ/g,'d').replace(/zr/g,'r').replace(/[^a-z0-9]/g,'');}
function stock(p){return !p.active?'Ngừng kinh doanh':p.stock_mode==='out'||p.stock_mode==='quantity'&&Number(p.qty)===0?'Hết hàng':p.stock_mode==='unknown'?'Chưa rõ tồn':'Còn hàng';}
function proposalHints(data){
 const S=window.VLCRMSearch,sku=String(data.sku||'').trim().toUpperCase(),size=S.code(data.size),brand=S.code(data.brand),tread=S.code(data.tread);
 const candidates=ctx.products().filter(p=>(sku&&p.sku===sku)||(size&&brand&&tread&&S.code(p.size)===size&&S.code(p.brand).includes(brand)&&S.code(p.tread)===tread))
   .sort((a,b)=>Number(b.sku===sku)-Number(a.sku===sku)).slice(0,5);
 return candidates.length?`<p>${candidates[0].sku===sku?'SKU đã có trong danh mục. Chọn mã hiện có hoặc sửa SKU.':'Sản phẩm gần giống để đối chiếu:'}</p>${candidates.map(p=>btn(esc(p.name)+' · '+esc(p.sku),'proposal-select',`data-id="${p.id}"`)).join('')}`:'';
}
function proposalForm(){
 const d=picker.proposal.fields,fields={name:['Tên sản phẩm','Maxxis 5.00-12 C699L 14PR Gai ngang (lốp to)',250],brand:['Thương hiệu','Maxxis',100],size:['Quy cách / size','5.00-12',100],tread:['Mã gai / mẫu','C699L',100],sku:['SKU nếu đã biết','VD: MAX-50012-C699L',100]};
 return `<section class="vs-proposal"><h3>Đề xuất sản phẩm mới</h3><p>Dùng ngay cho đơn đang nhập. Sản phẩm vào danh sách Chờ duyệt để bổ sung vào danh mục.</p>
 <form id="vs-proposal-form"><div class="vs-form-grid">${Object.entries(fields).map(([k,[title,placeholder,max]])=>`<label class="vs-field ${k==='name'?'vs-wide':''}"><span>${title}</span><input name="${k}" maxlength="${max}" value="${esc(d[k])}" placeholder="${placeholder}" ${k==='name'?'required':''} ${busy?'disabled':''}></label>`).join('')}</div>
 <div data-proposal-hints aria-live="polite">${proposalHints(d)}</div><div class="vc-actions">${btn('Quay lại danh sách chọn','proposal-cancel')}<button type="submit" class="vc-btn primary" ${busy?'disabled':''}>Lưu đề xuất và thêm vào đơn</button></div></form></section>`;
}
function pickerFooter(){return picker.proposal?'':btn('Hủy chọn','picker-cancel')+btn('Áp dụng vào đơn','picker-apply','',true);}
function pickerTotals(){const a=picker.items;return 'Tổng SL: '+a.reduce((s,l)=>s+Number(l.qty||0),0)+' · Tiền hàng: '+money(a.some(l=>l.unit_price==null)?null:a.reduce((s,l)=>s+l.qty*l.unit_price,0));}
function pickerUI(){if(picker.proposal)return proposalForm();const search=window.VLCRMSearch.query(picker.q),terms=ctx.terms?.()||[];let result=ctx.products().filter(p=>search.matches(window.VLCRMSearch.product(p),[p.sku,p.size])&&(!picker.brand||p.brand_id===picker.brand)&&(!picker.category||p.category_id===picker.category)&&(!picker.stock||stock(p)===picker.stock));if(picker.q.trim())result.sort((a,b)=>search.rank(b)-search.rank(a));return `<div class="vs-picker"><section><h3>Tìm sản phẩm</h3><input id="vs-product-query" placeholder="Tên, SKU, size hoặc mã gai…" value="${esc(picker.q)}"><div class="vs-picker-filters">${[['category','Danh mục'],['brand','Thương hiệu']].map(([k,t])=>`<select data-vs-filter="${k}" aria-label="${t}"><option value="">Tất cả ${t.toLowerCase()}</option>${terms.filter(x=>x.type===k).map(x=>`<option value="${esc(x.id)}" ${picker[k]===x.id?'selected':''}>${esc(x.name)}</option>`).join('')}</select>`).join('')}<select data-vs-filter="stock" aria-label="Tình trạng hàng"><option value="">Tất cả tồn kho</option>${['Còn hàng','Hết hàng','Chưa rõ tồn','Ngừng kinh doanh'].map(x=>`<option ${picker.stock===x?'selected':''}>${x}</option>`).join('')}</select></div><p>${btn('+ Thêm sản phẩm chưa có','proposal-open')}</p><p>${result.length} kết quả · Hiện tối đa 40 mỗi lần, nhập thêm để thu hẹp.</p><div class="vs-results">${result.slice(0,40).map(p=>`<article><div><b>${esc(p.name)}</b><small>${esc(p.sku)}</small><span class="vs-stock ${stock(p)==='Còn hàng'?'good':'warn'}">${stock(p)}</span> · ${money(p.retail_price)}</div>${btn('+ Thêm','add',`data-id="${p.id}"`)}${btn('Giá khác','add-separate',`data-id="${p.id}"`)}</article>`).join('')||'<p>Không có sản phẩm phù hợp.</p>'}</div></section><section><h3>Danh sách chọn (${picker.items.length})</h3>${lines(picker.items,'picker')}<strong id="vs-picker-total" aria-live="polite">${pickerTotals()}</strong></section></div>`;}
function openPicker(o,apply){if(!canEdit())return;picker={items:clone(o.items),q:'',brand:'',category:'',stock:'',apply};paint();document.getElementById('vs-product-query')?.focus();}
function overlay(){if(copyText!==null)return modal('Nội dung chốt đơn',`<textarea id="vs-copy-text" readonly>${esc(copyText)}</textarea>`,btn('Đóng','aux-close')+btn('Sao chép','clipboard','',true));if(prints)return modal('In phiếu 100 × 150 mm',`<p>Chọn đúng giấy 100 × 150 mm, tỷ lệ 100%, tắt đầu/chân trang trình duyệt. In xong mới xác nhận để gắn nhãn.</p><label class="vc-check vs-print-price"><input type="checkbox" id="vs-print-price" ${prints.showPrices?'checked':''}> Hiện giá tiền</label><div class="vs-print-preview"><iframe class="vc-pd-live-preview" title="Xem trước phiếu in" srcdoc="${esc(printDocument())}"></iframe></div>`,btn('Đóng','aux-close')+btn('Mở cửa sổ in','print-start','',true)+(printStarted&&canEdit()?btn('Xác nhận đã in thành công','print-confirm'):''));if(edit&&!detail)return `<div class="og-overlay vs-overlay ${sideEditor?'vs-side-overlay':''}"><section class="og-dialog vs-dialog" role="dialog" aria-modal="true" aria-label="${edit.id?'Sửa đơn hàng':'Tạo đơn hàng mới'}">${editor()}</section></div>`;if(picker&&!edit)return modal('Chọn nhiều sản phẩm',pickerUI(),pickerFooter(),'vs-dialog');return '';}
function modal(title,body,foot,extra=''){return `<div class="og-overlay vs-overlay"><section class="og-dialog vs-dialog ${extra}" role="dialog" aria-modal="true" aria-label="${title}"><header><h2>${title}</h2></header><div class="vs-body">${body}</div><footer>${foot}</footer></section></div>`;}
async function save(confirmWarnings=false){capture();validation=await ctx.api('sales/validate',{order:edit});if(validation.errors.length||!confirmWarnings&&(validation.warnings.length||validation.duplicates.length))return;const body={order:edit,request_id:requestId,...edit.draft_id?{draft_id:edit.draft_id,draft_version:edit.draft_version}:{}};const r=await ctx.api('orders/save',body);if(!r.order?.id)throw Error('Máy chủ chưa xác nhận mã đơn. Kiểm tra danh sách trước khi lưu lại.');
const wasDrawer=sideEditor, saved=r.order, rows=ctx.data().orders, i=rows.findIndex(o=>o.id===saved.id);if(i>=0)rows[i]=saved;else rows.unshift(saved);
dirty=false;edit=null;detail=false;validation=null;clearMatches();
let refreshFailed=false;try{await ctx.loadOrders();}catch{refreshFailed=true;}
if(wasDrawer)open(saved,'drawer');
ctx.toast('Đã lưu đơn '+saved.code+(refreshFailed?'. Chưa tải lại được danh sách; hãy tải lại khi kết nối ổn định.':''),refreshFailed);}
async function load(){if(canEdit()){const r=await ctx.api('sales/drafts');remoteDrafts=r.drafts||[];}}
function draftList(){if(!canEdit()||!remoteDrafts.length)return '';return `<details class="vc-card vc-pad vs-drafts"><summary>Bản nháp (${remoteDrafts.length}) — tiếp tục đơn đang nhập</summary>${remoteDrafts.map(d=>`<div><b>${esc(d.order.customer_name||d.order.phone1||'Chưa có tên khách')}</b><span>${esc(dateTime(d.updated_at))} · ${(d.order.items||[]).length} sản phẩm</span>${btn('Tiếp tục','draft-open',`data-key="${esc(d.draft_id)}"`)}</div>`).join('')||'<p>Chưa có bản nháp. Nháp không tính vào doanh số.</p>'}${remoteDrafts.length===200?'<p>Hiện tối đa 200 bản nháp mới nhất.</p>':''}</details>`;}
function customerText(o){
 const fmt=v=>v==null?'Chưa có giá':Number(v).toLocaleString('vi-VN')+' đ';
 const single=v=>String(v??'').trim().replace(/\s+/g,' ');
 const name=o.name_fallback||[o.code,o.phone1,o.phone2].filter(Boolean).includes(o.customer_name)?'':single(o.customer_name);
 const p=paymentInfo({...o,total:o.total??total(o)});
 const items=o.items.map((l,i)=>{
  const title=single(l.description||l.sku);
  const isTire=!/(^|\s)(săm|yếm|van)(\s|$)/iu.test(title)&&!/(?:-SAM|-YEM|VANCAOSU)$/i.test(l.sku||'')&&(/\b\d{3}(?:\/\d{2,3})?(?:Z?R)\d{2}(?:C|LT)?\b/i.test(title)||/\b\d{1,2}\.\d{2}[R-]\d{2}\b/i.test(title));
  return `${i+1}. ${single(l.description||l.sku)}${l.sku&&l.description?' ('+single(l.sku)+')':''}\n   - Số lượng: ${l.qty}${isTire?' lốp':''} x ${fmt(l.unit_price)}${isTire&&l.unit_price!=null?'/lốp':''}\n   -> Thành tiền: ${fmt(l.unit_price==null?null:l.qty*l.unit_price)}`;
 });
 const city=single(o.province),address=single(o.address);
 const rows=[`VUA LỐP HƯNG THỊNH | ${o.code||'BẢN NHÁP CHƯA CÓ MÃ'}`,`- Tên khách: ${name}`,`- SĐT: ${[o.phone1,o.phone2].filter(Boolean).join(' / ')}`,`- Địa chỉ: ${[address,city&& !address.toLocaleLowerCase('vi').includes(city.toLocaleLowerCase('vi'))?city:''].filter(Boolean).join(', ')}`,'','SẢN PHẨM',...items,'',`- Phí giao hàng: ${fmt(o.shipping)}`,`TỔNG ĐƠN: ${fmt(o.total??total(o))}`];
 if(String(o.notes??'').trim())rows.push('',`Lưu ý: ${String(o.notes).trim()}`);
 if(p.state==='paid')rows.push(`Thanh toán: Đã thu tiền${p.method?' · '+p.method:''}`);
 else if(o.id&&p.remaining!=null)rows.push(`Còn cần thanh toán: ${fmt(p.remaining)}${p.method?' · '+p.method:''}`);
 else if(p.method)rows.push(`Cách nhận tiền: ${p.method}`);
 return rows.map(line=>line.trimEnd()).join('\n');
}
function printAddress(o){
 const province=String(o.province??'').trim(),address=String(o.address??'').trim();
 return `<div class="pd-address${province?' has-province':''}"><div><small>Địa chỉ</small><div>${esc(address)}</div></div>${province?`<div><small>Tỉnh/TP</small><strong>${esc(province)}</strong></div>`:''}</div>`;
}
function printMarkup(records,showPrices=true){return customMarkup(records,defaultDesign(),showPrices);}
const designBlocks={logo:'Logo và thông tin cửa hàng',order:'Mã đơn và ngày',customer:'Tên người nhận',phone:'Số điện thoại',address:'Địa chỉ nhận',carrier:'Đơn vị vận chuyển',items:'Danh sách sản phẩm',sku:'SKU và đơn giá',subtotal:'Tiền hàng',shipping:'Cước vận chuyển',total:'Tổng đơn và thanh toán'};
const defaultBrand={name:'VUA LỐP HƯNG THỊNH',tagline:'PHÂN PHỐI LỐP & ẮC QUY',address:'',contact:'',phone:'0969 062 619',logo_id:0,logo_url:''};
const sellerProfile=()=>({...defaultBrand,...C.storeProfile});
const defaultDesign=()=>({blocks:Object.keys(designBlocks).map(key=>({key,visible:key!=='sku'})),font:9,margin:3,logo_width:20,logo_height:11,brand:null});
let customBrand=null;
const normalizedDesign=t=>{
 const d=structuredClone({...defaultDesign(),...t});
 if(!d.blocks.some(b=>b.key==='carrier'))d.blocks.splice(d.blocks.findIndex(b=>b.key==='address')+1,0,{key:'carrier',visible:true});
 return d;
};
let storeDraft=null,storeBusy=false;
const logoSrc=brand=>brand.logo_url||((C.assetBase||'')+'assets/print-logo.png');
const brandFields=(brand,scope,editable)=>[
 ['name','Tên cửa hàng / Đơn vị bán hàng',180,'text'],['tagline','Dòng giới thiệu',140,'text'],['contact','Người liên hệ',140,'text'],['phone','Số điện thoại',45,'tel'],['address','Địa chỉ cửa hàng',300,'text']
].map(([key,label,max,type])=>`<label class="vc-field"><span>${label}</span><input type="${type}" name="${key}" data-brand-scope="${scope}" maxlength="${max}" value="${esc(brand[key])}" ${key==='name'?'required':''} ${editable?'':'disabled'}></label>`).join('');
function logoControl(brand,scope,editable){
 return `<div class="vc-brand-logo"><img src="${esc(logoSrc(brand))}" alt="Logo cửa hàng"><span>${brand.logo_url?'Logo đã chọn':'Logo mặc định'}</span>${editable?`${C.canPickLogo?`<button type="button" class="vc-btn" data-brand-logo="${scope}">Chọn logo</button>`:''}${brand.logo_id?`<button type="button" class="vc-btn" data-brand-clear="${scope}">Dùng logo mặc định</button>`:''}` : ''}</div>`;
}
function storePage(){
 const store=storeDraft??=sellerProfile();
 return `<article class="vc-card"><div class="vc-card-head"><div><h2>Cửa hàng / Đơn vị bán hàng</h2><p>Thông tin mặc định trên phiếu Đơn Đặt Hàng.</p></div></div><form id="vc-store-form"><fieldset class="vc-form-grid vc-pad" ${!C.canSettings||storeBusy?'disabled':''}>${brandFields(store,'store',C.canSettings)}<div class="wide" id="vc-store-logo">${logoControl(store,'store',C.canSettings)}</div></fieldset>${C.canSettings?'<div class="vc-card-foot"><button type="submit" class="vc-btn primary">Lưu thông tin cửa hàng</button></div>':''}</form></article>`;
}
function refreshBrandControls(scope){
 if(scope==='store'){
  const el=document.getElementById('vc-store-logo');if(el)el.innerHTML=logoControl(storeDraft,'store',C.canSettings);
 }else{
  const el=document.getElementById('vc-pd-logo');if(el)el.innerHTML=logoControl(designDraft.brand,'print',C.canSettings);
  refreshDesignPreview();
 }
}
document.addEventListener('input',e=>{
 const el=e.target,scope=el.dataset.brandScope;
 if(!scope||!C.canSettings)return;
 const target=scope==='store'?storeDraft:designDraft?.brand;
 if(target)target[el.name]=el.value;
});
document.addEventListener('submit',async e=>{
 const form=e.target;
 if(form.id!=='vc-store-form'||!C.canSettings||storeBusy)return;
 e.preventDefault();if(!form.reportValidity())return;
 const submit=form.querySelector('[type=submit]'),fields=form.querySelector('fieldset');
 storeBusy=true;submit.disabled=true;fields.disabled=true;
 let saved=false;
 try{
  const res=await ctx.api('sales/store-profile',{...storeDraft,logo_id:Number(storeDraft.logo_id||0)});
  C.storeProfile=res.store;storeDraft=sellerProfile();saved=true;
  ctx.toast('Đã lưu thông tin cửa hàng.');
 }catch(err){ctx.toast(err.message,true);}
 finally{
  storeBusy=false;
  if(saved&&document.getElementById('vc-store-form'))ctx.repaint();
  else {submit.disabled=false;fields.disabled=false;}
 }
});
document.addEventListener('click',e=>{
 const trigger=e.target.closest?.('[data-brand-logo],[data-brand-clear]');
 if(!trigger||!C.canSettings||storeBusy||designBusy)return;
 const scope=trigger.dataset.brandLogo||trigger.dataset.brandClear,target=scope==='store'?storeDraft:designDraft?.brand;
 if(!target)return;
 if(trigger.dataset.brandClear){target.logo_id=0;target.logo_url='';refreshBrandControls(scope);return;}
 if(!C.canPickLogo||!window.wp?.media)return;
 const frame=window.wp.media({title:'Chọn logo cửa hàng',button:{text:'Dùng logo này'},library:{type:'image'},multiple:false});
 frame.on('select',()=>{
  const file=frame.state().get('selection').first()?.toJSON();
  if(!file||!['image/png','image/jpeg','image/webp','image/gif'].includes(file.mime)){ctx.toast('Chọn ảnh JPG, PNG, WEBP hoặc GIF.',true);return;}
  target.logo_id=Number(file.id);target.logo_url=file.sizes?.medium?.url||file.url||'';
  if((scope==='store'?storeDraft:designDraft?.brand)===target)refreshBrandControls(scope);
 });
 frame.open();
});

let designDraft=null,previewId=0,designBusy=false,dragKey='';
function design(){const t=designDraft??=structuredClone(normalizedDesign(C.printTemplate)),orders=ctx.data().orders;
return `<article class="vc-card vc-pad"><p>Mẫu giấy 100 × 150 mm. Kéo thả khối hoặc dùng ↑ ↓; bỏ dấu tích để ẩn trường.</p><div class="vc-print-editor"><div><label>Cỡ chữ (pt) <input type="number" data-pd-number="font" min="8" max="13" value="${t.font}" ${C.canSettings?'':'disabled'}></label> <label>Lề (mm) <input type="number" data-pd-number="margin" min="2" max="8" value="${t.margin}" ${C.canSettings?'':'disabled'}></label>
<ol>${t.blocks.map((b,i)=>`<li draggable="${!!C.canSettings}" data-pd-key="${b.key}"><label><input type="checkbox" data-pd-visible="${b.key}" ${b.visible?'checked':''} ${C.canSettings?'':'disabled'}> ${designBlocks[b.key]}</label>${C.canSettings?`<span><button type="button" class="vc-btn" data-pd="up" aria-label="Đưa ${designBlocks[b.key]} lên" ${i===0?'disabled':''}>↑</button><button type="button" class="vc-btn" data-pd="down" aria-label="Đưa ${designBlocks[b.key]} xuống" ${i===t.blocks.length-1?'disabled':''}>↓</button></span>`:''}</li>`).join('')}</ol>
<fieldset class="vc-pd-brand" ${t.blocks.find(b=>b.key==='logo')?.visible?'':'hidden'} ${!C.canSettings||designBusy?'disabled':''}><legend>Logo và thông tin cửa hàng</legend>
<div class="vc-pd-logo-size"><label class="vc-field"><span>Rộng logo (mm)</span><input type="number" data-pd-number="logo_width" min="8" max="38" value="${t.logo_width}"></label><label class="vc-field"><span>Cao logo (mm)</span><input type="number" data-pd-number="logo_height" min="6" max="25" value="${t.logo_height}"></label></div>
<label class="vc-field">Thông tin trên phiếu<select id="vc-pd-inherit"><option value="store">Mặc định từ cửa hàng</option><option value="custom" ${t.brand?'selected':''}>Tùy chỉnh riêng</option></select></label>
${t.brand?`<div class="vc-form-grid" id="vc-pd-brand-fields">${brandFields(t.brand,'print',C.canSettings)}<div class="wide" id="vc-pd-logo">${logoControl(t.brand,'print',C.canSettings)}</div></div>`:`<p><b>${esc(sellerProfile().name)}</b>${sellerProfile().phone?' · '+esc(sellerProfile().phone):''}</p><small>Đổi thông tin chung ở mục Cửa hàng. Chọn Tùy chỉnh riêng để thay đổi logo và nội dung trên phiếu.</small>`}
</fieldset>
${C.canSettings?`<button type="button" class="vc-btn" data-pd="reset">Khôi phục mặc định</button> <button type="button" class="vc-btn primary" data-pd="save" ${designBusy?'disabled':''}>Áp dụng mẫu</button>`:''}</div>
<div><label>Đơn xem trước <select id="vc-pd-order"><option value="">Chọn đơn có sẵn</option>${orders.map(o=>`<option value="${o.id}" ${o.id===previewId?'selected':''}>${esc(o.code)}</option>`).join('')}</select></label><div id="vc-pd-preview"></div></div></div></article>`;}
function customMarkup(records,t,showPrices=true,store=sellerProfile()){
 const brand=t.brand??store;
 return records.map(({order:o},index)=>{
 const headerContact=[brand.contact,brand.phone].filter(Boolean).map(esc).join(' · ');
 const pay=paymentInfo(o),date=String(o.date||'').split('-').reverse().join('/');
 const row=(label,value)=>`<div class="pd-money"><span>${label}</span><strong>${money(value)}</strong></div>`;
 const list=o.items.map((l,i)=>`<div class="pd-item"><span>${i+1}. ${esc(l.description||l.sku)}</span><b>${esc(l.qty)}</b></div>`).join('');
 const extra=o.items.map((l,i)=>`<div>${i+1}. ${esc(l.sku||'—')}${showPrices?' · '+money(l.unit_price)+' · '+money(l.total):''}</div>`).join('');
 const parts={
 logo:`<header><div>${brand.tagline?`<div>${esc(brand.tagline)}</div>`:''}<b>${esc(brand.name)}</b>${headerContact?`<div>Liên hệ: ${headerContact}</div>`:''}${brand.address?'<div style="overflow-wrap:anywhere">Địa chỉ: '+esc(brand.address)+'</div>':''}</div><img src="${esc(logoSrc(brand))}" alt=""></header>`,
 order:`<h2>ĐƠN ĐẶT HÀNG</h2><b>Mã: ${esc(o.code)}</b>`,
 customer:`<b>Người nhận: ${esc(o.customer_name)}</b>`,
 phone:`<div class="pd-phone">SĐT: <b>${esc([o.phone1,o.phone2].filter(Boolean).join(' / '))}</b></div>`,
 address:printAddress(o),
 carrier:o.carrier?'Vận chuyển: <b>'+esc(o.carrier)+'</b>':'',
 items:`<div class="pd-item pd-item-head"><b>Nội dung đơn hàng</b><b>SL</b></div>${list}`,
 sku:`<small>${showPrices?'SKU · Đơn giá · Thành tiền':'SKU'}</small>${extra}`,
 subtotal:row('Tiền hàng',o.subtotal??(o.items.some(l=>l.total==null)?null:o.items.reduce((sum,l)=>sum+Number(l.total),0))),
 shipping:row('Phí giao hàng',o.shipping),
 total:row('TỔNG ĐƠN',o.total)+(pay.state==='paid'?'<b class="pd-paid">ĐÃ THANH TOÁN</b>':pay.remaining!=null?row('CÒN PHẢI THU',pay.remaining):'')
 };
 const blocks=t.blocks.filter(b=>b.visible&&(showPrices||!['subtotal','shipping','total'].includes(b.key)));
 const notes=String(o.delivery_note??'').trim();
 return `<section class="pd-paper" data-pd-sheet="${index+1}">${blocks.filter(b=>b.key!=="carrier"||o.carrier).map(b=>`<div class="pd-block pd-${b.key}">${parts[b.key]}</div>`).join('')}${notes?`<p class="pd-note"><b>Lưu ý giao hàng:</b> ${esc(notes)}</p>`:''}<footer class="pd-footer"><span>${date?'Ngày đơn: '+esc(date):''}</span><span>VuaLop.com.vn</span></footer></section>`;
 }).join('');
}
function customCSS(t,records=[]){
 const {font,margin,logo_width=20,logo_height=11}=t;
 const footerMargin=Math.max(7,margin);
 const fontSource=JSON.stringify(((C.assetBase||'')+'assets/fonts/inter-variable.woff2').replace(/</g,'%3C'));
 // Chromium uses page margin boxes, so multi-page/batch prints keep their own order dates.
 const pageFooters=typeof CSSMarginRule!=='undefined'&&records.length>0;
 const pages=pageFooters?records.map(({order},i)=>{
  const date=/^\d{4}-\d{2}-\d{2}$/.test(order.date||'')?'Ngày đơn: '+order.date.split('-').reverse().join('/'):'';
  const paper='vlcrm_order_'+(i+1);
  return `.pd-paper[data-pd-sheet="${i+1}"]{page:${paper}} @page ${paper}{margin-bottom:${footerMargin}mm;@bottom-left{content:"${date}";font:8pt Inter,Arial,sans-serif;vertical-align:bottom;padding-bottom:2mm}@bottom-right{content:"VuaLop.com.vn";font:8pt Inter,Arial,sans-serif;vertical-align:bottom;padding-bottom:2mm}}`;
 }).join(''):'';
 return `@font-face{font-family:Inter;src:url(${fontSource}) format("woff2");font-style:normal;font-weight:100 900;font-display:swap}
@page{size:100mm 150mm;margin:${margin}mm}
body{margin:0;color:#111;font:${font}pt/1.32 Inter,Arial,sans-serif}.pd-paper{overflow-wrap:anywhere;break-after:page}.pd-paper:last-child{break-after:auto}
.pd-block{margin:0 0 2mm}.pd-block div,.pd-block header,.pd-block h2,.pd-footer{break-inside:avoid}
.pd-block header{display:flex;justify-content:space-between;align-items:center;gap:2mm}.pd-block header img{width:${logo_width}mm;height:${logo_height}mm;object-fit:contain;flex:none}
.pd-block h2{font-size:1.45em;text-align:center;margin:1mm 0 2mm}.pd-address small{display:block}.pd-address.has-province{display:grid;grid-template-columns:minmax(0,7fr) minmax(0,3fr);gap:2mm}.pd-address.has-province>div+div{border-left:1px solid #aaa;padding-left:2mm}.pd-phone b{font-size:1.45em}.pd-item,.pd-money,.pd-footer{display:flex;justify-content:space-between;gap:2mm}.pd-item{padding:1mm 0}.pd-item>b:last-child,.pd-money>strong{white-space:nowrap}.pd-item-head{border-bottom:1px solid #aaa}.pd-subtotal,.pd-shipping{margin-bottom:.7mm}.pd-shipping,.pd-subtotal{break-after:avoid}.pd-total .pd-money:first-child{font-size:1.15em;border-top:1px solid #aaa;padding-top:1mm}.pd-paid{display:block}.pd-note{white-space:pre-wrap}
.pd-footer{font-size:.9em;border-top:1px solid #aaa;padding-top:1mm}
@media screen{.pd-paper{box-sizing:border-box;display:flex;flex-direction:column;background:white;width:100mm;max-width:100%;min-height:150mm;padding:${margin}mm;margin:0 auto 8px;border:1px solid #ddd}.pd-footer{margin-top:auto}}
@media print{${pageFooters?`${pages}.pd-footer{display:none}`:`.pd-paper{display:flex;flex-direction:column;min-height:${149.5-margin*2}mm}.pd-footer{margin-top:auto}`}}`;
}
function printDocument(){
 const template=normalizedDesign(prints.template);
 return `<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Phiếu đơn</title><style>${customCSS(template,prints.orders)}</style></head><body>${customMarkup(prints.orders,template,prints.showPrices,prints.store??sellerProfile())}</body></html>`;
}
function refreshDesignPreview(){
 const host=document.getElementById('vc-pd-preview'),o=ctx?.data().orders.find(o=>o.id===previewId);
 if(!host)return;
 if(!o){host.innerHTML='<p>Chọn một đơn để xem bố cục.</p>';return;}
 let frame=host.querySelector('iframe');
 if(!frame){host.innerHTML='<iframe title="Xem trước phiếu"></iframe>';frame=host.firstElementChild;}
 const records=[{order:o}];
 frame.srcdoc=`<!doctype html><meta charset="utf-8"><style>${customCSS(designDraft,records)}</style>${customMarkup(records,designDraft)}`;
}
function redrawDesign(){const host=document.getElementById('vc-page');if(host?.querySelector('.vc-print-editor')){host.innerHTML=design();refreshDesignPreview();}}
function moveDesign(from,to){const b=designDraft.blocks;if(from<0||to<0||to>=b.length||from===to)return;b.splice(to,0,b.splice(from,1)[0]);redrawDesign();}
document.addEventListener('dragstart',e=>{const li=e.target.closest?.('[data-pd-key]');if(li&&C.canSettings){dragKey=li.dataset.pdKey;e.dataTransfer.setData('text/plain',dragKey);}});
document.addEventListener('dragover',e=>{if(dragKey&&e.target.closest?.('[data-pd-key]'))e.preventDefault();});
document.addEventListener('dragend',()=>{dragKey='';});
document.addEventListener('drop',e=>{const li=e.target.closest?.('[data-pd-key]');if(!dragKey||!li||!C.canSettings)return;e.preventDefault();const index=k=>designDraft.blocks.findIndex(b=>b.key===k);moveDesign(index(dragKey),index(li.dataset.pdKey));dragKey='';});
document.addEventListener('change',e=>{const el=e.target;if(el.id==='vc-pd-order'){previewId=Number(el.value);refreshDesignPreview();}else if(C.canSettings&&el.id==='vc-pd-inherit'){if(designDraft.brand)customBrand=structuredClone(designDraft.brand);designDraft.brand=el.value==='store'?null:customBrand||sellerProfile();redrawDesign();document.getElementById('vc-pd-inherit')?.focus();}else if(C.canSettings&&el.dataset.brandScope==='print'){refreshDesignPreview();}else if(C.canSettings&&el.dataset.pdNumber){const k=el.dataset.pdNumber;designDraft[k]=Math.max(Number(el.min),Math.min(Number(el.max),Math.round(Number(el.value))));el.value=designDraft[k];refreshDesignPreview();}else if(C.canSettings&&el.dataset.pdVisible){designDraft.blocks.find(b=>b.key===el.dataset.pdVisible).visible=el.checked;if(el.dataset.pdVisible==='logo')document.querySelector('.vc-pd-brand').hidden=!el.checked;refreshDesignPreview();}});
document.addEventListener('click',async e=>{const el=e.target.closest?.('[data-pd]');if(!el||!C.canSettings||designBusy)return;const a=el.dataset.pd;
 if(a==='reset'){designDraft=defaultDesign();redrawDesign();return;}
 if(a==='up'||a==='down'){const i=designDraft.blocks.findIndex(b=>b.key===el.closest('[data-pd-key]').dataset.pdKey);moveDesign(i,i+(a==='up'?-1:1));return;}
 if(a==='save'){designBusy=true;el.disabled=true;try{const r=await ctx.api('sales/print-template',designDraft);C.printTemplate=r.template;designDraft=structuredClone(normalizedDesign(r.template));ctx.toast('Đã áp dụng mẫu in.');}catch(err){ctx.toast(err.message,true);}finally{designBusy=false;redrawDesign();}}
});

async function preparePrint(ids){prints=await ctx.api('sales/print',{ids});prints.events=prints.orders.map(()=>uid());prints.showPrices=true;printStarted=false;}
function startPrint(){
 const markup=printDocument();
 document.querySelectorAll('.vs-print-frame').forEach(f=>f.remove());
 const frame=document.createElement('iframe');frame.className='vs-print-frame';frame.title='Phiếu in 100 × 150 mm';
 frame.onload=async()=>{
  const doc=frame.contentDocument,images=[...doc.images],fonts=doc.fonts;
  const waiting=images.map(img=>img.decode?.());
  if(fonts)waiting.push(fonts.load('400 9pt Inter','Đơn đặt hàng'),fonts.load('700 9pt Inter','Đã thanh toán'),fonts.ready);
  await Promise.allSettled(waiting);
  if(!frame.isConnected)return;frame.contentWindow.focus();frame.contentWindow.print();printStarted=true;paint();};
 frame.srcdoc=markup;document.body.append(frame);
}
document.addEventListener('input',e=>{const el=e.target;if(el.form?.id==='vs-proposal-form'&&picker?.proposal){picker.proposal.fields[el.name]=el.value;el.form.querySelector('[data-proposal-hints]').innerHTML=proposalHints(picker.proposal.fields);return;}if(el.id==='vs-product-query'){const pos=el.selectionStart;picker.q=el.value;paint();const next=document.getElementById(el.id);next.focus();next.setSelectionRange(pos,pos);return;}if(el.dataset.vsLine!==undefined){const arr=el.dataset.vsArea==='picker'?picker.items:edit.items,l=arr[Number(el.dataset.vsLine)];l[el.dataset.vsField]=n(el.value);if(!picker){dirty=true;queueDraft();}validation=null;const line=el.closest('.vs-line');line.querySelector('[data-vs-line-total]').textContent=money(l.unit_price==null?null:l.qty*l.unit_price);if(el.dataset.vsArea==='picker'){const t=document.getElementById('vs-picker-total');if(t)t.textContent=pickerTotals();}line.querySelector('.vs-original')?.remove();if(l.reference_price!=null&&l.unit_price!=null&&Number(l.reference_price)!==Number(l.unit_price))line.querySelector('[data-vs-field=unit_price]').closest('label').insertAdjacentHTML('beforeend',price(l));document.getElementById('vs-total')?.replaceChildren(document.createTextNode(money(total(edit))));return;}if(el.closest('#vs-editor')){capture();dirty=true;queueDraft();validation=null;if(['phone1','phone2'].includes(el.name)){if(!edit.id){edit.customer_id=0;edit.create_customer=true;}scheduleMatch();}const t=document.getElementById('vs-total');if(t)t.textContent=money(total(edit));}});
document.addEventListener('change',e=>{const el=e.target;if(el.id==='vs-print-price'&&prints){prints.showPrices=el.checked;printStarted=false;paint();document.getElementById('vs-print-price')?.focus();return;}if(el.dataset.vsFilter){picker[el.dataset.vsFilter]=el.value;paint();return;}if(el.dataset.tag){capture();const s=new Set(String(edit.tags||'').split(/[,;\n]/).map(x=>x.trim()).filter(Boolean));el.checked?s.add(el.dataset.tag):s.delete(el.dataset.tag);edit.tags=[...s].join(', ');dirty=true;queueDraft();return;}if(el.closest('#vs-editor')){refreshSelect(el);capture();if(el.name==='page'&&!edit.id){const codes=[...new Set(ctx.data().orders.filter(o=>o.page===el.value).map(o=>o.code.split('-').at(-1)).filter(x=>/^[A-Z0-9]{2,8}$/.test(x)))];if(codes.length===1){edit.source_abbr=codes[0];const abbr=document.querySelector('#vs-editor [name=source_abbr]');if(abbr)abbr.value=codes[0];}}dirty=true;queueDraft();validation=null;}});
document.addEventListener('submit',e=>{
 if(e.target.id==='vs-proposal-form'){
   e.preventDefault();if(!picker?.proposal||!canEdit()||busy)return;
   const form=picker.proposal;form.fields=Object.fromEntries(new FormData(e.target));
   run(async()=>{
     const r=await ctx.api('product-proposals/create',{id:form.id,product:form.fields});
     if(!picker.items.some(l=>l.proposal_id===r.id))picker.items.push({line_id:'',sku:r.product.sku,description:r.product.name,qty:1,unit_price:null,reference_price:null,proposal_id:r.id,proposal_status:r.status});
     picker.proposal=null;ctx.toast('Đã đưa sản phẩm vào danh sách chọn. Nhập giá bán thực tế rồi áp dụng vào đơn.');
   });
   return;
 }
 if(e.target.id==='vs-editor'){e.preventDefault();if(canEdit())run(()=>save());}});
document.addEventListener('click',e=>{const el=e.target.closest('[data-vs]');if(!el||busy)return;const a=el.dataset.vs;if(savingDraft&&['close','save','save-confirm','draft-save'].includes(a)){ctx.toast('Đợi lưu nháp hoàn tất.');return;}if(a==='close'){close();return;}if(a==='aux-close'){copyText=prints=null;document.querySelectorAll('.vs-print-frame').forEach(f=>f.remove());paint();return;}if(a==='phone2'){capture();phone2=true;paint();return;}if(a==='customer'){pickCustomer(el.dataset.id);return;}if(a==='pick'){capture();openPicker(edit,items=>{edit.items=items;dirty=true;queueDraft();});return;}if(a==='proposal-open'){picker.proposal={id:uid(),fields:{name:'',brand:'',size:'',tread:'',sku:''}};paint();document.querySelector('#vs-proposal-form [name=name]')?.focus();return;}
if(a==='proposal-cancel'){picker.proposal=null;paint();document.querySelector('[data-vs=proposal-open]')?.focus();return;}
if(a==='proposal-select'){picker.proposal=null;const selectedId=el.dataset.id;paint();const p=ctx.products().find(v=>v.id===Number(selectedId));if(p)picker.items.push({line_id:'',sku:p.sku,description:p.name,qty:1,unit_price:p.retail_price??null,reference_price:p.retail_price??null});paint();return;}
if(a==='picker-cancel'){picker=null;paint();return;}if(a==='picker-apply'){if(picker.proposal)return;if(picker.items.some(l=>!Number.isInteger(l.qty)||l.qty<1||l.unit_price!=null&&(!Number.isFinite(l.unit_price)||l.unit_price<0))){ctx.toast('Kiểm tra SL và giá trong danh sách chọn.',true);return;}const p=picker;picker=null;p.apply(p.items);paint();return;}
if(a==='add'||a==='add-separate'){const p=ctx.products().find(p=>p.id===Number(el.dataset.id));if(!p)return;const price=p.retail_price??null,old=a==='add'?picker.items.find(l=>l.sku===p.sku&&l.unit_price===price):null;if(old)old.qty++;else picker.items.push({line_id:'',sku:p.sku,description:p.name,qty:1,unit_price:price,reference_price:price});paint();return;}
if(a==='remove'){(el.dataset.area==='picker'?picker.items:edit.items).splice(Number(el.dataset.index),1);if(el.dataset.area!=='picker'){dirty=true;queueDraft();}validation=null;paint();return;}if(a==='drawer-step'){if(!dirty||confirm('Bỏ thay đổi chưa lưu?')){const next=ctx.data().orders.find(o=>o.id===Number(el.dataset.id));if(next)open(next,'drawer');}return;}if(a==='save'||a==='save-confirm'){if(canEdit())run(()=>save(a==='save-confirm'));return;}if(a==='draft-save'){capture();run(async()=>{const r=await ctx.api('sales/drafts/save',{order:edit,draft_id:edit.draft_id,draft_version:edit.draft_version});Object.assign(edit,r);dirty=false;await load();ctx.toast('Đã lưu bản nháp.');});return;}if(a==='draft-open'){const d=remoteDrafts.find(x=>x.draft_id===el.dataset.key);if(d)open({...d.order,draft_id:d.draft_id,draft_version:d.draft_version});return;}
if(a==='copy'){if(edit.id&&dirty){ctx.toast('Lưu đơn trước khi sao chép nội dung đã chốt.',true);return;}capture();copyText=customerText(edit);paint();return;}if(a==='clipboard'){const text=document.getElementById('vs-copy-text').value;navigator.clipboard.writeText(text).then(()=>ctx.toast('Đã sao chép nội dung.')).catch(()=>ctx.toast('Không truy cập clipboard; chọn và sao chép nội dung trong ô.',true));return;}
if(a==='duplicate'){capture();if(dirty){ctx.toast('Lưu đơn trước khi nhân bản.',true);return;}const source=edit,o={date:today(),status:'pending',source_abbr:'CZ',customer_id:source.customer_id,customer_name:source.customer_name,phone1:source.phone1,phone2:source.phone2,province:source.province,address:source.address,lead_source:source.lead_source,page:source.page,carrier:source.carrier,shipping:0,order_discount:0,paid_source:false,create_customer:false,items:source.items.map(l=>{const p=ctx.products().find(p=>p.sku===l.sku);return {line_id:'',sku:l.sku,description:p?.name||l.description,qty:l.qty,unit_price:p?.retail_price??null,reference_price:p?.retail_price??null,...l.proposal_id?{proposal_id:l.proposal_id,proposal_status:l.proposal_status,product_id:l.product_id,catalog_sku:l.catalog_sku}:{}};})};open(o);return;}
if(a==='print'){if(dirty){ctx.toast('Lưu đơn trước khi in.',true);return;}run(()=>preparePrint([edit.id]));return;}if(a==='print-start'){startPrint();return;}if(a==='print-confirm'){run(async()=>{for(let i=0;i<prints.orders.length;i++){const p=prints.orders[i];await ctx.api('sales/print/confirm',{id:p.id,hash:p.hash,event_id:prints.events[i],confirmed:true});}prints=null;await ctx.loadOrders();if(edit?.id){edit=clone(ctx.data().orders.find(o=>o.id===edit.id));}ctx.toast('Đã xác nhận in.');});return;}if(a==='payment'||a==='unlock'){if(dirty){ctx.toast('Lưu đơn trước khi thao tác này.',true);return;}if(a==='unlock'){run(async()=>{const r=await ctx.api('orders/unlock',{id:edit.id,version:edit.version,confirmed:true});edit=r.order;await ctx.loadOrders();ctx.toast('Đã mở khóa cập nhật nguồn.');});return;}const o=edit;edit=null;detail=false;ctx.legacy(o,a);return;}
});
document.addEventListener('keydown',e=>{if(!(edit||picker||prints||copyText!==null))return;if(e.key==='Escape'&&!busy){if(copyText!==null||prints){copyText=prints=null;paint();}else if(picker){if(picker.proposal)picker.proposal=null;else picker=null;paint();}else close();e.preventDefault();}if(e.key==='Tab'){const box=document.querySelector('.vs-overlay .vs-dialog');if(!box)return;const els=[...box.querySelectorAll('button:not(:disabled),input:not(:disabled),select:not(:disabled),textarea:not(:disabled),summary')].filter(x=>x.getClientRects().length);if(e.shiftKey&&document.activeElement===els[0]){e.preventDefault();els.at(-1)?.focus();}else if(!e.shiftKey&&document.activeElement===els.at(-1)){e.preventDefault();els[0]?.focus();}}});
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
window.VLCRMSales={configure:c=>{ctx=c;C=c.config;},load,design,storePage,refreshDesignPreview,open,newOrder,openPicker,overlay,detailContent:()=>edit&&detail?editor():null,canLeave:()=>!busy&&!edit&&!picker&&!prints&&copyText===null,draftList,repeat,dateTime,historyUI,colorStyle,selectStyle,pencil,price,receiptLabels,receiptOptions,paymentLabels,paymentInfo,printMarkup,get printCSS(){return customCSS({font:9,margin:3});},print:ids=>run(()=>preparePrint(ids)),copy:o=>{copyText=customerText(o);paint();}};
})();
