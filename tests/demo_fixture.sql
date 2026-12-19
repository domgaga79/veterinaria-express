-- Dados totalmente ficticios. Somente banco descartavel de CI.
INSERT INTO tutores(empresa_id,nome) VALUES (@empresa,'Tutor Demo A'),(@empresa,'Tutor Demo B');
SET @tutor=(SELECT MIN(id) FROM tutores WHERE empresa_id=@empresa);
INSERT INTO pets(empresa_id,tutor_id,nome,especie,raca,sexo,peso) VALUES (@empresa,@tutor,'Luna Demo','Canina','Sem raca definida','Femea',12.5),(@empresa,@tutor,'Nino Demo','Felina','Sem raca definida','Macho',4.2);
