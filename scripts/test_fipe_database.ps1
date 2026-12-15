$ErrorActionPreference='Stop'
$root=(Resolve-Path '.tmp').Path;$dir=Join-Path $root ('fipe-test-'+[guid]::NewGuid().ToString('N'));$bin='C:\xampp\mysql\bin';$port=33390;$proc=$null
if(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue){throw 'Porta ocupada'}
try {
 & "$bin\mysql_install_db.exe" "--datadir=$dir" "--port=$port" |Out-Null
 $ini=Join-Path $dir 'my.ini'
 $proc=Start-Process "$bin\mysqld.exe" -ArgumentList @(('--defaults-file="'+$ini+'"'),'--bind-address=127.0.0.1','--console') -PassThru -WindowStyle Hidden
 $client=@('--no-defaults','--protocol=tcp','--host=127.0.0.1',"--port=$port",'--user=root','--default-character-set=utf8mb4','--batch','--skip-column-names')
 for($i=0;$i -lt 24;$i++){& "$bin\mysqladmin.exe" @client --silent ping 2>$null;if(!$LASTEXITCODE){break};Start-Sleep -Milliseconds 250}
 $OutputEncoding=[Text.UTF8Encoding]::new($false)
 function Sql([string]$q){$out=$q| & "$bin\mysql.exe" @client;if($LASTEXITCODE){throw 'SQL falhou'};return $out}
 Sql "CREATE DATABASE fipe_test CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci; USE fipe_test; CREATE TABLE modelos(id BIGINT UNSIGNED PRIMARY KEY,slug VARCHAR(140),nome VARCHAR(120),familia_id BIGINT UNSIGNED); CREATE TABLE usuarios(id BIGINT UNSIGNED PRIMARY KEY); CREATE TABLE marcas(id BIGINT UNSIGNED PRIMARY KEY,nome VARCHAR(100)); CREATE TABLE familias(id BIGINT UNSIGNED PRIMARY KEY,marca_id BIGINT UNSIGNED,nome VARCHAR(100)); CREATE TABLE schema_migrations(versao VARCHAR(190) PRIMARY KEY,descricao TEXT); INSERT INTO usuarios VALUES(1); INSERT INTO marcas VALUES(1,'Marca ficticia'); INSERT INTO familias VALUES(1,1,'Familia teste'); INSERT INTO modelos VALUES(1,'modelo-teste','Modelo teste',1),(2,'modelo-pendente','Modelo pendente',1);"
 $migration=Get-Content database/migrations/20261214_050_referencias_fipe.sql -Raw -Encoding UTF8
 Sql ('USE fipe_test;'+$migration);Sql ('USE fipe_test;'+$migration)
 & C:/xampp/php/php.exe tests/catalog_fipe_database.php $port
 if($LASTEXITCODE){throw 'Regressao falhou'}
 'OK: migration 050 executada duas vezes no banco isolado.'
}finally{
 if($proc -and !$proc.HasExited){& "$bin\mysqladmin.exe" --no-defaults --protocol=tcp --host=127.0.0.1 "--port=$port" --user=root shutdown 2>$null;if(!$proc.WaitForExit(2500)){Stop-Process -Id $proc.Id}}
 if(Test-Path -LiteralPath $dir){$real=Get-Item -LiteralPath (Resolve-Path $dir).Path;if($real.Parent.FullName -eq $root -and $real.Name -match '^fipe-test-[a-f0-9]{32}$' -and !($real.Attributes -band [IO.FileAttributes]::ReparsePoint)){Remove-Item -LiteralPath $real.FullName -Recurse -Force}}
}
