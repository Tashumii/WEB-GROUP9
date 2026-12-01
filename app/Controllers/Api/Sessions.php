<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\UserSessionModel;

class Sessions extends ApiController
{
    public function index()
    {
        if ($this->method() === 'GET') {
            return $this->dispatch(function (array $body, int $userId) {
                $sessionModel = new UserSessionModel();
                $rows = $sessionModel->activeForUser($userId);
                $currentHash = $this->auth->sessionHash();
                return $this->json([
                    'success' => true,
                    'sessions' => array_map(static fn (array $row): array => [
                        'id' => (int) $row['id'],
                        'ip_address' => (string) $row['ip_address'],
                        'user_agent' => (string) $row['user_agent'],
                        'created_at' => (string) $row['created_at'],
                        'last_seen_at' => (string) $row['last_seen_at'],
                        'expires_at' => (string) $row['expires_at'],
                        'is_current' => hash_equals((string) $row['session_hash'], $currentHash),
                    ], $rows),
                ]);
            }, 'auth');
        }

        if ($this->method() !== 'POST') {
            return $this->jsonError('Method not allowed.', 405);
        }

        return $this->dispatch(function (array $body, int $userId) {
            $action = (string) ($body['action'] ?? '');
            if ($action === 'revoke') {
                $sessionId = $this->inputInt($body, 'session_id');
                if ($sessionId <= 0) {
                    throw new ApiException('A valid session_id is required.', 400);
                }
                $sessionModel = new UserSessionModel();
                $row = $sessionModel->findForUser($sessionId, $userId);
                if (! $row) {
                    throw new ApiException('Session not found.', 404);
                }
                $isCurrent = hash_equals((string) $row['session_hash'], $this->auth->sessionHash());
                $sessionModel->builder()->where('id', (int) $row['id'])->set(['revoked_at' => date('Y-m-d H:i:s')])->update();
                if ($isCurrent) {
                    $this->auth->destroySession();
                }
                return $this->json([
                    'success' => true,
                    'message' => $isCurrent ? 'Current session signed out.' : 'Session signed out.',
                    'logged_out' => $isCurrent,
                ]);
            }
            if ($action === 'revoke_all') {
                $count = $this->auth->revokeUserSessions($userId, $this->auth->sessionHash());
                return $this->json(['success' => true, 'message' => 'All other sessions signed out.', 'revoked' => $count]);
            }
            throw new ApiException('Unknown action.', 400);
        }, 'auth');
    }
}
