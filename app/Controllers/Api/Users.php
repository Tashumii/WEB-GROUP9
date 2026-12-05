<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Libraries\TwoFactorAuth;
use App\Models\UserModel;
use App\Models\MembershipModel;

class Users extends ApiController
{
    private TwoFactorAuth $twoFactor;

    public function initController($request, $response, $logger)
    {
        parent::initController($request, $response, $logger);
        $this->twoFactor = new TwoFactorAuth();
    }
    public function index()
    {
        $method = $this->method();
        if (! in_array($method, ['GET', 'POST'], true)) {
            return $this->jsonError('Method not allowed.', 405);
        }

        return $this->dispatch(function (array $body, ?int $userId) use ($method) {
            $userId = (int) $userId;
            $selfServiceAction = $method === 'POST' && in_array((string) ($body['action'] ?? ''), ['change_password', 'update_email', 'two_factor_setup', 'two_factor_enable', 'two_factor_disable', 'two_factor_regenerate_recovery', 'two_factor_status', 'delete_account'], true);
            if ((int) (service('session')->get('must_change_password') ?? 0) === 1 && ! $selfServiceAction) {
                throw new ApiException('You must change your password before continuing.', 403);
            }
            if ($method === 'GET') {
                $businessId = $this->auth->activeBusinessId();
                $this->auth->requireRole($businessId, ['owner']);
                $membershipModel = new MembershipModel();
                $members = $membershipModel->membersForBusiness($businessId);
                return $this->json([
                    'success' => true,
                    'members' => array_map(static fn (array $member): array => [
                        'user_id' => (int) $member['user_id'],
                        'username' => $member['username'],
                        'role' => $member['role'],
                        'is_active' => (int) $member['is_active'],
                        'user_active' => (int) $member['user_active'],
                        'last_login_at' => $member['last_login_at'],
                        'created_at' => $member['created_at'],
                    ], $members),
                ]);
            }

            $action = (string) ($body['action'] ?? '');
            if ($action === 'change_password') {
                return $this->changePassword($body, $userId);
            }
            if ($action === 'update_email') {
                return $this->updateEmail($body, $userId);
            }
            if (str_starts_with($action, 'two_factor_')) {
                return $this->handleTwoFactor($action, $body, $userId);
            }
            if ($action === 'delete_account') {
                return $this->deleteAccount($body, $userId);
            }
            if ((int) (service('session')->get('must_change_password') ?? 0) === 1) {
                throw new ApiException('You must change your password before continuing.', 403);
            }
            $businessId = $this->auth->activeBusinessId();
            $this->auth->requireRole($businessId, ['owner']);

            return match ($action) {
                'create' => $this->createMember($body, $businessId, $userId),
                'update_role' => $this->updateRole($body, $businessId),
                'remove' => $this->removeMember($body, $businessId, $userId),
                'reset_password' => $this->resetMemberPassword($body, $businessId),
                default => throw new ApiException('Unknown action.', 400),
            };
        }, 'auth', true);
    }

    private function changePassword(array $body, int $userId)
    {
        $currentPassword = (string) ($body['current_password'] ?? '');
        $newPassword = (string) ($body['new_password'] ?? '');
        $confirmPassword = (string) ($body['confirm_password'] ?? '');
        $email = $this->inputString($body, 'email', 254);
        $twoFactorCode = (string) ($body['two_factor_code'] ?? '');
        $recoveryCode = (string) ($body['recovery_code'] ?? '');
        if ($currentPassword === '') {
            throw new ApiException('Current password is required.', 400);
        }
        if ($newPassword !== $confirmPassword) {
            throw new ApiException('New passwords do not match.', 400);
        }
        $username = (string) (service('session')->get('username') ?? '');
        if (($error = $this->validatePassword($newPassword, $username)) !== null) {
            throw new ApiException($error, 400);
        }
        if (($error = $this->validateEmail($email)) !== null) {
            throw new ApiException($error, 400);
        }
        $userModel = new UserModel();
        $row = $userModel->select('username, email, password_hash, two_factor_enabled, two_factor_secret, two_factor_recovery_codes, two_factor_last_used')->where('id', $userId)->first();
        if (! $row || ! password_verify($currentPassword, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }
        if (password_verify($newPassword, (string) $row['password_hash'])) {
            throw new ApiException('New password must be different from your current password.', 400);
        }

        // When the account has an email on file, re-enter it as a second
        // identity check. Accounts without one can add it from Settings.
        $accountEmail = trim((string) ($row['email'] ?? ''));
        if ($accountEmail !== '') {
            if ($email === '') {
                throw new ApiException('Enter your account email to confirm this change.', 400);
            }
            if (strcasecmp($email, $accountEmail) !== 0) {
                throw new ApiException('The email address does not match this account.', 400);
            }
        }

        // Two-factor check (if enabled).
        $this->db->transBegin();
        try {
        if ((int) ($row['two_factor_enabled'] ?? 0) === 1) {
            if ($this->auth->isTwoFactorActionRateLimited($userId)) {
                $this->db->transRollback();
                throw new ApiException('Too many two-factor attempts. Please try again in 15 minutes.', 429);
            }
            $valid2fa = false;
            $updatedRecoveryCodes = null;
            $newLastUsed = null;
            $codeInput = $recoveryCode !== '' ? $recoveryCode : $twoFactorCode;
            if ($recoveryCode !== '' || ($twoFactorCode !== '' && ! preg_match('/^\d{6}$/', $twoFactorCode))) {
                $hashes = json_decode((string) ($row['two_factor_recovery_codes'] ?? '[]'), true);
                if (! is_array($hashes)) {
                    $hashes = [];
                }
                $index = $this->twoFactor->verifyRecoveryCode($codeInput, $hashes);
                if ($index >= 0) {
                    $valid2fa = true;
                    array_splice($hashes, $index, 1);
                    $updatedRecoveryCodes = $hashes;
                }
            }
            if (! $valid2fa) {
                try {
                    $secret = $this->twoFactor->decryptSecret((string) $row['two_factor_secret']);
                } catch (\Throwable $e) {
                    throw new ApiException('Two-factor configuration error. Contact an administrator.', 500);
                }
                $lastUsed = $row['two_factor_last_used'] !== null ? (int) $row['two_factor_last_used'] : null;
                $timestamp = $this->twoFactor->verifyCode($secret, $twoFactorCode, $lastUsed);
                if ($timestamp !== false) {
                    $valid2fa = true;
                    $newLastUsed = (int) $timestamp;
                }
            }
            if (! $valid2fa) {
                $this->auth->recordTwoFactorActionFailure($userId);
                throw new ApiException('Invalid two-factor authentication code.', 400);
            }
            if ($newLastUsed !== null) {
                $this->db->table('users')->where('id', $userId)->update(['two_factor_last_used' => $newLastUsed]);
            }
            if ($updatedRecoveryCodes !== null) {
                $this->db->table('users')->where('id', $userId)->update(['two_factor_recovery_codes' => json_encode(array_values($updatedRecoveryCodes))]);
            }
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->table('users')->where('id', $userId)->update([
            'password_hash' => $newHash,
            'must_change_password' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
        $this->auth->revokeUserSessions($userId, $this->auth->sessionHash());
        $previousHash = $this->auth->sessionHash();
        service('session')->set([
            'must_change_password' => 0,
            'auth_fingerprint' => hash('sha256', $newHash),
        ]);
        service('session')->regenerate(true);
        $this->auth->touchSession();
        $this->auth->registerPersistentSession($userId);
        $this->auth->revokeSessionHash($previousHash);
        $this->auth->rotateCsrfToken();
        return $this->json([
            'success' => true,
            'message' => 'Password updated. Your other devices have been signed out.',
            'csrf_token' => $this->auth->csrfToken(),
        ]);
    }

    private function updateEmail(array $body, int $userId)
    {
        $email = $this->inputString($body, 'email', 254);
        $currentPassword = (string) ($body['current_password'] ?? '');
        $twoFactorCode = (string) ($body['two_factor_code'] ?? '');
        $recoveryCode = (string) ($body['recovery_code'] ?? '');

        if (($error = $this->validateEmail($email)) !== null) {
            throw new ApiException($error, 400);
        }
        if ($currentPassword === '') {
            throw new ApiException('Current password is required.', 400);
        }

        $userModel = new UserModel();
        $row = $userModel->select('password_hash, two_factor_enabled, two_factor_secret, two_factor_recovery_codes, two_factor_last_used')->where('id', $userId)->first();
        if (! $row || ! password_verify($currentPassword, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }

        if ((int) ($row['two_factor_enabled'] ?? 0) === 1) {
            if ($this->auth->isTwoFactorActionRateLimited($userId)) {
                throw new ApiException('Too many two-factor attempts. Please try again in 15 minutes.', 429);
            }
            $valid2fa = false;
            $updatedRecoveryCodes = null;
            $newLastUsed = null;
            $codeInput = $recoveryCode !== '' ? $recoveryCode : $twoFactorCode;
            if ($recoveryCode !== '' || ($twoFactorCode !== '' && ! preg_match('/^\d{6}$/', $twoFactorCode))) {
                $hashes = json_decode((string) ($row['two_factor_recovery_codes'] ?? '[]'), true);
                if (! is_array($hashes)) {
                    $hashes = [];
                }
                $index = $this->twoFactor->verifyRecoveryCode($codeInput, $hashes);
                if ($index >= 0) {
                    $valid2fa = true;
                    array_splice($hashes, $index, 1);
                    $updatedRecoveryCodes = $hashes;
                }
            }
            if (! $valid2fa) {
                try {
                    $secret = $this->twoFactor->decryptSecret((string) $row['two_factor_secret']);
                } catch (\Throwable $e) {
                    throw new ApiException('Two-factor configuration error. Contact an administrator.', 500);
                }
                $lastUsed = $row['two_factor_last_used'] !== null ? (int) $row['two_factor_last_used'] : null;
                $timestamp = $this->twoFactor->verifyCode($secret, $twoFactorCode, $lastUsed);
                if ($timestamp !== false) {
                    $valid2fa = true;
                    $newLastUsed = (int) $timestamp;
                }
            }
            if (! $valid2fa) {
                $this->auth->recordTwoFactorActionFailure($userId);
                throw new ApiException('Invalid two-factor authentication code.', 400);
            }
            if ($newLastUsed !== null) {
                $this->db->table('users')->where('id', $userId)->update(['two_factor_last_used' => $newLastUsed]);
            }
            if ($updatedRecoveryCodes !== null) {
                $this->db->table('users')->where('id', $userId)->update(['two_factor_recovery_codes' => json_encode(array_values($updatedRecoveryCodes))]);
            }
        }

        $storedEmail = $email === '' ? null : $email;
        if ($storedEmail !== null
            && $this->db->table('users')->where('email', $storedEmail)->where('id !=', $userId)->countAllResults() > 0) {
            throw new ApiException('That email address is already registered.', 409);
        }

        try {
            $this->db->table('users')->where('id', $userId)->update([
                'email' => $storedEmail,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            if ((string) $e->getCode() === '23000') {
                throw new ApiException('That email address is already registered.', 409);
            }
            throw $e;
        }

        return $this->json([
            'success' => true,
            'message' => $storedEmail === null ? 'Email removed.' : 'Email updated.',
            'email' => (string) ($storedEmail ?? ''),
        ]);
    }

    /**
     * Permanently delete the caller's own account. Requires current password
     * and, when 2FA is enabled, a valid TOTP or recovery code (rate-limited).
     */
    private function deleteAccount(array $body, int $userId)
    {
        $currentPassword = (string) ($body['current_password'] ?? '');
        $twoFactorCode = (string) ($body['two_factor_code'] ?? '');
        $recoveryCode = (string) ($body['recovery_code'] ?? '');

        if ($currentPassword === '') {
            throw new ApiException('Current password is required.', 400);
        }

        $userModel = new UserModel();
        $row = $userModel->select('id, username, password_hash, two_factor_enabled, two_factor_secret, two_factor_recovery_codes, two_factor_last_used')
            ->where('id', $userId)->first();
        if (! $row || ! password_verify($currentPassword, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }

        // Two-factor check (if enabled), same guarantees as other sensitive actions.
        if ((int) ($row['two_factor_enabled'] ?? 0) === 1) {
            if ($this->auth->isTwoFactorActionRateLimited($userId)) {
                throw new ApiException('Too many two-factor attempts. Please try again in 15 minutes.', 429);
            }
            $valid2fa = false;
            $codeInput = $recoveryCode !== '' ? $recoveryCode : $twoFactorCode;
            if ($recoveryCode !== '' || ($twoFactorCode !== '' && ! preg_match('/^\d{6}$/', $twoFactorCode))) {
                $hashes = json_decode((string) ($row['two_factor_recovery_codes'] ?? '[]'), true);
                if (! is_array($hashes)) {
                    $hashes = [];
                }
                if ($this->twoFactor->verifyRecoveryCode($codeInput, $hashes) >= 0) {
                    $valid2fa = true;
                }
            }
            if (! $valid2fa) {
                try {
                    $secret = $this->twoFactor->decryptSecret((string) $row['two_factor_secret']);
                } catch (\Throwable $e) {
                    throw new ApiException('Two-factor configuration error. Contact an administrator.', 500);
                }
                $lastUsed = $row['two_factor_last_used'] !== null ? (int) $row['two_factor_last_used'] : null;
                if ($this->twoFactor->verifyCode($secret, $twoFactorCode, $lastUsed) !== false) {
                    $valid2fa = true;
                }
            }
            if (! $valid2fa) {
                $this->auth->recordTwoFactorActionFailure($userId);
                throw new ApiException('Invalid two-factor authentication code.', 400);
            }
        }

        // ---- Business ownership / membership safety ----
        $memberships = $this->db->table('memberships')
            ->where('user_id', $userId)
            ->where('is_active', 1)
            ->get()->getResultArray();

        $deleteBusinessIds = [];
        foreach ($memberships as $membership) {
            if (($membership['role'] ?? '') !== 'owner') {
                continue;
            }
            $businessId = (int) $membership['business_id'];

            $otherMembers = $this->db->table('memberships')
                ->where('business_id', $businessId)
                ->where('user_id !=', $userId)
                ->where('is_active', 1)
                ->countAllResults();

            if ($otherMembers === 0) {
                // Sole member owner -> delete this personal business (cascades its data).
                $deleteBusinessIds[] = $businessId;
                continue;
            }

            $otherOwners = $this->db->table('memberships')
                ->where('business_id', $businessId)
                ->where('user_id !=', $userId)
                ->where('role', 'owner')
                ->where('is_active', 1)
                ->countAllResults();

            if ($otherOwners === 0) {
                throw new ApiException('You are the only owner of a business that has other members. Transfer ownership or remove the other members before deleting your account.', 403);
            }
        }

        $this->db->transBegin();
        try {
            foreach ($deleteBusinessIds as $businessId) {
                $this->db->table('businesses')->where('id', $businessId)->delete(); // ON DELETE CASCADE removes its sales/products/services/memberships
            }

            // Remove this user's memberships and null-out references (FKs would too, but be explicit).
            $this->db->table('memberships')->where('user_id', $userId)->delete();
            $this->db->table('memberships')->where('created_by', $userId)->update(['created_by' => null]);
            $this->db->table('sales')->where('recorded_by', $userId)->update(['recorded_by' => null]);

            // Sessions, persistent session rows, and per-user rate-limit keys.
            $this->db->table('user_sessions')->where('user_id', $userId)->delete();
            $this->db->table('rate_limits')->where('limit_key', '2fa:user:' . $userId)->delete();
            $this->db->table('rate_limits')->where('limit_key', '2fa:login:' . $userId)->delete();

            // The account itself.
            $this->db->table('users')->where('id', $userId)->delete();

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Account deletion transaction failed.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }

        $this->auth->destroySession();

        return $this->json([
            'success' => true,
            'message' => 'Your account has been permanently deleted.',
        ]);
    }

    private function handleTwoFactor(string $action, array $body, int $userId)
    {
        return match ($action) {
            'two_factor_status' => $this->twoFactorStatus($userId),
            'two_factor_setup' => $this->twoFactorSetup($body, $userId),
            'two_factor_enable' => $this->twoFactorEnable($body, $userId),
            'two_factor_disable' => $this->twoFactorDisable($body, $userId),
            'two_factor_regenerate_recovery' => $this->twoFactorRegenerateRecovery($body, $userId),
            default => throw new ApiException('Unknown action.', 400),
        };
    }

    private function twoFactorStatus(int $userId)
    {
        $userModel = new UserModel();
        $row = $userModel->select('two_factor_enabled, two_factor_recovery_codes, two_factor_confirmed_at')->where('id', $userId)->first();
        $codes = json_decode((string) ($row['two_factor_recovery_codes'] ?? '[]'), true);
        $remaining = is_array($codes) ? count($codes) : 0;
        return $this->json([
            'success' => true,
            'enabled' => (int) ($row['two_factor_enabled'] ?? 0) === 1,
            'recovery_codes_remaining' => $remaining,
            'confirmed_at' => $row['two_factor_confirmed_at'] ?? null,
        ]);
    }

    private function twoFactorSetup(array $body, int $userId)
    {
        $password = (string) ($body['current_password'] ?? $body['password'] ?? '');
        $userModel = new UserModel();
        $row = $userModel->select('username, password_hash, two_factor_enabled')->where('id', $userId)->first();
        if (! $row || ! password_verify($password, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }
        if ((int) ($row['two_factor_enabled'] ?? 0) === 1) {
            throw new ApiException('Two-factor authentication is already enabled.', 400);
        }

        $session = service('session');
        $secret = $this->twoFactor->generateSecret();
        $session->set([
            'pending_2fa_secret' => $secret,
            'pending_2fa_secret_expires' => time() + 300,
            'pending_2fa_secret_user' => $userId,
        ]);
        $holder = (string) ($row['username'] ?? 'user');
        $otpAuthUrl = $this->twoFactor->getOtpAuthUrl('Sales Tracker', $holder, $secret);
        $qrSvg = $this->twoFactor->getQRCodeSvg($otpAuthUrl);
        return $this->json([
            'success' => true,
            'secret' => $secret,
            'otpauth_url' => $otpAuthUrl,
            'qr_svg' => $qrSvg,
        ]);
    }

    private function twoFactorEnable(array $body, int $userId)
    {
        $password = (string) ($body['current_password'] ?? $body['password'] ?? '');
        $code = (string) ($body['code'] ?? '');
        $userModel = new UserModel();
        $row = $userModel->select('password_hash, two_factor_enabled')->where('id', $userId)->first();
        if (! $row || ! password_verify($password, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }
        if ((int) ($row['two_factor_enabled'] ?? 0) === 1) {
            throw new ApiException('Two-factor authentication is already enabled.', 400);
        }
        if ($this->auth->isTwoFactorActionRateLimited($userId)) {
            throw new ApiException('Too many two-factor attempts. Please try again in 15 minutes.', 429);
        }

        $session = service('session');
        if ((int) ($session->get('pending_2fa_secret_user') ?? 0) !== $userId) {
            throw new ApiException('Start setup again before verifying.', 400);
        }
        if ((int) ($session->get('pending_2fa_secret_expires') ?? 0) < time()) {
            $session->remove(['pending_2fa_secret', 'pending_2fa_secret_expires', 'pending_2fa_secret_user']);
            throw new ApiException('Setup expired. Please start again.', 400);
        }
        $secret = (string) $session->get('pending_2fa_secret');
        if ($this->twoFactor->verifyCode($secret, $code) === false) {
            $this->auth->recordTwoFactorActionFailure($userId);
            throw new ApiException('Invalid authentication code.', 400);
        }
        $recoveryCodes = $this->twoFactor->generateRecoveryCodes();
        $hashed = array_map([$this->twoFactor, 'hashRecoveryCode'], $recoveryCodes);
        $this->db->table('users')->where('id', $userId)->update([
            'two_factor_secret' => $this->twoFactor->encryptSecret($secret),
            'two_factor_enabled' => 1,
            'two_factor_recovery_codes' => json_encode(array_values($hashed)),
            'two_factor_last_used' => null,
            'two_factor_confirmed_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $session->remove(['pending_2fa_secret', 'pending_2fa_secret_expires', 'pending_2fa_secret_user']);
        return $this->json([
            'success' => true,
            'message' => 'Two-factor authentication enabled.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    private function twoFactorDisable(array $body, int $userId)
    {
        $password = (string) ($body['password'] ?? '');
        $code = (string) ($body['code'] ?? '');
        $userModel = new UserModel();
        $row = $userModel->select('password_hash, two_factor_enabled, two_factor_secret, two_factor_last_used')->where('id', $userId)->first();
        if (! $row || ! password_verify($password, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }
        if ((int) ($row['two_factor_enabled'] ?? 0) !== 1) {
            throw new ApiException('Two-factor authentication is not enabled.', 400);
        }
        if ($this->auth->isTwoFactorActionRateLimited($userId)) {
            throw new ApiException('Too many two-factor attempts. Please try again in 15 minutes.', 429);
        }
        try {
            $secret = $this->twoFactor->decryptSecret((string) $row['two_factor_secret']);
        } catch (\Throwable $e) {
            throw new ApiException('Two-factor configuration error. Contact an administrator.', 500);
        }
        $lastUsed = $row['two_factor_last_used'] !== null ? (int) $row['two_factor_last_used'] : null;
        if ($this->twoFactor->verifyCode($secret, $code, $lastUsed) === false) {
            $this->auth->recordTwoFactorActionFailure($userId);
            throw new ApiException('Invalid authentication code.', 400);
        }
        $this->db->table('users')->where('id', $userId)->update([
            'two_factor_secret' => null,
            'two_factor_enabled' => 0,
            'two_factor_recovery_codes' => null,
            'two_factor_last_used' => null,
            'two_factor_confirmed_at' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->json(['success' => true, 'message' => 'Two-factor authentication disabled.']);
    }

    private function twoFactorRegenerateRecovery(array $body, int $userId)
    {
        $password = (string) ($body['password'] ?? '');
        $code = (string) ($body['code'] ?? '');
        $userModel = new UserModel();
        $row = $userModel->select('password_hash, two_factor_enabled, two_factor_secret, two_factor_last_used')->where('id', $userId)->first();
        if (! $row || ! password_verify($password, (string) $row['password_hash'])) {
            throw new ApiException('Current password is incorrect.', 400);
        }
        if ((int) ($row['two_factor_enabled'] ?? 0) !== 1) {
            throw new ApiException('Two-factor authentication is not enabled.', 400);
        }
        if ($this->auth->isTwoFactorActionRateLimited($userId)) {
            throw new ApiException('Too many two-factor attempts. Please try again in 15 minutes.', 429);
        }
        try {
            $secret = $this->twoFactor->decryptSecret((string) $row['two_factor_secret']);
        } catch (\Throwable $e) {
            throw new ApiException('Two-factor configuration error. Contact an administrator.', 500);
        }
        $lastUsed = $row['two_factor_last_used'] !== null ? (int) $row['two_factor_last_used'] : null;
        if ($this->twoFactor->verifyCode($secret, $code, $lastUsed) === false) {
            $this->auth->recordTwoFactorActionFailure($userId);
            throw new ApiException('Invalid authentication code.', 400);
        }
        $recoveryCodes = $this->twoFactor->generateRecoveryCodes();
        $hashed = array_map([$this->twoFactor, 'hashRecoveryCode'], $recoveryCodes);
        $this->db->table('users')->where('id', $userId)->update([
            'two_factor_recovery_codes' => json_encode(array_values($hashed)),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->json([
            'success' => true,
            'message' => 'Recovery codes regenerated.',
            'recovery_codes' => $recoveryCodes,
        ]);
    }

    private function createMember(array $body, int $businessId, int $ownerId)
    {        $username = $this->inputString($body, 'username', 50);
        $password = (string) ($body['password'] ?? '');
        $confirmPassword = (string) ($body['confirm_password'] ?? '');
        $role = $this->inputString($body, 'role', 20);
        if (($error = $this->validateUsername($username)) !== null) {
            throw new ApiException($error, 400);
        }
        if (! in_array($role, ['admin', 'staff'], true)) {
            throw new ApiException('Role must be admin or staff.', 400);
        }
        if ($password !== $confirmPassword) {
            throw new ApiException('Passwords do not match.', 400);
        }
        if (($error = $this->validatePassword($password, $username)) !== null) {
            throw new ApiException($error, 400);
        }

        $existing = $this->db->table('users')->where('username', $username)->get()->getRowArray();
        if ($existing) {
            throw new ApiException('Username already taken.', 409);
        }

        $this->db->transBegin();
        try {
            $this->db->table('users')->insert([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'is_active' => 1,
            ]);
            $newUserId = (int) $this->db->insertID();
            $this->db->table('memberships')->insert([
                'user_id' => $newUserId, 'business_id' => $businessId,
                'role' => $role, 'created_by' => $ownerId,
            ]);
            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Unable to add team member.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            if ((string) $e->getCode() === '23000') {
                throw new ApiException('Username already taken.', 409);
            }
            throw $e;
        }
        return $this->json(['success' => true, 'message' => 'Team member created.', 'user_id' => $newUserId], 201);
    }

    private function updateRole(array $body, int $businessId)
    {
        $targetUserId = $this->inputInt($body, 'user_id');
        $role = $this->inputString($body, 'role', 20);
        if ($targetUserId <= 0 || ! in_array($role, ['admin', 'staff'], true)) {
            throw new ApiException('A valid user and role are required.', 400);
        }
        $member = $this->teamMember($businessId, $targetUserId);
        if (! $member || (int) $member['is_active'] !== 1) {
            throw new ApiException('Team member not found.', 404);
        }
        if ($member['role'] === 'owner') {
            throw new ApiException('The business owner role cannot be changed.', 403);
        }
        $this->db->table('memberships')->where('id', (int) $member['membership_id'])->update(['role' => $role]);
        return $this->json(['success' => true, 'message' => 'Role updated.']);
    }

    private function removeMember(array $body, int $businessId, int $ownerId)
    {
        $targetUserId = $this->inputInt($body, 'user_id');
        if ($targetUserId <= 0) {
            throw new ApiException('A valid user_id is required.', 400);
        }
        if ($targetUserId === $ownerId) {
            throw new ApiException('You cannot remove yourself from the business.', 400);
        }
        $member = $this->teamMember($businessId, $targetUserId);
        if (! $member || (int) $member['is_active'] !== 1) {
            throw new ApiException('Team member not found.', 404);
        }
        if ($member['role'] === 'owner') {
            throw new ApiException('The business owner cannot be removed.', 403);
        }
        $this->db->table('memberships')->where('id', (int) $member['membership_id'])->update(['is_active' => 0]);
        $remaining = $this->db->table('memberships')->where(['user_id' => $targetUserId, 'is_active' => 1])->countAllResults();
        if ($remaining === 0) {
            $this->auth->revokeUserSessions($targetUserId);
        }
        return $this->json(['success' => true, 'message' => 'Team member removed.']);
    }

    private function resetMemberPassword(array $body, int $businessId)
    {
        $targetUserId = $this->inputInt($body, 'user_id');
        $newPassword = (string) ($body['new_password'] ?? '');
        $confirmPassword = (string) ($body['confirm_password'] ?? '');
        if ($targetUserId <= 0) {
            throw new ApiException('A valid user_id is required.', 400);
        }
        if ($newPassword !== $confirmPassword) {
            throw new ApiException('Passwords do not match.', 400);
        }
        $member = $this->teamMember($businessId, $targetUserId);
        if (! $member || (int) $member['is_active'] !== 1) {
            throw new ApiException('Team member not found.', 404);
        }
        if ($member['role'] === 'owner') {
            throw new ApiException('Owner passwords cannot be reset from team management.', 403);
        }
        if (($error = $this->validatePassword($newPassword, (string) $member['username'])) !== null) {
            throw new ApiException($error, 400);
        }
        $membershipCount = $this->db->table('memberships')->where(['user_id' => $targetUserId, 'is_active' => 1])->countAllResults();
        if ($membershipCount > 1) {
            throw new ApiException('This account belongs to multiple businesses. The member must change their own password.', 409);
        }
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->table('users')->where('id', $targetUserId)->update([
            'password_hash' => $hash,
            'must_change_password' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->auth->revokeUserSessions($targetUserId);
        return $this->json(['success' => true, 'message' => 'Password reset. The member must change it after signing in.']);
    }

    private function teamMember(int $businessId, int $userId): ?array
    {
        return (new MembershipModel())->teamMember($businessId, $userId);
    }
}
