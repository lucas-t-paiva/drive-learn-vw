import fs from 'node:fs';
globalThis.DOMMatrix=class {};globalThis.ImageData=class {};globalThis.Path2D=class {};
Promise.try??=((fn,...args)=>new Promise(resolve=>resolve(fn(...args))));
Uint8Array.prototype.toHex??=function(){return Buffer.from(this).toString('hex');};
const pdfjs=await import('../public/assets/vendor/pdfjs/pdf.min.mjs');
pdfjs.GlobalWorkerOptions.workerSrc=new URL('../public/assets/vendor/pdfjs/pdf.worker.min.mjs',import.meta.url).href;
const root=new URL('../',import.meta.url),manifest=JSON.parse(fs.readFileSync(new URL('database/audits/20261207_vwco_manifesto.json',root)));
const cache=new Map();
for(const r of manifest)for(const d of r.documentos){
 if(cache.has(d.sha256)){Object.assign(d,cache.get(d.sha256));continue;}
 const doc=await pdfjs.getDocument({data:new Uint8Array(fs.readFileSync(new URL(d.arquivo,root)))}).promise;
 let text='';for(let n=1;n<=Math.min(doc.numPages,2);n++){const p=await doc.getPage(n),c=await p.getTextContent();text+=c.items.map(i=>i.str).join(' ')+'\n';}
 d.paginas=doc.numPages;d.texto=text;
 if(!text.trim())throw Error('PDF sem texto: '+r.nome);
 cache.set(d.sha256,{paginas:d.paginas,texto:d.texto});console.log(r.nome,doc.numPages,text.slice(0,100));await doc.destroy();
}
fs.writeFileSync(new URL('database/audits/20261207_vwco_manifesto.json',root),JSON.stringify(manifest,null,2));
