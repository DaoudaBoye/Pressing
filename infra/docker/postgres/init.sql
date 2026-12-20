-- L'API se connecte avec un rôle sans privilège de superutilisateur ni BYPASSRLS :
-- la Row Level Security s'applique donc réellement à ses requêtes.
CREATE ROLE pressing LOGIN PASSWORD 'secret' NOSUPERUSER NOBYPASSRLS NOCREATEROLE;
CREATE DATABASE pressing OWNER pressing;
CREATE DATABASE pressing_test OWNER pressing;
