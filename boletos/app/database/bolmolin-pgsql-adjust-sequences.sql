SELECT setval('boletos_id_seq', coalesce(max(id),0) + 1, false) FROM boletos;
SELECT setval('clientes_id_seq', coalesce(max(id),0) + 1, false) FROM clientes;
SELECT setval('notasfiscais_id_seq', coalesce(max(id),0) + 1, false) FROM notasfiscais;