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
            throw new RuntimeException("В базе нет пользователей. Выполните database.sql.");
        }

        if (!isset($_SESSION['user_id'])) {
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

        $plans = $this->model->getPlansWithServices();
        $userSubs = $this->model->getUserSubscriptions($currentUserId);
        $activeServiceCodes = [];
        foreach ($userSubs as $sub) {
            if (!empty($sub['is_currently_active'])) {
                $activeServiceCodes[$sub['service_code']] = true;
            }
        }

        $this->render('catalog', [
            'page' => 'catalog',
            'users' => $users,
            'currentUser' => $currentUser,
            'plans' => $plans,
            'activeServiceCodes' => $activeServiceCodes,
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
                        throw new RuntimeException("Пользователь не найден");
                    }
                    $_SESSION['user_id'] = $newUserId;
                    $_SESSION['flash'] = "Переключили активного пользователя.";
                    $this->redirect($_POST['return_to'] ?? '?page=catalog');
                    break;

                case 'subscribe':
                    $planId = (int)($_POST['plan_id'] ?? 0);
                    $autoRenew = isset($_POST['auto_renew']);
                    $subId = $this->model->subscribe($userId, $planId, $autoRenew);
                    $_SESSION['flash'] = "Подписка #{$subId} оформлена и активирована.";
                    $this->redirect('?page=subscriptions');
                    break;

                case 'renew':
                    $subId = (int)($_POST['subscription_id'] ?? 0);
                    $this->model->renew($subId, $userId);
                    $_SESSION['flash'] = "Подписка #{$subId} продлена.";
                    $this->redirect('?page=subscriptions');
                    break;

                case 'cancel':
                    $subId = (int)($_POST['subscription_id'] ?? 0);
                    $this->model->cancel($subId, $userId);
                    $_SESSION['flash'] = "Подписка #{$subId} отменена, автопродление отключено.";
                    $this->redirect('?page=subscriptions');
                    break;

                default:
                    throw new RuntimeException("Неизвестное действие");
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