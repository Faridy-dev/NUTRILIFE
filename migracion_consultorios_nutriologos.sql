-- Ejecutar una vez en una base existente; no modifica las citas guardadas.
CREATE TABLE IF NOT EXISTS tb_nutriologo_consultorio (
  id_tb_nutriologo INT UNSIGNED NOT NULL,
  id_cat_consultorio INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_tb_nutriologo, id_cat_consultorio),
  FOREIGN KEY (id_tb_nutriologo) REFERENCES tb_nutriologo (id),
  FOREIGN KEY (id_cat_consultorio) REFERENCES cat_consultorio (id)
) ENGINE=InnoDB;
