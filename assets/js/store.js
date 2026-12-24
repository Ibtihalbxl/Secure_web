(() => {
 const toggle=document.getElementById('menuToggle'),nav=document.getElementById('mainNav');if(toggle&&nav)toggle.addEventListener('click',()=>nav.classList.toggle('open'));
 const themeButton=document.getElementById('themeToggle');
 const setTheme=(theme)=>{document.documentElement.dataset.theme=theme;if(themeButton){const light=theme==='light';themeButton.textContent=light?'☾':'☀';themeButton.setAttribute('aria-label',light?'Activer le thème sombre':'Activer le thème clair');themeButton.title=light?'Passer au thème sombre':'Passer au thème clair';}};
 setTheme(document.documentElement.dataset.theme||'dark');
 themeButton?.addEventListener('click',()=>{const theme=document.documentElement.dataset.theme==='dark'?'light':'dark';setTheme(theme);try{localStorage.setItem('autoboutique-theme',theme)}catch(e){}});
 const cartDrawer=document.getElementById('cartDrawer'),cartBackdrop=document.querySelector('.cart-backdrop'),cartOpeners=[...document.querySelectorAll('[data-cart-open]')],cartClosers=[...document.querySelectorAll('[data-cart-close]')];
 const setCartDrawer=(open)=>{if(!cartDrawer)return;cartDrawer.classList.toggle('is-open',open);cartBackdrop?.classList.toggle('is-open',open);cartDrawer.setAttribute('aria-hidden',String(!open));cartDrawer.inert=!open;document.body.classList.toggle('cart-drawer-open',open);cartOpeners.forEach(button=>button.setAttribute('aria-expanded',String(open)));if(open)cartDrawer.querySelector('.cart-drawer-close')?.focus();};
 cartOpeners.forEach(button=>button.addEventListener('click',()=>setCartDrawer(true)));
 cartClosers.forEach(button=>button.addEventListener('click',()=>setCartDrawer(false)));
 document.addEventListener('keydown',event=>{if(event.key==='Escape'&&cartDrawer?.classList.contains('is-open')){setCartDrawer(false);cartOpeners[0]?.focus();}});
 // Effet 3D doux de la voiture sur la page d'accueil (désactivé sur écran tactile).
 const hero=document.getElementById('heroVisual');
 if(hero && window.matchMedia('(hover: hover) and (pointer: fine)').matches && !window.matchMedia('(prefers-reduced-motion: reduce)').matches){
   let frame=null;
   hero.addEventListener('pointermove',(event)=>{
     const rect=hero.getBoundingClientRect();
     const x=(event.clientX-rect.left)/rect.width;
     const y=(event.clientY-rect.top)/rect.height;
     const tiltY=(x-.5)*9;
     const tiltX=(.5-y)*6;
     if(frame) cancelAnimationFrame(frame);
     frame=requestAnimationFrame(()=>{
       hero.style.setProperty('--tilt-x',`${tiltX.toFixed(2)}deg`);
       hero.style.setProperty('--tilt-y',`${tiltY.toFixed(2)}deg`);
       const stage=hero.closest('.hero-home')||hero;
       stage.style.setProperty('--zoom','1.025');
       stage.style.setProperty('--move-x',`${((x-.5)*-7).toFixed(1)}px`);
       stage.style.setProperty('--move-y',`${((y-.5)*-6).toFixed(1)}px`);
     });
   });
   hero.addEventListener('pointerleave',()=>{
     hero.style.setProperty('--tilt-x','0deg');hero.style.setProperty('--tilt-y','0deg');
     const stage=hero.closest('.hero-home')||hero;
     stage.style.setProperty('--zoom','1');stage.style.setProperty('--move-x','0px');stage.style.setProperty('--move-y','0px');
   });
 }

 const checks=[...document.querySelectorAll('.compare-product')],dock=document.getElementById('compareDock'),count=document.getElementById('compareCount'),dialog=document.getElementById('compareDialog'),content=document.getElementById('compareContent');let selected=[];
 const update=()=>{selected=checks.filter(c=>c.checked);if(dock){dock.hidden=selected.length===0;count.textContent=`${selected.length} produit(s) sélectionné(s)`;}checks.forEach(c=>{if(selected.length>=3&&!c.checked)c.disabled=true;else c.disabled=false;});};checks.forEach(c=>c.addEventListener('change',update));
 document.getElementById('compareClear')?.addEventListener('click',()=>{checks.forEach(c=>{c.checked=false;c.disabled=false;});update();});
 document.getElementById('compareOpen')?.addEventListener('click',()=>{if(selected.length<2){alert('Sélectionnez au moins deux produits.');return;}content.innerHTML='';const table=document.createElement('table');table.className='compare-table';const head=document.createElement('tr');head.innerHTML='<th>Caractéristique</th>'+selected.map(c=>`<th>${escapeHtml(c.dataset.name)}</th>`).join('');table.append(head);[['Prix',c=>`${Number(c.dataset.price).toFixed(2)} MAD`],['Disponibilité',c=>Number(c.dataset.stock)>0?'En stock':'Épuisé']].forEach(([label,fn])=>{const tr=document.createElement('tr');tr.innerHTML=`<th>${label}</th>`+selected.map(c=>`<td>${fn(c)}</td>`).join('');table.append(tr);});content.append(table);dialog.showModal();});
 document.getElementById('compareClose')?.addEventListener('click',()=>dialog.close());
 function escapeHtml(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
 // Favoris : clic sur le coeur déclenche un formulaire POST avec jeton CSRF déjà présent dans la page.
 document.querySelectorAll('.favorite-toggle').forEach(btn=>btn.addEventListener('click',()=>{const form=document.createElement('form');form.method='post';form.action='favorite-toggle.php';const token=document.querySelector('input[name="csrf_token"]')?.value;if(!token){window.location.href='login.php';return;}form.innerHTML=`<input name="csrf_token" value="${escapeHtml(token)}"><input name="product_id" value="${escapeHtml(btn.dataset.id)}">`;document.body.append(form);form.submit();}));

 // Apparition progressive des sections et cartes au défilement.
 const motionPreference=window.matchMedia('(prefers-reduced-motion: reduce)');
 if(!motionPreference.matches&&'IntersectionObserver' in window){
   const revealItems=[...document.querySelectorAll('.section-heading,.category-tile,.product-card,.catalog-head,.filter-panel,.detail-layout,.form-panel,.account-heading,.account-cards>div,.order-card,.empty-state')];
   revealItems.forEach((item,index)=>{
     item.dataset.scrollReveal='';
     if(item.matches('.category-tile,.product-card,.order-card,.account-cards>div')){
       const siblings=[...item.parentElement.children].filter(sibling=>sibling.matches('.category-tile,.product-card,.order-card,.account-cards>div'));
       item.style.setProperty('--reveal-delay',`${Math.min(siblings.indexOf(item),5)*55}ms`);
     }
   });
   document.documentElement.classList.add('has-scroll-reveal');
   const revealObserver=new IntersectionObserver(entries=>{
     entries.forEach(entry=>{
       if(entry.isIntersecting){entry.target.classList.add('is-visible');revealObserver.unobserve(entry.target);}
     });
   },{threshold:.12,rootMargin:'0px 0px -28px 0px'});
   revealItems.forEach(item=>revealObserver.observe(item));
 }
})();
