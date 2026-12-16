<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
header('X-Drive-Learn-App: 1');
require_once __DIR__ . '/../app/password_reset_module.php';

$route = trim((string)($_GET['route'] ?? ''), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

handle_password_reset_route($route,$method);
require_once __DIR__ . '/../app/access_requests_module.php';
if($route==='solicitar-acesso')handle_access_requests($route,$method);

if ($route === 'login') {
    if (user()) redirect('dashboard');
    $error = null; $loginFlash=pull_flash();
    if ($method === 'POST') {
        verify_csrf();
        if (login_user(trim((string)$_POST['email']), (string)$_POST['password'], isset($_POST['remember']))) redirect('dashboard');
        $error = 'E-mail, telefone, chapa ou senha inválidos. Confira os dados e tente novamente.';
    }
    require __DIR__ . '/../views/login.php'; exit;
}

if ($route === 'logout') {
    if ($method === 'POST') verify_csrf();
    revoke_remember_token();
    $_SESSION = []; session_destroy(); redirect('login');
}

require_auth();
if (!refresh_user_session()) { $_SESSION=[]; session_destroy(); redirect('login'); }
if($route==='sessao-status'){
    header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store, private');
    echo json_encode(['csrf'=>csrf_token(),'user_id'=>(int)user()['id']]);exit;
}
$data = demo_data();
$flash = pull_flash();
require_once __DIR__ . '/../app/access_module.php';
require_once __DIR__ . '/../app/fleet_module.php';
require_once __DIR__ . '/../app/library_module.php';
require_once __DIR__ . '/../app/reports_module.php';
require_once __DIR__ . '/../app/dashboard_module.php';
require_once __DIR__ . '/../app/brands_module.php';
require_once __DIR__ . '/../app/technical_catalog_module.php';
require_once __DIR__ . '/../app/notifications_module.php';
require_once __DIR__ . '/../app/model_spreadsheet_module.php';
require_once __DIR__ . '/../app/sectors_module.php';
require_once __DIR__ . '/../app/service_desk_module.php';
require_once __DIR__ . '/../app/service_priorities_module.php';
require_once __DIR__ . '/../app/report_taxonomy_module.php';
require_once __DIR__ . '/../app/assistant_settings_module.php';
require_once __DIR__ . '/../app/assistant_module.php';
require_once __DIR__ . '/../app/model_sheet_reader_module.php';
require_once __DIR__ . '/../app/benchmark_module.php';
require_once __DIR__.'/../app/model_extra_fields_module.php';
require_once __DIR__.'/../app/catalog_export_module.php';
handle_catalog_export($route,$method);
handle_model_extra_fields($route,$method);
handle_catalog_saved_comparisons($route,$method);
handle_service_attachment_download($route);
handle_access_requests($route,$method);

handle_assistant_event($route,$method);
handle_model_sheet_reader_event($route,$method);

if ($route === 'empresa-ativa' && $method === 'POST') {
    verify_csrf();
    $return=trim((string)($_POST['retorno']??'dashboard'),'/');
    if(!preg_match('/^[a-z0-9-]+$/',$return))$return='dashboard';
    if (!switch_active_company((int)($_POST['empresa_id'] ?? 0))) flash('error','Você não possui acesso à empresa selecionada.');
    else flash('success','Escopo alterado para '.(user()['active_company_name']??'a empresa selecionada').'. Os dados das páginas seguirão este contexto.');
    redirect($return);
}

handle_notification_post($route,$method);
handle_access_post($route, $method);
handle_fleet_post($route, $method);
handle_library_event($route, $method);
handle_brand_post($route, $method);
handle_model_spreadsheet_request($route, $method);
handle_sectors_post($route,$method);
handle_service_desk_post($route, $method);
handle_service_priorities_post($route,$method);
handle_report_taxonomy_post($route,$method);
handle_assistant_settings_post($route,$method);
handle_benchmark_post($route,$method);

if ($route === 'familias' && $method === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        $pdo = db();
        if (!$pdo || !database_ready()) throw new RuntimeException('O banco de dados não está disponível.');

        if ($action === 'create') {
            if (!can('families', 'create')) throw new RuntimeException('Seu perfil não permite cadastrar famílias.');
            $name = trim((string)($_POST['nome'] ?? '')); $brandId=(int)($_POST['marca_id']??0); $vehicleType=(string)($_POST['tipo_veiculo']??'');
            if ($name === '' || !$brandId) throw new RuntimeException('Informe a marca e o nome da família.');
            $brand=$pdo->prepare('SELECT id FROM marcas WHERE id=? AND ativo=1');$brand->execute([$brandId]);if(!$brand->fetchColumn())throw new RuntimeException('Selecione uma marca ativa.');
            if(!in_array($vehicleType,['caminhao','onibus','van'],true))throw new RuntimeException('Selecione se a família é de caminhão, ônibus ou van.');
            $image = save_family_image($_FILES['imagem'] ?? []);
            $stmt = $pdo->prepare('INSERT INTO familias(marca_id,tipo_veiculo,nome, descricao, imagem, ativo) VALUES(?,?,?,?,?,?)');
            $stmt->execute([$brandId,$vehicleType,$name, trim((string)($_POST['descricao'] ?? '')), $image, (int)isset($_POST['ativo'])]);
            flash('success', 'Família cadastrada com sucesso.');
        } elseif ($action === 'update') {
            if (!can('families', 'update')) throw new RuntimeException('Seu perfil não permite editar famílias.');
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $name = trim((string)($_POST['nome'] ?? ''));$brandId=(int)($_POST['marca_id']??0);$vehicleType=(string)($_POST['tipo_veiculo']??'');
            if (!$id || $name === '' || !$brandId) throw new RuntimeException('Informe a marca e o nome da família.');
            $brand=$pdo->prepare('SELECT id FROM marcas WHERE id=? AND ativo=1');$brand->execute([$brandId]);if(!$brand->fetchColumn())throw new RuntimeException('Selecione uma marca ativa.');
            if(!in_array($vehicleType,['caminhao','onibus','van'],true))throw new RuntimeException('Selecione se a família é de caminhão, ônibus ou van.');
            $find = $pdo->prepare('SELECT imagem FROM familias WHERE id=?'); $find->execute([$id]);
            $current = $find->fetch();
            if (!$current) throw new RuntimeException('Família não encontrada.');
            $image = save_family_image($_FILES['imagem'] ?? [], $current['imagem']);
            $stmt = $pdo->prepare('UPDATE familias SET marca_id=?,tipo_veiculo=?,nome=?, descricao=?, imagem=?, ativo=? WHERE id=?');
            $stmt->execute([$brandId,$vehicleType,$name, trim((string)($_POST['descricao'] ?? '')), $image, (int)isset($_POST['ativo']), $id]);
            if ($image !== $current['imagem']) remove_family_image($current['imagem']);
            flash('success', 'Família atualizada com sucesso.');
        } elseif ($action === 'delete') {
            if (!can('families', 'delete')) throw new RuntimeException('Seu perfil não permite excluir famílias.');
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $find = $pdo->prepare('SELECT f.imagem,(SELECT COUNT(*) FROM modelos m WHERE m.familia_id=f.id) modelos,(SELECT COUNT(*) FROM video_familias vf WHERE vf.familia_id=f.id) videos FROM familias f WHERE f.id=?'); $find->execute([$id]);
            $current = $find->fetch();
            if (!$current) throw new RuntimeException('Família não encontrada.');
            if ((int)$current['modelos'] > 0) throw new RuntimeException('Esta família possui modelos vinculados e não pode ser excluída. Remova ou transfira os modelos primeiro.');
            if ((int)$current['videos'] > 0) throw new RuntimeException('Esta família possui vídeos vinculados e não pode ser excluída. Remova os vínculos primeiro.');
            $stmt = $pdo->prepare('DELETE FROM familias WHERE id=?'); $stmt->execute([$id]);
            remove_family_image($current['imagem']);
            flash('success', 'Família excluída com sucesso.');
        }
    } catch (PDOException $e) {
        $message = $e->getCode() === '23000' ? 'Não é possível concluir: o nome já existe ou a família possui registros vinculados.' : 'Não foi possível salvar a família no banco de dados.';
        flash('error', $message);
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('familias');
}

if ($route === 'modelos' && $method === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        $pdo = db();
        if (!$pdo || !database_ready()) throw new RuntimeException('O banco de dados não está disponível.');
        $modelSpecificationFields = [
            'entre_eixos' => 'Entre-eixos',
            'tipo_veiculo' => 'Tipo de veículo',
            'energia' => 'Energia',
            'configuracao' => 'Configuração / tração',
            'tipo_carroceria' => 'Tipo de carroceria',
            'emissoes' => 'Norma de emissões',
            'bateria' => 'Bateria',
            'autonomia' => 'Autonomia',
            'capacidade_passageiros' => 'Capacidade de passageiros',
            'comprimento' => 'Comprimento',
            'carregamento' => 'Carregamento',
            'mercado' => 'Mercado / aplicação',
        ];
        if ($action === 'bulk_update') {
            if (!can('models','update')) throw new RuntimeException('Seu perfil não permite editar modelos em massa.');
            $ids=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['model_ids']??[])))));
            if(!$ids)throw new RuntimeException('Selecione pelo menos um modelo.');
            if(count($ids)>100)throw new RuntimeException('Edite no máximo 100 modelos por operação.');
            $marks=implode(',',array_fill(0,count($ids),'?'));
            $valid=$pdo->prepare("SELECT id,nome,imagem FROM modelos WHERE id IN ({$marks})");$valid->execute($ids);$selectedModels=$valid->fetchAll();
            if(count($selectedModels)!==count($ids))throw new RuntimeException('Um dos modelos selecionados não existe mais. Atualize a página.');
            $bulkOperation=(string)($_POST['bulk_operation']??'');

            if(in_array($bulkOperation,['activate','deactivate'],true)){
                $stmt=$pdo->prepare("UPDATE modelos SET ativo=? WHERE id IN ({$marks})");$stmt->execute(array_merge([$bulkOperation==='activate'?1:0],$ids));
            }elseif($bulkOperation==='move_family'){
                $familyId=(int)($_POST['bulk_family_id']??0);$family=$pdo->prepare('SELECT id FROM familias WHERE id=? AND ativo=1');$family->execute([$familyId]);
                if(!$familyId||!$family->fetchColumn())throw new RuntimeException('Selecione uma família ativa para os modelos.');
                $stmt=$pdo->prepare("UPDATE modelos SET familia_id=? WHERE id IN ({$marks})");$stmt->execute(array_merge([$familyId],$ids));
            }elseif($bulkOperation==='technical'){
                $field=(string)($_POST['bulk_field']??'');$value=trim((string)($_POST['bulk_value']??''));
                $columns=['descricao'=>'descricao','motor'=>'motor','potencia'=>'potencia','torque'=>'torque','transmissao'=>'transmissao','pbt'=>'pbt','pbtc'=>'pbtc','relacao_reducao'=>'relacao_reducao'];
                if(isset($modelSpecificationFields[$field])){
                    $jsonPath = '$.' . $field;
                    $stmt=$pdo->prepare("UPDATE modelos SET especificacoes=JSON_SET(IF(JSON_VALID(especificacoes),especificacoes,JSON_OBJECT()),'{$jsonPath}',?) WHERE id IN ({$marks})");
                    $stmt->execute(array_merge([$value],$ids));
                }elseif(isset($columns[$field])){
                    $stmt=$pdo->prepare("UPDATE modelos SET {$columns[$field]}=? WHERE id IN ({$marks})");$stmt->execute(array_merge([$value],$ids));
                }else throw new RuntimeException('Selecione uma informação técnica válida.');
            }elseif($bulkOperation==='images'){
                $files=$_FILES['imagens']??[];$saved=[];$old=[];$pdo->beginTransaction();
                try{
                    foreach($selectedModels as $model){$modelId=(int)$model['id'];$file=['name'=>$files['name'][$modelId]??'','type'=>$files['type'][$modelId]??'','tmp_name'=>$files['tmp_name'][$modelId]??'','error'=>$files['error'][$modelId]??UPLOAD_ERR_NO_FILE,'size'=>$files['size'][$modelId]??0];if((int)$file['error']===UPLOAD_ERR_NO_FILE)continue;$image=save_module_image('modelos',$file,$model['imagem']);$pdo->prepare('UPDATE modelos SET imagem=? WHERE id=?')->execute([$image,$modelId]);$saved[]=$image;if($image!==$model['imagem'])$old[]=$model['imagem'];}
                    if(!$saved)throw new RuntimeException('Escolha ao menos uma imagem para enviar.');$pdo->commit();foreach($old as $path)remove_model_image_if_unused($path);
                }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();foreach($saved as $path)remove_module_image('modelos',$path);throw $e;}
            }else throw new RuntimeException('Selecione uma ação em massa válida.');
            flash('success',count($ids).' modelo(s) atualizado(s) em massa com sucesso.');
        } elseif ($action === 'create' || $action === 'update') {
            $permission = $action === 'create' ? 'create' : 'update';
            if (!can('models', $permission)) throw new RuntimeException('Seu perfil não permite salvar modelos.');
            $id = $action === 'update' ? filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) : null;
            $familyId = filter_var($_POST['familia_id'] ?? null, FILTER_VALIDATE_INT);
            $name = trim((string)($_POST['nome'] ?? ''));
            if (!$familyId || $name === '' || ($action === 'update' && !$id)) throw new RuntimeException('Informe a família e o nome do modelo.');
            $duplicate=$pdo->prepare('SELECT id FROM modelos WHERE LOWER(TRIM(nome))=LOWER(TRIM(?)) AND id<>? LIMIT 1');$duplicate->execute([$name,$id?:0]);
            if($duplicate->fetchColumn())throw new RuntimeException('Já existe um modelo com este nome. Edite o cadastro existente.');
            $family = $pdo->prepare('SELECT id FROM familias WHERE id=? AND ativo=1'); $family->execute([$familyId]);
            if (!$family->fetch()) throw new RuntimeException('Selecione uma família ativa.');

            $current = ['imagem' => null, 'especificacoes' => null];
            $currentDocuments = ['ficha_tecnica'=>['arquivo'=>null,'url_origem'=>null],'diretriz_implementacao'=>['arquivo'=>null,'url_origem'=>null]];
            if ($action === 'update') {
                $find = $pdo->prepare('SELECT imagem,especificacoes FROM modelos WHERE id=?'); $find->execute([$id]);
                $current = $find->fetch();
                if (!$current) throw new RuntimeException('Modelo não encontrado.');
                $documentFind = $pdo->prepare("SELECT tipo,arquivo,url_origem FROM modelo_documentos WHERE modelo_id=? AND tipo IN ('ficha_tecnica','diretriz_implementacao')");
                $documentFind->execute([$id]);
                foreach ($documentFind->fetchAll() as $document) $currentDocuments[$document['tipo']] = $document;
            }
            $image = save_module_image('modelos', $_FILES['imagem'] ?? [], $current['imagem']);
            $technicalFile = save_model_document($_FILES['ficha_tecnica'] ?? [], $currentDocuments['ficha_tecnica']['arquivo']);
            $implementationFile = save_model_document($_FILES['diretriz_implementacao'] ?? [], $currentDocuments['diretriz_implementacao']['arquivo']);
            $technicalUrl = trim((string)($_POST['ficha_url'] ?? '')) ?: null;
            $implementationUrl = trim((string)($_POST['diretriz_url'] ?? '')) ?: null;
            foreach ([$technicalUrl,$implementationUrl] as $documentUrl) if ($documentUrl && !filter_var($documentUrl,FILTER_VALIDATE_URL)) throw new RuntimeException('Informe uma URL válida para o documento técnico.');
            $specificationData=json_decode((string)($current['especificacoes']??''),true);
            if(!is_array($specificationData))$specificationData=[];
            foreach($modelSpecificationFields as $field=>$label)$specificationData[$field]=trim((string)($_POST[$field]??''));
            $specificationData=model_extra_fields_post($specificationData);
            $specifications=json_encode($specificationData,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if($specifications===false)throw new RuntimeException('Não foi possível preparar as especificações técnicas.');
            $values = [$familyId, $name, slugify($name), trim((string)($_POST['descricao'] ?? '')), $image, trim((string)($_POST['motor'] ?? '')), trim((string)($_POST['potencia'] ?? '')), trim((string)($_POST['torque'] ?? '')), trim((string)($_POST['transmissao'] ?? '')), trim((string)($_POST['pbt'] ?? '')), trim((string)($_POST['pbtc'] ?? '')), trim((string)($_POST['relacao_reducao'] ?? '')), $specifications,(int)isset($_POST['ativo'])];
            if ($action === 'create') {
                $stmt = $pdo->prepare('INSERT INTO modelos(familia_id,nome,slug,descricao,imagem,motor,potencia,torque,transmissao,pbt,pbtc,relacao_reducao,especificacoes,ativo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute($values);
                $id = (int)$pdo->lastInsertId();
                flash('success', 'Modelo cadastrado com sucesso.');
            } else {
                $values[] = $id;
                $stmt = $pdo->prepare("UPDATE modelos SET familia_id=?,nome=?,slug=?,descricao=?,imagem=?,motor=?,potencia=?,torque=?,transmissao=?,pbt=?,pbtc=?,relacao_reducao=?,especificacoes=?,ativo=? WHERE id=?");
                $stmt->execute($values);
                if ($image !== $current['imagem']) remove_model_image_if_unused($current['imagem']);
                flash('success', 'Modelo atualizado com sucesso.');
            }
            $saveDocument = $pdo->prepare('INSERT INTO modelo_documentos(modelo_id,tipo,titulo,arquivo,url_origem,ativo) VALUES(?,?,?,?,?,1) ON DUPLICATE KEY UPDATE titulo=VALUES(titulo),arquivo=VALUES(arquivo),url_origem=VALUES(url_origem),ativo=1');
            if ($technicalFile || $technicalUrl) $saveDocument->execute([$id,'ficha_tecnica','Ficha técnica completa',$technicalFile,$technicalUrl]);
            if ($implementationFile || $implementationUrl) $saveDocument->execute([$id,'diretriz_implementacao','Diretrizes de implementação',$implementationFile,$implementationUrl]);
            if ($technicalFile !== $currentDocuments['ficha_tecnica']['arquivo']) remove_model_document_if_unused($currentDocuments['ficha_tecnica']['arquivo']);
            if ($implementationFile !== $currentDocuments['diretriz_implementacao']['arquivo']) remove_model_document_if_unused($currentDocuments['diretriz_implementacao']['arquivo']);
        } elseif ($action === 'delete') {
            if (!can('models', 'delete')) throw new RuntimeException('Seu perfil não permite excluir modelos.');
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            $find = $pdo->prepare('SELECT m.imagem,(SELECT COUNT(*) FROM video_modelos vm WHERE vm.modelo_id=m.id) videos,(SELECT COUNT(*) FROM frotas f WHERE f.modelo_id=m.id) frotas FROM modelos m WHERE m.id=?'); $find->execute([$id]);
            $current = $find->fetch();
            if (!$current) throw new RuntimeException('Modelo não encontrado.');
            if ((int)$current['videos'] > 0) throw new RuntimeException('Este modelo possui vídeos vinculados e não pode ser excluído. Remova os vínculos primeiro.');
            if ((int)$current['frotas'] > 0) throw new RuntimeException('Este modelo está presente em frotas e não pode ser excluído. Remova os vínculos primeiro.');
            $documentFind=$pdo->prepare('SELECT arquivo FROM modelo_documentos WHERE modelo_id=?');$documentFind->execute([$id]);$documentFiles=$documentFind->fetchAll(PDO::FETCH_COLUMN);
            $stmt = $pdo->prepare('DELETE FROM modelos WHERE id=?'); $stmt->execute([$id]);
            remove_model_image_if_unused($current['imagem']);
            foreach($documentFiles as $documentFile)remove_model_document_if_unused($documentFile);
            flash('success', 'Modelo excluído com sucesso.');
        }
    } catch (PDOException $e) {
        $message = $e->getCode() === '23000' ? 'Não é possível concluir: o modelo já existe ou possui frota, vídeos ou outros registros vinculados.' : 'Não foi possível salvar o modelo no banco de dados.';
        flash('error', $message);
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('modelos');
}

if (in_array($route, ['categorias', 'subcategorias'], true) && $method === 'POST') {
    verify_csrf();
    $isCategory = $route === 'categorias';
    $resourceName = $isCategory ? 'categories' : 'subcategories';
    $label = $isCategory ? 'categoria' : 'subcategoria';
    $module = $isCategory ? 'categorias' : 'subcategorias';
    $action = (string)($_POST['action'] ?? '');
    try {
        $pdo = db();
        if (!$pdo || !database_ready()) throw new RuntimeException('O banco de dados não está disponível.');
        if ($action === 'create' || $action === 'update') {
            $permission = $action === 'create' ? 'create' : 'update';
            if (!can($resourceName, $permission)) throw new RuntimeException("Seu perfil não permite salvar {$label}s.");
            $id = $action === 'update' ? filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) : null;
            $name = trim((string)($_POST['nome'] ?? ''));
            if ($name === '' || ($action === 'update' && !$id)) throw new RuntimeException("Informe os dados da {$label}.");
            $current = ['imagem' => null];
            if ($action === 'update') {
                $find = $pdo->prepare("SELECT imagem FROM {$module} WHERE id=?");
                $find->execute([$id]); $current = $find->fetch();
                if (!$current) throw new RuntimeException(ucfirst($label) . ' não encontrada.');
            }
            $image = save_module_image($module, $_FILES['imagem'] ?? [], $current['imagem']);
            $description = trim((string)($_POST['descricao'] ?? ''));
            $order = max(0, (int)($_POST['ordem'] ?? 0));
            $active = (int)isset($_POST['ativo']);
            if ($isCategory) {
                $icon = trim((string)($_POST['icone'] ?? 'gear')) ?: 'gear';
                if ($action === 'create') {
                    $stmt = $pdo->prepare('INSERT INTO categorias(nome,descricao,icone,imagem,ordem,ativo) VALUES(?,?,?,?,?,?)');
                    $stmt->execute([$name,$description,$icon,$image,$order,$active]);
                } else {
                    $stmt = $pdo->prepare('UPDATE categorias SET nome=?,descricao=?,icone=?,imagem=?,ordem=?,ativo=? WHERE id=?');
                    $stmt->execute([$name,$description,$icon,$image,$order,$active,$id]);
                }
            } else {
                $categoryId = filter_var($_POST['categoria_id'] ?? null, FILTER_VALIDATE_INT);
                $category = $pdo->prepare('SELECT id FROM categorias WHERE id=? AND ativo=1'); $category->execute([$categoryId]);
                if (!$categoryId || !$category->fetch()) throw new RuntimeException('Selecione uma categoria ativa.');
                if ($action === 'create') {
                    $stmt = $pdo->prepare('INSERT INTO subcategorias(categoria_id,nome,descricao,imagem,ordem,ativo) VALUES(?,?,?,?,?,?)');
                    $stmt->execute([$categoryId,$name,$description,$image,$order,$active]);
                } else {
                    $stmt = $pdo->prepare('UPDATE subcategorias SET categoria_id=?,nome=?,descricao=?,imagem=?,ordem=?,ativo=? WHERE id=?');
                    $stmt->execute([$categoryId,$name,$description,$image,$order,$active,$id]);
                }
            }
            if ($action === 'update' && $image !== $current['imagem']) remove_module_image($module, $current['imagem']);
            flash('success', ucfirst($label) . ($action === 'create' ? ' cadastrada' : ' atualizada') . ' com sucesso.');
        } elseif ($action === 'delete') {
            if (!can($resourceName, 'delete')) throw new RuntimeException("Seu perfil não permite excluir {$label}s.");
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if ($isCategory) {
                $find = $pdo->prepare('SELECT c.imagem,(SELECT COUNT(*) FROM subcategorias s WHERE s.categoria_id=c.id) subcategorias,(SELECT COUNT(*) FROM videos v WHERE v.categoria_id=c.id) videos FROM categorias c WHERE c.id=?');
                $find->execute([$id]); $current = $find->fetch();
                if (!$current) throw new RuntimeException('Categoria não encontrada.');
                if ((int)$current['subcategorias'] > 0) throw new RuntimeException('Esta categoria possui subcategorias vinculadas e não pode ser excluída. Transfira ou exclua as subcategorias primeiro.');
                if ((int)$current['videos'] > 0) throw new RuntimeException('Esta categoria possui vídeos vinculados e não pode ser excluída. Remova os vínculos primeiro.');
            } else {
                $find = $pdo->prepare('SELECT s.imagem,(SELECT COUNT(*) FROM videos v WHERE v.subcategoria_id=s.id) videos FROM subcategorias s WHERE s.id=?');
                $find->execute([$id]); $current = $find->fetch();
                if (!$current) throw new RuntimeException('Subcategoria não encontrada.');
                if ((int)$current['videos'] > 0) throw new RuntimeException('Esta subcategoria possui vídeos vinculados e não pode ser excluída. Remova os vínculos primeiro.');
            }
            $stmt = $pdo->prepare("DELETE FROM {$module} WHERE id=?"); $stmt->execute([$id]);
            remove_module_image($module, $current['imagem']);
            flash('success', ucfirst($label) . ' excluída com sucesso.');
        }
    } catch (PDOException $e) {
        flash('error', $e->getCode() === '23000' ? 'Não é possível concluir: já existe um registro igual ou há vínculos ativos.' : "Não foi possível salvar a {$label} no banco de dados.");
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect($route);
}

if ($route === 'videos' && $method === 'POST') {
    verify_csrf();
    $action=(string)($_POST['action']??'');
    $newVideoPath=null; $newThumbnail=null;
    try {
        $pdo=db();
        if(!$pdo||!database_ready()) throw new RuntimeException('O banco de dados não está disponível.');
        if($action==='create'||$action==='update'){
            $permission=$action==='create'?'create':'update';
            if(!can('videos',$permission)) throw new RuntimeException('Seu perfil não permite salvar vídeos.');
            $id=$action==='update'?filter_var($_POST['id']??null,FILTER_VALIDATE_INT):null;
            $title=trim((string)($_POST['titulo']??''));
            $transcript=trim((string)($_POST['transcricao']??''));
            $categoryId=filter_var($_POST['categoria_id']??null,FILTER_VALIDATE_INT);
            $subcategoryId=filter_var($_POST['subcategoria_id']??null,FILTER_VALIDATE_INT)?:null;
            $type=(string)($_POST['tipo']??'upload');
            $status=(string)($_POST['status']??'rascunho');
            if($title===''||!$categoryId||($action==='update'&&!$id)) throw new RuntimeException('Informe o título e a categoria do vídeo.');
            if(!in_array($type,['upload','youtube'],true)) throw new RuntimeException('Selecione uma origem de vídeo válida.');
            if(!in_array($status,['rascunho','publicado','arquivado'],true)) $status='rascunho';
            $category=$pdo->prepare('SELECT id FROM categorias WHERE id=? AND ativo=1'); $category->execute([$categoryId]);
            if(!$category->fetch()) throw new RuntimeException('Selecione uma categoria ativa.');
            if($subcategoryId){
                $subcategory=$pdo->prepare('SELECT id FROM subcategorias WHERE id=? AND categoria_id=? AND ativo=1'); $subcategory->execute([$subcategoryId,$categoryId]);
                if(!$subcategory->fetch()) throw new RuntimeException('A subcategoria selecionada não pertence à categoria informada.');
            }
            $current=['arquivo_url'=>null,'thumbnail'=>null,'tipo'=>null,'publicado_em'=>null,'transcricao'=>null];
            if($action==='update'){
                $find=$pdo->prepare('SELECT arquivo_url,thumbnail,tipo,publicado_em,transcricao FROM videos WHERE id=?'); $find->execute([$id]); $current=$find->fetch();
                if(!$current) throw new RuntimeException('Vídeo não encontrado.');
            }

            $fileInput=$_FILES['arquivo']??[];
            $hasNewVideo=(int)($fileInput['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_OK;
            if($type==='upload'){
                $existing=$current['tipo']==='upload'?$current['arquivo_url']:null;
                $fileUrl=save_video_file($fileInput,$existing);
                if(!$fileUrl) throw new RuntimeException('Selecione o arquivo de vídeo que será enviado.');
                if($hasNewVideo) $newVideoPath=$fileUrl;
            }else{
                $youtubeId=youtube_video_id((string)($_POST['youtube_url']??''));
                if(!$youtubeId) throw new RuntimeException('Informe um link válido do YouTube.');
                $fileUrl='https://www.youtube.com/watch?v='.$youtubeId;
            }

            $thumbnailInput=$_FILES['thumbnail']??[];
            $hasNewThumbnail=(int)($thumbnailInput['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_OK;
            $thumbnail=save_module_image('videos',$thumbnailInput,$current['thumbnail']);
            if($hasNewThumbnail) $newThumbnail=$thumbnail;
            if($type==='youtube'&&!$thumbnail) $thumbnail='https://img.youtube.com/vi/'.$youtubeId.'/hqdefault.jpg';
            if($type==='upload'&&$thumbnail&&str_starts_with($thumbnail,'https://img.youtube.com/')) $thumbnail=null;

            $brandIds=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['marcas']??[])))));
            $familyIds=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['familias']??[])))));
            $modelIds=array_values(array_unique(array_filter(array_map('intval',(array)($_POST['modelos']??[])))));
            if(!$brandIds) throw new RuntimeException('Selecione pelo menos uma marca para o vídeo.');
            $marks=implode(',',array_fill(0,count($brandIds),'?')); $valid=$pdo->prepare("SELECT id FROM marcas WHERE ativo=1 AND id IN ({$marks})"); $valid->execute($brandIds);
            if(count($valid->fetchAll())!==count($brandIds)) throw new RuntimeException('Uma das marcas selecionadas está inativa ou não existe.');
            if(!is_master()){
                $allowedBrands=$pdo->prepare("SELECT marca_id FROM usuario_marcas WHERE usuario_id=? AND marca_id IN ({$marks})");
                $allowedBrands->execute(array_merge([(int)(user()['id']??0)],$brandIds));
                if(count($allowedBrands->fetchAll())!==count($brandIds)) throw new RuntimeException('Uma das marcas selecionadas está fora do seu acesso.');
            }
            if($familyIds){
                $marks=implode(',',array_fill(0,count($familyIds),'?')); $valid=$pdo->prepare("SELECT id,marca_id FROM familias WHERE ativo=1 AND id IN ({$marks})"); $valid->execute($familyIds); $validFamilies=$valid->fetchAll();
                if(count($validFamilies)!==count($familyIds)) throw new RuntimeException('Uma das famílias selecionadas está inativa ou não existe.');
                foreach($validFamilies as $validFamily) if(!in_array((int)$validFamily['marca_id'],$brandIds,true)) throw new RuntimeException('Uma das famílias não pertence às marcas selecionadas.');
            }
            if($modelIds){
                $marks=implode(',',array_fill(0,count($modelIds),'?')); $valid=$pdo->prepare("SELECT m.id,m.familia_id,f.marca_id FROM modelos m JOIN familias f ON f.id=m.familia_id WHERE m.ativo=1 AND f.ativo=1 AND m.id IN ({$marks})"); $valid->execute($modelIds); $validModels=$valid->fetchAll();
                if(count($validModels)!==count($modelIds)) throw new RuntimeException('Um dos modelos selecionados está inativo ou não existe.');
                foreach($validModels as $validModel){
                    if(!in_array((int)$validModel['marca_id'],$brandIds,true)) throw new RuntimeException('Um dos modelos não pertence às marcas selecionadas.');
                    $familyIds[]=(int)$validModel['familia_id'];
                }
                $familyIds=array_values(array_unique($familyIds));
            }
            $duration=max(0,(int)($_POST['duracao_minutos']??0))*60;
            $publishedAt=$status==='publicado'?($current['publicado_em']?:date('Y-m-d H:i:s')):null;
            $pdo->beginTransaction();
            if($action==='create'){
                $stmt=$pdo->prepare('INSERT INTO videos(categoria_id,subcategoria_id,titulo,descricao,transcricao,transcricao_status,transcricao_idioma,transcricao_atualizada_em,tipo,arquivo_url,thumbnail,duracao_segundos,status,criado_por,publicado_em) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$categoryId,$subcategoryId,$title,trim((string)($_POST['descricao']??'')),$transcript?:null,$transcript!==''?'concluida':'pendente',$transcript!==''?'pt-BR':null,$transcript!==''?date('Y-m-d H:i:s'):null,$type,$fileUrl,$thumbnail,$duration?:null,$status,user()['id']??null,$publishedAt]);
                $id=(int)$pdo->lastInsertId();
            }else{
                $stmt=$pdo->prepare('UPDATE videos SET categoria_id=?,subcategoria_id=?,titulo=?,descricao=?,transcricao=?,transcricao_status=?,transcricao_idioma=?,transcricao_atualizada_em=?,tipo=?,arquivo_url=?,thumbnail=?,duracao_segundos=?,status=?,publicado_em=? WHERE id=?');
                $stmt->execute([$categoryId,$subcategoryId,$title,trim((string)($_POST['descricao']??'')),$transcript?:null,$transcript!==''?'concluida':'pendente',$transcript!==''?'pt-BR':null,$transcript!==''?date('Y-m-d H:i:s'):null,$type,$fileUrl,$thumbnail,$duration?:null,$status,$publishedAt,$id]);
                $pdo->prepare('DELETE FROM video_familias WHERE video_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM video_modelos WHERE video_id=?')->execute([$id]);
                $pdo->prepare('DELETE FROM video_marcas WHERE video_id=?')->execute([$id]);
            }
            $brandLink=$pdo->prepare('INSERT INTO video_marcas(video_id,marca_id) VALUES(?,?)'); foreach($brandIds as $brandId)$brandLink->execute([$id,$brandId]);
            $familyLink=$pdo->prepare('INSERT INTO video_familias(video_id,familia_id) VALUES(?,?)'); foreach($familyIds as $familyId)$familyLink->execute([$id,$familyId]);
            $modelLink=$pdo->prepare('INSERT INTO video_modelos(video_id,modelo_id) VALUES(?,?)'); foreach($modelIds as $modelId)$modelLink->execute([$id,$modelId]);
            $pdo->commit();
            if($action==='update'&&$current['tipo']==='upload'&&$current['arquivo_url']!==$fileUrl) remove_video_file($current['arquivo_url']);
            if($action==='update'&&$current['thumbnail']!==$thumbnail) remove_module_image('videos',$current['thumbnail']);
            flash('success','Vídeo '.($action==='create'?'cadastrado':'atualizado').' com sucesso.');
        }elseif($action==='delete'){
            if(!can('videos','delete')) throw new RuntimeException('Seu perfil não permite excluir vídeos.');
            $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
            $find=$pdo->prepare('SELECT v.arquivo_url,v.thumbnail,v.tipo,(SELECT COUNT(*) FROM video_visualizacoes vv WHERE vv.video_id=v.id) visualizacoes FROM videos v WHERE v.id=?'); $find->execute([$id]); $current=$find->fetch();
            if(!$current) throw new RuntimeException('Vídeo não encontrado.');
            if((int)$current['visualizacoes']>0) throw new RuntimeException('Este vídeo possui histórico de visualizações e não pode ser excluído. Arquive-o para preservar os relatórios.');
            $pdo->prepare('DELETE FROM videos WHERE id=?')->execute([$id]);
            if($current['tipo']==='upload') remove_video_file($current['arquivo_url']);
            remove_module_image('videos',$current['thumbnail']);
            flash('success','Vídeo excluído com sucesso.');
        }
    }catch(PDOException $e){
        if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
        if($newVideoPath)remove_video_file($newVideoPath); if($newThumbnail)remove_module_image('videos',$newThumbnail);
        flash('error',$e->getCode()==='23000'?'Não foi possível concluir porque há vínculos inválidos.':'Não foi possível salvar o vídeo no banco de dados.');
    }catch(Throwable $e){
        if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
        if($newVideoPath)remove_video_file($newVideoPath); if($newThumbnail)remove_module_image('videos',$newThumbnail);
        flash('error',$e->getMessage());
    }
    redirect('videos');
}
$pages = [
    '' => ['dashboard','Visão geral'], 'dashboard' => ['dashboard','Visão geral'],
    'biblioteca' => ['library','Biblioteca de treinamentos'], 'frota' => ['fleet','Minha frota'], 'catalogo-tecnico' => ['technical_catalog','Catálogo técnico'], 'benchmark' => ['benchmark','Benchmark competitivo'], 'normas-emissoes' => ['emission_standards','Normas de emissões'], 'marcas' => ['brands','Marcas de veículos'],
    'familias' => ['families','Famílias de veículos'], 'modelos' => ['models','Modelos'],
    'categorias' => ['categories','Categorias'], 'subcategorias' => ['subcategories','Subcategorias'], 'videos' => ['videos','Vídeos'],
    'empresas-vwco' => ['organizations','Empresas VWCO'], 'clientes' => ['clients','Clientes'], 'usuarios' => ['users','Usuários'], 'setores' => ['sectors','Setores e equipes'],
    'permissoes' => ['permissions','Perfis e permissões'], 'relatorios' => ['reports','Relatórios e avaliações'],
    'service-desk' => ['service_desk','Service Desk'],
    'prioridades-service-desk' => ['service_priorities','Prioridades e SLAs'],
    'categorias-relatos' => ['report_categories','Categorias mestre de relatos'],
    'termos-classificacao' => ['report_terms','Termos de classificação'],
    'configuracoes-assistente' => ['assistant_settings','Limites do assistente'],
    'cotacao-ia' => ['ai_quote','Cotação de IA'],
];
$selected = $pages[$route] ?? null;
if (!$selected) { http_response_code(404); $selected = ['not-found','Página não encontrada']; }
[$resource, $pageTitle] = $selected;
if ($resource === 'reports' && !is_master()) { http_response_code(403); $resource = 'forbidden'; $pageTitle = 'Acesso exclusivo do Master'; }
if ($resource === 'ai_quote' && !is_master()) { http_response_code(403); $resource = 'forbidden'; $pageTitle = 'Acesso restrito'; }
if ($resource === 'assistant_settings' && !is_master()) { http_response_code(403); $resource = 'forbidden'; $pageTitle = 'Acesso restrito'; }
if ($resource !== 'not-found' && !can($resource, 'view')) { http_response_code(403); $resource = 'forbidden'; $pageTitle = 'Acesso restrito'; }

$families = []; $models = []; $categories = []; $subcategories = []; $videos = []; $familyOptions = []; $modelOptions = []; $categoryOptions = []; $subcategoryOptions = []; $brandOptions=[]; $dashboard = []; $totalRows = 0; $totalPages = 1; $access = []; $fleet = []; $emissionStandards = []; $library = []; $reports = []; $brandPage=[]; $technicalCatalog=[]; $serviceDesk=[]; $servicePriorities=[]; $sectors=[]; $taxonomy=[]; $assistantSettings=[];
if (in_array($resource, ['organizations','clients','users','permissions'], true) && database_ready()) $access = load_access_page($resource);
if ($resource === 'fleet' && database_ready()) $fleet = load_fleet_page();
if ($resource === 'emission_standards' && database_ready()) $emissionStandards = load_emission_standards_page();
if ($resource === 'library' && database_ready()) $library = load_library_page();
if ($resource === 'reports' && database_ready()) $reports = load_reports_page();
if ($resource === 'dashboard' && database_ready()) $dashboard = load_dashboard_page();
if ($resource === 'brands' && database_ready()) $brandPage = load_brands_page();
if ($resource === 'technical_catalog' && database_ready()) $technicalCatalog = load_technical_catalog_page();
if ($resource === 'service_desk' && database_ready()) $serviceDesk = load_service_desk_page();
if ($resource === 'service_priorities' && database_ready()) $servicePriorities = load_service_priorities_page();
if ($resource === 'sectors' && database_ready()) $sectors = load_sectors_page();
if (in_array($resource,['report_categories','report_terms'],true) && database_ready()) $taxonomy = load_report_taxonomy_page($resource);
if ($resource === 'assistant_settings' && database_ready()) $assistantSettings = load_assistant_settings_page();
if ($resource === 'benchmark' && database_ready()) $benchmark = load_benchmark_page();
if ($resource === 'families' && database_ready()) {
    [$page, $perPage, $offset] = pagination_params();
    $q = trim((string)($_GET['q'] ?? '')); $status = (string)($_GET['status'] ?? '');$brandFilter=(int)($_GET['marca']??0);$typeFilter=(string)($_GET['tipo']??'');$brandOptions=db()->query('SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY nome')->fetchAll();
    $where = []; $params = [];
    if ($q !== '') { $where[] = '(f.nome LIKE ? OR f.descricao LIKE ? OR ma.nome LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
    if (in_array($status, ['ativo','inativo'], true)) { $where[] = 'f.ativo=?'; $params[] = $status === 'ativo' ? 1 : 0; }
    if($brandFilter){$where[]='f.marca_id=?';$params[]=$brandFilter;}
    if(in_array($typeFilter,['caminhao','onibus','van'],true)){$where[]='f.tipo_veiculo=?';$params[]=$typeFilter;}
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = db()->prepare('SELECT COUNT(*) FROM familias f JOIN marcas ma ON ma.id=f.marca_id' . $whereSql); $count->execute($params); $totalRows = (int)$count->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $stmt = db()->prepare('SELECT f.*,ma.nome marca_nome,(SELECT COUNT(*) FROM modelos m WHERE m.familia_id=f.id) modelos, (SELECT COUNT(*) FROM video_familias vf WHERE vf.familia_id=f.id) videos FROM familias f JOIN marcas ma ON ma.id=f.marca_id' . $whereSql . ' ORDER BY ma.nome,f.nome LIMIT ? OFFSET ?');
    foreach ($params as $i => $value) $stmt->bindValue($i + 1, $value);
    $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT); $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT); $stmt->execute(); $families = $stmt->fetchAll();
}
if ($resource === 'models' && database_ready()) {
    [$page, $perPage, $offset] = pagination_params();
    $q = trim((string)($_GET['q'] ?? '')); $status = (string)($_GET['status'] ?? ''); $typeFilter=(string)($_GET['tipo']??''); $brandFilter = (int)($_GET['marca'] ?? 0); $familyFilter = (int)($_GET['familia'] ?? 0); $fichaFilter = (string)($_GET['ficha'] ?? '');
    $brandOptions = db()->query('SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY nome')->fetchAll();
    $familyOptions = db()->query('SELECT f.id,f.marca_id,f.tipo_veiculo,f.nome,ma.nome marca_nome FROM familias f JOIN marcas ma ON ma.id=f.marca_id WHERE f.ativo=1 ORDER BY ma.nome,f.nome')->fetchAll();
    $where = []; $params = [];
    if ($q !== '') { $where[] = '(m.nome LIKE ? OR m.motor LIKE ? OR m.potencia LIKE ?)'; $params[] = "%{$q}%"; $params[] = "%{$q}%"; $params[] = "%{$q}%"; }
    if (in_array($status, ['ativo','inativo'], true)) { $where[] = 'm.ativo=?'; $params[] = $status === 'ativo' ? 1 : 0; }
    if ($brandFilter > 0) { $where[] = 'f.marca_id=?'; $params[] = $brandFilter; }
    if ($familyFilter > 0) { $where[] = 'm.familia_id=?'; $params[] = $familyFilter; }
    if(in_array($typeFilter,['caminhao','onibus','van'],true)){$where[]='f.tipo_veiculo=?';$params[]=$typeFilter;}
    $technicalSheetExists = "EXISTS(SELECT 1 FROM modelo_documentos mdf WHERE mdf.modelo_id=m.id AND mdf.tipo='ficha_tecnica' AND mdf.ativo=1 AND (NULLIF(TRIM(mdf.arquivo),'') IS NOT NULL OR NULLIF(TRIM(mdf.url_origem),'') IS NOT NULL))";
    if ($fichaFilter === 'com') $where[] = $technicalSheetExists;
    elseif ($fichaFilter === 'sem') $where[] = "NOT {$technicalSheetExists}";
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $count = db()->prepare('SELECT COUNT(*) FROM modelos m JOIN familias f ON f.id=m.familia_id' . $whereSql); $count->execute($params); $totalRows = (int)$count->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $stmt = db()->prepare("SELECT m.*,f.nome familia_nome,f.tipo_veiculo familia_tipo_veiculo,ma.nome marca_nome,(SELECT COUNT(*) FROM video_modelos vm WHERE vm.modelo_id=m.id) videos,(SELECT COALESCE(SUM(fr.quantidade),0) FROM frotas fr WHERE fr.modelo_id=m.id) frota,(SELECT md.arquivo FROM modelo_documentos md WHERE md.modelo_id=m.id AND md.tipo='ficha_tecnica' AND md.ativo=1 LIMIT 1) ficha_arquivo,(SELECT md.url_origem FROM modelo_documentos md WHERE md.modelo_id=m.id AND md.tipo='ficha_tecnica' AND md.ativo=1 LIMIT 1) ficha_url,(SELECT md.arquivo FROM modelo_documentos md WHERE md.modelo_id=m.id AND md.tipo='diretriz_implementacao' AND md.ativo=1 LIMIT 1) diretriz_arquivo,(SELECT md.url_origem FROM modelo_documentos md WHERE md.modelo_id=m.id AND md.tipo='diretriz_implementacao' AND md.ativo=1 LIMIT 1) diretriz_url FROM modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id" . $whereSql . ' ORDER BY ma.nome,f.nome,m.nome LIMIT ? OFFSET ?');
    foreach ($params as $i => $value) $stmt->bindValue($i + 1, $value);
    $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT); $stmt->bindValue(count($params) + 2, $offset, PDO::PARAM_INT); $stmt->execute(); $models = $stmt->fetchAll();
}
if ($resource === 'categories' && database_ready()) {
    [$page, $perPage, $offset] = pagination_params();
    $q = trim((string)($_GET['q'] ?? '')); $status = (string)($_GET['status'] ?? '');
    $where=[]; $params=[];
    if($q!==''){ $where[]='(c.nome LIKE ? OR c.descricao LIKE ?)'; $params[]="%{$q}%"; $params[]="%{$q}%"; }
    if(in_array($status,['ativo','inativo'],true)){ $where[]='c.ativo=?'; $params[]=$status==='ativo'?1:0; }
    $whereSql=$where?' WHERE '.implode(' AND ',$where):'';
    $count=db()->prepare('SELECT COUNT(*) FROM categorias c'.$whereSql); $count->execute($params); $totalRows=(int)$count->fetchColumn(); $totalPages=max(1,(int)ceil($totalRows/$perPage));
    $stmt=db()->prepare('SELECT c.*,(SELECT COUNT(*) FROM subcategorias s WHERE s.categoria_id=c.id) subcategorias,(SELECT COUNT(*) FROM videos v WHERE v.categoria_id=c.id) videos FROM categorias c'.$whereSql.' ORDER BY c.ordem,c.nome LIMIT ? OFFSET ?');
    foreach($params as $i=>$value)$stmt->bindValue($i+1,$value); $stmt->bindValue(count($params)+1,$perPage,PDO::PARAM_INT); $stmt->bindValue(count($params)+2,$offset,PDO::PARAM_INT); $stmt->execute(); $categories=$stmt->fetchAll();
}
if ($resource === 'subcategories' && database_ready()) {
    [$page, $perPage, $offset] = pagination_params();
    $q=trim((string)($_GET['q']??'')); $status=(string)($_GET['status']??''); $categoryFilter=(int)($_GET['categoria']??0);
    $categoryOptions=db()->query('SELECT id,nome FROM categorias WHERE ativo=1 ORDER BY ordem,nome')->fetchAll();
    $where=[]; $params=[];
    if($q!==''){ $where[]='(s.nome LIKE ? OR s.descricao LIKE ? OR c.nome LIKE ?)'; $params[]="%{$q}%"; $params[]="%{$q}%"; $params[]="%{$q}%"; }
    if(in_array($status,['ativo','inativo'],true)){ $where[]='s.ativo=?'; $params[]=$status==='ativo'?1:0; }
    if($categoryFilter>0){ $where[]='s.categoria_id=?'; $params[]=$categoryFilter; }
    $whereSql=$where?' WHERE '.implode(' AND ',$where):'';
    $count=db()->prepare('SELECT COUNT(*) FROM subcategorias s JOIN categorias c ON c.id=s.categoria_id'.$whereSql); $count->execute($params); $totalRows=(int)$count->fetchColumn(); $totalPages=max(1,(int)ceil($totalRows/$perPage));
    $stmt=db()->prepare('SELECT s.*,c.nome categoria_nome,(SELECT COUNT(*) FROM videos v WHERE v.subcategoria_id=s.id) videos FROM subcategorias s JOIN categorias c ON c.id=s.categoria_id'.$whereSql.' ORDER BY c.ordem,s.ordem,s.nome LIMIT ? OFFSET ?');
    foreach($params as $i=>$value)$stmt->bindValue($i+1,$value); $stmt->bindValue(count($params)+1,$perPage,PDO::PARAM_INT); $stmt->bindValue(count($params)+2,$offset,PDO::PARAM_INT); $stmt->execute(); $subcategories=$stmt->fetchAll();
}
if($resource==='videos'&&database_ready()){
    [$page,$perPage,$offset]=pagination_params();
    $q=trim((string)($_GET['q']??'')); $status=(string)($_GET['status']??''); $typeFilter=(string)($_GET['tipo']??''); $categoryFilter=(int)($_GET['categoria']??0); $brandFilter=(int)($_GET['marca']??0); $familyFilter=(int)($_GET['familia']??0); $modelFilter=(int)($_GET['modelo']??0);
    $categoryOptions=db()->query('SELECT id,nome FROM categorias WHERE ativo=1 ORDER BY ordem,nome')->fetchAll();
    $subcategoryOptions=db()->query('SELECT id,categoria_id,nome FROM subcategorias WHERE ativo=1 ORDER BY ordem,nome')->fetchAll();
    if(is_master()){
        $brandOptions=db()->query('SELECT id,nome FROM marcas WHERE ativo=1 ORDER BY nome')->fetchAll();
        $familyOptions=db()->query('SELECT f.id,f.marca_id,f.nome,ma.nome marca_nome FROM familias f JOIN marcas ma ON ma.id=f.marca_id WHERE f.ativo=1 ORDER BY ma.nome,f.nome')->fetchAll();
        $modelOptions=db()->query('SELECT m.id,m.familia_id,f.marca_id,m.nome,f.nome familia_nome,ma.nome marca_nome FROM modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id WHERE m.ativo=1 ORDER BY ma.nome,f.nome,m.nome')->fetchAll();
    }else{
        $optionUserId=(int)(user()['id']??0);
        $brandStmt=db()->prepare('SELECT ma.id,ma.nome FROM marcas ma JOIN usuario_marcas um ON um.marca_id=ma.id WHERE um.usuario_id=? AND ma.ativo=1 ORDER BY ma.nome');$brandStmt->execute([$optionUserId]);$brandOptions=$brandStmt->fetchAll();
        $familyStmt=db()->prepare('SELECT f.id,f.marca_id,f.nome,ma.nome marca_nome FROM familias f JOIN marcas ma ON ma.id=f.marca_id JOIN usuario_marcas um ON um.marca_id=ma.id WHERE um.usuario_id=? AND f.ativo=1 ORDER BY ma.nome,f.nome');$familyStmt->execute([$optionUserId]);$familyOptions=$familyStmt->fetchAll();
        $modelStmt=db()->prepare('SELECT m.id,m.familia_id,f.marca_id,m.nome,f.nome familia_nome,ma.nome marca_nome FROM modelos m JOIN familias f ON f.id=m.familia_id JOIN marcas ma ON ma.id=f.marca_id JOIN usuario_marcas um ON um.marca_id=ma.id WHERE um.usuario_id=? AND m.ativo=1 ORDER BY ma.nome,f.nome,m.nome');$modelStmt->execute([$optionUserId]);$modelOptions=$modelStmt->fetchAll();
    }
    $where=[];$params=[];
    if(!is_master()){ $where[]='EXISTS(SELECT 1 FROM video_marcas vms JOIN usuario_marcas ums ON ums.marca_id=vms.marca_id WHERE vms.video_id=v.id AND ums.usuario_id=?)';$params[]=(int)(user()['id']??0); }
    if($q!==''){ $where[]='(v.titulo LIKE ? OR v.descricao LIKE ?)';$params[]="%{$q}%";$params[]="%{$q}%"; }
    if(in_array($status,['rascunho','publicado','arquivado'],true)){ $where[]='v.status=?';$params[]=$status; }
    if(in_array($typeFilter,['upload','youtube'],true)){ $where[]='v.tipo=?';$params[]=$typeFilter; }
    if($categoryFilter>0){ $where[]='v.categoria_id=?';$params[]=$categoryFilter; }
    if($brandFilter>0){ $where[]='EXISTS(SELECT 1 FROM video_marcas vmf WHERE vmf.video_id=v.id AND vmf.marca_id=?)';$params[]=$brandFilter; }
    if($familyFilter>0){ $where[]='EXISTS(SELECT 1 FROM video_familias vff WHERE vff.video_id=v.id AND vff.familia_id=?)';$params[]=$familyFilter; }
    if($modelFilter>0){ $where[]='EXISTS(SELECT 1 FROM video_modelos vmd WHERE vmd.video_id=v.id AND vmd.modelo_id=?)';$params[]=$modelFilter; }
    $whereSql=$where?' WHERE '.implode(' AND ',$where):'';
    $count=db()->prepare('SELECT COUNT(*) FROM videos v'.$whereSql);$count->execute($params);$totalRows=(int)$count->fetchColumn();$totalPages=max(1,(int)ceil($totalRows/$perPage));
    $sql='SELECT v.*,c.nome categoria_nome,s.nome subcategoria_nome,(SELECT GROUP_CONCAT(ma.nome ORDER BY ma.nome SEPARATOR ", ") FROM video_marcas vma JOIN marcas ma ON ma.id=vma.marca_id WHERE vma.video_id=v.id) marcas_nomes,(SELECT GROUP_CONCAT(vma.marca_id) FROM video_marcas vma WHERE vma.video_id=v.id) marca_ids,(SELECT GROUP_CONCAT(f.nome ORDER BY f.nome SEPARATOR ", ") FROM video_familias vf JOIN familias f ON f.id=vf.familia_id WHERE vf.video_id=v.id) familias_nomes,(SELECT GROUP_CONCAT(m.nome ORDER BY m.nome SEPARATOR ", ") FROM video_modelos vm JOIN modelos m ON m.id=vm.modelo_id WHERE vm.video_id=v.id) modelos_nomes,(SELECT GROUP_CONCAT(vf.familia_id) FROM video_familias vf WHERE vf.video_id=v.id) familia_ids,(SELECT GROUP_CONCAT(vm.modelo_id) FROM video_modelos vm WHERE vm.video_id=v.id) modelo_ids,(SELECT COUNT(*) FROM video_visualizacoes vv WHERE vv.video_id=v.id) visualizacoes FROM videos v JOIN categorias c ON c.id=v.categoria_id LEFT JOIN subcategorias s ON s.id=v.subcategoria_id'.$whereSql.' ORDER BY v.criado_em DESC LIMIT ? OFFSET ?';
    $stmt=db()->prepare($sql);foreach($params as $i=>$value)$stmt->bindValue($i+1,$value);$stmt->bindValue(count($params)+1,$perPage,PDO::PARAM_INT);$stmt->bindValue(count($params)+2,$offset,PDO::PARAM_INT);$stmt->execute();$videos=$stmt->fetchAll();
}

$headerNotifications=load_header_notifications();
require __DIR__ . '/../views/layout/header.php';
$view = __DIR__ . '/../views/pages/' . $resource . '.php';
require is_file($view) ? $view : __DIR__ . '/../views/pages/generic.php';
require __DIR__ . '/../views/layout/footer.php';
