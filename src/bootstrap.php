<?php
declare(strict_types=1);
date_default_timezone_set('America/Lima');
$base=dirname(__DIR__);
if(is_file($base.'/vendor/autoload.php')) require_once $base.'/vendor/autoload.php';
else foreach(['Reglas','RepositorioPDO','ServicioCaso','ReporteCaso','Controlador'] as $clase) require_once __DIR__."/$clase.php";
function configuracion(): array { $p=dirname(__DIR__).'/config/';return require (is_file($p.'local.php')?$p.'local.php':$p.'ejemplo.php'); }
function conectar(?string $base=null): PDO { $c=configuracion();$db=$base??$c['database'];return new PDO("mysql:host={$c['host']};port={$c['port']}".($db!==''?";dbname=$db":'').';charset=utf8mb4',$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); }
function h(mixed $x): string {return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');}
