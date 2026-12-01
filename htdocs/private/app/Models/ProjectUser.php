<?php
declare(strict_types=1);

namespace BBA\Models;

use BBA\Core\Db;

final class ProjectUser
{
    public static function roles(int $projectId, int $accountId): array
    {
        return array_map(
            static fn (array $row): string => (string) $row['role'],
            Db::all('SELECT role FROM project_users WHERE project_id = ? AND account_id = ? ORDER BY id ASC', [$projectId, $accountId])
        );
    }

    public static function role(int $projectId, int $accountId): ?string
    {
        $row = Db::one('SELECT role FROM project_users WHERE project_id = ? AND account_id = ? LIMIT 1', [$projectId, $accountId]);

        return $row === null ? null : (string) $row['role'];
    }

    public static function canManage(array $project, int $accountId): bool
    {
        if ((int) ($project['owner_id'] ?? 0) === $accountId) {
            return true;
        }

        return self::role((int) $project['id'], $accountId) !== null;
    }

    public static function isBanned(int $projectId, int $accountId): bool
    {
        return Db::one('SELECT id FROM project_bans WHERE project_id = ? AND account_id = ? LIMIT 1', [$projectId, $accountId]) !== null;
    }

    public static function allForProject(array $project): array
    {
        $projectId = (int) $project['id'];
        $ownerId = (int) $project['owner_id'];
        $users = Db::all(
            'SELECT a.id, a.display_name, a.username, pu.role, pu.created_at, pb.id AS ban_id, pb.reason AS ban_reason
             FROM accounts a
             LEFT JOIN project_users pu ON pu.account_id = a.id AND pu.project_id = ?
             LEFT JOIN project_bans pb ON pb.account_id = a.id AND pb.project_id = ?
             WHERE a.id IN (
                 SELECT ? UNION
                 SELECT account_id FROM project_users WHERE project_id = ? UNION
                 SELECT account_id FROM project_bans WHERE project_id = ? UNION
                 SELECT account_id FROM oauth_consents WHERE project_id = ?
             )
             ORDER BY (a.id = ?) DESC, a.display_name ASC',
            [$projectId, $projectId, $ownerId, $projectId, $projectId, $projectId, $ownerId]
        );

        foreach ($users as &$user) {
            $user['is_owner'] = (int) $user['id'] === $ownerId;
            if ($user['is_owner']) {
                $user['role'] = 'Owner';
            }
        }

        return $users;
    }

    public static function setRole(int $projectId, int $accountId, string $role, int $createdBy): void
    {
        Db::run(
            'INSERT INTO project_users (project_id, account_id, role, created_by) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE role = VALUES(role), created_by = VALUES(created_by)',
            [$projectId, $accountId, $role, $createdBy]
        );
    }

    public static function removeRole(int $projectId, int $accountId): void
    {
        Db::run('DELETE FROM project_users WHERE project_id = ? AND account_id = ?', [$projectId, $accountId]);
    }

    public static function ban(int $projectId, int $accountId, string $reason, int $createdBy): void
    {
        Db::run(
            'INSERT INTO project_bans (project_id, account_id, reason, created_by) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE reason = VALUES(reason), created_by = VALUES(created_by), created_at = NOW()',
            [$projectId, $accountId, $reason, $createdBy]
        );
        self::removeRole($projectId, $accountId);
    }

    public static function unban(int $projectId, int $accountId): void
    {
        Db::run('DELETE FROM project_bans WHERE project_id = ? AND account_id = ?', [$projectId, $accountId]);
    }
}
