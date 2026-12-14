process.chdir(require('node:path').join(__dirname,'..'));
const {JSDOM,VirtualConsole}=require('jsdom');
const fs=require('fs'),assert=require('node:assert/strict');
const fixtures=JSON.parse(fs.readFileSync('tests/qa-fixtures.json','utf8'));
const asset='assets/';
const read=n=>fs.readFileSync(asset+n,'utf8');
const tick=()=>new Promise(r=>setTimeout(r,35));
const checks=[];
function ok(label,value){assert(value,label);checks.push(label);}
async function app(overrides={}){
 const errors=[],requests=[];
 const vc=new VirtualConsole();vc.on('jsdomError',e=>errors.push(e));
 const styles=['admin','order-grid','sales','workspace','soft-modern'].map(x=>`<style>${read(x+'.css')}</style>`).join('');
 const dom=new JSDOM(`<!doctype html><html><head>${styles}</head><body class="toplevel_page_vualop-crm"><div id="vlcrm-app"></div></body></html>`,{url:'https://crm.test/wp-admin/admin.php?page=vualop-crm',runScripts:'outside-only',pretendToBeVisual:true,virtualConsole:vc});
 const w=dom.window,d=w.document;w.confirm=()=>true;
 w.HTMLDialogElement.prototype.showModal=function(){this.open=true};w.HTMLDialogElement.prototype.close=function(){this.remove()};w.structuredClone=structuredClone;w.matchMedia=()=>({matches:false,addEventListener(){},removeEventListener(){}});w.confirm=()=>true;
 const cfg={root:'https://crm.test/api/',nonce:'qa-only',user:'Nhân viên kiểm thử',canEdit:true,canOrders:true,canCustomers:true,canPayments:true,canImport:true,canSettings:true,userId:1,version:'1.3.5',assetBase:'/vualop-crm/',adminUrl:'/wp-admin/',printTemplate:{},storeProfile:{},canPickLogo:false,...overrides};w.VLCRM=cfg;
 w.fetch=async(url,args={})=>{
  const route=String(url).replace(cfg.root,'').split('?')[0];requests.push({route,method:args.method||'GET'});
  let data={};
  if(route==='catalog-draft'){w.saved=JSON.parse(args.body).product}
 else if(route==='product-proposals')data={items:[{id:'qa',status:'pending',product:{...w.saved,_rev:'v'}}]};
 else if(route==='product-proposals/qa/orders')data={orders:[]};
 else if(route==='mapping'){w.lastMapping=JSON.parse(args.body);data={config_revision:'qa3'}}else if(route==='profiles'){const b=JSON.parse(args.body);data={profiles:{[b.category]:b},config_revision:'qa2'}}else if(route==='products')data={product:JSON.parse(args.body).product};else if(route==='state')data={specs_ready:true,products:fixtures.products,product_total:fixtures.products.length,sources:[{id:'sheet1',name:'Bảng giá kiểm thử',type:'sheet',active:true}],terms:[{id:'lop',name:'Lốp ô tô',type:'category',active:true},{id:'gs',type:'category',name:'Ắc Quy',active:true}],logs:[],attention:[],attention_total:0,settings:{},config_revision:'qa',truncated:false,viettel_post:{}};
  else if(route==='orders'&&overrides.big){
 const tail=String(url).endsWith('before_id=2');
 data={orders:Array.from({length:tail?1:2000},(_,i)=>({...fixtures.orders[0],customer_id:1,id:tail?1:2001-i,code:'QA'+(tail?1:2001-i),status:'completed',tracking:tail?'ZZTRK8888':''})),sources:[],summary:{count:tail?1:2000},statuses:fixtures.statuses,lookups:fixtures.lookups,total:2001,revision:'qa',salesperson_id:1,truncated:!tail};
 }
 else if(route==='orders/trash'){w.trashed=!JSON.parse(args.body).restore;data={success:true}}
 else if(route==='orders')data={orders:structuredClone(fixtures.orders.slice(w.trashed?1:0)),trash:w.trashed?[fixtures.orders[0]]:[],sources:[],summary:{},statuses:fixtures.statuses,lookups:fixtures.lookups,total:fixtures.orders.length,revision:'qa',salesperson_id:1,truncated:false};
  else if(route==='customers')data={customers:Array.from({length:45},(_,i)=>({name:'Người '+i,id:i+1,phone1:'0912345678',follow_up:i?'':'2020-01-01'})),total:45,truncated:false};
  else if(route==='sales/match')data={customers:[]};else if(route==='sales/drafts/save')data={draft_id:'test-draft-12345',draft_version:1};else if(route==='sales/drafts')data={drafts:[]};
  else if(route==='woo')data={sites:[{id:'test',name:'Shop thử',active:true,url:'https://shop.test',price:true,stock:true}],revision:'qa'};
  else if(/orders\/\d+\/history/.test(route))data={events:[{id:1,created:true,action:'order.save',actor:'Nhân viên kiểm thử',at:'2026-12-12 08:00:00',changes:[]},{id:2,created:false,action:'order.save',actor:'Quản trị viên',at:'2026-12-12 08:10:00',changes:[{label:'Trạng thái',before:'Đơn mới tạo',after:'Chờ xử lý'}]}],next_before:null};
  else throw Error('Unexpected test request: '+route);
  return {ok:true,status:200,headers:{get:()=>null},json:async()=>structuredClone(data)};
 };
 for(const x of ['search','orders','order-grid','sales','admin','workspace'])w.eval(read(x+'.js'));
 await tick();
 const click=s=>{const el=d.querySelector(s);assert(el,'Missing '+s);el.click();return el;};
 return {dom,w,d,errors,requests,click};
}
(async()=>{
 const checks=[];function check(n,v){assert(v,n);checks.push(n)}
 for(const [f,prefix] of [['carrier','Vận chuyển'],['page','Nguồn'],['salesperson','Nhân sự']])for(let i=0;i<100;i++)fixtures.lookups[f]['perf'+i]={id:'perf'+i,name:prefix+' '+i,active:true,color:''};
 const {w,d,dom,requests,click}=await app();
 const descriptor=Object.getOwnPropertyDescriptor(w.Element.prototype,'innerHTML');let reparses=0;
 Object.defineProperty(w.Element.prototype,'innerHTML',{...descriptor,set(value){if(this.matches?.('.vc-content'))reparses++;descriptor.set.call(this,value)}});
 click('[data-page=orders]');await tick();const lazy=[...d.querySelectorAll('[data-grid-lazy-lookup]')],before=lazy.reduce((n,e)=>n+e.options.length,0);
 check('All 90 row lookups start with one selected option',lazy.length===90&&before===90);
 check('Route does not parse .vc-content twice',reparses===0);
 const el=lazy[0],value=el.value,originalRequests=requests.length;el.focus();await tick();
 check('Keyboard focus loads complete active dropdown',el.options.length>100&&el.dataset.lookupsReady==='1');check('Hydration keeps selected carrier',el.value===value);
 const once=el.options.length;el.dispatchEvent(new w.Event('pointerdown',{bubbles:true}));check('Pointer activation does not duplicate options',el.options.length===once);
 const pointer=lazy[1];pointer.dispatchEvent(new w.Event('pointerdown',{bubbles:true}));check('Pointer opens a complete list on first interaction',pointer.options.length>100);
 check('Opening dropdown does not write to CRM',requests.length===originalRequests);
 w.eval(read('ui/motion.js'));const root=d.querySelector('#vlcrm-app'),qsa=root.querySelectorAll.bind(root);let scans=0;root.querySelectorAll=function(selector){if(selector==='.og-dialog,.vs-dialog,.vc-modal,.nv-dialog,.ac-modal,#vl-panel')scans++;return qsa(selector)};
 d.querySelector('.og-col-order div').append(d.createTextNode(''));await tick();check('Unrelated table mutations do not scan for overlays',scans===0);
 click('[data-grid-action=dates]');await tick();check('Popup mount is still discovered',scans===1&&!!d.querySelector('.og-dialog'));
 const after=d.querySelectorAll('option').length;
 console.log(JSON.stringify({passed:checks.length,initialRowLookupOptions:before,eagerRowLookupOptionsEstimate:lazy.length*101,optionsAfterOpeningTwoLists:after,checks},null,2));dom.window.close();
})().catch(e=>{console.error(e);process.exit(1)});
