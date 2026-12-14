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
(async()=>{const {w,d,dom,click}=await app();w.VLCRM.teamEnabled=true;const intervals=[],calls=[];w.setInterval=f=>{intervals.push(f);return intervals.length};let stage=0,readIds=[];const feed=()=>({cursor:stage?11:10,feed:[{id:stage?11:10,order:1,code:'QA-001',title:'Đơn mới',actor:'Người chốt',time:'2026-12-14 01:00:00'}],others:[],seen:0,read:readIds,prefs:{toast:true,sound:false},times:{}});w.fetch=async(url,args)=>{const b=JSON.parse(args.body);calls.push(b);if(b.op==='one')readIds.push(b.id);return{ok:true,json:async()=>feed()}};w.eval(read('team.js'));await tick();stage=1;await intervals[0]();await tick();assert(d.querySelector('.ui-notice [data-notice-read]'));assert.equal(d.querySelectorAll('.ui-notice button').length,2);click('[data-notice-read]');await tick();assert(calls.some(b=>b.op==='one'&&b.id===11));assert(!d.querySelector('.ui-notice'));assert.equal(d.querySelector('#vl-bell b').textContent,'');console.log('PASS 4 notification checks: toast actions, server read, dismissal, badge');dom.window.close()})().catch(e=>{console.error(e);process.exit(1)});