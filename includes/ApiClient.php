<?php
declare(strict_types=1);

final class ApiClient
{
    private string $v2;
    private string $v1;
    private string $v1Token;

    public function __construct()
    {
        $this->v2 = rtrim(getenv('API_V2_BASE') ?: 'https://bridge.uinssc.ac.id/api/v2', '/');
        $this->v1 = rtrim(getenv('API_V1_BASE') ?: 'https://bridge.uinssc.ac.id/api', '/');
        $this->v1Token = (string) (getenv('API_V1_TOKEN') ?: ($_ENV['API_V1_TOKEN'] ?? ''));
    }

    public function login(string $username, string $password): array
    {
        return $this->request('POST', $this->v2 . '/portal/login', [
            'username' => $username,
            'password' => $password,
        ], false);
    }

    public function profile(string $token): array
    {
        return $this->request('GET', $this->v2 . '/profil', null, true, $token);
    }

    public function logout(string $token): array
    {
        return $this->request('POST', $this->v2 . '/logout', [], true, $token);
    }

    public function faculties(): array
    {
        return $this->request('GET', $this->v1 . '/fakultas', null, true, $this->v1Token);
    }

    public function studyPrograms(?string $facultyCode = null): array
    {
        $path = '/program_studi' . ($facultyCode !== null && $facultyCode !== '' ? '/' . rawurlencode($facultyCode) : '');
        return $this->request('GET', $this->v1 . $path, null, true, $this->v1Token);
    }

    public function khs(string $nim, string $semester): array
    {
        return $this->request('GET', $this->v1 . '/akademik/transkrip?' . http_build_query([
            'nim' => $nim,
            'semester' => $semester,
        ]), null, true, $this->v1Token);
    }

    private function request(string $method, string $url, ?array $body = null, bool $auth = true, ?string $token = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('Ekstensi PHP cURL belum aktif. Aktifkan extension=curl pada php.ini.');
        }
        $headers = ['Accept: application/json'];
        if ($auth && $token)
            $headers[] = 'Authorization: Bearer ' . $token;
        if ($body !== null)
            $headers[] = 'Content-Type: application/json';

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Gagal menginisialisasi koneksi cURL ke API kampus.');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($body !== null)
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        unset($ch);

        if ($raw === false)
            throw new RuntimeException('Tidak dapat menghubungi API kampus: ' . $error);
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Respons API tidak berupa JSON (HTTP ' . $status . ').');
        }
        if ($status >= 400 || (($decoded['status'] ?? true) === false)) {
            $message = $decoded['message'] ?? ('API mengembalikan HTTP ' . $status);
            throw new RuntimeException((string) $message);
        }
        return $decoded;
    }
}
