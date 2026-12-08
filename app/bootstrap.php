<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Moscow');
$sessionDirectory=__DIR__.'/../data/sessions';
if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory,0700,true) && !is_dir($sessionDirectory)) {
 http_response_code(500); exit('Папка data должна быть доступна для записи.');
}
session_save_path($sessionDirectory);
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function input(string $key, array $from): string { return isset($from[$key]) && is_string($from[$key]) ? trim($from[$key]) : ''; }
function go(string $path): never { header('Location: '.$path, true, 303); exit; }
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.h(token()).'">'; }
function user(): ?array { return $GLOBALS['currentUser']; }
function require_login(): void { if (!user()) { flash('Войдите, чтобы открыть эту страницу.','error'); go('login.php'); } }
if (!extension_loaded('pdo_sqlite')) { http_response_code(500); exit('Нужно включить расширение PDO_SQLite в PHP. Запустите start.bat или прочитайте README.md.'); }
$db = new PDO('sqlite:'.__DIR__.'/../data/shop.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000;');
$db->exec(file_get_contents(__DIR__.'/schema.sql'));
$db->beginTransaction();
if ((int)$db->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
 $insert=$db->prepare('INSERT INTO products (name,category,price,stock,short_description,description,specs,image,badge) VALUES (?,?,?,?,?,?,?,?,?)');
 foreach(require __DIR__.'/seed.php' as $p) { $p[6]=json_encode($p[6],JSON_UNESCAPED_UNICODE); $insert->execute($p); }
}
if ((int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
 $insert=$db->prepare('INSERT INTO users(name,email,password_hash,role) VALUES (?,?,?,?)');
 $insert->execute(['Иван','student@example.com',password_hash('Student123!',PASSWORD_DEFAULT),'customer']);
 $insert->execute(['Администратор','admin@example.com',password_hash('Admin123!',PASSWORD_DEFAULT),'admin']);
}
$db->commit();
$currentUser=null;
if (isset($_SESSION['user_id'])) { $q=$db->prepare('SELECT id,name,email,role FROM users WHERE id=?');$q->execute([$_SESSION['user_id']]);$currentUser=$q->fetch() ?: null; }
$listCount=0;
if(user()) { $q=$db->prepare('SELECT COALESCE(SUM(quantity),0) FROM shopping_items WHERE user_id=?');$q->execute([user()['id']]);$listCount=(int)$q->fetchColumn(); }
function add_form(array $p): void { ?>
<form action="actions.php" method="post" class="add-form"><?=csrf()?>
<input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?=h($p['id'])?>">
<input type="hidden" name="return" value="<?=h(basename($_SERVER['SCRIPT_NAME']) === 'product.php' ? 'product.php?id='.$p['id'] : 'shop.php')?>">
<button class="button small" <?=((int)$p['stock']===0)?'disabled':''?>><?=((int)$p['stock']===0)?'Нет в наличии':(user()?'В список':'Войти и добавить')?></button></form>
<?php }
function product_card(array $p): void { ?>
<article class="product-card"><a class="product-art" href="product.php?id=<?=h($p['id'])?>"><span class="badge"><?=h($p['badge'])?></span><img src="assets/images/<?=h($p['image'])?>" alt="<?=h($p['name'])?>" loading="lazy"></a><div class="product-info"><span class="eyebrow"><?=h($p['category'])?></span><h3><a href="product.php?id=<?=h($p['id'])?>"><?=h($p['name'])?></a></h3><p><?=h($p['short_description'])?></p><div class="card-bottom"><strong><?=number_format((int)$p['price'],0,',',' ')?> ₽</strong><a class="text-link" href="product.php?id=<?=h($p['id'])?>">Подробнее</a></div></div></article>
<?php }
