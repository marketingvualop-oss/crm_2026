(function(){'use strict';
const fold=v=>String(v??'').normalize('NFD').replace(/\p{M}/gu,'').toLowerCase().replace(/đ/g,'d');
const code=v=>fold(v).replace(/[^a-z0-9]/g,'').replace(/(\d)zr(?=\d)/g,'$1r');
const words=v=>fold(v).match(/[a-z0-9]+(?:[.\/-][a-z0-9]+)*/g)||[];
const product=p=>[p.name,p.brand,p.size,p.tread,p.sku];
function query(q){
 const keys=[...new Set(words(q).map(code).filter(Boolean))],full=code(q);
 const matches=(fields,whole=[])=>{
   if(!keys.length)return true;
   const candidates=[...fields.flatMap(v=>words(v).map(code)),...whole.map(code)].filter(Boolean);
   return keys.every(k=>candidates.some(x=>x.includes(k)));
 };
 const rank=p=>{const sku=code(p.sku),size=code(p.size);return !keys.length?0:sku&&full===sku?4:sku&&keys.includes(sku)?3:size&&keys.includes(size)?2:0;};
 return {matches,rank};
}
window.VLCRMSearch={query,product,code};
})();
