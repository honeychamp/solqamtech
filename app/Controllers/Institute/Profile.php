<?php

namespace App\Controllers\Institute;

use App\Models\InstituteProfileModel;
use App\Models\InstituteUserModel;
use CodeIgniter\HTTP\RedirectResponse;

class Profile extends BaseInstituteController
{
    public function edit(): string
    {
        return $this->instituteView('profile/edit', ['title' => t('institute.profileTitle')]);
    }

    public function update(): RedirectResponse
    {
        $me = $this->me();
        if (! $me) {
            return redirect()->to(base_url('institute/login'));
        }

        $rules = [
            'name'          => 'required|min_length[2]|max_length[120]',
            'phone'         => 'permit_empty|max_length[40]',
            'headline'      => 'permit_empty|max_length[180]',
            'bio'           => 'permit_empty|max_length[2000]',
            'qualification' => 'permit_empty|max_length[2000]',
            'experience'    => 'permit_empty|max_length[2000]',
            'desks'         => 'permit_empty|max_length[240]',
            'portfolio_url' => 'permit_empty|max_length[240]',
            'interest'      => 'permit_empty|max_length[240]',
        ];
        if (($me['role'] ?? '') === 'instructor') {
            $rules['headline']      = 'required|min_length[8]|max_length[180]';
            $rules['bio']           = 'required|min_length[40]|max_length[2000]';
            $rules['qualification'] = 'required|min_length[12]|max_length[2000]';
            $rules['experience']    = 'required|min_length[12]|max_length[2000]';
            $rules['desks']         = 'required|min_length[4]|max_length[240]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to(base_url('institute/profile'))->withInput()->with('errors', $this->validator->getErrors());
        }

        model(InstituteUserModel::class)->update($me['id'], [
            'name' => trim((string) $this->request->getPost('name')),
        ]);

        $profiles = model(InstituteProfileModel::class);
        $payload  = [
            'user_id'        => (int) $me['id'],
            'phone'          => trim((string) $this->request->getPost('phone')),
            'headline'       => trim((string) $this->request->getPost('headline')),
            'bio'            => trim((string) $this->request->getPost('bio')),
            'qualification'  => trim((string) $this->request->getPost('qualification')),
            'experience'     => trim((string) $this->request->getPost('experience')),
            'desks'          => trim((string) $this->request->getPost('desks')),
            'portfolio_url'  => trim((string) $this->request->getPost('portfolio_url')),
            'interest'       => trim((string) $this->request->getPost('interest')),
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        if ($profiles->find($me['id'])) {
            $profiles->update($me['id'], $payload);
        } else {
            $profiles->insert($payload);
        }

        return redirect()->to(base_url('institute/profile'))->with('success', t('institute.profileSaved'));
    }
}
