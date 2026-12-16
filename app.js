
"use strict";
(()=>{
let P=[];const GR=[["#5b8cff","#2f4fd1"],["#b36bff","#6b2fd1"],["#19c7a0","#0b7f69"],["#ff8a4c","#d1491f"],["#ff5b8a","#c21f55"],["#4cc9ff","#1f7fd1"],["#f5c542","#b8860b"],["#8bd450","#3d8b1f"],["#c084fc","#7e22ce"]];
const $=i=>document.getElementById(i),fa=n=>n.toLocaleString("fa-IR");
const cart=new Map();let cat="همه",term="";
const lnk=x=>{const h=mk("h3"),a=mk("a",0,x.n);a.href="product.html?id="+encodeURIComponent(x.id);a.style.color="inherit";a.style.textDecoration="none";h.append(a);return h};
const mk=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e};
function toast(m){const t=$("toast");t.textContent=m;t.classList.add("show");clearTimeout(toast.h);toast.h=setTimeout(()=>t.classList.remove("show"),2200)}

function chips(){const w=$("chips");["همه",...new Set(P.map(x=>x.c))].forEach(c=>{const b=mk("button","btn chip",c);b.type="button";b.style.marginInlineStart="6px";b.setAttribute("aria-pressed",c===cat);b.onclick=()=>{cat=c;[...w.children].forEach(k=>k.setAttribute("aria-pressed",k===b));draw()};w.append(b)})}
function draw(){
 const g=$("grid");g.replaceChildren();
 const r=P.filter(x=>(cat==="همه"||x.c===cat)&&(x.n+x.d+x.c).toLowerCase().includes(term));
 if(!r.length){g.append(mk("div","empty","محصولی پیدا نشد."));return}
 r.forEach(x=>{
  const c=mk("article","card glass"),t=mk("div","thumb",x.c);t.style.background="linear-gradient(135deg,"+x.g[0]+","+x.g[1]+")";
  const m=mk("div","meta");m.append(mk("span",0,x.c),mk("span",0,"حجم: "+x.s));
  const row=mk("div","row"),b=mk("button","btn pri","افزودن");b.type="button";b.onclick=()=>add(x.id);
  row.append(mk("span","price",fa(x.p)+" تومان"),b);
  c.append(t,lnk(x),mk("p",0,x.d),m,row);
  c.addEventListener("pointermove",e=>{if(e.pointerType!=="mouse")return;const k=c.getBoundingClientRect();c.style.setProperty("--ry",((e.clientX-k.left)/k.width-.5)*6+"deg");c.style.setProperty("--rx",(.5-(e.clientY-k.top)/k.height)*6+"deg")});
  c.addEventListener("pointerleave",()=>{c.style.removeProperty("--rx");c.style.removeProperty("--ry")});
  g.append(c)})}
function add(id){const p=P.find(x=>x.id===id);if(!p)return;const q=cart.get(id)||0;if(q>=9)return toast("حداکثر ۹ عدد");cart.set(id,q+1);sync();toast(p.n+" اضافه شد")}
function sync(){
 const L=$("items");L.replaceChildren();let tot=0,n=0;
 cart.forEach((q,id)=>{const p=P.find(x=>x.id===id);if(!p)return;tot+=p.p*q;n+=q;
  const it=mk("div","it"),i=mk("div");i.append(mk("strong",0,p.n),mk("small",0,q+" × "+fa(p.p)));
  const d=mk("button","btn","حذف");d.type="button";d.onclick=()=>{cart.delete(id);sync()};it.append(i,d);L.append(it)});
 if(!n)L.append(mk("div","empty","سبد خالی است."));
 $("cnt").textContent=fa(n);$("total").textContent=fa(tot)+" تومان"}
function drawer(o){const d=$("drawer");d.classList.toggle("open",o);d.setAttribute("aria-hidden",!o);d.inert=!o;$("cartBtn").setAttribute("aria-expanded",o);if(o)$("close").focus()}

$("q").addEventListener("input",e=>{term=e.target.value.replace(/[^\p{L}\p{N}\s]/gu,"").trim().toLowerCase().slice(0,40);draw()});
$("cartBtn").onclick=()=>drawer(true);$("close").onclick=()=>{drawer(false);$("cartBtn").focus()};
document.addEventListener("keydown",e=>{if(e.key==="Escape")drawer(false)});
$("go").onclick=()=>$("shop").scrollIntoView();
$("theme").onclick=()=>{const h=document.documentElement;h.dataset.theme=h.dataset.theme==="dark"?"light":"dark"};
$("pay").onclick=async()=>{
 if(!cart.size)return toast("ابتدا محصولی انتخاب کنید");
 const email=$("email").value.trim();
 if(!/^[^\s@]{1,64}@[^\s@]{1,255}$/.test(email)||email.length>120)return toast("ایمیل معتبر وارد کنید");
 const items=[...cart].map(([id,qty])=>({id,qty:Math.min(qty,9)}));
 $("pay").disabled=true;
 try{
  const r=await fetch("api/pay.php",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({items,email}),cache:"no-store"});
  const d=await r.json();if(!r.ok||!d.token||d.action!=="https://sep.shaparak.ir/OnlinePG/OnlinePG")throw 0;
  const f=document.createElement("form");f.method="POST";f.action=d.action;
  const i=document.createElement("input");i.type="hidden";i.name="token";i.value=d.token;f.append(i);
  document.body.append(f);f.submit();
 }catch{toast("اتصال به درگاه ممکن نشد، دوباره تلاش کنید");$("pay").disabled=false}
};
fetch("api/catalog.php",{cache:"no-store"}).then(r=>r.json()).then(d=>{P=d.map(x=>({...x,g:GR[(+x.id.slice(1)-1)%GR.length]}));chips();draw();sync()}).catch(()=>{draw();toast("بارگذاری محصولات ممکن نشد")});
})();
