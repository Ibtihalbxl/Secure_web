<?php
require __DIR__.'/../includes/bootstrap.php'; require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf();
$id=filter_input(INPUT_POST,'order_id',FILTER_VALIDATE_INT);$status=$_POST['delivery_status']??'';$tracking=trim((string)($_POST['tracking_code']??''));
$allowed=['pending','preparing','in_transit','delivered','cancelled'];
if(!$id||!in_array($status,$allowed,true)||mb_strlen($tracking)>80){set_flash('Les informations de livraison sont invalides.');redirect('deliveries.php');}
$check=$pdo->prepare('SELECT id FROM orders WHERE id=?');$check->execute([$id]);
if(!$check->fetchColumn()){set_flash('Commande introuvable.');redirect('deliveries.php');}
$orderStatus = ['pending'=>'pending','preparing'=>'processing','in_transit'=>'shipped','delivered'=>'completed','cancelled'=>'cancelled'][$status];
$update=$pdo->prepare("UPDATE orders SET status=?, delivery_status=?, tracking_code=?, shipped_at=CASE WHEN ?='in_transit' AND shipped_at IS NULL THEN NOW() ELSE shipped_at END, delivered_at=CASE WHEN ?='delivered' AND delivered_at IS NULL THEN NOW() ELSE delivered_at END WHERE id=?");
$update->execute([$orderStatus,$status,$tracking?:null,$status,$status,$id]);
log_event($pdo, (int)current_user()['id'], 'delivery_status_updated');
set_flash('Le suivi de la commande #'.$id.' a été actualisé.');redirect('deliveries.php');
