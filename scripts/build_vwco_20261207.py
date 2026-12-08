"""Gera migration a partir do manifesto conferido. Nunca executa SQL."""
import json,re,sys
from pathlib import Path
sys.path.insert(0,str(Path(__file__).parent))
from audit_vwco_20261207 import q,key
ROOT=Path(__file__).resolve().parents[1]
def normsql(col):
    expr=f'LOWER({col})'
    for token in ['novo ','nova ','ultra','6x2','6x4','4x2','8x2','8x4',' ','.','-','/','(',')']:
        expr=f'REPLACE({expr},{q(token)},\'\')'
    return expr+' COLLATE utf8mb4_unicode_ci'
def identity(name):return re.sub('ultra','',key(name))
def main():
 rows=json.loads((ROOT/'database/audits/20261207_vwco_manifesto.json').read_text(encoding='utf-8'))
 mapping={r['source_id']:r for r in json.loads((ROOT/'database/audits/20261207_vwco_production_mapping.json').read_text(encoding='utf-8'))}
 sql=['-- VWCO: catálogo público e fichas, consulta 07/12/2026. Não executado em produção.',"SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;",'START TRANSACTION;',"SET @brand=(SELECT id FROM marcas WHERE slug IN ('volkswagen-caminhoes-onibus','volkswagen-caminhoes-e-onibus','vwco') OR nome LIKE '%Volkswagen%Caminh%' ORDER BY id LIMIT 1);"]
 seen=set()
 for r in rows:
  name=re.sub(r'^Nov[oa]\s+','',r['nome'],flags=re.I).strip()
  resolved=mapping[r['id']]
  family=resolved['family']
  if identity(name) in seen:
   # Não fundir aplicações distintas que usam o mesmo nome comercial.
   name+=' — '+r['linha']
  seen.add(identity(r['nome']))
  slug='vwco-'+re.sub('[^a-z0-9]+','-',name.lower()).strip('-')
  sql += [f"INSERT INTO familias(marca_id,tipo_veiculo,nome,ativo) SELECT @brand,{q(r['tipo'])},{q(family)},1 WHERE @brand IS NOT NULL AND NOT EXISTS(SELECT 1 FROM familias WHERE marca_id=@brand AND nome={q(family)} AND tipo_veiculo={q(r['tipo'])});",f"SET @family=(SELECT id FROM familias WHERE marca_id=@brand AND nome={q(family)} AND tipo_veiculo={q(r['tipo'])} ORDER BY id LIMIT 1);"]
  if resolved['slug']:
   sql.append(f"SET @model=(SELECT m.id FROM modelos m JOIN familias f ON f.id=m.familia_id WHERE f.marca_id=@brand AND m.slug={q(resolved['slug'])} LIMIT 1);")
  else:
   sql += [f"SET @model=(SELECT id FROM modelos WHERE familia_id=@family AND (slug={q(slug)} OR nome={q(name)}) LIMIT 1);",f"INSERT INTO modelos(familia_id,nome,slug,ativo) SELECT @family,{q(name)},{q(slug)},1 WHERE @family IS NOT NULL AND @model IS NULL AND NOT EXISTS(SELECT 1 FROM modelos WHERE slug={q(slug)} OR nome={q(name)});",f"SET @model=COALESCE(@model,(SELECT id FROM modelos WHERE familia_id=@family AND slug={q(slug)} LIMIT 1));"]
  fields={};spec={'fonte_oficial':r['url'],'conferido_em':'2026-12-07','dados_pagina_vwco':r['campos']}
  for label,value in r['campos'].items():
   if 'Combinado' in label:fields['pbtc']=value+' kg'
   elif 'Peso Bruto Total' in label:fields['pbt']=value+' kg'
   elif 'Torque' in label:fields['torque']=value+(' Nm @ rpm' if 'rpm' in label and 'Nm' not in value else ' Nm' if 'Nm' not in value else '')
   elif 'Potência' in label:fields['potencia']=value+' ['+re.sub(r'^.*? - ','',label).replace(' (*)','')+']'
   elif label=='Transmissão':fields['transmissao']=value
   elif label=='Fabricante / Modelo' and not re.search(r'Eaton|ZF',value,re.I):fields['motor']=value
  config=re.search(r'\b[468]x[24]\b',name)
  if config:spec['configuracao']=config[0]
  if '28.500' in name and 'Ultra' in name:
   spec['observacao_fonte']='Página: tabela indica 490 cv líquidos; texto comercial anuncia 500 cv. Manter distinção de potência; consultar ficha.'
  # Não substituir dados revisados manualmente por resumos da página.
  fichas=[d for d in r['documentos'] if d.get('paginas',999)<=3 and re.search(r'Especifica.{0,5}es T.cnicas',d.get('texto',''),re.I)]
  if not fichas and '14.180' in name:fichas=[d for d in r['documentos'] if d.get('paginas')==2 and '14.180' in d.get('texto','')]
  if fichas:
   text=fichas[0]['texto']
   for col,pattern in [('motor',r'\bMotor\s+(?:Fabricante\s*/\s*)?Modelo\s+(.+?)\s+N[ºo°]'),('potencia',r'Pot[êe]ncia l[íi]q\. m[áa]x\.\s*-\s*cv\s*\(kw\)\s*@\s*rpm\s*(?:\(\*\))?\s+(.+?)\s+Torque'),('torque',r'Torque l[íi]q\. m[áa]x\.\s*-\s*Nm\s*@\s*rpm\s*(?:\(\*\))?\s+(.+?)\s+Sistema')]:
    match=re.search(pattern,text,re.I)
    if match and len(match[1])<90:fields[col]=match[1]+(' cv (kW) @ rpm' if col=='potencia' else ' Nm @ rpm' if col=='torque' else '')
   match=re.search(r'(?:Sistema de tra[çc][ãa]o|Tra[çc][ãa]o)\s+([468])\s*[xX]\s*([24])',text)
   if match:spec['configuracao']=match[1]+'x'+match[2]
  updates=[f'{col}=COALESCE(NULLIF(TRIM({col}),\'\'),{q(value)})' for col,value in fields.items()]
  if fichas:spec['ficha_vwco_20261207']={'pagina':r['url'],'arquivo':fichas[0]['arquivo'],'url':fichas[0]['url']}
  snapshot={'vwco_auditoria_20261207':spec}
  updates.append('especificacoes=JSON_MERGE_PATCH('+q(json.dumps(spec,ensure_ascii=False))+',COALESCE(especificacoes,JSON_OBJECT()),'+q(json.dumps(snapshot,ensure_ascii=False))+')')
  sql.append('UPDATE modelos SET '+','.join(updates)+' WHERE id=@model;')
  if fichas:
   d=fichas[0]
   sql.append(f"INSERT INTO modelo_documentos(modelo_id,tipo,titulo,arquivo,url_origem,fonte_pagina,ativo) SELECT @model,'ficha_tecnica',{q('Ficha oficial VWCO — '+name)},{q(d['arquivo'])},{q(d['url'])},{q(r['url'])},1 WHERE @model IS NOT NULL AND NOT EXISTS(SELECT 1 FROM modelo_documentos WHERE modelo_id=@model AND tipo='ficha_tecnica');")
  for col,value in fields.items():
   sql.append(f"INSERT INTO modelo_especificacoes_tecnicas(modelo_id,chave,rotulo,valor,fonte_url,conferido_em) SELECT @model,{q(col)},{q(col.upper())},{col},{q(r['url'])},'2026-12-07' FROM modelos WHERE id=@model ON DUPLICATE KEY UPDATE valor=modelo_especificacoes_tecnicas.valor;")
 sql += ["INSERT INTO schema_migrations(versao,descricao) SELECT '20261207_049','VWCO: revisão do catálogo e fichas públicas' WHERE @brand IS NOT NULL ON DUPLICATE KEY UPDATE descricao=VALUES(descricao);",'COMMIT;']
 (ROOT/'database/migrations/20261207_049_vwco_catalogo_fichas.sql').write_text('\n'.join(sql)+'\n',encoding='utf-8')
 print(len(rows),'modelos no SQL')
if __name__=='__main__':main()
