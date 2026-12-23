document.addEventListener('click',e=>{
  const b=e.target.closest('.copy'); if(!b) return;
  const text=b.nextElementSibling.textContent;
  const done=()=>{ b.textContent='Copied'; setTimeout(()=>b.textContent='Copy',1500); };
  const old=()=>{ const t=document.createElement('textarea'); t.value=text; document.body.appendChild(t); t.select(); if(document.execCommand('copy')) done(); t.remove(); };
  if(navigator.clipboard) navigator.clipboard.writeText(text).then(done,old); else old();
});
(function(){
  if(matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  if('IntersectionObserver' in window){
    const io=new IntersectionObserver(list=>list.filter(x=>x.isIntersecting).forEach((x,i)=>{
      io.unobserve(x.target); x.target.style.opacity='';
      x.target.animate([{opacity:0,translate:'0 50px',scale:'.94'},{opacity:1,translate:'0 0',scale:'1'}],{duration:700,delay:i*110,easing:'cubic-bezier(.2,.7,.2,1)',fill:'backwards'});
    }),{threshold:.05});
    document.querySelectorAll('main>h1,main>h2,main>p,.post,.slider,.cats a,.about').forEach(el=>{ el.style.opacity=0; io.observe(el); });
  }
  if(matchMedia('(hover: hover)').matches) document.querySelectorAll('.slide,.cats a').forEach(el=>{
    el.addEventListener('pointermove',e=>{
      const r=el.getBoundingClientRect(), x=(e.clientX-r.left)/r.width-.5, y=(e.clientY-r.top)/r.height-.5;
      el.style.transform=`perspective(700px) rotateX(${-y*14}deg) rotateY(${x*14}deg) translateY(-6px) scale(1.03)`;
    });
    el.addEventListener('pointerleave',()=>el.style.transform='');
  });
})();
