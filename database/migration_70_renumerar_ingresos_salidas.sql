-- ============================================================
-- migration_70_renumerar_ingresos_salidas.sql
-- Renumera numero_ingreso / numero_salida a correlativo simple por sucursal:
-- 0001, 0002, ... (4 digitos), ordenado por id (orden de creacion). Secuencias
-- SEPARADAS para ingresos y salidas. El "ajuste rapido" comparte la secuencia
-- del ingreso o de la salida segun corresponda (no es una tabla aparte).
--
-- IRREVERSIBLE en la practica salvo por el respaldo que esta misma migracion
-- crea: por cada schema deja _bak_num_ingreso / _bak_num_salida con el codigo
-- anterior (id, numero_old). Para revertir, ver el bloque comentado al final.
--
-- Aplica a TODOS los schemas sucursal (tabla ingresos/salidas es per-sucursal).
-- Idempotente: re-ejecutarla reasigna el mismo mapeo por id; el respaldo solo
-- se crea la primera vez (IF NOT EXISTS conserva el original).
--
-- OJO: rompe la correlacion de codigos ya escritos en texto en otros lados
-- (p. ej. public.audit_log: "Ingreso: I2026...") -- eso es historico y no se toca.
-- ============================================================

DO $$
DECLARE s text;
BEGIN
    FOR s IN
        SELECT schema_name FROM information_schema.schemata
        WHERE schema_name NOT IN ('public','pg_catalog','information_schema','pg_toast')
    LOOP
        -- ===== INGRESOS =====
        BEGIN
            -- respaldo (solo la primera vez)
            EXECUTE format(
                'CREATE TABLE IF NOT EXISTS %I._bak_num_ingreso AS
                 SELECT id, numero_ingreso AS numero_old FROM %I.ingresos', s, s);
            -- renumerar por id ascendente -> 0001, 0002, ...
            EXECUTE format(
                'UPDATE %I.ingresos i
                 SET numero_ingreso = LPAD(t.rn::text, 4, ''0'')
                 FROM (SELECT id, ROW_NUMBER() OVER (ORDER BY id) AS rn FROM %I.ingresos) t
                 WHERE i.id = t.id', s, s);
        EXCEPTION WHEN undefined_table THEN NULL;
        END;

        -- ===== SALIDAS =====
        BEGIN
            EXECUTE format(
                'CREATE TABLE IF NOT EXISTS %I._bak_num_salida AS
                 SELECT id, numero_salida AS numero_old FROM %I.salidas', s, s);
            EXECUTE format(
                'UPDATE %I.salidas sa
                 SET numero_salida = LPAD(t.rn::text, 4, ''0'')
                 FROM (SELECT id, ROW_NUMBER() OVER (ORDER BY id) AS rn FROM %I.salidas) t
                 WHERE sa.id = t.id', s, s);
        EXCEPTION WHEN undefined_table THEN NULL;
        END;
    END LOOP;
END $$;

-- ============================================================
-- REVERTIR (si hiciera falta), por schema:
--   UPDATE <schema>.ingresos i SET numero_ingreso = b.numero_old
--     FROM <schema>._bak_num_ingreso b WHERE i.id = b.id;
--   UPDATE <schema>.salidas  s SET numero_salida  = b.numero_old
--     FROM <schema>._bak_num_salida  b WHERE s.id = b.id;
-- ============================================================
