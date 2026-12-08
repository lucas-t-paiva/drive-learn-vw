"""Coleta pública VWCO; gera manifesto e SQL, sem conexão com banco."""
import concurrent.futures, hashlib, html, json, re, urllib.request
from pathlib import Path
ROOT=Path(__file__).resolve().parents[1]
DATE='2026-12-07'
FAMILIES=[('trucks','e-Delivery',27),('trucks','Delivery',1),('trucks','Constellation',2),('trucks','Meteor',21),('bus','Escolar',28),('bus','Rural',17),('bus','Urbano',5),('bus','FretamentoeRodoviario',16)]
def get(url):
    with urllib.request.urlopen(url,timeout=40) as r:return r.read()
def clean(s):return ' '.join(html.unescape(re.sub('<[^>]+>',' ',s)).split())
def q(s):return "'"+str(s).replace('\\','\\\\').replace("'","''")+"'" if s is not None else 'NULL'
def key(s):
    s=s.lower().replace('novo ','').replace('nova ','')
    s=re.sub(r'\b[468]x[24]\b','',s)
    return re.sub('[^a-z0-9]','',s)
def detail(item):
    typ,fam,fid,title,product,pid=item
    url=f'https://www.vwco.com.br/{"caminhoes" if typ=="trucks" else "onibus"}/{fam}/{product}?id={fid}&productid={pid}'
    raw=get(url).decode('utf-8'); fields={}
    for value,label in re.findall(r'<span>([^<>]+)</span>\s*<div class="content-section intern-product">(.*?)</div>',raw,re.S):fields[clean(label)]=clean(value)
    pdfs=list(dict.fromkeys(html.unescape(x) for x in re.findall(r'href="(https://[^"<>]+\.pdf)"',raw)))
    docs=[]
    for link in pdfs:
        data=get(link)
        if not data.startswith(b'%PDF-'):raise ValueError('Resposta não PDF: '+link)
        digest=hashlib.sha256(data).hexdigest(); rel='public/assets/documents/modelos/vwco-20261207-'+digest[:16]+'.pdf'
        path=ROOT/rel;path.parent.mkdir(parents=True,exist_ok=True);path.write_bytes(data)
        docs.append({'url':link,'arquivo':rel,'sha256':digest})
    return dict(tipo='caminhao' if typ=='trucks' else 'onibus',familia=fam if typ=='trucks' else 'Volksbus',linha=fam,nome=clean(title),id=pid,url=url,campos=fields,documentos=docs)
def main():
    items=[]
    for typ,fam,fid in FAMILIES:
        raw=html.unescape(get(f'https://www.vwco.com.br/{typ}/cards?cards=100&id={fid}').decode('utf-8'))
        blocks=re.split(r'<h6 class="card-title subtitle-section">',raw)[1:]
        for block in blocks:
            title=block.split('</h6>',1)[0]
            m=re.search(r"openProductPage\('([^']*)',\s*'([^']*)',\s*'([^']*)',\s*'([^']*)'",block)
            if m:items.append((typ,fam,fid,title,m[2],m[4]))
    with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:rows=list(pool.map(detail,items))
    rows=list({r['id']:r for r in rows}.values())
    out=ROOT/'database/audits/20261207_vwco_manifesto.json';out.parent.mkdir(parents=True,exist_ok=True);out.write_text(json.dumps(rows,ensure_ascii=False,indent=2),encoding='utf-8')
    print(json.dumps({'modelos':len(rows),'pdfs':sum(len(r['documentos']) for r in rows)},ensure_ascii=False))
    for r in rows:print(r['id'],r['nome'],len(r['documentos']),r['campos'])
if __name__=='__main__':main()
