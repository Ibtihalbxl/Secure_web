(() => {
  const modal=document.getElementById('deliveryModal');
  const close=()=>{modal.hidden=true;};
  document.querySelectorAll('.delivery-open').forEach(btn=>btn.addEventListener('click',()=>{
    document.getElementById('deliveryOrderId').value=btn.dataset.id;
    document.getElementById('deliveryOrderLabel').textContent='#'+btn.dataset.id;
    document.getElementById('deliveryStatus').value=btn.dataset.status;
    document.getElementById('trackingCode').value=btn.dataset.tracking;
    modal.hidden=false;
  }));
  document.getElementById('closeDelivery').addEventListener('click',close);
  modal.addEventListener('click',e=>{if(e.target===modal)close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape')close();});
})();
