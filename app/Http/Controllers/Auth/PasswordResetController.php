<?php

namespace App\Http\Controllers\Auth;

use App\Entities\User;
use Mova\Auth\Passwords\PasswordHasher;
use Mova\Http\Request;
use Mova\Http\Response;

class PasswordResetController
{
    protected const TOKEN_TTL = 3600;

    public function showForgotPassword(): Response
    {
        return Response::view('auth.passwords.email');
    }

    public function sendResetLink(Request $request): Response
    {
        $data = $request->validate([
            'email' => 'required|email|exists:users',
        ]);

        $db = app('db');
        $token = bin2hex(random_bytes(32));

        $db->execute("DELETE FROM password_reset_tokens WHERE email = ?", [$data['email']]);
        $db->execute(
            "INSERT INTO password_reset_tokens (email, token, created_at) VALUES (?, ?, ?)",
            [$data['email'], $token, date('Y-m-d H:i:s')]
        );

        $link = route('password.reset.form', ['token' => $token]);

        // TODO: kirim $link via email setelah mailer tersedia. Untuk dev,
        // tautan reset ditampilkan lewat flash message agar bisa diuji.
        $request->session()?->flash('status', 'Tautan reset password telah dibuat: ' . $link);

        return Response::redirect(route('password.request'));
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        return Response::view('auth.passwords.reset', ['token' => $token]);
    }

    public function resetPassword(Request $request): Response
    {
        $data = $request->validate([
            'email'    => 'required|email|exists:users',
            'password' => 'required|min:6|confirmed',
            'token'    => 'required',
        ]);

        $db = app('db');
        $record = $db->fetch(
            "SELECT * FROM password_reset_tokens WHERE email = ? ORDER BY created_at DESC",
            [$data['email']]
        );

        $tokenValid = $record && hash_equals((string) $record['token'], (string) $data['token']);
        $expired = $record && (time() - strtotime((string) $record['created_at']) > self::TOKEN_TTL);

        if (!$tokenValid || $expired) {
            $request->session()?->flash('status', 'Token reset tidak valid atau telah kedaluwarsa.');

            return Response::redirect(route('password.request'));
        }

        $user = (new User())->findByCredentials(['email' => $data['email']]);

        if (!$user) {
            $request->session()?->flash('status', 'Email tidak ditemukan.');

            return Response::redirect(route('password.request'));
        }

        $user->update($user->id, ['password' => PasswordHasher::hash($data['password'])]);

        $db->execute("DELETE FROM password_reset_tokens WHERE email = ?", [$data['email']]);

        $request->session()?->flash('status', 'Password berhasil direset. Silakan login.');

        return Response::redirect(route('login'));
    }
}