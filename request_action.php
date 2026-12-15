<?php
require __DIR__ . '/bootstrap.php';
$userId = require_user();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Method Not Allowed'); }
verify_csrf();
$action = (string)($_POST['action'] ?? '');
try {
    if ($action === 'send') {
        $offerId = filter_var($_POST['offer_id'] ?? null, FILTER_VALIDATE_INT);
        $message = trim((string)($_POST['message'] ?? ''));
        if (!$offerId || $message === '' || mb_strlen($message) > 1000) throw new DomainException('Укажите корректную публикацию и сообщение (до 1000 символов).');
        $stmt = $pdo->prepare("SELECT user_id FROM offers WHERE id=? AND status='active'");
        $stmt->execute([$offerId]); $receiverId = $stmt->fetchColumn();
        if (!$receiverId) throw new DomainException('Публикация не найдена или уже закрыта.');
        if ((int)$receiverId === $userId) throw new DomainException('Нельзя отправить заявку на собственную публикацию.');
        $stmt = $pdo->prepare('INSERT INTO requests(offer_id,sender_id,receiver_id,message,status) VALUES(?,?,?,?,?)');
        $stmt->execute([$offerId,$userId,(int)$receiverId,$message,'pending']);
        $_SESSION['flash']='Заявка отправлена и ожидает решения автора.';
    } elseif (in_array($action,['accept','reject','cancel'],true)) {
        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$requestId) throw new DomainException('Некорректный идентификатор заявки.');
        $newStatus = ['accept'=>'accepted','reject'=>'rejected','cancel'=>'cancelled'][$action];
        $roleColumn = $action === 'cancel' ? 'sender_id' : 'receiver_id';
        $stmt = $pdo->prepare("UPDATE requests SET status=?, updated_at=CURRENT_TIMESTAMP
            WHERE id=? AND {$roleColumn}=? AND status='pending'");
        $stmt->execute([$newStatus,$requestId,$userId]);
        if ($stmt->rowCount() !== 1) { http_response_code(403); throw new DomainException('Нет прав на это действие или заявка уже обработана.'); }
        $_SESSION['flash']='Статус заявки обновлён: '.$newStatus.'.';
    } else throw new DomainException('Неизвестное действие.');
} catch (PDOException $e) {
    if ($e->getCode()==='23000') $_SESSION['flash']='Заявка на эту публикацию уже существует.';
    else { error_log($e->getMessage()); $_SESSION['flash']='Не удалось выполнить операцию.'; }
} catch (DomainException $e) {
    $_SESSION['flash']=$e->getMessage();
}
header('Location: requests.php'); exit;
