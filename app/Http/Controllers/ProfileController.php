<?php

namespace App\Http\Controllers;

use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\UsersServices;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    protected $service;
    protected $title = 'Profile';

    public function __construct()
    {
        $this->service = new UsersServices();
    }

    /**
     * Halaman profile milik user yang sedang login.
     */
    public function index()
    {
        $data['title'] = $this->title;
        $data['data']  = Auth::user();

        return view('pages.profile.index', $data);
    }

    /**
     * Update data profile: username, email, no. telepon, jenis kelamin, foto.
     */
    public function update(UpdateProfileRequest $request)
    {
        return $this->service->updateProfile($request);
    }

    /**
     * Ganti password: old_password, new_password, new_password_confirmation.
     */
    public function password(ChangePasswordRequest $request)
    {
        return $this->service->changePassword($request);
    }
}