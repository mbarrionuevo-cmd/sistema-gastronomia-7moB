INSERT INTO roles(nombre,descripcion) VALUES ('Dueño','Acceso completo'),('Administrador','Operacion diaria y catalogo'),('Cajero','Pedidos, cobros y reportes'),('Cocina','Preparacion de pedidos'),('Cadete','Entregas asignadas'),('Cliente','Perfil de cliente');

INSERT INTO metodos_pago(nombre,descripcion,activo) VALUES
('Efectivo','Pago en efectivo',1),
('Transferencia','Pago por transferencia',1),
('Tarjeta','Pago con tarjeta',1);

INSERT INTO categorias(id_categoria,nombre,descripcion,orden,activo) VALUES
(1,'Entradas','Entradas y porciones',1,1),
(2,'Platos principales','Platos principales del menu',2,1),
(3,'Ensaladas','Ensaladas variadas',3,1),
(4,'Postres','Postres dulces',4,1),
(5,'Bebidas','Bebidas con y sin alcohol',5,1);

INSERT INTO platos(id_categoria,nombre,descripcion,precio,apto_celiaco,vegetariano,destacado,tiempo_preparacion,imagen_url,activo) VALUES
(1,'Bife de chorizo','bife de chorizo con guarnicion',6500.01,0,0,0,20,'assets/img/bife_de_chorizo.jpg',1),
(1,'Empanada de carne','Empanada de carne',1500.00,0,0,0,20,'assets/img/empanada_de_carne.jpg',1),
(1,'Empanada de jamon y queso','Empanada de jamon y queso',1500.00,0,0,0,20,'assets/img/empanada_de_jyq.jpg',1),
(1,'Empanada de verduras','Empanada de verduras',1500.00,0,0,0,20,'assets/img/empanada_de_verdura.jpg',1),
(1,'Panqueque ','Panqueque con dulce de leche',1500.00,0,0,0,20,'assets/img/panqueques_con_ddl.jpg',1),
(1,'Papas fritas con cheddar y panceta','Porcion de papas con cheddar y panceta',5500.00,0,0,0,20,'assets/img/papas_fritas_con_cheddar.jpg',1),
(1,'Provoleta','Provoleta a la parrilla',6000.00,0,0,0,20,'assets/img/provoleta.jpg',1),
(1,'Rabas','porcion de rabas',6000.00,0,0,0,20,'assets/img/rabas.jpg',1),
(1,'Tarta de verduras','Tarta con diversas verduras',3000.00,0,0,0,20,'assets/img/tarta_de_verdura.jpg',1),
(1,'Vino','Vino tinto o blanco',2500.00,0,0,0,20,'assets/img/vino.jpg',1),
(2,'Hamburguesa completa','Hamburguesa completa',6500.00,0,0,0,20,'assets/img/hamburquesa.jpg',1),
(2,'Milanesa napolitana con papas fritas','Milanesa con salsa, queso y papas',8500.00,0,0,0,20,'assets/img/milanesa_napo_con_fritas.jpg',1),
(2,'Noquis con salsa','Noquis con salsa a eleccion',7000.00,0,0,0,20,'assets/img/noquis_con_salsa.jpg',1),
(2,'Pastel de papa','Pastel de papa casero',7500.00,0,0,0,20,'assets/img/pastel_de_papa.jpg',1),
(2,'Pizza especial','Pizza con jamon',8500.00,0,0,0,20,'assets/img/pizza_especial.jpg',1),
(2,'Pizza muzzarella','Pizza de muzzarella',7000.00,0,0,0,20,'assets/img/pizza_muzza.jpg',1),
(3,'Ensalada Cesar','Ensalada Cesar',6000.00,0,0,0,20,'assets/img/ensalada_caesar.jpg',1),
(3,'Ensalada mixta','Lechuga, tomate y cebolla',4000.00,0,0,0,20,'assets/img/ensalada_mixta.jpg',1),
(4,'Flan casero','Flan casero',3000.00,0,0,0,20,'assets/img/flan_casero.jpg',1),
(4,'Helado','Porcion de helado',2500.00,0,0,0,20,'assets/img/helado.jpg',1),
(4,'Tiramisu','Postre tiramisu',4000.00,0,0,0,20,'assets/img/tiramisu.jpg',1),
(5,'Agua sin gas','Botella de agua sin gas',1500.00,0,0,0,20,'assets/img/agua_sin_gas.jpg',1),
(5,'Gaseosa','Botella de gaseosa',2000.00,0,0,0,20,NULL,1),
(5,'Jugo','Jugo de frutas',1800.00,0,0,0,20,'assets/img/jugo.jpg',1);
