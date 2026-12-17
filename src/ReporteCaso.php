<?php
declare(strict_types=1);
abstract class ReporteCaso {abstract public function render(array $filas): string;}
class ReporteVista extends ReporteCaso {
    public function render(array $filas): string {
        $html='<table><thead><tr><th>Local</th><th>Código</th><th>Producto</th><th>Físicas</th><th>Reservadas</th><th>Disponibles</th></tr></thead><tbody>'; $tot=[0,0,0];
        foreach($filas as $f){$html.='<tr>';foreach($f as $v)$html.='<td>'.h($v).'</td>';$html.='</tr>';foreach(['fisicas','reservadas','disponibles'] as $i=>$k)$tot[$i]+=(int)$f[$k];}
        return $html.'</tbody><tfoot><tr><th colspan="3">Total</th><th>'.$tot[0].'</th><th>'.$tot[1].'</th><th>'.$tot[2].'</th></tr></tfoot></table>';
    }
}
class ReporteCsv extends ReporteCaso {
    public function render(array $filas): string {$s=fopen('php://temp','w+');fputcsv($s,['local','codigo','producto','fisicas','reservadas','disponibles'],',','"','');foreach($filas as $f)fputcsv($s,array_values($f),',','"','');rewind($s);$csv=stream_get_contents($s);fclose($s);return $csv;}
}
