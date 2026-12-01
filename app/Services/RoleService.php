<?php

namespace App\Services;

use App\Interfaces\RoleRepositoryInterface;
use App\Interfaces\AuthVersionStoreInterface;

use App\Services\PaginationService;


/**
 * User Role Service
 * 
 * Business logic for user role management
 * 
 */
class RoleService
{
    private RoleRepositoryInterface $roleRepository;
    private PaginationService $pagination;
    private AuthVersionStoreInterface $authVersions;

    public function __construct(RoleRepositoryInterface $roleRepository, PaginationService $pagination, AuthVersionStoreInterface $authVersions)
    {
        $this->roleRepository = $roleRepository;
        $this->pagination = $pagination;
        $this->authVersions = $authVersions;
    }

    /**
     * Create new user role
     */
    public function createRole(array $data): array
    {
        $roleId = $this->roleRepository->create($data);

        return [
            'success' => true,
            'role_id' => $roleId
        ];
    }

    /**
     * Get user role by ID
     */
    public function getRoleById(int $id): ?array
    {
        return $this->roleRepository->findById($id);
    }

    /**
     * Get role by name
     */
    public function getRoleByName(string $name): ?array
    {
        return $this->roleRepository->findByName($name);
    }

     public function getRoleByShortname(string $shortname): ?array
    {
        return $this->roleRepository->findByShortname($shortname);
    }

    public function updateRole(int $id, array $data): bool
    {
        return $this->roleRepository->update($id, $data);
    }

    public function nameExists(string $name, int $id): ?array
    {
        return $this->roleRepository->findFieldExists('name', $name, 'id', $id);
    }

    public function shortnameExists(string $shortname, int $id): ?array
    {
        return $this->roleRepository->findFieldExists('shortname', $shortname, 'id', $id);
    }

    public function deleteRole(int $id): bool
    {
        $result = $this->roleRepository->delete($id);
        
        if($result) {
            $this->authVersions->bump("role_{$id}");
        }
        
        return $result;
    }

    private function countRoles(): ?int
    {
        return $this->roleRepository->countAll();
    }

    private function countCreatedRoles(): ?int
    {
        return $this->roleRepository->countAllCreated() ;
    }

    public function getPaginatedAll(int $page, int $limit): array
    {
        $total      = $this->countRoles();
        $pagination = $this->pagination->paginate($page, $limit, $total);
        $data       = $this->roleRepository->getAll($limit, $pagination['offset']);
        
        return [
            'data'        => $data,
            'numPages'    => $pagination['numPages'],
            'currentPage' => $page,
            'total'       => $total
        ];
    }

    public function getPaginatedAllCreated(int $page, int $limit): array
    {
        $total      = $this->countCreatedRoles();
        $pagination = $this->pagination->paginate($page, $limit, $total);
        $data       = $this->roleRepository->getAllCreated($limit, $pagination['offset']);
        
        return [
            'data'        => $data,
            'numPages'    => $pagination['numPages'],
            'currentPage' => $page,
            'total'       => $total
        ];
    }
}
