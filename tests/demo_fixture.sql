-- Dados totalmente ficticios. Somente banco descartavel de CI.
INSERT INTO tutores(empresa_id,nome) VALUES (@empresa,'Tutor Demo A'),(@empresa,'Tutor Demo B');
SET @tutor=(SELECT MIN(id) FROM tutores WHERE empresa_id=@empresa);
INSERT INTO pets(empresa_id,tutor_id,nome,especie,raca,sexo,peso) VALUES (@empresa,@tutor,'Luna Demo','Canina','Sem raca definida','Femea',12.5),(@empresa,@tutor,'Nino Demo','Felina','Sem raca definida','Macho',4.2);

SET @pet=(SELECT MIN(id) FROM pets WHERE empresa_id=@empresa);
SET @pet2=(SELECT MAX(id) FROM pets WHERE empresa_id=@empresa);
INSERT INTO agenda (empresa_id,tutor_id,pet_id,tipo,data_hora,status) VALUES (@empresa,@tutor,@pet,'consulta',TIMESTAMP(CURRENT_DATE,'10:00:00'),'confirmado'),(@empresa,@tutor,@pet2,'vacina',TIMESTAMP(DATE_ADD(CURRENT_DATE,INTERVAL 1 DAY),'14:00:00'),'agendado');
INSERT INTO atendimentos (empresa_id,tutor_id,pet_id,data_atendimento,valor,status,queixa) VALUES (@empresa,@tutor,@pet,NOW(),120,'concluido','Registro demonstrativo'),(@empresa,@tutor,@pet2,NOW(),85,'em_atendimento','Registro demonstrativo');
