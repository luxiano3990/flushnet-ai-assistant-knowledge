document.querySelectorAll('.flushnet-ai-floating[data-hosted-url]').forEach(root=>{
 const panel=root.querySelector('.flushnet-ai-panel'),holder=root.querySelector('.flushnet-ai-frame-holder'),btn=root.querySelector('.flushnet-ai-toggle');
 if(!panel||!holder||!btn)return;
 let loaded=false;
 btn.addEventListener('click',()=>{
  const show=panel.hidden;panel.hidden=!show;btn.setAttribute('aria-expanded',String(show));btn.textContent=show?'Close chat':btn.dataset.label;
  if(show&&!loaded){const f=document.createElement('iframe');f.src=root.dataset.hostedUrl;f.title='Flushnet AI hosted assistant';f.referrerPolicy='strict-origin-when-cross-origin';f.setAttribute('sandbox','allow-scripts allow-same-origin allow-forms allow-downloads allow-popups allow-popups-to-escape-sandbox');f.className='flushnet-hosted-frame';holder.appendChild(f);loaded=true;}
 });
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){panel.hidden=true;btn.textContent=btn.dataset.label;btn.setAttribute('aria-expanded','false');btn.focus();}});
});

document.querySelectorAll('.flushnet-ai-inline[data-hosted-url]').forEach(root=>{
 const btn=root.querySelector('.flushnet-hosted-open'),holder=root.querySelector('.flushnet-ai-frame-holder');
 if(!btn||!holder)return;
 btn.addEventListener('click',()=>{
  const f=document.createElement('iframe');f.src=root.dataset.hostedUrl;f.title='Flushnet AI hosted assistant';f.referrerPolicy='strict-origin-when-cross-origin';f.setAttribute('sandbox','allow-scripts allow-same-origin allow-forms allow-downloads allow-popups allow-popups-to-escape-sandbox');f.className='flushnet-hosted-frame';f.height=String(Math.max(350,Math.min(1100,Number(root.dataset.height)||650)));holder.appendChild(f);btn.hidden=true;
 },{once:true});
});
