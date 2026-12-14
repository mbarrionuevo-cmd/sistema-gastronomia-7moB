-- Tres pedidos entregados para mostrar reseñas de ejemplo en la carta.
INSERT INTO pedidos(id_cliente,estado_pedido,id_metodo_pago,tipo_entrega,direccion_entrega,total,pagado) VALUES
(1,'Entregado',1,'Retiro','',6500,1),
(2,'Entregado',2,'Retiro','',1500,1),
(3,'Entregado',1,'Retiro','',6000,1);

INSERT INTO detalles_pedidos(id_pedido,id_plato,cantidad,precio_unitario,subtotal) VALUES
(1,1,1,6500,6500),
(2,2,1,1500,1500),
(3,17,1,6000,6000);

INSERT INTO ventas(id_pedido,id_metodo_pago,subtotal,descuento,total,estado) VALUES
(1,1,6500,0,6500,'Pagado'),(2,2,1500,0,1500,'Pagado'),(3,1,6000,0,6000,'Pagado');

INSERT INTO resenas(id_cliente,id_pedido,calificacion,comentario) VALUES
(1,1,5,'La comida llegó rica y a tiempo.'),
(2,2,4,'Muy buena atención; volveremos.'),
(3,3,5,'Todo estuvo perfecto.');
