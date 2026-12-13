(()=>{'use strict';
const running=new WeakMap();
function enter(page){
 if(!page||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 (running.get(page)||[]).forEach(a=>a.cancel());
 // Never transform the scroll root, table or ancestors of pinned table cells.
 const nodes=[...page.querySelectorAll('.ui-kpi,.ov-grid>.ui-section,.ov-welcome,.ac-heading,.cr-heading')].filter(el=>!el.closest('table,.og-grid-scroll,.vc-modal,.og-dialog'));
 const animations=nodes.slice(0,10).map((el,i)=>el.animate?.([{opacity:0,transform:'translateY(5px)'},{opacity:1,transform:'translateY(0)'}],{duration:200,delay:Math.min(i,3)*25,easing:'cubic-bezier(.2,.75,.25,1)',fill:'backwards'})).filter(Boolean);
 running.set(page,animations);
}
function decorate(root){
 const aliases={'.vc-shell':'ui-app','.vc-sidebar':'ui-sidebar','.vc-topbar':'ui-header','#vc-page':'ui-page','.vc-card':'ui-section','.vc-card-head':'ui-section-heading','.vc-toolbar,.ac-toolbar,.og-tools':'ui-toolbar','.vc-kpis':'ui-kpis','.vc-kpi':'ui-kpi','.ov-grid':'ui-split'};
 for(const [selector,name] of Object.entries(aliases))root.querySelectorAll(selector).forEach(el=>el.classList.add(name));
}
window.VLCRMMotion={enter,decorate};
})();
