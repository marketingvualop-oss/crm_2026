(function(){'use strict';
// Let the overview leave the viewport before scrolling the rows. No order data changes.
function alignCard(card){const main=card.closest('.vc-main');if(!main)return null;return {main,distance:Math.max(0,card.getBoundingClientRect().top-main.getBoundingClientRect().top)};}
document.addEventListener('wheel',e=>{
 if(e.defaultPrevented||e.ctrlKey||e.metaKey||e.shiftKey||e.deltaY<=0||Math.abs(e.deltaX)>=Math.abs(e.deltaY))return;
 const target=e.target instanceof Element?e.target:null,card=target?.closest('.og-order-card');
 if(!card||target.closest('.og-columns-panel,.og-dialog,select,input,textarea'))return;
 const anchor=alignCard(card);if(!anchor||anchor.distance<1)return;
 const delta=e.deltaY*(e.deltaMode===1?16:e.deltaMode===2?anchor.main.clientHeight:1),step=Math.min(delta,anchor.distance);
 e.preventDefault();anchor.main.scrollTop+=step;
 if(target.closest('.og-grid-scroll')&&delta>step)card.querySelector('.og-grid-scroll').scrollTop+=delta-step;
},{passive:false});
document.addEventListener('keydown',e=>{
 if(e.key!=='PageDown'||e.ctrlKey||e.metaKey||e.altKey||e.shiftKey||!e.target.matches?.('.og-grid-scroll'))return;
 const card=e.target.closest('.og-order-card'),anchor=card&&alignCard(card);
 if(anchor&&anchor.distance>=1){e.preventDefault();anchor.main.scrollTop+=anchor.distance;}
});
})();

(function(){
 let tip,active;
 function hide(){active=null;tip?.classList.remove('is-visible');}
 function show(e){
  const button=e.target.closest?.('#vlcrm-app .vc-sidebar-collapsed .vc-menu-group>button');
  if(!button||button===active)return;
  const root=button.closest('#vlcrm-app');
  if(!tip||!tip.isConnected){tip=document.createElement('div');tip.className='vlcrm-nav-tip';tip.setAttribute('aria-hidden','true');root.append(tip);}
  const rect=button.getBoundingClientRect();
  tip.textContent=button.getAttribute('aria-label');
  tip.style.left=(rect.right+9)+'px';tip.style.top=(rect.top+rect.height/2)+'px';
  active=button;tip.classList.add('is-visible');
 }
 document.addEventListener('pointerover',show);
 document.addEventListener('focusin',show);
 for(const event of ['pointerout','focusout'])document.addEventListener(event,e=>{if(active?.contains(e.target)&&!active.contains(e.relatedTarget))hide();});
 document.addEventListener('scroll',hide,true);
 document.addEventListener('click',hide,true);
 window.addEventListener('resize',hide);
})();
