<?php
declare(strict_types=1);
class Controlador {
    public function __construct(private ServicioCaso $servicio){}
    public function procesarPost(int $actor,array $datos,string $hora): string {
        $id=filter_var($datos['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)throw new Conflicto('Pedido inválido.');
        return match($datos['accion']??''){
            'preparar'=>$this->servicio->preparar($actor,$id,(string)($datos['escaneos']??''),$hora),
            'confirmar'=>$this->servicio->confirmarReserva($actor,$id,$hora),
            'entregar'=>$this->servicio->entregar($actor,$id,(string)($datos['codigo']??''),$hora),
            default=>throw new Conflicto('Operación desconocida.')};
    }
    public function mostrarDetalle(int $actor,int $id): array {return $this->servicio->autorizar($actor,$id);}
}
