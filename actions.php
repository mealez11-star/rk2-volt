<?php
require __DIR__.'/app/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Разрешён только POST');}
if(!hash_equals(token(),input('csrf',$_POST))){http_response_code(403);exit('Форма устарела. Обновите страницу и повторите отправку.');}
$action=input('action',$_POST);
if($action==='logout'){$_SESSION=[];session_regenerate_id(true);flash('Вы вышли из аккаунта.');go('index.php');}
if($action==='register'){
 $name=input('name',$_POST);$email=strtolower(input('email',$_POST));$password=$_POST['password']??'';
 if($name===''||strlen($name)>240||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>180||!is_string($password)||preg_match_all('/./us',$password)<8||strlen($password)>72||input('consent',$_POST)!=='yes'){flash('Проверьте имя, email и согласие. Пароль должен содержать не менее 8 символов и не быть слишком длинным.','error');go('register.php');}
 try{$q=$db->prepare('INSERT INTO users(name,email,password_hash) VALUES (?,?,?)');$q->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);}catch(PDOException $e){if($e->getCode()!=='23000')throw $e;flash('Этот email уже зарегистрирован.','error');go('register.php');}
 session_regenerate_id(true);$_SESSION['user_id']=(int)$db->lastInsertId();$_SESSION['csrf']=bin2hex(random_bytes(32));flash('Аккаунт создан. Соберите свой первый список!');go('list.php');
}
if($action==='login'){
 $email=strtolower(input('email',$_POST));$password=$_POST['password']??'';$q=$db->prepare('SELECT * FROM users WHERE email=?');$q->execute([$email]);$u=$q->fetch();
 if(!$u||!is_string($password)||!password_verify($password,$u['password_hash'])){flash('Неверный email или пароль.','error');go('login.php');}
 session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['csrf']=bin2hex(random_bytes(32));flash('С возвращением, '.$u['name'].'!');go('list.php');
}
require_login();
if(in_array($action,['add','remove','quantity'],true)){
 $id=filter_var($_POST['product_id']??null,FILTER_VALIDATE_INT);$q=$db->prepare('SELECT * FROM products WHERE id=?');$q->execute([$id?:0]);$p=$q->fetch();if(!$p){flash('Товар не найден.','error');go('shop.php');}
 if($action==='remove'){$q=$db->prepare('DELETE FROM shopping_items WHERE user_id=? AND product_id=?');$q->execute([user()['id'],$id]);flash('Товар удалён из списка.');go('list.php');}
 $q=$db->prepare('SELECT quantity FROM shopping_items WHERE user_id=? AND product_id=?');$q->execute([user()['id'],$id]);$current=(int)$q->fetchColumn();
 $quantity=$action==='add'?$current+1:filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);
 if(!$quantity||$quantity<1||$quantity>(int)$p['stock']){flash('Количество должно быть от 1 до остатка на складе.','error');go($action==='add'?'shop.php':'list.php');}
 if($action==='quantity' && $current===0){flash('Сначала добавьте товар в список.','error');go('list.php');}
 $q=$db->prepare('INSERT INTO shopping_items(user_id,product_id,quantity) VALUES (?,?,?) ON CONFLICT(user_id,product_id) DO UPDATE SET quantity=excluded.quantity');$q->execute([user()['id'],$id,$quantity]);flash($action==='add'?'Товар добавлен в ваш список.':'Количество обновлено.');
 $return=input('return',$_POST);go($action==='add'&&$return==='product.php?id='.$id?$return:($action==='add'?'shop.php':'list.php'));
}
if($action==='feedback'){
 $subject=input('subject',$_POST);$message=input('message',$_POST);
 if(!in_array($subject,['Вопрос о товаре','Предложение','Отзыв'],true)||$message===''||strlen($message)>16000||input('consent',$_POST)!=='yes'){flash('Заполните сообщение и подтвердите согласие.','error');go('feedback.php');}
 $q=$db->prepare('INSERT INTO messages(user_id,subject,body) VALUES (?,?,?)');$q->execute([user()['id'],$subject,$message]);flash('Спасибо! Ваше сообщение сохранено.');go('feedback.php');
}
if($action==='product'){
 if(user()['role']!=='admin'){http_response_code(403);exit('Доступ запрещён');}
 $name=input('name',$_POST);$category=input('category',$_POST);$short=input('short',$_POST);$description=input('description',$_POST);$price=filter_var($_POST['price']??null,FILTER_VALIDATE_INT);$stock=filter_var($_POST['stock']??null,FILTER_VALIDATE_INT);$image=input('image',$_POST);$specs=[];
 foreach(explode("\n",input('specs',$_POST)) as $line){$parts=explode(':',$line,2);if(count($parts)===2&&trim($parts[0])!==''&&trim($parts[1])!=='')$specs[trim($parts[0])]=trim($parts[1]);}
 if($name===''||strlen($name)>300||$category===''||strlen($category)>180||$short===''||strlen($short)>600||$description===''||strlen($description)>16000||$price===false||$price<0||$price>10000000||$stock===false||$stock<0||$stock>100000||!$specs||!in_array($image,['headphones.svg','speaker.svg','keyboard.svg','mouse.svg','monitor.svg','charger.svg','earbuds.svg','lamp.svg'],true)){flash('Проверьте заполнение всех полей и характеристики.','error');go('admin.php');}
 $q=$db->prepare('INSERT INTO products(name,category,price,stock,short_description,description,specs,image,badge) VALUES (?,?,?,?,?,?,?,?,?)');$q->execute([$name,$category,$price,$stock,$short,$description,json_encode($specs,JSON_UNESCAPED_UNICODE),$image,'Новинка']);flash('Товар добавлен в базу.');go('product.php?id='.$db->lastInsertId());
}
http_response_code(400);echo 'Неизвестное действие';
