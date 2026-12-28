#!/bin/bash
# Uso: ./pruebas_reglas.sh <base_de_prueba_desechable> ; requiere cliente mysql como administrador
DB=${1:?indique una base de PRUEBA ya cargada}
ok=0; mal=0
debe_fallar(){ if mysql $DB -e "$2" >/dev/null 2>&1; then echo "MAL  $1 (se permitio)"; mal=$((mal+1)); else echo "OK   $1"; ok=$((ok+1)); fi; }
debe_pasar(){ if out=$(mysql $DB -e "$2" 2>&1); then echo "OK   $1"; ok=$((ok+1)); else echo "MAL  $1: $out"; mal=$((mal+1)); fi; }
debe_ser(){ v=$(mysql $DB -N -e "$2"); if [ "$v" = "$3" ]; then echo "OK   $1"; ok=$((ok+1)); else echo "MAL  $1 (dio '$v', se esperaba '$3')"; mal=$((mal+1)); fi; }
debe_fallar "entregar mas de lo donado" "INSERT INTO entregas (id_donacion,id_beneficiario,cantidad_entregada) VALUES (1,1,100000)"
debe_fallar "entregar una donacion sin verificar" "INSERT INTO entregas (id_donacion,id_beneficiario,cantidad_entregada) VALUES (100,1,1)"
debe_fallar "entregar a beneficiario en espera" "INSERT INTO entregas (id_donacion,id_beneficiario,cantidad_entregada) VALUES (1,100,1)"
debe_fallar "cantidad negativa en donacion" "UPDATE donaciones_especie SET cantidad=-1 WHERE id_donacion=100"
debe_fallar "des-verificar donacion ya entregada" "UPDATE donaciones SET estado='rechazada' WHERE id_donacion=1"
debe_fallar "voluntario de 14 anios" "UPDATE voluntarios SET fecha_nacimiento=CURDATE()-INTERVAL 14 YEAR WHERE id_voluntario=1"
debe_fallar "detalle de empresa en un donador persona" "INSERT INTO donadores_morales (id_donador,razon_social) VALUES (100,'x')"
debe_fallar "dos donadores con el mismo correo" "INSERT INTO donadores (tipo_donante,email) VALUES ('persona','invitado@iskali.test')"
debe_fallar "colaborador sin nombre" "UPDATE puntos_acopio SET colaborador=NULL WHERE id_punto=3"
debe_fallar "publicar foto sin aprobar" "UPDATE fotos SET publicar_en_web=1, titulo_web='x' WHERE id_foto=2"
debe_fallar "responder con opcion de otro anuncio" "INSERT INTO anuncio_respuesta_opciones VALUES (2,1,1)"
debe_fallar "quitar los dos superadmin" "UPDATE usuarios SET estatus='INACTIVO' WHERE id_usuario IN (1,2)"
debe_fallar "borrar la bitacora" "UPDATE usuarios SET nombre='Cambio' WHERE id_usuario=3; DELETE FROM bitacora"
debe_fallar "estado inventado" "UPDATE donaciones SET estado='otro' WHERE id_donacion=100"
debe_pasar "entrega valida" "SET @iskali_usuario_id=5; INSERT INTO entregas (id_donacion,id_beneficiario,id_usuario_responsable,cantidad_entregada) VALUES (1,1,5,2)"
debe_ser "la bitacora guarda quien fue" "SELECT id_usuario FROM bitacora WHERE tabla='entregas' AND accion='CREAR' ORDER BY id_bitacora DESC LIMIT 1" 5
debe_pasar "cambiar correo de cuenta de donador" "UPDATE usuarios SET email='nuevo1@iskali.test' WHERE id_usuario=11"
debe_ser "el correo del donador se sincroniza" "SELECT email FROM donadores WHERE id_usuario=11" "nuevo1@iskali.test"
debe_pasar "cambiar nombre del donador" "UPDATE donadores_fisicos SET nombre='Rosita' WHERE id_donador=1"
debe_ser "el nombre de la cuenta se sincroniza" "SELECT nombre FROM usuarios WHERE id_usuario=11" "Rosita"
debe_pasar "cambiar contrasena" "UPDATE usuarios SET contrasena_hash='x' WHERE id_usuario=4"
debe_ser "la bitacora no guarda la contrasena" "SELECT COUNT(*) FROM bitacora WHERE CAST(valores_nuevos AS CHAR) LIKE '%\$2y\$%'" 0
debe_ser "saldos de puntos cuadran" "SELECT COUNT(*) FROM v_control_bolsas" 0
echo "== $ok correctas, $mal fallidas"
