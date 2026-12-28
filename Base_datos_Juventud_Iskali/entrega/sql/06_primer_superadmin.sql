-- Solo para produccion: crea el primer SuperAdmin.
-- 1) Genere el hash de SU contrasena (no la escriba en ningun archivo):
--      php -r "echo password_hash(readline('Contrasena: '), PASSWORD_BCRYPT, ['cost'=>12]), PHP_EOL;"
-- 2) Cambie los tres valores de abajo y ejecute este archivo.
INSERT INTO usuarios (id_rol, nombre, apellido, email, contrasena_hash, estatus, email_verificado_en)
SELECT id_rol, 'CAMBIAR_NOMBRE', 'CAMBIAR_APELLIDO', 'CAMBIAR@CORREO.COM', 'PEGAR_AQUI_EL_HASH', 'ACTIVO', NOW()
FROM roles WHERE slug = 'superadmin';
