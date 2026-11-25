<?php

namespace App\Services;

use App\Interfaces\AuthServiceInterface;
use App\Interfaces\PermissionRepositoryInterface;
use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\RememberMeRepositoryInterface;
use App\Interfaces\AuthVersionStoreInterface;

use App\Services\TokenService;
use App\Services\CookieService;
use App\Services\PasswordService;

/**
 * Authentication Service
 * 
 * Handles user authentication logic
 * Implements business rules for login/logout
 */
class AuthService implements AuthServiceInterface
{
    private UserRepositoryInterface $userRepository;
    private RememberMeRepositoryInterface $rememberMeRepository;
    private PermissionRepositoryInterface $permissionRepository;
    private TokenService $tokenService;
    private CookieService $cookieService;
    private PasswordService  $passwordService;
    private AuthVersionStoreInterface $versions;

    public function __construct(
        UserRepositoryInterface $userRepository,
        RememberMeRepositoryInterface $rememberMeRepository,
        PermissionRepositoryInterface $permissionRepository,
        TokenService $tokenService,
        CookieService $cookieService,
        PasswordService $passwordService,
        AuthVersionStoreInterface $versions
    ) {
        $this->userRepository = $userRepository;
        $this->rememberMeRepository = $rememberMeRepository;
        $this->permissionRepository = $permissionRepository;
        $this->tokenService = $tokenService;
        $this->cookieService = $cookieService;
        $this->passwordService = $passwordService;
        $this->versions = $versions;
    }

    /**
     * Authenticate user with email and password
     */
    public function authenticate(string $email, string $password, bool $remember = false): bool
    {
        // Find user by email
        $user = $this->userRepository->findByEmail($email);

        $hashToVerify = $user['password'] ?? $this->passwordService->dummyHash();
        $passwordIsValid = $this->passwordService->verify($password, $hashToVerify);

        if (!$user || $user['is_active'] === 0 || !$passwordIsValid) {
            return false;
        }

        $this->createSessionUser($user['id'], $user['firstname'], $user['lastname'], $user['role_id']);
        $this->registerLogin($user['id']);

        if ($remember) {
            $this->createRememberMeToken($user['id']);
        }

        return true;
    }


    private function createRememberMeToken(int $userId): void
    {
        $token = $this->tokenService->generateToken();
        $hash  = $this->tokenService->hashToken($token);

        $expiresAt = new \DateTime('7 days');

        $this->rememberMeRepository->store($userId, $hash, $expiresAt);

        $this->cookieService->setCookie(
            'remember_me',
            $token,
            $expiresAt->getTimestamp(),
            '/'
        );
    }

    private function rotateRememberMeToken(string $oldHash, int $userId): void
    {
        $this->rememberMeRepository->delete($oldHash);
        $this->createRememberMeToken($userId);
    }

    /**
     * Check if user is authenticated
     */
    public function isAuthenticated(): bool
    {
        if (
            isset($_SESSION['user']) &&
            !empty($_SESSION['user']) &&
            ($_SESSION['user']['logged'] ?? false) === true &&
            (int)($_SESSION['user']['id'] ?? 0) > 0
        ) {
            $id = (int) $_SESSION['user']['id'];

            // Revogação explícita (excluído, senha redefinida): derruba na hora
            if ($this->versions->get("revoke_user_{$id}") > (int) ($_SESSION['user']['logged_at'] ?? 0)) {
                unset($_SESSION['user']);
                return false;
            }

            if (!$this->sessionIsStale()) {
                return true; // caminho comum: nenhuma consulta ao banco
            }

            return $this->refreshSessionUser($id);
        }

        if (!empty($_COOKIE['remember_me'])) {
            return $this->loginViaRememberMe($_COOKIE['remember_me']);
        }

        return false;
    }


    /**
     * A sessão está desatualizada? Só lê marcadores baratos, sem SQL.
     */
    private function sessionIsStale(): bool
    {
        $u      = $_SESSION['user'];
        $id     = (int) $u['id'];
        $roleId = (int) ($u['role_id'] ?? 0);

        if (time() - (int) ($u['checked_at'] ?? 0) > 900) {
            return true;
        }

        return $this->versions->get("user_{$id}")     !== (int) ($u['v_user'] ?? 0)
            || $this->versions->get("role_{$roleId}") !== (int) ($u['v_role'] ?? 0);
    }


    /**
     * Só chamado quando algo mudou: confere no banco e sincroniza a sessão.
     */
    private function refreshSessionUser(int $id): bool
    {
        $user = $this->userRepository->findById($id);

        if (!$user || (int) ($user['is_active'] ?? 0) !== 1) {
            unset($_SESSION['user']);
            return false;
        }

        $roleId = (int) $user['role_id'];

        $_SESSION['user']['role_id']    = $roleId;
        $_SESSION['user']['checked_at'] = time();
        $_SESSION['user']['v_user']     = $this->versions->get("user_{$id}");
        $_SESSION['user']['v_role']     = $this->versions->get("role_{$roleId}");
        unset($_SESSION['user']['permissions']); // hasPermission() recarrega

        return true;
    }


    private function loginViaRememberMe(string $token): bool
    {
        $hash = $this->tokenService->hashToken($token);

        $user = $this->rememberMeRepository->findValidUserByToken($hash);

        if (!$user) {
            $this->cookieService->deleteCookie('remember_me', '/');
            return false;
        }

        $this->rotateRememberMeToken($hash, $user['id']);

        $this->createSessionUser($user['id'], $user['firstname'], $user['lastname'], $user['role_id']);
        $this->registerLogin($user['id']);

        return true;
    }

    private function registerLogin(int $userId): void
    {
        try {
            $this->userRepository->updateLastLogin($userId);
        } catch (\Throwable $e) {
            error_log('[LAST_LOGIN_ERROR]: ' . $e->getMessage());
        }
    }

    private function createSessionUser(int $id, string $firstname, string $lastname, int $roleId): void
    {
        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id'        => $id,
            'firstname' => $firstname,
            'lastname'  => $lastname,
            'role_id'   => $roleId,
            'logged'    => true,
            'checked_at' => time(),
            'logged_at'  => (int) (microtime(true) * 1_000_000),
            'v_user'     => $this->versions->get("user_{$id}"),
            'v_role'     => $this->versions->get("role_{$roleId}")
        ];
    }

    /**
     * Get current authenticated user
     */
    public function getCurrentUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Logout user
     */
    public function logout(int $userId): void
    {
        if (!empty($_COOKIE['remember_me'])) {

            $hash = $this->tokenService->hashToken($_COOKIE['remember_me']);
            $this->rememberMeRepository->delete($hash);

            $this->cookieService->deleteCookie('remember_me', '/');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];

            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 3600,
                    $params["path"],
                    $params["domain"],
                    $params["secure"],
                    $params["httponly"]
                );
            }

            session_destroy();
        }

        $this->rememberMeRepository->deleteByUserId($userId);
    }

    /**
     * Check if current user has permission
     */
    public function hasPermission(string $permission): bool
    {
        $user = $this->getCurrentUser();

        if (!$user) {
            return false;
        }

        if (!isset($_SESSION['user']['permissions'])) {

            $permissions = $this->permissionRepository
                ->getPermissionsByRoleId($user['role_id']);

            $_SESSION['user']['permissions'] = $permissions;
        }

        return in_array($permission, $_SESSION['user']['permissions']);
    }
}
