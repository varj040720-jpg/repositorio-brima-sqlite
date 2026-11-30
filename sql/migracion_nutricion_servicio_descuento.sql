-- Migración SQLite para corregir el guardado de pacientes de Nutrición.
-- Ejecuta una sola vez si tu base de datos aún no tiene esta columna.
ALTER TABLE pacientes_nutricion ADD COLUMN servicio_descuento_id INTEGER DEFAULT NULL;
