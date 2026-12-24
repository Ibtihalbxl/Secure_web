<?php
require __DIR__.'/../includes/bootstrap.php'; require_admin();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Méthode non autorisée.');}
verify_csrf();
$id=filter_input(INPUT_POST,'product_id',FILTER_VALIDATE_INT);
$type=$_POST['movement_type']??''; $quantity=filter_input(INPUT_POST,'quantity',FILTER_VALIDATE_INT);
$note=trim((string)($_POST['note']??''));
if(!$id || !in_array($type,['in','out','correction'],true) || $quantity===false || $quantity===null || $quantity<0 || $quantity>1000000 || mb_strlen($note)>255 || ($type!=='correction' && $quantity<1)) { set_flash('Les informations du mouvement sont invalides.'); redirect('inventory.php'); }
try{
 $pdo->beginTransaction();
 $q=$pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE'); $q->execute([$id]); $before=$q->fetchColumn();
 if($before===false) throw new RuntimeException('Produit introuvable.');
 $before=(int)$before;
 $after=match($type){'in'=>$before+$quantity,'out'=>$before-$quantity,'correction'=>$quantity};
 if($after<0) throw new RuntimeException('La sortie dépasse le stock disponible.');
 $u=$pdo->prepare('UPDATE products SET stock=? WHERE id=?'); $u->execute([$after,$id]);
 $m=$pdo->prepare('INSERT INTO stock_movements(product_id,admin_id,movement_type,quantity,stock_before,stock_after,note) VALUES(?,?,?,?,?,?,?)');
 $m->execute([$id,(int)current_user()['id'],$type,$quantity,$before,$after,$note?:null]);
 log_event($pdo, (int)current_user()['id'], 'stock_adjusted');
 $pdo->commit(); set_flash('Stock mis à jour avec succès.');
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();set_flash($e instanceof RuntimeException?$e->getMessage():'Une erreur est survenue.');}
redirect('inventory.php');
