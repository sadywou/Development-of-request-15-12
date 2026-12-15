<?php
require __DIR__ . '/bootstrap.php';
$userId = require_user();
$me = $pdo->prepare('SELECT name FROM users WHERE id=?'); $me->execute([$userId]); $myName = (string)$me->fetchColumn();
$offers = $pdo->prepare("SELECT o.*,u.name author FROM offers o JOIN users u ON u.id=o.user_id
 WHERE o.status='active' AND o.user_id<>? ORDER BY o.created_at DESC");
$offers->execute([$userId]); $offers = $offers->fetchAll();
$out = $pdo->prepare("SELECT r.*,o.title,u.name receiver FROM requests r JOIN offers o ON o.id=r.offer_id JOIN users u ON u.id=r.receiver_id WHERE r.sender_id=? ORDER BY r.created_at DESC");
$out->execute([$userId]); $out=$out->fetchAll();
$in = $pdo->prepare("SELECT r.*,o.title,u.name sender FROM requests r JOIN offers o ON o.id=r.offer_id JOIN users u ON u.id=r.sender_id WHERE r.receiver_id=? ORDER BY r.created_at DESC");
$in->execute([$userId]); $in=$in->fetchAll();
$sentIds = $pdo->prepare('SELECT offer_id FROM requests WHERE sender_id=?'); $sentIds->execute([$userId]); $sent=array_map('intval',$sentIds->fetchAll(PDO::FETCH_COLUMN));
$labels=['pending'=>'Ожидает','accepted'=>'Принята','rejected'=>'Отклонена','cancelled'=>'Отменена'];
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Заявки — Колледж.Банк</title><link rel="stylesheet" href="style.css"></head><body>
<header><div class="wrap"><h1>Заявки на сотрудничество</h1><p>Вы вошли как <b><?= h($myName) ?></b> · <a href="logout.php">Сменить пользователя</a></p></div></header>
<main class="wrap">
<?php if (!empty($_SESSION['flash'])): ?><p class="notice"><?= h((string)$_SESSION['flash']); unset($_SESSION['flash']); ?></p><?php endif; ?>
<h2>Доступные публикации</h2><section class="cards">
<?php foreach($offers as $o): ?><article class="card"><span class="tag"><?= h($o['category']) ?></span><h3><?= h($o['title']) ?></h3><p><?= h($o['description']) ?></p><small>Автор: <?= h($o['author']) ?></small>
<?php if(in_array((int)$o['id'],$sent,true)): ?><p class="muted">Вы уже отправили заявку</p><?php else: ?>
<form method="post" action="request_action.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="send"><input type="hidden" name="offer_id" value="<?= (int)$o['id'] ?>"><label>Сообщение<textarea name="message" maxlength="1000" required placeholder="Расскажите о своём предложении"></textarea></label><button>Отправить заявку</button></form><?php endif; ?></article><?php endforeach; ?>
</section>
<h2>Входящие заявки</h2><?php if(!$in): ?><p class="empty">Входящих заявок пока нет.</p><?php endif; ?>
<?php foreach($in as $r): ?><article class="request"><b><?= h($r['title']) ?></b> · от <?= h($r['sender']) ?> <span class="tag"><?= h($labels[$r['status']]) ?></span><p><?= h((string)$r['message']) ?></p><small><?= h($r['created_at']) ?></small>
<?php if($r['status']==='pending'): ?><div class="actions"><?php foreach(['accept'=>'Принять','reject'=>'Отклонить'] as $a=>$label): ?><form method="post" action="request_action.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $a ?>"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><button><?= $label ?></button></form><?php endforeach; ?></div><?php endif; ?></article><?php endforeach; ?>
<h2>Исходящие заявки</h2><?php if(!$out): ?><p class="empty">Вы ещё не отправляли заявки.</p><?php endif; ?>
<?php foreach($out as $r): ?><article class="request"><b><?= h($r['title']) ?></b> · получатель: <?= h($r['receiver']) ?> <span class="tag"><?= h($labels[$r['status']]) ?></span><p><?= h((string)$r['message']) ?></p><small><?= h($r['created_at']) ?></small>
<?php if($r['status']==='pending'): ?><form method="post" action="request_action.php"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>"><button class="secondary">Отменить заявку</button></form><?php endif; ?></article><?php endforeach; ?>
</main></body></html>
