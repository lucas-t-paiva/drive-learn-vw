$ErrorActionPreference='Stop'
$root=(Resolve-Path '.tmp').Path;$dir=Join-Path $root ('reports-test-'+[guid]::NewGuid().ToString('N'));$bin='C:\xampp\mysql\bin';$port=33391;$proc=$null
if(Get-NetTCPConnection -State Listen -LocalPort $port -ErrorAction SilentlyContinue){throw 'Porta ocupada'}
try {
 & "$bin\mysql_install_db.exe" "--datadir=$dir" "--port=$port" |Out-Null
 $ini=Join-Path $dir 'my.ini'
 $proc=Start-Process "$bin\mysqld.exe" -ArgumentList @(('--defaults-file="'+$ini+'"'),'--bind-address=127.0.0.1','--console') -PassThru -WindowStyle Hidden
 $client=@('--no-defaults','--protocol=tcp','--host=127.0.0.1',"--port=$port",'--user=root','--default-character-set=utf8mb4','--batch','--skip-column-names')
 for($i=0;$i -lt 24;$i++){& "$bin\mysqladmin.exe" @client --silent ping 2>$null;if(!$LASTEXITCODE){break};Start-Sleep -Milliseconds 250}
 $OutputEncoding=[Text.UTF8Encoding]::new($false)
 function Sql([string]$q){$out=$q| & "$bin\mysql.exe" @client;if($LASTEXITCODE){throw 'SQL falhou'};return $out}
 Sql "CREATE DATABASE reports_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
 & C:/xampp/php/php.exe tests/reports_database.php $port
 if($LASTEXITCODE){throw 'Regressao falhou'}
}finally{
 if($proc -and !$proc.HasExited){& "$bin\mysqladmin.exe" --no-defaults --protocol=tcp --host=127.0.0.1 "--port=$port" --user=root shutdown 2>$null;if(!$proc.WaitForExit(2500)){Stop-Process -Id $proc.Id}}
 if(Test-Path -LiteralPath $dir){$real=Get-Item -LiteralPath (Resolve-Path $dir).Path;if($real.Parent.FullName -eq $root -and $real.Name -match '^reports-test-[a-f0-9]{32}$' -and !($real.Attributes -band [IO.FileAttributes]::ReparsePoint)){Remove-Item -LiteralPath $real.FullName -Recurse -Force}}
}
