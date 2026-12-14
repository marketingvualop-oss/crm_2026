(()=>{'use strict';
const running=new WeakMap();
function enter(page){
 if(!page||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 (running.get(page)||[]).forEach(a=>a.cancel());
 // Never transform the scroll root, table or ancestors of pinned table cells.
 const nodes=[...page.querySelectorAll('.ui-kpi,.ov-grid>.ui-section,.ui-split>.ui-section,.ov-welcome,.ac-heading,.cr-heading')].filter(el=>!el.closest('table,.og-grid-scroll,.vc-modal,.og-dialog'));
 const animations=nodes.slice(0,10).map((el,i)=>el.animate?.([{opacity:0,transform:'translateY(5px)'},{opacity:1,transform:'translateY(0)'}],{duration:200,delay:Math.min(i,3)*25,easing:'cubic-bezier(.2,.75,.25,1)',fill:'backwards'})).filter(Boolean);
 running.set(page,animations);
}
function decorate(root){
 const aliases={'.vc-shell':'ui-app','.vc-sidebar':'ui-sidebar','.vc-topbar':'ui-header','#vc-page':'ui-page','.vc-card':'ui-section','.vc-card-head':'ui-section-heading','.vc-toolbar,.ac-toolbar,.og-tools':'ui-toolbar','.vc-kpis':'ui-kpis','.vc-kpi':'ui-kpi','.ov-grid':'ui-split'};
 for(const [selector,name] of Object.entries(aliases))root.querySelectorAll(selector).forEach(el=>el.classList.add(name));
}
window.VLCRMMotion={enter,decorate};
})();
(()=>{'use strict';
const M=window.VLCRMMotion,seen=new Set(),exiting=new WeakSet();
const reduced=()=>window.matchMedia('(prefers-reduced-motion: reduce)').matches;
M.dismiss=(el,done)=>{if(!el||reduced()||typeof el.animate!=='function'){done();return}if(exiting.has(el))return;exiting.add(el);const prior=el.style.pointerEvents;el.style.pointerEvents='none';const a=el.animate([{opacity:1,transform:'translateY(0)'},{opacity:0,transform:'translateY(5px)'}],{duration:140,easing:'ease-in',fill:'forwards'});a.finished.catch(()=>{}).then(()=>{el.style.pointerEvents=prior;exiting.delete(el);done()});};
const root=document.getElementById('vlcrm-app');if(!root)return;
const overlaySelector='.og-dialog,.vs-dialog,.vc-modal,.nv-dialog,.ac-modal,#vl-panel';let pendingFrame=0;
const containsOverlay=n=>n.nodeType===1&&(n.matches(overlaySelector)||n.querySelector(overlaySelector));
function dialogs(){const all=[...root.querySelectorAll('.og-dialog,.vs-dialog,.vc-modal,.nv-dialog,.ac-modal,#vl-panel')],keys=new Set();for(const el of all){const key=(el.className||el.id)+'|'+(el.querySelector('h2')?.textContent||'');keys.add(key);if(!seen.has(key)&&!reduced())el.animate?.([{opacity:0,transform:el.matches('.nv-drawer,.vs-side-editor')?'translateX(18px)':'translateY(6px) scale(.99)'},{opacity:1,transform:'none'}],{duration:el.matches('.nv-drawer,.vs-side-editor')?240:200,easing:'cubic-bezier(.2,.75,.25,1)'});}seen.clear();keys.forEach(k=>seen.add(k));}
new MutationObserver(records=>{if(pendingFrame||!records.some(r=>[...r.addedNodes,...r.removedNodes].some(containsOverlay)))return;pendingFrame=requestAnimationFrame(()=>{pendingFrame=0;dialogs();});}).observe(root,{childList:true,subtree:true});
document.addEventListener('click',e=>{const b=e.target.closest('[data-account=close],[data-team145=close]');if(!b)return;const dialog=b.closest('dialog');if(!dialog)return;e.preventDefault();e.stopImmediatePropagation();M.dismiss(dialog,()=>dialog.close());},true);
})();
