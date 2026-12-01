<?php

namespace App\Services;

use App\Interfaces\UserRepositoryInterface;
use App\Interfaces\RememberMeRepositoryInterface;

use App\Services\PaginationService;
use App\Interfaces\AuthVersionStoreInterface;;

/**
 * User Service
 * 
 * Business logic for user management
 * Handles validation and data processing
 */
class UserService
{
    private UserRepositoryInterface $userRepository;
    private RememberMeRepositoryInterface $rememberMeRepository;
    private PaginationService $pagination;
    private AuthVersionStoreInterface $authVersions;

    public function __construct(UserRepositoryInterface $userRepository, PaginationService $pagination, RememberMeRepositoryInterface $rememberMeRepository, AuthVersionStoreInterface $authVersions)
    {
        $this->userRepository = $userRepository;
        $this->rememberMeRepository = $rememberMeRepository;
        $this->pagination = $pagination;
        $this->authVersions = $authVersions;
    }

    /**
     * Create new user with validation
     */
    public function createUser(array $data): array
    {
        $userId = $this->userRepository->create($data);

        return [
            'success' => true,
            'user_id' => $userId
        ];
    }

    /**
     * Get user by ID
     */
    public function getUserById(int $id): ?array
    {
        return $this->userRepository->findById($id);
    }

    /**
     * Get user by email
     */
    public function getUserByEmail(string $email): ?array
    {
        return $this->userRepository->findByEmail($email);
    }

    /**
     * Get users by user role ID
     */
    public function getUserByRoleId(int $roleId): ?array
    {
        return $this->userRepository->findByRoleId($roleId);
    }

    public function deleteUser(int $id): bool
    {
        $deleted = $this->userRepository->delete($id);

        if ($deleted) {
            $this->rememberMeRepository->deleteByUserId($id);
            $this->authVersions->bump("revoke_user_{$id}");
        }

        return $deleted;
    }

    public function updateUser(int $id, array $data): bool
    {
        return $this->userRepository->update($id, $data);
    }

    public function changeUserRole(int $userId, string $shortname_role): bool
    {
        $result = $this->userRepository->changeRole($userId, $shortname_role);

        if ($result) {
            $this->authVersions->bump("user_{$userId}");
        }

        return $result;
    }

    public function assignUserRole(int $userId, int $roleId): bool
    {
        $result = $this->userRepository->assignRole($userId, $roleId);

        if ($result) {
            $this->authVersions->bump("user_{$userId}");
        }

        return $result;
    }

    public function switchUsersRole(array $users, int $roleId): bool
    {
        $result = $this->userRepository->switchRole($users, $roleId);

        if ($result) {
            foreach ($users as $userId) {
                $this->authVersions->bump('user_' . (int) $userId);
            }
        }

        return $result;
    }

    public function emailExists(string $email, int $id): ?array
    {
        return $this->userRepository->findFieldExists('email', $email, 'id', $id);
    }

    public function wouldLeaveNoAdmin(array $affectedUserIds): bool
    {
        return $this->userRepository->countActiveAdmins($affectedUserIds) < 1;
    }

    public function getAssignedRole(int $role_id, string $search = '', int $limit = 0): ?array
    {
        return $this->userRepository->assignedRole($role_id, $search, $limit);
    }

    public function getUnassignedRole(int $role_id, string $search = '', int $limit = 0, int $excludeId = 0): ?array
    {
        return $this->userRepository->unassignedRole($role_id, $search, $limit, $excludeId);
    }

    public function countUsers(): ?int
    {
        return $this->userRepository->countAll();
    }

    public function getPaginatedUsers(int $page, int $limit, array $search = []): array
    {
        $total = $this->userRepository->countFiltered($search);

        $pagination = $this->pagination->paginate($page, $limit, $total);
        $data =  $this->userRepository->getAll($limit, $pagination['offset'], $search);

        return [
            'data'        => $data,
            'numPages'    => $pagination['numPages'],
            'currentPage' => $page,
            'total'       => $total
        ];
    }
}
