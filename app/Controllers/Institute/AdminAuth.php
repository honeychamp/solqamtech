<?php

namespace App\Controllers\Institute;

use App\Models\InstituteUserModel;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Institute;

class AdminAuth extends BaseInstituteController
{
    public function entry(): string|RedirectResponse
    {
        $me = $this->me();
        if (is_array($me) && ($me['role'] ?? '') === 'admin' && ($me['status'] ?? '') === 'active') {
            $desk = new Admin();
            $desk->initController($this->request, $this->response, $this->logger);

            return $desk->home();
        }

        return $this->loginView();
    }

    public function login(): string|RedirectResponse
    {
        $me = $this->me();
        if ($me) {
            if (($me['role'] ?? '') === 'admin' && ($me['status'] ?? '') === 'active') {
                return redirect()->to(admin_url());
            }

            return redirect()->to(base_url('institute/dashboard'));
        }

        return $this->loginView();
    }

    public function attempt(): RedirectResponse
    {
        if (! $this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[8]',
        ])) {
            return redirect()->to(admin_url('login'))->withInput()->with('errors', $this->validator->getErrors());
        }

        $email = strtolower((string) $this->request->getPost('email'));
        $ip    = $this->request->getIPAddress();
        $key   = 'inst_admin_login_' . md5($ip . '|' . $email);
        $hits  = (int) cache()->get($key);
        $cfg   = config(Institute::class);

        if ($hits >= $cfg->loginMaxAttempts) {
            return redirect()->to(admin_url('login'))->with('errors', ['auth' => t('institute.locked')]);
        }

        $users = model(InstituteUserModel::class);
        $user  = $users->findByEmail($email);
        $ok    = is_array($user) && password_verify((string) $this->request->getPost('password'), $user['password_hash']);

        if (! $ok) {
            cache()->save($key, $hits + 1, $cfg->loginWindowSeconds);

            return redirect()->to(admin_url('login'))->withInput()->with('errors', ['auth' => t('institute.badLogin')]);
        }

        if (($user['role'] ?? '') !== 'admin') {
            return redirect()->to(base_url('institute/login'))->withInput()->with('errors', ['auth' => t('institute.useStudentLogin')]);
        }

        if (($user['status'] ?? '') !== 'active') {
            return redirect()->to(admin_url('login'))->with('errors', ['auth' => t('institute.accountInactive')]);
        }

        cache()->delete($key);
        session()->regenerate(true);
        session()->set([
            'institute_user_id' => (int) $user['id'],
            'institute_role'    => 'admin',
        ]);
        $users->update($user['id'], ['login_attempts' => 0, 'locked_until' => null]);

        return redirect()->to(admin_url());
    }

    public function logout(): RedirectResponse
    {
        session()->remove(['institute_user_id', 'institute_role']);
        session()->regenerate(true);

        return redirect()->to(admin_url())->with('success', t('institute.loggedOut'));
    }

    public function legacyHome(): RedirectResponse
    {
        return redirect()->to(admin_url());
    }

    public function legacy(string $path = ''): RedirectResponse
    {
        return redirect()->to(admin_url($path));
    }

    private function loginView(): string
    {
        return $this->instituteView('admin/login', [
            'title'       => t('institute.adminGate'),
            'description' => t('institute.adminLoginLede'),
        ]);
    }
}
