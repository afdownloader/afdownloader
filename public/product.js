"use strict";
(()=>{
const $=i=>document.getElementById(i),fa=n=>n.toLocaleString("fa-IR");
const mk=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e};
const GR=[["#5b8cff","#2f4fd1"],["#b36bff","#6b2fd1"],["#19c7a0","#0b7f69"],["#ff8a4c","#d1491f"],["#ff5b8a","#c21f55"],["#4cc9ff","#1f7fd1"],["#f5c542","#b8860b"],["#8bd450","#3d8b1f"],["#c084fc","#7e22ce"]];
const box=$("box"),msg=t=>box.replaceChildren(mk("p","empty",t));
function toast(m){const t=$("toast");t.textContent=m;t.classList.add("show");clearTimeout(toast.h);toast.h=setTimeout(()=>t.classList.remove("show"),2400)}
const id=new URLSearchParams(location.search).get("id")||"";
if(!/^p[1-9]$/.test(id)){msg("محصول پیدا نشد.");return}
fetch("api/catalog.php",{cache:"no-store"}).then(r=>r.json()).then(list=>{
 const x=list.find(p=>p.id===id);if(!x)return msg("محصول پیدا نشد.");
 document.title=x.n+" | AFD";
 const g=GR[(+id.slice(1)-1)%GR.length],th=mk("div","thumb",x.c);th.style.background="linear-gradient(135deg,"+g[0]+","+g[1]+")";
 const info=mk("div"),email=mk("input"),buy=mk("button","btn pri","خرید و دانلود فوری");
 email.type="email";email.maxLength=120;email.autocomplete="email";email.placeholder="ایمیل برای دریافت رسید و لینک دانلود";email.setAttribute("aria-label","ایمیل");
 buy.type="button";
 buy.onclick=async()=>{
  const e=email.value.trim();
  if(!/^[^\s@]{1,64}@[^\s@]{1,255}$/.test(e)||e.length>120)return toast("ایمیل معتبر وارد کنید");
  buy.disabled=true;
  try{
   const r=await fetch("api/pay.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({items:[{id,qty:1}],email:e}),cache:"no-store"});
   const d=await r.json();if(!r.ok||!d.token||d.action!=="https://sep.shaparak.ir/OnlinePG/OnlinePG")throw 0;
   const f=document.createElement("form");f.method="POST";f.action=d.action;
   const i=mk("input");i.type="hidden";i.name="token";i.value=d.token;f.append(i);document.body.append(f);f.submit();
  }catch{toast("اتصال به درگاه ممکن نشد، دوباره تلاش کنید");buy.disabled=false}
 };
 info.append(mk("h1",0,x.n),mk("p",0,x.d),mk("p",0,"دسته: "+x.c+" · حجم: "+x.s),mk("div","big",fa(x.p)+" تومان"),email,buy);
 box.replaceChildren(th,info);
}).catch(()=>msg("بارگذاری ممکن نشد."));
})();
