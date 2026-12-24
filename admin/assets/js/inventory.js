(() => {
  const modal=document.getElementById('stockModal');
  const close=()=>{modal.hidden=true;};
  document.querySelectorAll('.stock-open').forEach(btn=>btn.addEventListener('click',()=>{
    document.getElementById('stockProductId').value=btn.dataset.id;
    document.getElementById('modalProduct').textContent=btn.dataset.name;
    document.getElementById('currentStock').textContent=`Stock actuellement disponible : ${btn.dataset.stock} unité(s).`;
    modal.hidden=false;
  }));
  document.getElementById('closeStock').addEventListener('click',close);
  modal.addEventListener('click',e=>{if(e.target===modal)close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});
  const search=document.getElementById('inventorySearch');
  search.addEventListener('input',()=>{
    const q=search.value.toLocaleLowerCase('fr');
    document.querySelectorAll('#inventoryTable tbody tr').forEach(row=>row.hidden=!row.textContent.toLocaleLowerCase('fr').includes(q));
  });
})();
