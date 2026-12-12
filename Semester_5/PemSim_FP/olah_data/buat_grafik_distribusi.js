const fs = require('fs');
const W = 1800, H = 680;
const C = { ink:'#1f2937', mute:'#6b7280', grid:'#e5e7eb', blue:'#2563eb', red:'#dc2626', green:'#059669' };
let s = `<svg xmlns="http://www.w3.org/2000/svg" width="${W}" height="${H}" viewBox="0 0 ${W} ${H}" font-family="Segoe UI, Arial, sans-serif">
<rect width="100%" height="100%" fill="#fff"/>
<text x="${W/2}" y="40" text-anchor="middle" font-size="20" fill="${C.mute}">Jenis distribusi dan parameter dari Banks dkk. (2010), Tabel 2–4. Contoh: stasiun 1 dan stasiun 4</text>`;
function panel(i, o) {
  const pw = 540, gap = 50, x0 = 60 + i*(pw+gap) + 70, y0 = 145, w = pw - 90, h = 330;
  const X = v => x0 + (v - o.xmin)/(o.xmax - o.xmin)*w, Y = v => y0 + h - v/o.ymax*h;
  s += `<text x="${x0 - 60}" y="${y0 - 48}" font-size="24" font-weight="700" fill="${o.col}">${o.title}</text>`;
  s += `<text x="${x0 - 60}" y="${y0 - 18}" font-size="20" font-weight="600" fill="${C.ink}">${o.dist}</text>`;
  for (const t of o.xt) s += `<line x1="${X(t)}" y1="${y0}" x2="${X(t)}" y2="${y0+h}" stroke="${C.grid}"/><text x="${X(t)}" y="${y0+h+28}" text-anchor="middle" font-size="18" fill="${C.mute}">${String(t).replace('.',',')}</text>`;
  s += `<line x1="${x0}" y1="${y0+h}" x2="${x0+w}" y2="${y0+h}" stroke="${C.ink}" stroke-width="1.5"/><line x1="${x0}" y1="${y0}" x2="${x0}" y2="${y0+h}" stroke="${C.ink}" stroke-width="1.5"/>`;
  s += `<text x="${x0 + w/2}" y="${y0+h+60}" text-anchor="middle" font-size="19" fill="${C.ink}">${o.xlab}</text>`;
  s += `<text transform="translate(${x0-22},${y0+h/2}) rotate(-90)" text-anchor="middle" font-size="18" fill="${C.mute}">kepadatan peluang</text>`;
  const pts = o.pts.map(([a,b]) => `${X(a).toFixed(1)},${Y(b).toFixed(1)}`);
  s += `<polygon points="${X(o.pts[0][0])},${Y(0)} ${pts.join(' ')} ${X(o.pts.at(-1)[0])},${Y(0)}" fill="${o.col}" fill-opacity="0.15"/>`;
  s += `<polyline points="${pts.join(' ')}" fill="none" stroke="${o.col}" stroke-width="3.5"/>`;
  if (o.mean != null) s += `<line x1="${X(o.mean)}" y1="${y0+10}" x2="${X(o.mean)}" y2="${y0+h}" stroke="${C.ink}" stroke-dasharray="6 5" stroke-width="1.5"/><text x="${X(o.mean)+8}" y="${y0+30}" font-size="18" fill="${C.ink}">rata-rata ${o.meanLab}</text>`;
  o.why.forEach((l, k) => s += `<text x="${x0 - 60}" y="${y0+h+110+k*30}" font-size="20" fill="${k===0?C.ink:C.mute}" ${k===0?'font-weight="600"':''}>${l}</text>`);
}
const U = (a,b,lo,hi) => [[lo,0],[a,0],[a,1/(b-a)],[b,1/(b-a)],[b,0],[hi,0]];
const E = m => Array.from({length:201},(_,k)=>{const x=k*0.2; return [x, Math.exp(-x/m)/m];});
panel(0,{title:'Waktu rakit St 1', dist:'Uniform(38, 42) detik', col:C.blue, xmin:36, xmax:44, ymax:0.32, xt:[36,38,40,42,44], pts:U(38,42,36,44), mean:40, meanLab:'40 dtk', xlab:'waktu rakit (detik)',
  why:['Kerja manual dengan variasi kecil (±2 detik)','Yang diketahui hanya batas minimum dan maksimum,','jadi semua nilai di antaranya dianggap sama mungkin']});
panel(1,{title:'Waktu antar kerusakan St 4', dist:'Exponential(rata-rata 9 mnt)', col:C.red, xmin:0, xmax:40, ymax:0.12, xt:[0,10,20,30,40], pts:E(9), mean:9, meanLab:'9 mnt', xlab:'waktu sampai rusak (menit)',
  why:['Kerusakan terjadi acak dengan laju tetap','Sifat memoryless: peluang rusak tidak bergantung','lama mesin sudah berjalan. Standar untuk kerusakan']});
panel(2,{title:'Waktu perbaikan St 4', dist:'Uniform(0,5; 1,5) menit', col:C.green, xmin:0, xmax:2, ymax:1.3, xt:[0,0.5,1,1.5,2], pts:U(0.5,1.5,0,2), mean:1, meanLab:'1 mnt', xlab:'waktu perbaikan (menit)',
  why:['Perbaikan punya batas bawah dan atas yang jelas','(tidak mungkin 0, tidak berlarut-larut).','Mesin otomatis St 4 dan 5: konstan 35 detik']});
s += `</svg>`;
fs.writeFileSync(process.argv[2], s);
