<?php
declare(strict_types=1);

function assistant_guided_option(string $action,string $label,string $icon='bi-chevron-right'): array
{
    return compact('action','label','icon');
}

function assistant_consult_menu(): array
{
    $options=[];
    if(can('technical_catalog','view'))$options[]=assistant_guided_option('compare_start','Comparar veículos','bi-columns-gap');
    if(can('library','view'))$options[]=assistant_guided_option('consult_training','Buscar treinamentos','bi-play-circle');
    if($options)$options[]=assistant_guided_option('consult_other','Consultar outras informações','bi-search');
    return ['answer'=>$options?'O que você quer consultar? Escolha uma opção ou faça sua pergunta direto por texto ou voz.':'Seu perfil permite registrar relatos, mas não consultar treinamentos ou o Catálogo Técnico.', 'options'=>$options];
}

function assistant_compare_segments(): array
{
    return ['caminhao'=>'Caminhões','onibus'=>'Ônibus','van'=>'Vans'];
}

function assistant_compare_summary(array $filters): string
{
    $power=$filters['power']??null;
    return implode(' · ',[
        assistant_compare_segments()[$filters['type']]??'Veículos',
        $filters['brands']?implode(', ',$filters['brands']):'Qualquer marca',
        $filters['traction']?:'Qualquer tração',
        $power?$power['value'].' '.$power['unit'].' (busca por cv/hp)':'Qualquer potência',
    ]);
}

function assistant_guided_selector(string $action,string $label,array $choices,string $kind='single',array $selected=[]): array
{
    $options=[];
    foreach($choices as $value=>$name)$options[]=['value'=>(string)$value,'label'=>$name];
    return ['kind'=>$kind,'action'=>$action,'label'=>$label,'options'=>$options,'selected'=>$selected,'hint'=>'Você também pode digitar ou falar uma pergunta para sair do fluxo guiado.'];
}

function assistant_guided_clear(): void
{
    unset($_SESSION['assistant_comparison'],$_SESSION['assistant_consult_topic']);
}

/** A step returns a UI message, or validated filters to run one normal consultation. */
function assistant_guided_flow(PDO $pdo,string $action,string $question): ?array
{
    if($action===''){
        if(trim($question)!=='')unset($_SESSION['assistant_comparison']);
        return null;
    }
    if($action==='consult_training'||$action==='consult_other'){
        assistant_guided_clear();
        unset($_SESSION['assistant_awaiting_close']);
        if($action==='consult_training'){
            if(!can('library','view'))throw new RuntimeException('Seu perfil não tem acesso aos treinamentos.');
            $_SESSION['assistant_consult_topic']='training';
            return ['response'=>['answer'=>'Qual treinamento ou função você procura? Se souber, informe a marca, família ou modelo. Pode digitar ou falar.','options'=>[assistant_guided_option('start_consult','Voltar às opções de consulta','bi-arrow-left')]]];
        }
        if(!can('technical_catalog','view')&&!can('library','view'))throw new RuntimeException('Seu perfil não tem acesso às consultas.');
        return ['response'=>['answer'=>'O que você quer saber? Pode perguntar sobre fichas técnicas, frota ou indicadores, conforme seu acesso.','options'=>[assistant_guided_option('start_consult','Voltar às opções de consulta','bi-arrow-left')]]];
    }
    if(!str_starts_with($action,'compare_'))return null;
    if(!can('technical_catalog','view'))throw new RuntimeException('Seu perfil não tem acesso ao Catálogo Técnico.');
    unset($_SESSION['assistant_consult_topic']);
    if($action!=='compare_run')unset($_SESSION['assistant_awaiting_close']);
    [$step,$value]=array_pad(explode(':',$action,2),2,'');
    $state=$_SESSION['assistant_comparison']??[];
    $segments=assistant_compare_segments();
    if($step==='compare_start'||!isset($segments[$state['type']??''])){
        if($step!=='compare_type'){
            unset($_SESSION['assistant_comparison']);
            return ['response'=>['answer'=>'Qual tipo de veículo você quer comparar?','selector'=>assistant_guided_selector('compare_type','Tipo de veículo',$segments),'options'=>[assistant_guided_option('start_consult','Voltar às opções de consulta','bi-arrow-left')]]];
        }
    }
    if($step==='compare_type'){
        if(!isset($segments[$value]))throw new RuntimeException('Selecione Caminhões, Ônibus ou Vans.');
        if(($state['type']??null)!==$value)$state=['type'=>$value,'brands'=>[],'traction'=>'','power'=>null];
    }
    $rows=assistant_catalog_rows($pdo,$state['type']);
    $brands=[];
    foreach($rows as $row)$brands[(int)$row['marca_id']]=$row['marca_nome'];
    $hadUnavailableBrands=(bool)array_diff_key($state['brands'],$brands);
    if($step==='compare_type'||$step==='compare_edit_brands'||$hadUnavailableBrands){
        $state['brands']=array_intersect_key($state['brands'],$brands);
        $_SESSION['assistant_comparison']=$state;
        if(!$brands)return ['response'=>['answer'=>'Não há modelos ativos e autorizados desse segmento no catálogo. Escolha outro tipo.','options'=>[assistant_guided_option('compare_start','Escolher outro tipo','bi-arrow-left')]]];
        return ['response'=>['answer'=>$hadUnavailableBrands?'Algumas marcas não estão mais disponíveis no seu escopo. Revise a seleção.':'Quais marcas você quer comparar? Selecione até cinco.',
            'selector'=>assistant_guided_selector('compare_brands','Marcas disponíveis',$brands,'multi',array_keys($state['brands'])),
            'options'=>[assistant_guided_option('compare_brands:any','Qualquer marca','bi-grid'),assistant_guided_option('compare_start','Trocar tipo de veículo','bi-arrow-left')]]];
    }
    if($step==='compare_brands'){
        if($value==='any')$state['brands']=[];
        else{
            if(!preg_match('/^\d+(?:,\d+){0,4}$/D',$value))throw new RuntimeException('Selecione de uma a cinco marcas ou “Qualquer marca”.');
            $ids=array_values(array_unique(array_map('intval',explode(',',$value))));
            $selection=array_intersect_key($brands,array_fill_keys($ids,true));
            if(count($selection)!==count($ids))throw new RuntimeException('Uma marca não está disponível para este segmento e perfil. Revise a seleção.');
            $state['brands']=$selection;
        }
    }
    $tractions=[];
    foreach($rows as $row){
        if($state['brands']&&!isset($state['brands'][(int)$row['marca_id']]))continue;
        foreach(assistant_catalog_row_tractions($row,assistant_catalog_specs($row)) as $traction)$tractions[$traction]=$traction;
    }
    ksort($tractions,SORT_NATURAL);
    if($step==='compare_brands'||$step==='compare_edit_traction'||($state['traction']!==''&&!isset($tractions[$state['traction']]))){
        if(!isset($tractions[$state['traction']]))$state['traction']='';
        $_SESSION['assistant_comparison']=$state;
        return ['response'=>['answer'=>$tractions?'Qual configuração de tração deseja filtrar?':'Não encontrei uma tração padronizada para esse recorte. Você pode continuar sem esse filtro.',
            'selector'=>assistant_guided_selector('compare_traction','Tração',$tractions,'single',[$state['traction']]),
            'options'=>[assistant_guided_option('compare_traction:any','Qualquer tração','bi-skip-forward'),assistant_guided_option('compare_edit_brands','Editar marcas','bi-arrow-left')]]];
    }
    if($step==='compare_traction'||$step==='compare_edit_power'){
        if($step==='compare_traction'){
            if($value!=='any'&&!isset($tractions[$value]))throw new RuntimeException('Selecione uma tração disponível ou “Qualquer tração”.');
            $state['traction']=$value==='any'?'':$value;
        }
        $_SESSION['assistant_comparison']=$state;
        return ['response'=>['answer'=>'Qual potência você quer filtrar? Informe o número e a unidade, ou pule esse filtro.',
            'selector'=>['kind'=>'power','action'=>'compare_power','label'=>'Potência','value'=>$state['power']['value']??'','unit'=>$state['power']['unit']??'cv'],
            'options'=>[assistant_guided_option('compare_power:any','Qualquer potência','bi-skip-forward'),assistant_guided_option('compare_edit_traction','Editar tração','bi-arrow-left')]]];
    }
    if($step==='compare_power'){
        if($value==='any')$state['power']=null;
        elseif(preg_match('/^([1-9]\d{1,3}(?:[.,]\d{1,2})?)(cv|hp)$/D',$value,$match))$state['power']=['value'=>(float)str_replace(',','.',$match[1]),'unit'=>$match[2]];
        else throw new RuntimeException('Informe a potência em cv ou hp, por exemplo 540 cv, ou escolha “Qualquer potência”.');
        $_SESSION['assistant_comparison']=$state;
    }
    if($step==='compare_run')return ['filters'=>$state];
    if(in_array($step,['compare_power','compare_review'],true))return ['response'=>['answer'=>"Confira os filtros antes de buscar:\n".assistant_compare_summary($state),'options'=>[
        assistant_guided_option('compare_run','Buscar e comparar','bi-search'),
        assistant_guided_option('compare_edit_brands','Editar marcas','bi-pencil'),
        assistant_guided_option('compare_edit_traction','Editar tração','bi-pencil'),
        assistant_guided_option('compare_edit_power','Editar potência','bi-pencil'),
        assistant_guided_option('compare_start','Trocar tipo de veículo','bi-arrow-left'),
        assistant_guided_option('start_consult','Voltar às opções de consulta','bi-list'),
    ]]];
    throw new RuntimeException('Escolha uma opção atual da comparação.');
}

function assistant_guided_context(array $action): array
{
    $evidence=[];
    foreach($action['models']??[] as $model)$evidence[]=['type'=>'modelo','id'=>$model['id'],'title'=>$model['name'],'transcript'=>null,'content'=>json_encode($model,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'updated_at'=>null];
    $text=implode("\n",array_column($evidence,'content'));
    return ['text'=>$text,'signature'=>hash('sha256',$text),'evidence'=>$evidence,'sources'=>['videos'=>[],'modelos'=>[],'analises'=>[]]];
}
