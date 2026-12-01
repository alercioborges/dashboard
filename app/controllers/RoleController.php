<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Views\Twig;

use App\Core\Controller;
use App\Services\RoleService;
use App\Services\Validators\Validator;
use App\Services\UserService;

class RoleController extends Controller
{
    private RoleService $roleService;
    private Validator $validator;
    private UserService $userService;

    public function __construct(
        Twig $twig,
        RoleService $roleService,
        Validator $validator,
        UserService $userService
    ) {
        parent::__construct($twig);
        $this->roleService = $roleService;
        $this->validator = $validator;
        $this->userService = $userService;
    }


    public function show(Request $request, Response $response): Response
    {
        $page = (int) ($request->getQueryParams()['page'] ?? 1);
        $perPage = 10;

        try {

            $pagination = $this->roleService->getPaginatedAllCreated($page, $perPage);

            return $this->twig->render(
                $response,
                'pages/roles-user.twig',
                [
                    'TITLE' => 'Lista de perfis de usuários',
                    'ROLES' => $pagination['data'],
                    'NUM_PAGES'    => $pagination['numPages'],
                    'CURRENT_PAGE' => $pagination['currentPage']
                ]
            );
        } catch (\Exception $e) {

            return $this->twig->render(
                $response,
                'pages/roles-user.twig',
                [
                    'TITLE' => 'Lista de perfis de usuários',
                    'ERROR' => 'Não foi possível carregar lista usuários'
                ]
            );
        }
    }

    public function create(Request $request, Response $response): Response
    {
        try {

            return $this->twig->render(
                $response,
                'pages/roles-create.twig',
                [
                    'TITLE'     => 'Criar novo perfil de usuário',
                    'OLD_INPUT' => $this->getOldInput()
                ]
            );
        } catch (\Exception $e) {

            return $this->twig->render(
                $response,
                'pages/roles-create.twig',
                [
                    'TITLE' => 'Criar novo perfil usuário',
                    'ERROR' => 'Ocorreu um erro ao tentar criar novo perfil de usuário'
                ]
            );
        }
    }

    public function store(Request $request, Response $response): Response
    {
        try {

            $data = $this->validator->validate([
                'name'        => 'required:max@30:min@2:onlyLetter:uppercase',
                'shortname'   => 'required:max@30:min@2',
                'description' => 'required:max@255:min@5'
            ]);

            if ($this->roleService->getRoleByName($data['name'])) {
                $this->validator->setError('name', 'Esse nome já existe');
            }

            if ($this->roleService->getRoleByShortname($data['shortname'])) {
                $this->validator->setError('shortname', 'Esse nome breve já existe');
            }

            if ($this->validator->hasErrors()) {
                $this->setOldInput($data);
                back();
            }

            $this->roleService->createRole($data);

            flash('message', success('Perfil criado com sucesso'));

            return redirect('/admin/roles');
        } catch (\Exception $e) {

            return $this->twig->render(
                $response,
                'pages/roles-create.twig',
                [
                    'TITLE' => 'Criar novo perfil de usuário',
                    'ERROR' => 'Ocorreu um erro ao tentar criar novo perfil de usuário'
                ]
            );
        }
    }

    public function edit(Request $request, Response $response, array $arg): Response
    {
        try {

            $roleData = $this->roleService->getRoleById((int) $arg['id']);

            return $this->twig->render(
                $response,
                'pages/roles-user-edit.twig',
                [
                    'TITLE'     => 'Editar perfil de usuário',
                    'ROLE_DATA' => $roleData,
                    'OLD_INPUT' => $this->getOldInput()
                ]
            );
        } catch (\Exception $e) {

            return $this->twig->render(
                $response,
                'pages/roles-user.twig',
                [
                    'TITLE' => 'Lista de perfis de usuários',
                    'ERROR' => 'Ocorreu um erro ao tentar carregar perfil de usuário'
                ]
            );
        }
    }

    public function update(Request $request, Response $response, array $arg): Response
    {
        try {

            $data = $this->validator->validate([
                'name'        => 'required:max@30:min@2:onlyLetter:uppercase',
                'shortname'   => 'required:max@30:min@2',
                'description' => 'required:max@255:min@6'
            ]);

            if ($this->roleService->nameExists($data['name'], (int) $arg['id'])) {
                $this->validator->setError('name', 'Esse nome já existe');
            }

            if ($this->roleService->shortnameExists($data['shortname'], (int) $arg['id'])) {
                $this->validator->setError('shortname', 'Esse nome breve já existe');
            }

            if ($this->validator->hasErrors()) {
                $this->setOldInput($data);
                back();
            }

            $this->roleService->updateRole((int) $arg['id'], $data);

            flash('message', success('Perfil atualizado com sucesso'));

            return redirect('/admin/roles');
        } catch (\Exception $e) {

            return $this->twig->render(
                $response,
                'pages/roles-create.twig',
                [
                    'TITLE' => 'Editar perfil de usuário',
                    'ERROR' => 'Ocorreu um erro ao tentar atualizar perfil de usuário'
                ]
            );
        }
    }

    public function destroy(Request $request, Response $response, array $arg): Response
    {
        try {

            $roleId = (int) $arg['id'];
            $role   = $this->roleService->getRoleById($roleId);

            if (!$role || in_array($role['shortname'], ['admin', 'readonly'], true)) {
                flash('message', error('Este perfil é protegido e não pode ser excluído.'));
                return redirect('/admin/roles');
            }

            $readOnlyRole = $this->roleService->getRoleByShortname('readonly');

            $users = $this->userService->getUserByRoleId($roleId);

            if (!empty($users)) {
                $this->userService->switchUsersRole(array_column($users, 'id'), $readOnlyRole['id']);
            }

            $this->roleService->deleteRole($roleId);

            flash('message', success('Perfil excluído com sucesso'));

            return redirect('/admin/roles');
        } catch (\Exception $e) {
            
            return $this->twig->render(
                $response,
                'pages/roles-user.twig',
                [
                    'TITLE' => 'Lista de perfis de usuários',
                    'ERROR' => 'Ocorreu um erro ao tentar excluir perfil de usuário'
                ]
            );
        }
    }

    public function assignment(Request $request, Response $response): Response
    {
        $page = (int) ($request->getQueryParams()['page'] ?? 1);
        $perPage = 10;

        try {

            $pagination = $this->roleService->getPaginatedAll($page, $perPage);

            return $this->twig->render(
                $response,
                'pages/roles-assignment.twig',
                [
                    'TITLE'        => 'Atribuir papéis para usuário',
                    'ROLES'        => $pagination['data'],
                    'NUM_PAGES'    => $pagination['numPages'],
                    'CURRENT_PAGE' => $pagination['currentPage']
                ]
            );
        } catch (\Exception $e) {

            return $this->twig->render(
                $response,
                'pages/roles-assignment.twig',
                [
                    'TITLE' => 'Lista de perfis de usuários',
                    'ERROR' => 'Ocorreu um erro ao tentar carregar papéis de usuário'
                ]
            );
        }
    }

    public function assignUser(Request $request, Response $response, array $arg): Response
    {
        $roleId         = (int) $arg['id'];
        $roleData       = $this->roleService->getRoleById($roleId);
        $currentUserId  = (int) ($_SESSION['user']['id'] ?? 0);

        // Carrega 1 registro a mais que o limite (20): se passar, entra em modo
        // "busca" e os dados só são carregados sob demanda, evitando sobrecarga.
        $assignedUsers   = $this->userService->getAssignedRole($roleId, '', 21) ?? [];
        $unassignedUsers = $this->userService->getUnassignedRole($roleId, '', 21, $currentUserId) ?? [];

        $assignedExceeds   = count($assignedUsers) > 20;
        $unassignedExceeds = count($unassignedUsers) > 20;

        return $this->twig->render(
            $response,
            'pages/roles-assign-user.twig',
            [
                'TITLE'              => 'Atribuir papéis para usuário',
                'ROLE_ID'            => $roleId,
                'ROLE_SHORTNAME'     => $roleData['shortname'],
                'ASSIGNED_USERS'     => $assignedExceeds ? [] : $assignedUsers,
                'UNASSIGNED_USERS'   => $unassignedExceeds ? [] : $unassignedUsers,
                'ASSIGNED_EXCEEDS'   => $assignedExceeds,
                'UNASSIGNED_EXCEEDS' => $unassignedExceeds
            ]
        );
    }

    public function assignmentSearch(Request $request, Response $response, array $arg): Response
    {
        $roleId        = (int) $arg['id'];
        $side          = (string) ($request->getQueryParams()['side'] ?? 'assigned');
        $search        = trim((string) ($request->getQueryParams()['q'] ?? ''));
        $currentUserId = (int) ($_SESSION['user']['id'] ?? 0);

        $users = $side === 'unassigned'
            ? ($this->userService->getUnassignedRole($roleId, $search, 100, $currentUserId) ?? [])
            : ($this->userService->getAssignedRole($roleId, $search, 100) ?? []);

        $response->getBody()->write(json_encode($users));

        return $response->withHeader('Content-Type', 'application/json');
    }

    public function assign(Request $request, Response $response): Response
    {
        $data   = (array) $request->getParsedBody();
        $roleId = (int) ($data['role_id'] ?? 0);
        $action = (string) ($data['action'] ?? '');

        // POST envia strings; normaliza para inteiros positivos únicos
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) ($data['user_ids'] ?? [])),
            fn(int $id): bool => $id > 0
        )));

        $target = $roleId > 0
            ? '/admin/roles/' . $roleId . '/assignment'
            : '/admin/roles/assignment';

        try {

            $role = $this->roleService->getRoleById($roleId) ?? [];

            if (!$role || empty($ids)) {
                flash('message', error('Selecione ao menos um usuário para atualizar'));
                return redirect($target);
            }

            $adminRoleId   = (int) ($this->roleService->getRoleByShortname('admin')['id'] ?? 0);
            $roleIdToApply = $roleId;

            if ($action === 'remove') {
                $defaultRole   = $this->roleService->getRoleByShortname('readonly');
                $roleIdToApply = (int) ($defaultRole['id'] ?? 0);
            }

            if (($action !== 'assign' && $action !== 'remove') || $roleIdToApply < 1) {
                flash('message', error('Não foi possível atualizar os usuários do perfil'));
                return redirect($target);
            }

            $currentUserRoleId = (int) ($_SESSION['user']['role_id']);

            if ($roleIdToApply === $adminRoleId and $currentUserRoleId !== $adminRoleId) {
                flash('message', error('Somente usuários com papel de administrador podem definir o papel de administrador para outro usuário.'));
                return redirect($target);
            }

            // Proteção contra lockout: só importa quando o perfil aplicado NÃO é admin
            if ($roleIdToApply !== $adminRoleId) {

                $currentUserId = (int) ($_SESSION['user']['id'] ?? 0);

                if (in_array($currentUserId, $ids, true)) {
                    flash('message', error('Você não pode alterar o seu próprio perfil de acesso.'));
                    return redirect($target);
                }

                if ($this->userService->wouldLeaveNoAdmin($ids)) {
                    flash('message', error('Operação bloqueada: o sistema precisa ter ao menos um administrador.'));
                    return redirect($target);
                }
            }

            $this->userService->switchUsersRole($ids, $roleIdToApply);

            flash('message', success('Usuários atualizados com sucesso'));
            return redirect($target);
        } catch (\Exception $e) {

            flash('message', error('Ocorreu um erro ao atualizar os usuários do perfil'));
            return redirect($target);
        }
    }
}
