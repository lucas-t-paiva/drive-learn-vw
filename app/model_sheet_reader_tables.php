<?php
declare(strict_types=1);

function model_sheet_reader_table_fields(string $text,array $fields): array
{
    $lines=array_values(array_filter(array_map('trim',preg_split('/\R/u',$text)?:[])));
    $definitions=[
      'motor'=>['Motor','(?:Fabricante\s*\/\s*Modelo|Motor\s*[–-]\s*marca\s*\/\s*modelo[^|]*|Especificações do motor|Motor|Modelo)',null],
      'potencia'=>['Potência','(?:[–-]\s*)?Pot[eê]ncia[^|\n]*',null],
      'torque'=>['Torque','(?:[–-]\s*)?Torque[^|\n]*',null],
      'transmissao'=>['Transmissão','(?:Transmiss[aã]o|C[aâ]mbio)(?:\s*&\s*EMBREAGEM)?',null],
      'pbt'=>['PBT','(?:Peso Bruto Total\s*\(PBT\)|PBT)(?!C)[^|\n]*','kg'],
      'pbtc'=>['PBTC','(?:Peso Bruto Total Combinado(?:\s*\(PBTC\))?|PBTC)[^|\n]*','kg'],
      'entre_eixos'=>['Entre-eixos','(?:[A-Z]\s+)?(?:Dist[aâ]ncia\s+)?entre[ -]?eixos(?:\s+real|\s+de transporte)?(?:\s*\([^)]*\))?','mm'],
      'comprimento'=>['Comprimento','Comprimento total(?:\s*\([^)]*\))?','mm'],
      'relacao_reducao'=>['Relação de redução','(?:Rela(?:ção|ções) de reduç[aã]o(?: do eixo traseiro)?|Reduç[aã]o)','ratio'],
      'extra__cmt'=>['CMT','(?:Capacidade M[aá]xima de Traç[aã]o(?:\s*\(CMT\))?|CMT)(?:\s*\(t\))?','kg'],
      'extra__largura'=>['Largura','Largura(?: total| do ve[ií]culo)?(?:\s*\([^)]*\))?','mm'],
      'extra__altura'=>['Altura','Altura total(?:\s*\([^)]*\))?','mm'],
      'extra__tanque'=>['Tanque de combustível','(?:Capacidade do tanque de combust[ií]vel|Tanque de combust[ií]vel)[^|\n]*',null],
    ];
    foreach($definitions as $key=>[$label,$pattern,$unit]){
        $best=null;$priority=-1;
        foreach($lines as $i=>$line){
            if(!preg_match('/^\s*'.$pattern.'\s*(?:\||:|\[|$)/iu',$line,$m))continue;
            if($key==='pbt'&&preg_match('/eixo|dianteiro|traseiro|desempenho/iu',$m[0]))continue;
            if($key==='potencia'&&preg_match('/freio|regenera/iu',$m[0]))continue;
            $tail=trim(substr($line,strlen($m[0])),' |:');
            if(in_array($key,['motor','transmissao'],true)&&($tail===''||preg_match('/^\d+$|^i\s*=/',$tail))){foreach(array_slice($lines,$i+1,4) as $next)if(preg_match('/Fabricante\s*\/\s*Modelo|Marca\s*\/\s*Modelo|(?:Manual\s+)?MB\s+G|I-Shift|ZF\s+\w+/iu',$next)){$tail=$next;break;}}
            if($tail===''&&isset($lines[$i+1])&&preg_match('/\d|I-Shift|ZF|Eaton|MB\s+G|D13/iu',$lines[$i+1]))$tail=$lines[$i+1];
            if($key==='potencia'&&!str_contains($line,'|')&&!preg_match('/\bcv\b|\bhp\b|\bkW\b|\d(?:cv|hp)/iu',$tail)&&isset($lines[$i-1])&&preg_match('/cv|hp|kW/iu',$lines[$i-1]))$tail=$lines[$i-1];
            if($key==='torque'&&!preg_match('/Nm|kgf/iu',$tail)&&isset($lines[$i-1])&&preg_match('/Nm|kgf/iu',$lines[$i-1]))$tail=$lines[$i-1];
            if($key==='potencia'&&!preg_match('/\d/',$tail))continue;
            if($key==='torque'&&!str_contains($m[0],'(Nm)')&&!preg_match('/Nm|kgf|\d[.,]\d/iu',$tail))continue;
            if($key==='motor'&&preg_match('/MAN|Mercedes|MB OM|Cummins|FPT|D13K|D26|EcoBlue|Cursor|NEF/iu',$line.$tail)===0)continue;
            if($key==='transmissao'&&$tail===''&&isset($lines[$i+1])&&preg_match('/Marca\s*\/\s*Modelo|Fabricante\s*\/\s*Modelo/iu',$lines[$i+1]))$tail=preg_replace('/^.*?\|/u','',$lines[$i+1]);
            $tail=preg_replace('/^\s*(?:[A-Z]|\([^)]*\)|\[[^]]*\])\s*\|\s*/u','',$tail);
            $tail=preg_replace('/^(?:Fabricante\s*\/\s*Modelo|Marca\s*\/\s*Modelo|Motor[^|]*|Transmissão|Modelo)(?:[^|]*)\|\s*/iu','',$tail);
            $tail=preg_replace('/\s*\|\s*(?:Tensão Nominal|Alternador|Sistema Elétrico).*$/iu','',$tail);
            $tail=preg_replace('/^\.*\s*\|\s*/','',$tail);
            if($key==='transmissao'&&!preg_match('/ZF|Eaton|I-Shift|MB\s+G|Manual|Autom|Allison|Opticruise|Scania|G25/iu',$tail))continue;
            if($key==='potencia'&&preg_match('/cv\s*\(kW\)/i',$m[0]))$tail=preg_replace('/^(\d+)\s*\((\d+)\)/','$1 cv ($2 kW)',$tail);
            elseif($key==='potencia'&&str_contains($m[0],'(kW)'))$tail.=' kW';
            if($key==='potencia'&&str_contains($m[0],'(hp)'))$tail=preg_replace('/^(\d+)/','$1 hp',$tail);
            if($key==='torque'&&str_contains($m[0],'(Nm)'))$tail=preg_replace('/^(\d[\d.,]*)/','$1 Nm',$tail);
            $values=array_values(array_unique(array_filter(array_map('trim',explode('|',$tail)))));
            if(!$values)continue;
            $score=preg_match('/homologado|legal/iu',$line)?3:(preg_match('/t[eé]cnico/iu',$line)?1:2);
            if($unit==='kg'){
                $converted=[];foreach($values as $v){if(!preg_match('/^\s*(\d[\d., ]*)(?:\s*(kg|t))?\s*$/iu',$v,$n))continue;$raw=trim($n[1]);if(preg_match('/^\d{1,2}[,.]\d{1,2}$/',$raw)||($n[2]??'')==='t'||str_contains($m[0],'(t)'))$raw=str_replace(',','.',$raw).' t';$kg=model_sheet_reader_number_kg($raw);if(str_contains($kg,'kg'))$converted[]=$kg;}$values=array_values(array_unique($converted));
            }elseif($unit==='mm'){
                $values=array_values(array_unique(array_filter($values,static fn($v)=>preg_match('/\d{3,5}|\d[.,]\d{3}/',$v))));
                $values=array_map(static fn($v)=>preg_replace_callback('/(?<![\d.])(\d{4,5})(?![\d.])/',static fn($m)=>number_format((int)$m[1],0,',','.'),$v),$values);
            }elseif($unit==='ratio'){
                if(!preg_match('/\d[.,]\d+\s*:\s*1/',$tail))continue;
                $values=[preg_replace('/(\d)\.(\d)/','$1,$2',$tail)];
            }
            if(!$values)continue;$value=implode(' / ',$values);
            if($key==='potencia'&&str_contains($m[0],'(hp)'))$score+=2;
            if($score>$priority){$priority=$score;$best=['value'=>model_sheet_reader_clean_value($value),'evidence'=>$line,'confidence'=>count($values)>1||preg_match('/\d.*\/.*\d/',$value)?60:88];}
        }
        if($best)model_sheet_reader_add($fields,$key,$label,$best,$best['confidence']);
    }
    $head=implode(' ',array_slice($lines,0,18));
    foreach(['/\b(DAILY\s+\d{2}[-.]\d{3}(?:\s*\/\s*\d{2}[-.]\d{3})?(?:\s+HI-MATIC)?)/iu','/\b(S-WAY\s+\d{3}\s*\(?6x4\)?)/iu','/\b(FH\s*6x4T)/iu','/\b(OF\s*[- ]?1619(?:\s*\/\s*52)?)/iu','/\b(B510R\s*6\s*x\s*2)/iu','/\b(K\s*410\s*6x2(?:NB)?)/iu','/\b(TRANSIT\s+MINIBUS)/iu','/\b((?:Meteor|Constellation|Delivery)[^\n|]{0,40})/iu'] as $pattern)if(preg_match($pattern,$head,$m)){model_sheet_reader_add($fields,'nome','Nome do modelo',['value'=>$m[1],'evidence'=>$m[0]],str_contains($m[1],'/')?60:90);break;}
    $all=mb_strtolower($text);$type=null;
    if(preg_match('/transit|minibus|furg[aã]o/iu',$head))$type='Van';
    elseif(preg_match('/\bOF\s*1619|\bK\s*410|B510R|\bBUS\s+\d|IVECO\s+BUS|chassi.*[oô]nibus/iu',$head))$type='Ônibus';
    elseif(preg_match('/DAILY|S-WAY|\bFH\s*6x4|Meteor|Constellation/iu',$head))$type='Caminhão';
    if($type)model_sheet_reader_add($fields,'tipo_veiculo','Tipo de veículo',['value'=>$type,'evidence'=>'Identificação no título/cabeçalho'],88);
    if(preg_match('/\b([468])\s*x\s*([248])(?:T|R|NB)?\b/iu',$head,$m))model_sheet_reader_add($fields,'configuracao','Configuração / tração',['value'=>$m[1].'x'.$m[2],'evidence'=>$m[0]],90);
    if(preg_match('/BUS\s*10[-.]190/iu',$text)&&preg_match('/17[-.]280/iu',$text)){foreach(['pbt','pbtc','motor','potencia','torque','transmissao','relacao_reducao','extra__cmt'] as $key)unset($fields[$key]);foreach($fields as &$field)$field['confidence']=min(60,$field['confidence']);unset($field);}
    return $fields;
}
