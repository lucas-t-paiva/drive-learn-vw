<section class="page-heading split">
    <div><span class="eyebrow blue">Gestão de conteúdo</span>
        <h1>Vídeos de treinamento</h1>
        <p>Publique vídeos próprios ou reutilize conteúdos oficiais do YouTube e defina exatamente quem poderá encontrá-los.</p>
    </div><?php if (can('videos', 'create')): ?><button class="btn primary" data-video-create><i class="bi bi-plus-lg"></i> Novo vídeo</button><?php endif; ?>
</section>
<?php if ($flash): ?><div class="alert <?= $flash['type'] === 'success' ? 'success' : 'error' ?>"><i class="bi <?= $flash['type'] === 'success' ? 'bi-check-circle' : 'bi-exclamation-circle' ?>"></i> <?= e($flash['message']) ?></div><?php endif; ?>
<section class="panel">
    <form class="panel-head table-filters video-filters" method="get" action="<?= url('videos') ?>" data-brand-family-filters>
        <div class="search"><span><i class="bi bi-search"></i></span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar título ou descrição..."></div>
        <div class="panel-filters"><select name="marca" data-filter-brand>
                <option value="">Todas as marcas</option><?php foreach ($brandOptions as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $brandFilter === (int)$option['id'] ? 'selected' : '' ?>><?= e($option['nome']) ?></option><?php endforeach; ?>
            </select><select name="familia" data-filter-family>
                <option value="">Todas as famílias</option><?php foreach ($familyOptions as $option): ?><option value="<?= (int)$option['id'] ?>" data-brand="<?= (int)$option['marca_id'] ?>" <?= $familyFilter === (int)$option['id'] ? 'selected' : '' ?>><?= e($option['nome']) ?></option><?php endforeach; ?>
            </select><select name="modelo" data-filter-model>
                <option value="">Todos os modelos</option><?php foreach ($modelOptions as $option): ?><option value="<?= (int)$option['id'] ?>" data-brand="<?= (int)$option['marca_id'] ?>" data-family="<?= (int)$option['familia_id'] ?>" <?= $modelFilter === (int)$option['id'] ? 'selected' : '' ?>><?= e($option['nome']) ?></option><?php endforeach; ?>
            </select><select name="categoria">
                <option value="">Todas as categorias</option><?php foreach ($categoryOptions as $option): ?><option value="<?= (int)$option['id'] ?>" <?= $categoryFilter === (int)$option['id'] ? 'selected' : '' ?>><?= e($option['nome']) ?></option><?php endforeach; ?>
            </select><select name="tipo">
                <option value="">Todas as origens</option>
                <option value="upload" <?= $typeFilter === 'upload' ? 'selected' : '' ?>>Arquivo próprio</option>
                <option value="youtube" <?= $typeFilter === 'youtube' ? 'selected' : '' ?>>YouTube</option>
            </select><select name="status">
                <option value="">Todas as situações</option>
                <option value="publicado" <?= $status === 'publicado' ? 'selected' : '' ?>>Publicados</option>
                <option value="rascunho" <?= $status === 'rascunho' ? 'selected' : '' ?>>Rascunhos</option>
                <option value="arquivado" <?= $status === 'arquivado' ? 'selected' : '' ?>>Arquivados</option>
            </select><button class="btn secondary"><i class="bi bi-search"></i> Buscar</button><?php if ($q !== '' || $status !== '' || $typeFilter !== '' || $categoryFilter || $brandFilter || $familyFilter || $modelFilter): ?><a class="btn secondary" href="<?= url('videos') ?>" aria-label="Limpar filtros"><i class="bi bi-x-lg"></i></a><?php endif; ?></div>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Vídeo</th>
                    <th>Organização</th>
                    <th>Veículos vinculados</th>
                    <th>Origem</th>
                    <th>Visualizações</th>
                    <th>Situação</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$videos): ?><tr>
                        <td colspan="7">
                            <div class="table-empty"><i class="bi bi-camera-video"></i><strong>Nenhum vídeo encontrado</strong><span>Cadastre um arquivo próprio ou adicione um vídeo do YouTube.</span></div>
                        </td>
                    </tr><?php endif; ?>
                <?php foreach ($videos as $video): ?><?php $thumb = $video['thumbnail'] ? url($video['thumbnail']) : '';
                                                    $playUrl = $video['tipo'] === 'upload' ? url($video['arquivo_url']) : $video['arquivo_url'];
                                                    $brandIds = array_values(array_filter(explode(',', (string)$video['marca_ids'])));
                                                    $familyIds = array_values(array_filter(explode(',', (string)$video['familia_ids'])));
                                                    $modelIds = array_values(array_filter(explode(',', (string)$video['modelo_ids']))); ?>
                <tr>
                    <td>
                        <div class="entity-cell video-entity"><?php if ($thumb): ?><img src="<?= e($thumb) ?>" alt="Capa de <?= e($video['titulo']) ?>"><?php else: ?><span class="entity-placeholder"><i class="bi bi-play-btn"></i></span><?php endif; ?><div><strong><?= e($video['titulo']) ?></strong><small><?= $video['duracao_segundos'] ? floor($video['duracao_segundos'] / 60) . ' min' : 'Duração não informada' ?></small></div>
                        </div>
                    </td>
                    <td><span class="pill"><?= e($video['categoria_nome']) ?></span><small><?= e($video['subcategoria_nome'] ?: 'Sem subcategoria') ?></small></td>
                    <td class="description-cell"><strong><?= e($video['marcas_nomes'] ?: 'Marca não informada') ?></strong></td>
                    <td><span class="source-badge <?= $video['tipo'] ?>"><i class="bi <?= $video['tipo'] === 'youtube' ? 'bi-youtube' : 'bi-cloud-arrow-up' ?>"></i> <?= $video['tipo'] === 'youtube' ? 'YouTube' : 'Arquivo próprio' ?></span></td>
                    <td><?= (int)$video['visualizacoes'] ?></td>
                    <td><span class="status <?= $video['status'] === 'publicado' ? 'active' : ($video['status'] === 'arquivado' ? 'inactive' : 'draft') ?>"><?= e(ucfirst($video['status'])) ?></span></td>
                    <td>
                        <div class="row-actions"><button class="action-btn" data-video-preview data-title="<?= e($video['titulo']) ?>" data-type="<?= e($video['tipo']) ?>" data-url="<?= e($playUrl) ?>" aria-label="Visualizar <?= e($video['titulo']) ?>"><i class="bi bi-play-fill"></i></button><?php if (can('videos', 'update')): ?><button class="action-btn" data-video-edit data-id="<?= (int)$video['id'] ?>" data-title="<?= e($video['titulo']) ?>" data-description="<?= e($video['descricao']) ?>" data-category="<?= (int)$video['categoria_id'] ?>" data-subcategory="<?= (int)($video['subcategoria_id'] ?? 0) ?>" data-type="<?= e($video['tipo']) ?>" data-youtube="<?= $video['tipo'] === 'youtube' ? e($video['arquivo_url']) : '' ?>" data-duration="<?= $video['duracao_segundos'] ? (int)ceil($video['duracao_segundos'] / 60) : '' ?>" data-status="<?= e($video['status']) ?>" data-thumbnail="<?= e($thumb) ?>" data-brands="<?= e(json_encode($brandIds)) ?>" data-families="<?= e(json_encode($familyIds)) ?>" data-models="<?= e(json_encode($modelIds)) ?>" aria-label="Editar <?= e($video['titulo']) ?>"><i class="bi bi-pencil"></i></button><template data-video-transcript="<?= (int)$video['id'] ?>"><?= e((string)($video['transcricao'] ?? '')) ?></template><?php endif; ?><?php if (can('videos', 'delete')): ?><button class="action-btn danger" data-video-delete data-id="<?= (int)$video['id'] ?>" data-name="<?= e($video['titulo']) ?>" aria-label="Excluir <?= e($video['titulo']) ?>"><i class="bi bi-trash"></i></button><?php endif; ?></div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="pagination">
        <form method="get" action="<?= url('videos') ?>" class="per-page"><input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="status" value="<?= e($status) ?>"><input type="hidden" name="tipo" value="<?= e($typeFilter) ?>"><input type="hidden" name="categoria" value="<?= $categoryFilter ?: '' ?>"><input type="hidden" name="marca" value="<?= $brandFilter ?: '' ?>"><input type="hidden" name="familia" value="<?= $familyFilter ?: '' ?>"><input type="hidden" name="modelo" value="<?= $modelFilter ?: '' ?>"><label>Mostrar <select name="per_page" onchange="this.form.submit()"><?php foreach ([5, 10, 25, 50] as $size): ?><option value="<?= $size ?>" <?= $perPage === $size ? 'selected' : '' ?>><?= $size ?></option><?php endforeach; ?></select> linhas</label></form><span>Mostrando <?= $totalRows ? $offset + 1 : 0 ?>–<?= min($offset + $perPage, $totalRows) ?> de <?= $totalRows ?></span>
        <nav class="page-buttons" aria-label="Paginação"><?php if ($page > 1): ?><a href="<?= page_url('videos', ['page' => $page - 1]) ?>"><i class="bi bi-chevron-left"></i></a><?php endif; ?><?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?><a class="<?= $p === $page ? 'active' : '' ?>" href="<?= page_url('videos', ['page' => $p]) ?>"><?= $p ?></a><?php endfor; ?><?php if ($page < $totalPages): ?><a href="<?= page_url('videos', ['page' => $page + 1]) ?>"><i class="bi bi-chevron-right"></i></a><?php endif; ?></nav>
    </div>
</section>

<div class="modal" id="video-form-modal" aria-hidden="true">
    <div class="modal-dialog video-form-dialog"><button class="modal-close" data-modal-close aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        <div class="modal-content"><span class="eyebrow blue">Conteúdo de treinamento</span>
            <h2 data-video-modal-title>Novo vídeo</h2>
            <p>Escolha a origem, organize o conteúdo e selecione as famílias ou modelos atendidos.</p>
            <?php $videoFileLimit = video_upload_file_limit(); $videoPostLimit = php_ini_size_bytes((string)ini_get('post_max_size')); ?>
            <form method="post" enctype="multipart/form-data" data-video-form data-video-file-limit="<?= $videoFileLimit ?>" data-video-post-limit="<?= $videoPostLimit ?>"><?= csrf_field() ?><input type="hidden" name="MAX_FILE_SIZE" value="<?= $videoFileLimit ?>"><input type="hidden" name="action" value="create"><input type="hidden" name="id">
                <div class="form-grid"><label class="full">Título do vídeo<input name="titulo" maxlength="180" required placeholder="Ex.: Como utilizar os modos de condução"></label><label>Categoria<select name="categoria_id" required data-video-category>
                            <option value="">Selecione</option><?php foreach ($categoryOptions as $option): ?><option value="<?= (int)$option['id'] ?>"><?= e($option['nome']) ?></option><?php endforeach; ?>
                        </select></label><label>Subcategoria<select name="subcategoria_id" data-video-subcategory>
                            <option value="">Sem subcategoria</option><?php foreach ($subcategoryOptions as $option): ?><option value="<?= (int)$option['id'] ?>" data-category="<?= (int)$option['categoria_id'] ?>"><?= e($option['nome']) ?></option><?php endforeach; ?>
                        </select></label><label class="full">Descrição<textarea name="descricao" rows="3" maxlength="5000" placeholder="Descreva o objetivo e o que será ensinado"></textarea></label><label class="full">Legenda ou transcrição para o assistente<textarea name="transcricao" rows="7" maxlength="200000" placeholder="Cole aqui a legenda do YouTube ou a transcrição do vídeo próprio."></textarea><small>Este texto será a fonte aprovada da IA. Revise nomes de funções, botões, alertas e procedimentos antes de publicar.</small></label>
                    <fieldset class="full source-options">
                        <legend>Origem do vídeo</legend><label><input type="radio" name="tipo" value="upload" checked data-video-source> <span><i class="bi bi-cloud-arrow-up"></i><strong>Arquivo próprio</strong><small>Enviar MP4, WEBM, MOV ou M4V</small></span></label><label><input type="radio" name="tipo" value="youtube" data-video-source> <span><i class="bi bi-youtube"></i><strong>Vídeo do YouTube</strong><small>Reutilizar um vídeo por meio do link</small></span></label>
                    </fieldset>
                    <label class="full video-source-panel" data-upload-panel>Arquivo de vídeo<input type="file" name="arquivo" accept="video/mp4,video/webm,video/quicktime,video/x-m4v"><small>Limite por vídeo: <?= e(upload_size_label($videoFileLimit)) ?>.<?php if ($videoPostLimit > 0): ?> Limite total do envio: <?= e(upload_size_label($videoPostLimit)) ?>, incluindo capa e formulário.<?php endif; ?> Na edição, deixe vazio para manter o arquivo atual.</small></label><label class="full video-source-panel" data-youtube-panel hidden>Link do YouTube<input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=..."><small>São aceitos links youtube.com, youtu.be, Shorts e URLs incorporadas.</small></label>
                    <label>Duração aproximada em minutos<input type="number" name="duracao_minutos" min="0" max="1440" placeholder="Ex.: 8"></label><label>Situação<select name="status">
                            <option value="rascunho">Rascunho</option>
                            <option value="publicado">Publicado</option>
                            <option value="arquivado">Arquivado</option>
                        </select></label><label class="full image-upload"><span class="image-preview" data-video-thumbnail-preview><i class="bi bi-image"></i></span><span><strong>Capa personalizada</strong><small>Opcional. Para YouTube, a capa é obtida automaticamente.</small><input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp" data-video-thumbnail-input></span></label>
                    <fieldset class="full link-fieldset">
                        <legend>Marcas vinculadas</legend>
                        <p>Selecione uma ou mais marcas às quais este treinamento se aplica.</p>
                        <div class="selection-search search"><span><i class="bi bi-search"></i></span><input type="search" placeholder="Buscar marca..." data-brand-selection-search></div>
                        <div class="selection-grid" data-brand-selection><?php foreach ($brandOptions as $brand): ?><label><input type="checkbox" name="marcas[]" value="<?= (int)$brand['id'] ?>"> <span><i class="bi bi-bookmark-star"></i><?= e($brand['nome']) ?></span></label><?php endforeach; ?></div>
                    </fieldset>
                    <fieldset class="full link-fieldset">
                        <legend>Famílias vinculadas</legend>
                        <p>Primeiro selecione a marca. Serão exibidas somente as famílias correspondentes.</p>
                        <div class="selection-search search"><span><i class="bi bi-search"></i></span><input type="search" placeholder="Buscar família..." data-family-selection-search></div>
                        <div class="selection-grid" data-family-selection><?php foreach ($familyOptions as $family): ?><label data-family-label data-brand-id="<?= (int)$family['marca_id'] ?>"><input type="checkbox" name="familias[]" value="<?= (int)$family['id'] ?>"> <span><i class="bi bi-truck"></i><strong><?= e($family['nome']) ?></strong><small><?= e($family['marca_nome']) ?></small></span></label><?php endforeach; ?></div>
                    </fieldset>
                    <fieldset class="full link-fieldset">
                        <legend>Modelos específicos</legend>
                        <p>Opcional. Serão exibidos somente os modelos das famílias selecionadas.</p>
                        <div class="selection-search search"><span><i class="bi bi-search"></i></span><input type="search" placeholder="Buscar modelo..." data-model-selection-search></div>
                        <div class="selection-grid model-selection" data-model-selection><?php foreach ($modelOptions as $model): ?><label data-model-label data-brand-id="<?= (int)$model['marca_id'] ?>" data-family-id="<?= (int)$model['familia_id'] ?>"><input type="checkbox" name="modelos[]" value="<?= (int)$model['id'] ?>"> <span><strong><?= e($model['nome']) ?></strong><small><?= e($model['marca_nome']) ?> · <?= e($model['familia_nome']) ?></small></span></label><?php endforeach; ?></div>
                    </fieldset>
                </div>
                <div class="modal-actions"><button type="button" class="btn secondary" data-modal-close>Cancelar</button><button class="btn primary"><i class="bi bi-check-lg"></i> Salvar vídeo</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal" id="video-preview-modal" aria-hidden="true">
    <div class="modal-dialog video-dialog"><button class="modal-close" data-modal-close aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        <div class="video-preview-player" data-video-player></div>
        <div class="modal-content"><span class="eyebrow blue">Pré-visualização</span>
            <h2 data-video-preview-title></h2>
        </div>
    </div>
</div>
<div class="modal" id="delete-video-modal" aria-hidden="true">
    <div class="modal-dialog confirm-dialog"><button class="modal-close" data-modal-close aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
        <div class="modal-content"><span class="confirm-icon"><i class="bi bi-trash"></i></span>
            <h2>Excluir vídeo?</h2>
            <p>Você está prestes a excluir <strong data-delete-video-name></strong>. Vídeos com histórico de visualizações devem ser arquivados e não poderão ser excluídos.</p>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" data-delete-video-id>
                <div class="modal-actions"><button type="button" class="btn secondary" data-modal-close>Cancelar</button><button class="btn danger"><i class="bi bi-trash"></i> Excluir vídeo</button></div>
            </form>
        </div>
    </div>
</div>
