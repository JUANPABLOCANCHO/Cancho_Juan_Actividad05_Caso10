<?php
declare(strict_types=1);
class Conflicto extends RuntimeException {}
class Prohibido extends RuntimeException {}
class Reglas {
    public static function hora(string $valor): string {
        if ($valor==='') return date('Y-m-d H:i:s');
        $valor=str_replace('T',' ',$valor);
        if(strlen($valor)===16) $valor.=':00';
        $d=DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$valor);
        if(!$d || $d->format('Y-m-d H:i:s')!==$valor) throw new Conflicto('Fecha de prueba inválida.');
        return $valor;
    }
    public static function vence(string $hora): string {return (new DateTimeImmutable($hora))->modify('+24 hours')->format('Y-m-d H:i:s');}
    public static function disponible(int $fisicas,int $reservadas): int {return $fisicas-$reservadas;}
    public static function vigente(string $vence,string $hora): bool {return $vence>$hora;}
    public static function escaneos(string $texto): array {
        $r=[];
        foreach(preg_split('/\R/',trim($texto)) as $linea){
            if(!preg_match('/^([A-Z0-9-]+)\s*[,; ]\s*([1-9][0-9]{0,5})$/',trim($linea),$m)) throw new Conflicto('Usa CODIGO,cantidad positiva por línea.');
            $r[$m[1]]=($r[$m[1]]??0)+(int)$m[2];
        }
        ksort($r);return $r;
    }
}
