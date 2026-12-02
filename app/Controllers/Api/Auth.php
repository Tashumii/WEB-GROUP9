<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\UserModel;

class Auth extends ApiController
{
    public function index()
    {
        return $this->dispatch(function (array $body, ?int $requestUserId) {
            $userId = $this->auth->currentUserId();
            if ($userId === null) {
                return $this->json(['authenticated' => false, 'user' => null]);
            }

            $userModel = new UserModel();
            $user = $userModel->select('id, username, email, is_active, must_change_password')->where('id', $userId)->first();
            if (! $user || (int) $user['is_active'] !== 1) {
                $this->auth->destroySession();
                return $this->json(['authenticated' => false, 'user' => null]);
            }

            $memberships = $this->auth->memberships($userId);
            $activeBusinessId = (int) (service('session')->get('business_id') ?? 0);
            $activeRole = null;
            foreach ($memberships as $membership) {
                if ($membership['business_id'] === $activeBusinessId) {
                    $activeRole = $membership['role'];
                    break;
                }
            }
            if ($activeRole === null && $memberships !== []) {
                $activeBusinessId = $memberships[0]['business_id'];
                $activeRole = $memberships[0]['role'];
                service('session')->set(['business_id' => $activeBusinessId, 'role' => $activeRole]);
            } elseif ($memberships === []) {
                $activeBusinessId = 0;
                service('session')->remove(['business_id', 'role']);
            }

            return $this->json([
                'authenticated' => true,
                'user' => [
                    'id' => (int) $user['id'],
                    'username' => $user['username'],
                    'email' => (string) ($user['email'] ?? ''),
                    'must_change_password' => (int) $user['must_change_password'],
                ],
                'active_business_id' => $activeBusinessId,
                'active_role' => $activeRole,
                'businesses' => $this->formatMemberships($memberships),
            ]);
        }, 'public', true);
    }

    public function action()
    {
        if ($this->method() !== 'POST') {
            return $this->jsonError('Method not allowed.', 405);
        }
        return $this->dispatch(function (array $body, ?int $userId) {
            $action = (string) ($body['action'] ?? '');
            if ($action === 'login') {
                return $this->login($body);
            }
            if ($action === 'register') {
                return $this->register($body);
            }
            if ($action === 'two_factor_verify') {
                return $this->twoFactorVerify($body);
            }
            $userId = $this->auth->requireUser();
            if ($action === 'logout') {
                $this->auth->logout();
                return $this->json(['success' => true, 'message' => 'Logged out successfully.']);
            }
            if ($action === 'switch_business') {
                $businessId = $this->inputInt($body, 'business_id');
                if ($businessId <= 0) {
                    throw new ApiException('A valid business_id is required.', 400);
                }
                if ((int) (service('session')->get('must_change_password') ?? 0) === 1) {
                    throw new ApiException('You must change your password before continuing.', 403);
                }
                $membership = $this->auth->switchBusiness($businessId);
                return $this->json([
                    'success' => true,
                    'active_business_id' => (int) $membership['business_id'],
                    'active_role' => $membership['role'],
                    'business' => ['id' => (int) $membership['business_id'], 'name' => $membership['business_name']],
                    'csrf_token' => $this->auth->csrfToken(),
                ]);
            }
            throw new ApiException('Unknown action.', 400);
        }, 'public', true);
    }

    private function login(array $body)
    {
        $username = $this->inputString($body, 'username', 50);
        $password = (string) ($body['password'] ?? '');
        if ($username === '' || $password === '') {
            throw new ApiException('Username and password are required.', 400);
        }
        if ($this->auth->isLoginRateLimited($username)) {
            throw new ApiException('Too many login attempts. Please try again in 15 minutes.', 429);
        }
        try {
            $result = $this->auth->authenticate($username, $password);
        } catch (ApiException $e) {
            $this->auth->recordAuthAttempt('login', $username, false);
            throw $e;
        }

        if (! empty($result['two_factor_pending'])) {
            // Password is correct but the account has two-factor enabled: challenge instead of establishing a session.
            return $this->json([
                'success' => true,
                'message' => 'Two-factor authentication required. Enter your code to continue.',
                'two_factor_required' => true,
                'two_factor_enabled' => true,
                'user' => [
                    'id' => (int) $result['user']['id'],
                    'username' => $result['user']['username'],
                    'email' => (string) ($result['user']['email'] ?? ''),
                    'must_change_password' => (int) ($result['user']['must_change_password'] ?? 0),
                ],
                'active_business_id' => (int) (service('session')->get('business_id') ?? 0),
                'active_role' => service('session')->get('role'),
                'businesses' => $this->formatMemberships($result['memberships']),
                'csrf_token' => $this->auth->csrfToken(),
            ]);
        }

        $this->auth->recordAuthAttempt('login', $username, true);
        $this->auth->establishUserSession($result['user'], $result['memberships']);
        return $this->json([
            'success' => true,
            'message' => 'Login successful.',
            'user' => [
                'id' => (int) $result['user']['id'],
                'username' => $result['user']['username'],
                'email' => (string) ($result['user']['email'] ?? ''),
                'must_change_password' => (int) ($result['user']['must_change_password'] ?? 0),
            ],
            'active_business_id' => (int) (service('session')->get('business_id') ?? 0),
            'active_role' => service('session')->get('role'),
            'businesses' => $this->formatMemberships($result['memberships']),
            'csrf_token' => $this->auth->csrfToken(),
        ]);
    }

    private function twoFactorVerify(array $body)
    {
        $username = $this->inputString($body, 'username', 50);
        $recoveryCode = (string) ($body['recovery_code'] ?? '');
        $totpCode = (string) ($body['code'] ?? '');
        if ($username === '' || ($recoveryCode === '' && $totpCode === '')) {
            throw new ApiException('A two-factor code or recovery code is required.', 400);
        }

        $result = $this->auth->completeLoginTwoFactor($username, $recoveryCode, $totpCode);
        $userId = (int) $result['user']['id'];

        $this->auth->recordAuthAttempt('login', $username, true);
        $this->auth->revokeUserSessions($userId, $this->auth->sessionHash());
        $this->auth->establishUserSession($result['user'], $result['memberships']);
        return $this->json([
            'success' => true,
            'message' => 'Login successful.',
            'user' => [
                'id' => (int) $result['user']['id'],
                'username' => $result['user']['username'],
                'email' => (string) ($result['user']['email'] ?? ''),
                'must_change_password' => (int) ($result['user']['must_change_password'] ?? 0),
            ],
            'active_business_id' => (int) (service('session')->get('business_id') ?? 0),
            'active_role' => service('session')->get('role'),
            'businesses' => $this->formatMemberships($result['memberships']),
            'csrf_token' => $this->auth->csrfToken(),
        ]);
    }

    private function register(array $body)
    {
        $username = $this->inputString($body, 'username', 50);
        $email = $this->inputString($body, 'email', 254);
        $password = (string) ($body['password'] ?? '');
        $confirmPassword = (string) ($body['confirm_password'] ?? '');
        if (($error = $this->validateUsername($username)) !== null) {
            throw new ApiException($error, 400);
        }
        if (($error = $this->validateEmail($email)) !== null) {
            throw new ApiException($error, 400);
        }
        if ($password !== $confirmPassword) {
            throw new ApiException('Passwords do not match.', 400);
        }
        if (($error = $this->validatePassword($password, $username)) !== null) {
            throw new ApiException($error, 400);
        }
        if ($this->auth->isRegisterRateLimited()) {
            throw new ApiException('Too many accounts created from this location. Please try again later.', 429);
        }

        $userModel = new UserModel();
        if ($userModel->where('username', $username)->countAllResults() > 0) {
            $this->auth->recordAuthAttempt('register', $username, false);
            throw new ApiException('Username already taken.', 409);
        }
        if ($email !== '' && $userModel->where('email', $email)->countAllResults() > 0) {
            $this->auth->recordAuthAttempt('register', $username, false);
            throw new ApiException('That email address is already registered.', 409);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $userModel->insert([
                'username' => $username,
                'email' => $email !== '' ? $email : null,
                'password_hash' => $hash,
                'is_active' => 1,
            ]);
        } catch (\Throwable $e) {
            if ((string) $e->getCode() === '23000') {
                $this->auth->recordAuthAttempt('register', $username, false);
                if (stripos($e->getMessage(), 'email') !== false) {
                    throw new ApiException('That email address is already registered.', 409);
                }
                throw new ApiException('Username already taken.', 409);
            }
            throw $e;
        }
        $newUserId = (int) $userModel->getInsertID();
        $this->auth->recordAuthAttempt('register', $username, true);
        $this->auth->establishUserSession([
            'id' => $newUserId,
            'username' => $username,
            'must_change_password' => 0,
            'password_hash' => $hash,
        ], []);

        return $this->json([
            'success' => true,
            'message' => 'Account created. Create your first business to continue.',
            'user' => ['id' => $newUserId, 'username' => $username, 'email' => $email, 'must_change_password' => 0],
            'active_business_id' => 0,
            'active_role' => null,
            'businesses' => [],
            'csrf_token' => $this->auth->csrfToken(),
        ], 201);
    }

    private function formatMemberships(array $memberships): array
    {
        return array_map(static fn (array $membership): array => [
            'id' => (int) $membership['business_id'],
            'name' => $membership['business_name'],
            'role' => $membership['role'],
        ], $memberships);
    }
}
