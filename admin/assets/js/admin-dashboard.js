// Graphique léger en JavaScript natif : aucune bibliothèque obligatoire.
(() => {
  const canvas = document.getElementById('salesChart');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  const labels = Array.isArray(window.salesLabels) ? window.salesLabels : [];
  const values = Array.isArray(window.salesValues) ? window.salesValues : [];
  const draw = () => {
    const ratio = window.devicePixelRatio || 1;
    const width = canvas.clientWidth || 600;
    const height = 250;
    canvas.width = width * ratio; canvas.height = height * ratio;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, width, height);
    const pad = {left: 48, right: 18, top: 18, bottom: 38};
    const chartW = width - pad.left - pad.right, chartH = height - pad.top - pad.bottom;
    const max = Math.max(1, ...values) * 1.15;
    ctx.font = '11px Arial'; ctx.fillStyle = '#89909d'; ctx.strokeStyle = '#292d36'; ctx.lineWidth = 1;
    for (let i=0;i<5;i++) {
      const y = pad.top + chartH * i / 4;
      ctx.beginPath(); ctx.moveTo(pad.left,y); ctx.lineTo(width-pad.right,y); ctx.stroke();
      ctx.fillText(Math.round(max*(4-i)/4).toLocaleString('fr-FR'), 3, y+4);
    }
    if (!values.length) { ctx.fillStyle='#a5aab4'; ctx.fillText('Les ventes apparaîtront ici après les premières commandes.', pad.left, pad.top+chartH/2); return; }
    const points = values.map((v,i)=>({x:pad.left+(values.length===1?chartW/2:i*chartW/(values.length-1)),y:pad.top+chartH-(v/max)*chartH}));
    const gradient = ctx.createLinearGradient(0,pad.top,0,height-pad.bottom);
    gradient.addColorStop(0,'rgba(230,162,60,.30)'); gradient.addColorStop(1,'rgba(230,162,60,0)');
    ctx.beginPath(); points.forEach((p,i)=>i?ctx.lineTo(p.x,p.y):ctx.moveTo(p.x,p.y));
    ctx.lineTo(points.at(-1).x,pad.top+chartH);ctx.lineTo(points[0].x,pad.top+chartH);ctx.closePath();ctx.fillStyle=gradient;ctx.fill();
    ctx.beginPath(); points.forEach((p,i)=>i?ctx.lineTo(p.x,p.y):ctx.moveTo(p.x,p.y));ctx.strokeStyle='#e6a23c';ctx.lineWidth=3;ctx.stroke();
    points.forEach((p,i)=>{ctx.beginPath();ctx.arc(p.x,p.y,4,0,Math.PI*2);ctx.fillStyle='#e6a23c';ctx.fill();ctx.fillStyle='#a5aab4';ctx.font='11px Arial';ctx.textAlign='center';ctx.fillText(labels[i]||'',p.x,height-12);});
  };
  draw(); window.addEventListener('resize',draw);
})();
