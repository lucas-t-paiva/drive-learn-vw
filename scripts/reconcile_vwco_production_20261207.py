"""Reconcilia somente tabelas de catálogo. Não exporta usuários/segredos do dump."""
import json,sys,zipfile,hashlib
from pathlib import Path
from audit_model_dump import inserts
ROOT=Path(__file__).resolve().parents[1]
MAPPING={197:1,198:6,199:7,200:2,201:8,202:9,203:12,204:3,205:13,206:14,207:15,208:16,209:17,210:18,211:19,257:20,212:21,215:22,253:23,258:186,216:25,217:27,268:298,269:299,270:300,236:44,234:46,235:47,241:45,239:None,259:30,221:31,223:32,224:33,228:34,226:35,227:36,252:37,261:321,229:38,230:39,232:40,231:41,225:42,222:43,262:320}
def main():
 dump=Path(sys.argv[1]).read_text(encoding='utf-8-sig')
 tables={t:inserts(dump,t) for t in ['marcas','familias','modelos','modelo_documentos','modelo_especificacoes_tecnicas','schema_migrations']}
 models={r['id']:r for r in tables['modelos']};fams={r['id']:r for r in tables['familias']}
 rows=json.loads((ROOT/'database/audits/20261207_vwco_manifesto.json').read_text(encoding='utf-8'))
 result=[]
 for r in rows:
  mid=MAPPING.get(int(r['id']));m=models.get(mid)
  result.append({'source_id':r['id'],'source_name':r['nome'],'slug':m['slug'] if m else None,'existing_id':mid,'family':fams[m['familia_id']]['nome'] if m else r['familia'] if r['tipo']=='caminhao' else r['linha']})
 (ROOT/'database/audits/20261207_vwco_production_mapping.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
 # Fixture contém apenas catálogo, nunca os demais dados pessoais do dump.
 fixture=ROOT/'.tmp/vwco_catalog_fixture.sql'
 from audit_vwco_20261207 import q
 statements=[]
 for table,records in tables.items():
  for record in records:
   statements.append('INSERT INTO `'+table+'` ('+','.join('`'+k+'`' for k in record)+') VALUES ('+','.join(str(v) if isinstance(v,int) else q(v) for v in record.values())+');')
 fixture.write_text('\n'.join(statements),encoding='utf-8')
 z=zipfile.ZipFile(sys.argv[2]);local=Path(r'C:/xampp/htdocs/drive-learn-vw');diff=[];same=0
 for item in z.infolist():
  rel=item.filename.removeprefix('drive-learn/')
  if item.is_dir() or not (rel.startswith(('app/','views/','scripts/','public/assets/js/','public/assets/css/')) or rel in ('index.php','public/index.php','.htaccess','public/.htaccess')):continue
  if not rel.endswith(('.php','.js','.mjs','.css','.py','.htaccess')):continue
  path=local/rel
  if path.exists() and hashlib.sha256(z.read(item)).digest()==hashlib.sha256(path.read_bytes()).digest():same+=1
  else:diff.append(rel)
 report=['# Conciliação com produção — 07/12/2026','',f'Exportação fornecida pelo usuário: {len(tables["modelos"])} modelos no catálogo completo. Nenhuma conexão à HostGator.',f'VWCO: {sum(bool(r["slug"]) for r in result)} correspondências explícitas; {sum(not r["slug"] for r in result)} páginas sem cadastro correspondente confirmado.','', '## Identificação', 'A versão revisada da 049 identifica registros existentes por slug e marca, sem remover a tração ou misturar nomes iguais de famílias diferentes. Preserva IDs, família, nome, estado ativo, imagens e campos preenchidos. JSON existente tem precedência; a cópia da página atual fica em chave própria.','', 'A ficha anterior permanece vinculada quando já cadastrada. A nova ficha pública pode ser consultada no manifesto e no JSON; trocar automaticamente um anexo enviado pelo usuário não foi autorizado.','', '| Página VWCO | ID existente | Família existente/destino |','| --- | --- | --- |']
 report += [f'| {r["source_name"]} | {r["existing_id"] or "Novo"} | {r["family"]} |' for r in result]
 report += ['', '## Código publicado',f'{same} arquivos de código idênticos e {len(diff)} diferentes/ausentes no local. Nenhum arquivo do ZIP foi instalado sobre o código local. Diferenças não significam necessariamente mudança funcional; podem incluir formatação.','']+[f'- `{r}`' for r in diff]
 report += ['', 'O ZIP e o dump completos não foram copiados para o repositório. Segredos, sessões e dados de usuários não foram incluídos nos relatórios.']
 (ROOT/'database/audits/20261207_conciliacao_producao.md').write_text('\n'.join(report)+'\n',encoding='utf-8')
 print('matches',sum(bool(r['slug']) for r in result),'new',sum(not r['slug'] for r in result),'code differences',len(diff))
if __name__=='__main__':main()
