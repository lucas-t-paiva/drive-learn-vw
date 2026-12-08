$ErrorActionPreference='Stop'
$root=(Resolve-Path '.tmp').Path
$dir=Join-Path $root ('vwco-prod-test-'+[guid]::NewGuid().ToString('N'))
$bin='C:\xampp\mysql\bin';$port=33389;$proc=$null
if(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue){throw 'Porta ocupada'}
try {
 & "$bin\mysql_install_db.exe" "--datadir=$dir" "--port=$port" |Out-Null
 $ini=Join-Path $dir 'my.ini'
 $proc=Start-Process "$bin\mysqld.exe" -ArgumentList @(('--defaults-file="'+$ini+'"'),'--bind-address=127.0.0.1','--console') -PassThru -WindowStyle Hidden
 $argsDb=@('--no-defaults','--protocol=tcp','--host=127.0.0.1',"--port=$port",'--user=root','--default-character-set=utf8mb4','--batch','--skip-column-names')
 for($i=0;$i -lt 24;$i++){& "$bin\mysqladmin.exe" @argsDb --silent ping 2>$null;if(!$LASTEXITCODE){break};Start-Sleep -Milliseconds 250}
 $OutputEncoding=[Text.UTF8Encoding]::new($false)
 function Sql([string]$q){$out=$q| & "$bin\mysql.exe" @argsDb;if($LASTEXITCODE){throw 'SQL falhou'};return $out}
 $schema=(Get-Content C:\xampp\htdocs\drive-learn-vw\database\schema.sql -Encoding UTF8|Where-Object{$_ -match '^CREATE TABLE (marcas|familias|modelos|modelo_documentos|modelo_especificacoes_tecnicas)\('}) -join [char]10
 $fixture=Get-Content .tmp/vwco_catalog_fixture.sql -Raw -Encoding UTF8
 Sql ("CREATE DATABASE tst CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;USE tst;"+$schema+"CREATE TABLE schema_migrations(versao VARCHAR(190) PRIMARY KEY,descricao TEXT,aplicado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP);"+$fixture+"CREATE TABLE models_before AS SELECT * FROM modelos;CREATE TABLE docs_before AS SELECT * FROM modelo_documentos;")
 $migration=Get-Content database/migrations/20261207_049_vwco_catalogo_fichas.sql -Encoding UTF8 -Raw
 $before=Sql 'USE tst;SELECT COUNT(*) FROM modelos;'
 Sql ('USE tst;'+$migration)
 $check="USE tst; SELECT COUNT(*) FROM modelos;SELECT COUNT(*) FROM modelo_documentos;SELECT COUNT(*) FROM models_before b JOIN modelos m ON b.id=m.id WHERE NOT(b.nome<=>m.nome) OR NOT(b.slug<=>m.slug) OR NOT(b.familia_id<=>m.familia_id) OR NOT(b.imagem<=>m.imagem) OR NOT(b.ativo<=>m.ativo);SELECT COUNT(*) FROM docs_before b JOIN modelo_documentos d ON d.id=b.id WHERE NOT(b.arquivo<=>d.arquivo) OR NOT(b.url_origem<=>d.url_origem) OR NOT(b.ativo<=>d.ativo);SELECT COUNT(*) FROM models_before b JOIN modelos m ON b.id=m.id WHERE b.especificacoes IS NOT NULL AND JSON_CONTAINS(m.especificacoes,b.especificacoes)=0;"
 $a=Sql $check
 Sql ('USE tst;'+$migration);$b=Sql $check
 "Antes: $before";"Depois e reimportacao: $($b -join ',')"
 if(($a -join '|') -ne ($b -join '|') -or [int]$b[0] -ne ([int]$before+8) -or $b[2] -ne '0' -or $b[3] -ne '0' -or $b[4] -ne '0'){throw 'Falha invariantes'}
 'OK: 8 novos; IDs/familias/imagens/estado/JSON/anexos preservados; reimportacao estavel.'
} finally {
 if($proc -and !$proc.HasExited){& "$bin\mysqladmin.exe" --no-defaults --protocol=tcp --host=127.0.0.1 "--port=$port" --user=root shutdown 2>$null;if(!$proc.WaitForExit(2500)){Stop-Process -Id $proc.Id}}
 if(Test-Path -LiteralPath $dir){$real=Get-Item -LiteralPath (Resolve-Path $dir).Path;if($real.Parent.FullName -eq $root -and $real.Name -match '^vwco-prod-test-[a-f0-9]{32}$' -and !($real.Attributes -band [IO.FileAttributes]::ReparsePoint)){Remove-Item -LiteralPath $real.FullName -Recurse -Force}}
}
