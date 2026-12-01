<?php
declare(strict_types=1);

final class ApiClient
{
    private string $v2;
    private string $v1;
    private string $v1Token;

    public function __construct()
    {
        $v2Base = function_exists('envValue')
            ? envValue('API_V2_BASE', 'https://bridge.uinssc.ac.id/api/v2')
            : (trim((string) (getenv('API_V2_BASE') ?: ($_ENV['API_V2_BASE'] ?? ''))) ?: 'https://bridge.uinssc.ac.id/api/v2');
        $v1Base = function_exists('envValue')
            ? envValue('API_V1_BASE', 'https://bridge.uinssc.ac.id/api')
            : (trim((string) (getenv('API_V1_BASE') ?: ($_ENV['API_V1_BASE'] ?? ''))) ?: 'https://bridge.uinssc.ac.id/api');
        $v1Token = function_exists('envValue')
            ? envValue('API_V1_TOKEN', '')
            : trim((string) (getenv('API_V1_TOKEN') ?: ($_ENV['API_V1_TOKEN'] ?? '')));

        $this->v2 = rtrim($v2Base, '/');
        $this->v1 = rtrim($v1Base, '/');
        $this->v1Token = $v1Token;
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
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($body !== null) {
            $encodedBody = json_encode($body);
            if ($encodedBody === false) {
                unset($ch);
                throw new RuntimeException('Gagal mengenkode payload permintaan ke API kampus.', 400);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $encodedBody);
        }
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        unset($ch);

        if ($raw === false) {
            throw new RuntimeException('Tidak dapat menghubungi API kampus (cURL #' . $errno . '): ' . $error, 502);
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Respons API tidak berupa JSON (HTTP ' . $status . ').', $status >= 400 ? $status : 502);
        }
        if ($status >= 400 || (($decoded['status'] ?? true) === false)) {
            $message = $decoded['message'] ?? ('API mengembalikan HTTP ' . $status);
            $errCode = $status >= 400 ? $status : 400;
            throw new RuntimeException((string) $message, $errCode);
        }
        return $decoded;
    }
}
