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
 const a=await app({canCost:true}),{w,d,click,dom}=a;const checks=[];w.HTMLDialogElement.prototype.showModal=function(){this.open=true};w.HTMLDialogElement.prototype.close=function(){this.remove()};
 const defaults=[{view:1,edit:1,create:2,print:1,trash:0,restore:0,pay:0,assign:0,ship:1,products:0,clients:2,closed:0,propose:2,cost:0},{view:2,edit:2,create:2,print:2,trash:2,restore:2,pay:2,assign:2,ship:2,products:2,clients:2,closed:2,propose:2,cost:0}];
 const fixture={revision:'r1',roles:defaults,role_revision:'r1',team:{huong:{name:'Hương',email:'h@example.test',uid:2,login:'huong',rights:{},sid:'s1'},ly:{name:'Ly',locked:true,rights:{}}},logs:[{id:1,actor:'Hương',action:'order.save',time:'2026-12-13 12:00:00',object:{type:'order',id:1,label:'QA-001'}}],page:1,more:true,hours:24,times:{pending:15,'on-hold':120},wp_url:'/wp-admin/users.php'};
 const personal={name:'Hương',login:'huong',email:'h@example.test',role:'Sales Executive',stats:{orders:2,completed:1,sales:500000},from:'2026-12-01',to:'2026-12-14',assigned:true,password:'/wp-admin/profile.php',logout:'/logout',admin:true};
 const calls=[];w.VLCRM.teamEnabled=true;w.VLCRM.carrierGroups={'Nhà xe':'#eeeeff','Đơn vị vận chuyển':'#e3efff'};
 w.fetch=async(url,args)=>{const b=JSON.parse(args.body||'{}');calls.push(b);const out=b.op==='accounts'?fixture:b.op==='personal'?personal:b.op==='transfer_preview'?{entries:[{id:1,version:1,code:'QA-001'}],more:false}:b.op==='wp_users'?{users:[{id:7,name:'Hiếu',login:'hieu',email:'hieu@example.test'}]}:b.op==='carrier_groups'?{groups:w.VLCRM.carrierGroups,revision:'groups1'}:b.op==='carrier_groups_save'?{groups:b.groups}:{cursor:1,feed:[],others:[],seen:0,prefs:{},read:[],times:{pending:15,'on-hold':120}};return{ok:true,json:async()=>structuredClone(out)}};
 w.eval(read('team.js'));w.eval(read('accounts.js'));click('[data-page=team]');await tick();await tick();
 function check(name,v){assert(v,name);checks.push(name)}
 check('Four account tabs',d.querySelectorAll('.ac-tabs button').length===4);
 check('Staff table contains linked and locked profiles',d.querySelector('.ac-table').textContent.includes('Hoạt động')&&d.querySelector('.ac-table').textContent.includes('Tạm khóa'));
 click('[data-account="edit:huong"]');check('Permission groups and sticky footer',d.querySelectorAll('.ac-permission-group').length===3&&d.querySelector('.ac-savebar'));
 check('Disabled permission scope starts disabled',d.querySelector('[name=scope_trash]').disabled);
 const change=el=>el.dispatchEvent(new w.Event('change',{bubbles:true}));const trash=d.querySelector('[name=trash]');trash.checked=true;change(trash);check('Enabling permission activates scope',!d.querySelector('[name=scope_trash]').disabled);check('Custom permission badge updates before save',d.querySelector('[data-permission=trash]').textContent.includes('Tùy chỉnh'));
 trash.checked=false;change(trash);d.querySelector('[name=scope_view]').value='2';d.querySelector('[name=scope_edit]').value='2';click('[data-account=member-save]');await tick();check('Saving Executive edit all sends scope 2',calls.find(c=>c.op==='account_save')?.rights.edit===2);
 click('[data-account="tab:roles"]');await tick();check('Role template is editable',!!d.querySelector('#ac-role-form'));click('[data-account=roles-save]');await tick();check('Role change carries revision',calls.some(c=>c.op==='roles_save'&&c.revision==='r1'));
 click('[data-account="tab:logs"]');await tick();check('Localized log action and Vietnam time',d.querySelector('.ac-section').textContent.includes('Cập nhật đơn hàng')&&d.querySelector('.ac-section').textContent.includes('19:00'));
 check('Journal links identify order',!!d.querySelector('[data-account="object:order:1"]'));click('[data-account=log-next]');await tick();check('Journal pagination is server paginated',calls.some(c=>c.op==='accounts'&&c.page===2));
 click('[data-account="tab:settings"]');await tick();check('Settings separate from staff page',!!d.querySelector('#ac-policy')&&!!d.querySelector('#ac-transfer'));
 d.querySelector('[name=from]').value='2';d.querySelector('[name=to]').value='2';click('[data-account=transfer-preview]');await tick();check('Transfer has preview before apply',d.querySelector('#ac-modal').textContent.includes('QA-001'));click('[data-account=close]');
 click('[data-personal=profile]');await tick();check('Personal profile has avatar upload and password link',!!d.querySelector('#ac-avatar-file')&&d.querySelector('#ac-modal').textContent.includes('Đổi mật khẩu'));
 click('[data-account=password-self]');check('Password change stays in CRM',!!d.querySelector('#ac-password [name=current]')&&d.querySelector('#ac-password').method==='post');click('[data-account=close]');click('[data-personal=profile]');await tick();check('Personal sales metrics displayed',d.querySelector('#ac-modal .ac-stats').textContent.includes('500.000'));click('[data-account=close]');
 click('[data-page=carriers]');await tick();check('Carrier directory grouped in details',!!d.querySelector('.cr-directory')&&d.querySelectorAll('.cr-category').length>=6);
 check('Group settings accessible',!!d.querySelector('[data-group146]'));click('[data-group146]');await tick();check('Color group editor available',!!d.querySelector('#ac-carrier-colors'));click('[data-account=close]');
 click('[data-page=overview]');await tick();check('Overview uses operational groups',!!d.querySelector('.ov-grid')&&!!d.querySelector('.ov-timeline'));
 check('SVG notification bell',!!d.querySelector('#vl-bell svg')&&!d.querySelector('#vl-bell').textContent.includes('🔔'));
 fixture.admin=false;click('[data-page=team]');await tick();await tick();check('Manager has no WordPress users shortcut',!d.querySelector('.ac-toolbar a[href*=users]'));click('[data-account="tab:roles"]');await tick();check('Manager role template is read-only',!d.querySelector('#ac-role-form'));click('[data-account="tab:settings"]');await tick();check('Manager keeps transfer settings',!!d.querySelector('.ac-settings[data-manager] #ac-transfer'));
 const realFetch=w.fetch;w.fetch=async(url,args)=>{if(JSON.parse(args.body||'{}').op==='dashboard')return{ok:true,json:async()=>({personal:true,assigned:true,scope:'Người chốt: tài khoản của tôi',stats:{closed:3,pending:1,on_hold:1,shipping:0,completed:1,cancelled:0,value:123,completed_value:100},tasks:[{id:1,code:'QA-001',customer:'Khách A',total:20,status:'pending',reason:'Xác nhận thông tin'}],task_count:1,recent:[],days:[{date:'2026-12-01',value:100}],shipping_note:'Không suy đang giao từ Đang xử lý.'})};return realFetch(url,args)};
 w.VLCRM.isAdmin=false;w.VLCRM.isManager=false;w.eval(read('ui/dashboard.js'));click('[data-page=overview]');await tick();await tick();check('Executive dashboard shows scoped data and tasks',!!d.querySelector('#ui-dashboard')&&d.querySelector('#ui-dashboard').textContent.includes('QA-001'));check('Executive dashboard separates sales and cash',d.querySelector('#ui-dashboard').textContent.includes('doanh số không đồng nghĩa tiền thực thu'));check('Dashboard uses separate work assignment explanation',d.querySelector('#ui-dashboard').textContent.includes('Theo người được giao việc'));check('Dashboard statistics load from server',!!d.querySelector('#ui-dashboard .ui-kpi'));
 console.log(JSON.stringify({passed:checks.length,checks},null,2));dom.window.close();
})().catch(e=>{console.error(e);process.exit(1)});
