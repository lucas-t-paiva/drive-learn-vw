<?php if(is_master()): $fipeRows=catalog_fipe_rows(db()); $fipeCounts=['pendente'=>0,'consultado'=>0,'sem_correspondencia'=>0];foreach($fipeRows as $row){$state=$row['referencia_mes']===date('Y-m-01')?($row['status']??'pendente'):'pendente';$fipeCounts[$state]++;} ?>
<section class="panel fipe-admin-summary" style="padding:18px;margin-bottom:18px">
 <h2>Referências FIPE — revisão mensal</h2>
 <p><?= count($fipeRows) ?> modelos · <?= $fipeCounts['pendente'] ?> pendentes · <?= $fipeCounts['consultado'] ?> consultados · <?= $fipeCounts['sem_correspondencia'] ?> sem correspondência documentada em <?= date('m/Y') ?>.</p>
 <p>Sem API e sem estimativas. A importação exige conferência do código, da configuração e do ano-modelo. Pendências são calculadas com os cadastros atuais, inclusive novos modelos.</p>
 <div class="modal-actions"><a class="btn secondary" href="<?= url('catalogo-fipe?action=backlog') ?>">Baixar fila e modelo CSV</a><button type="button" class="btn primary" data-fipe-open>Registrar ou importar FIPE</button><a class="btn secondary" href="https://fipe.org.br/pt-br/indices/veiculos" target="_blank" rel="noopener">Consultar site oficial</a></div>
</section>
<div class="modal" id="catalog-fipe-modal" aria-hidden="true"><div class="modal-dialog" style="width:min(920px,100%)"><button type="button" class="modal-close" data-modal-close aria-label="Fechar">×</button><div class="modal-content">
 <h2>Referência FIPE conferida</h2><p>Valores médios de referência no Brasil, não preço de compra nem preço divulgado pela fabricante. Deixe em branco o valor não disponível. Para corrigir um registro, salve uma nova consulta; o histórico é preservado.</p>
 <form method="post" action="<?= url('catalogo-fipe') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="save">
  <div class="form-grid">
   <label class="full">Modelo do catálogo<select name="modelo_id" required><option value="">Pesquisar modelo...</option><?php foreach($fipeRows as $row): ?><option value="<?= (int)$row['id'] ?>"><?= e($row['marca'].' · '.$row['nome'].' · '.$row['familia']) ?></option><?php endforeach; ?></select></label>
   <label>Situação<select name="status"><option value="consultado">Consulta conferida</option><option value="sem_correspondencia">Sem correspondência após busca</option><option value="pendente">Pendente de revisão</option></select></label>
   <label>Código FIPE<input name="codigo_fipe" maxlength="8" placeholder="000000-0"></label>
   <label class="full">Descrição exata da versão na FIPE<input name="descricao_fipe" maxlength="255" placeholder="Não selecionar apenas pela potência ou semelhança do nome"></label>
   <label>Combustível<input name="combustivel" maxlength="60" placeholder="Ex.: Diesel"></label>
   <label>Ano-modelo do usado<input type="number" name="ano_modelo" min="1900" max="<?= (int)date('Y')+1 ?>" value="<?= date('Y') ?>" required></label>
   <label>Valor FIPE do usado (R$)<input name="valor_usado" inputmode="decimal" placeholder="Somente se publicado para esse ano"></label>
   <label>Valor FIPE zero km (R$)<input name="valor_zero_km" inputmode="decimal" placeholder="Somente se houver opção Zero KM"></label>
   <label>Mês de referência<input type="month" name="referencia_mes" value="<?= date('Y-m') ?>" max="<?= date('Y-m') ?>" required></label>
   <label>Data da consulta<input type="date" name="consultado_em" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></label>
   <label class="full">URL da fonte oficial<input type="url" name="fonte_url" value="https://veiculos.fipe.org.br/" maxlength="700" required></label>
   <label class="full">Observações e evidência da busca<textarea name="observacao" maxlength="2000" rows="3" placeholder="Código de autenticação/resultado da consulta, configuração, versão ou motivo da ausência"></textarea></label>
  </div>
  <label class="fipe-review"><input type="checkbox" name="conferido" value="1" required> Conferi a correspondência, o ano-modelo, a referência mensal e os valores na fonte oficial.</label>
  <div class="modal-actions"><button type="button" class="btn secondary" data-modal-close>Cancelar</button><button type="submit" class="btn primary">Salvar consulta</button></div>
 </form>
 <hr><h3>Importar consultas revisadas</h3><p>Baixe a fila CSV, preencha as consultas e mantenha o ID e o slug. Use ponto e vírgula, UTF-8 e valores como 700000.00 ou 700.000,00. Linhas pendentes são ignoradas. O lote inteiro é validado antes de gravar.</p>
 <form method="post" enctype="multipart/form-data" action="<?= url('catalogo-fipe') ?>"><?= csrf_field() ?><input type="hidden" name="action" value="import"><label>Arquivo CSV (até 2 MB)<input type="file" name="csv" accept=".csv,text/csv" required></label><label class="fipe-review"><input type="checkbox" name="conferido" value="1" required> Revisei todas as linhas que serão importadas na fonte oficial.</label><div class="modal-actions"><button class="btn primary" type="submit">Importar lote</button></div></form>
</div></div></div>
<?php endif; ?>
