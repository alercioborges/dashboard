<?php

namespace Tests\Unit\Models;

use App\Models\User;
use App\Services\PasswordService;
use App\Services\QueryBuilderService;
use App\Services\TokenService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
class UserTest extends TestCase
{
    public function testFindByIdSelectsFieldsNeededToRefreshSession(): void
    {
        $queryBuilder = $this->createMock(QueryBuilderService::class);

        $queryBuilder->expects($this->once())
            ->method('selectWithJoin')
            ->with(
                'tbl_users',
                $this->anything(),
                $this->callback(
                    fn(array $columns): bool => in_array('m.is_active', $columns, true)
                        && in_array('m.role_id', $columns, true)
                ),
                $this->anything()
            )
            ->willReturn([]);

        $user = new User(
            $queryBuilder,
            $this->createMock(PasswordService::class),
            $this->createMock(TokenService::class)
        );

        $this->assertNull($user->findById(1));
    }
}
