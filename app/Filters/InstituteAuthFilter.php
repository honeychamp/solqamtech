<?php

namespace App\Filters;

use App\Models\InstituteUserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class InstituteAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('site');
        $id = (int) session('institute_user_id');
        $roles = is_array($arguments) ? $arguments : [];
        $login = in_array('admin', $roles, true) && count($roles) === 1
            ? admin_url('login')
            : base_url('institute/login');

        if ($id < 1) {
            return redirect()->to($login);
        }

        $user = model(InstituteUserModel::class)->find($id);
        if (! is_array($user) || ($user['status'] ?? '') === 'blocked') {
            session()->remove(['institute_user_id', 'institute_role']);

            return redirect()->to($login)->with('errors', [
                'auth' => t('institute.accountInactive'),
            ]);
        }

        session()->set('institute_role', $user['role']);

        if (($user['status'] ?? '') === 'pending') {
            $here = (string) current_url();
            $ok   = str_contains($here, '/institute/dashboard')
                || str_contains($here, '/institute/profile')
                || str_contains($here, '/institute/logout');
            if (! $ok) {
                return redirect()->to(base_url('institute/dashboard'));
            }

            return null;
        }

        if (($user['status'] ?? '') !== 'active') {
            session()->remove(['institute_user_id', 'institute_role']);

            return redirect()->to($login)->with('errors', [
                'auth' => t('institute.accountInactive'),
            ]);
        }

        if ($roles !== [] && ! in_array($user['role'], $roles, true)) {
            if ($user['role'] === 'admin') {
                return redirect()->to(admin_url());
            }

            return redirect()->to(base_url('institute/dashboard'))->with('errors', [
                'auth' => t('institute.forbidden'),
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
