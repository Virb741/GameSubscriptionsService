<?php

declare(strict_types=1);

class SubscriptionController
{
    public function __construct(private SubscriptionModel $model) {}

    public function handleRequest(): void
    {
        session_start();

        $users = $this->model->getUsers();
        if (empty($users)) {
            $newId = $this->model->createUser('default_player', 'player@example.com');
            $_SESSION['user_id'] = $newId;
            $users = $this->model->getUsers();
        }

        if (!isset($_SESSION['user_id']) || $this->findUser($users, (int)$_SESSION['user_id']) === null) {
            $_SESSION['user_id'] = (int)$users[0]['id'];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
            return;
        }

        $currentUserId = (int)$_SESSION['user_id'];
        $currentUser = $this->findUser($users, $currentUserId);
        $page = $_GET['page'] ?? 'catalog';
        $flash = $_SESSION['flash'] ?? null;
        $flashError = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash'], $_SESSION['flash_error']);

        if ($page === 'subscriptions') {
            $subscriptions = $this->model->getUserSubscriptions($currentUserId);
            $this->render('subscriptions', [
                'page' => 'subscriptions',
                'users' => $users,
                'currentUser' => $currentUser,
                'subscriptions' => $subscriptions,
                'flash' => $flash,
                'flashError' => $flashError,
            ]);
            return;
        }

        $servicesCatalog = $this->model->getCatalogByService($currentUserId);
        $this->render('catalog', [
            'page' => 'catalog',
            'users' => $users,
            'currentUser' => $currentUser,
            'servicesCatalog' => $servicesCatalog,
            'flash' => $flash,
            'flashError' => $flashError,
        ]);
    }

    private function handlePost(): void
    {
        $action = $_POST['action'] ?? '';
        $userId = (int)($_SESSION['user_id'] ?? 0);

        try {
            switch ($action) {
                case 'switch_user':
                    $newUserId = (int)($_POST['user_id'] ?? 0);
                    $users = $this->model->getUsers();
                    if ($this->findUser($users, $newUserId) === null) {
                        throw new RuntimeException("Аккаунт не найден.");
                    }
                    $_SESSION['user_id'] = $newUserId;
                    $_SESSION['flash'] = "Переключили активный аккаунт.";
                    $this->redirect($_POST['return_to'] ?? '?page=catalog');
                    break;

                case 'create_user':
                    $username = (string)($_POST['username'] ?? '');
                    $email = (string)($_POST['email'] ?? '');
                    $createdId = $this->model->createUser($username, $email);
                    $_SESSION['user_id'] = $createdId;
                    $_SESSION['flash'] = "Создан аккаунт «{$username}» и выполнен вход.";
                    $this->redirect('?page=subscriptions');
                    break;

                case 'delete_user':
                    $targetUserId = (int)($_POST['user_id'] ?? 0);
                    $this->model->deleteUser($targetUserId);
                    if ($targetUserId === $userId) {
                        $remaining = $this->model->getUsers();
                        $_SESSION['user_id'] = (int)$remaining[0]['id'];
                    }
                    $_SESSION['flash'] = "Аккаунт #{$targetUserId} удалён.";
                    $this->redirect('?page=subscriptions');
                    break;

                case 'purchase':
                    $tierId = (int)($_POST['tier_id'] ?? 0);
                    $durationId = (int)($_POST['duration_id'] ?? 0);
                    $autoRenew = isset($_POST['auto_renew']);
                    $subId = $this->model->purchaseSubscription($userId, $tierId, $durationId, $autoRenew);
                    $_SESSION['flash'] = "Подписка #{$subId} активирована.";
                    $this->redirect('?page=subscriptions');
                    break;

                case 'renew':
                    $subId = (int)($_POST['subscription_id'] ?? 0);
                    $this->model->renewSubscription($subId, $userId);
                    $_SESSION['flash'] = "Подписка #{$subId} продлена.";
                    $this->redirect('?page=subscriptions');
                    break;

                case 'cancel':
                    $subId = (int)($_POST['subscription_id'] ?? 0);
                    // ИСПРАВЛЕНИЕ: получение результата отмены и оповещение результата
                    if ($this->model->cancelSubscription($subId, $userId)) {
                        $_SESSION['flash'] = "Подписка #{$subId} отменена.";
                    } else {
                        $_SESSION['flash_error'] = "Подписка #{$subId} не отменена: она уже неактивна или не найдена.";
                    }
                    $this->redirect('?page=subscriptions');
                    break;

                default:
                    throw new RuntimeException("Неизвестное действие.");
            }
        } catch (Throwable $e) {
            $_SESSION['flash_error'] = $e->getMessage();
            $this->redirect($_POST['return_to'] ?? '?page=catalog');
        }
    }

    private function findUser(array $users, int $id): ?array
    {
        foreach ($users as $u) {
            if ((int)$u['id'] === $id) {
                return $u;
            }
        }
        return null;
    }

    private function render(string $viewName, array $data): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/layout.php';
    }

    private function redirect(string $url): void
    {
        header("Location: {$url}");
        exit;
    }
}