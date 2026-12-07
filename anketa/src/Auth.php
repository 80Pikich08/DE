<?php
declare(strict_types=1);

final class Auth
{
    public function __construct(private Database $db)
    {
    }

    public function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $query = $this->db->connection()->prepare(
            'SELECT u.id, u.login, u.full_name, u.phone, u.email, r.code AS role
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
        );
        $query->execute([$_SESSION['user_id']]);

        return $query->fetch() ?: null;
    }

    public function requireRole(string $role): array
    {
        $user = $this->user();
        if ($user === null) {
            redirect('login.php');
        }
        if ($user['role'] !== $role) {
            redirect($user['role'] === 'admin' ? 'admin.php' : 'dashboard.php');
        }

        return $user;
    }

    public function register(array $values, string $password): array
    {
        $errors = [];
        if (!preg_match('/\A[a-zA-Z0-9]{6,50}\z/', $values['login'])) {
            $errors['login'] = 'Введите от 6 до 50 латинских букв или цифр.';
        }
        if (mb_strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $errors['password'] = 'Введите не менее 8 символов и не более 72 байт.';
        }
        if (mb_strlen($values['full_name']) > 150
            || !preg_match('/\A\p{Cyrillic}+(?: +\p{Cyrillic}+)*\z/u', $values['full_name'])) {
            $errors['full_name'] = 'Введите ФИО кириллицей, разделяя слова пробелами.';
        }
        if (!preg_match('/\A8\([0-9]{3}\)[0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $values['phone'])) {
            $errors['phone'] = 'Введите телефон в формате 8(XXX)XXX-XX-XX.';
        }
        if (strlen($values['email']) > 255 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Введите корректный адрес электронной почты.';
        }
        if ($errors !== []) {
            return $errors;
        }

        try {
            $this->db->transaction(function (PDO $pdo) use ($values, $password): void {
                $query = $pdo->prepare(
                    'INSERT INTO users (role_id, login, password_hash, full_name, phone, email)
                     VALUES (2, ?, ?, ?, ?, ?)'
                );
                $query->execute([
                    $values['login'], password_hash($password, PASSWORD_DEFAULT),
                    $values['full_name'], $values['phone'], $values['email'],
                ]);
                $profile = $pdo->prepare('INSERT INTO student_profiles (user_id) VALUES (?)');
                $profile->execute([$pdo->lastInsertId()]);
            });
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) {
                throw $error;
            }
            $query = $this->db->connection()->prepare(
                'SELECT login = ? AS same_login, email = ? AS same_email FROM users WHERE login = ? OR email = ?'
            );
            $query->execute([$values['login'], $values['email'], $values['login'], $values['email']]);
            foreach ($query->fetchAll() as $match) {
                if ($match['same_login']) {
                    $errors['login'] = 'Этот логин уже занят.';
                }
                if ($match['same_email']) {
                    $errors['email'] = 'Этот адрес уже используется.';
                }
            }
            if ($errors === []) {
                throw $error;
            }
        }

        return $errors;
    }

    public function login(string $login, string $password): ?string
    {
        if ($login === '' || $password === '') {
            return null;
        }
        $query = $this->db->connection()->prepare(
            'SELECT u.id, u.password_hash, r.code AS role
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.login = ?'
        );
        $query->execute([$login]);
        $user = $query->fetch();
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        session_regenerate_id(true);
        $_SESSION = ['user_id' => (int) $user['id']];
        return $user['role'];
    }

    public function logout(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 86400,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
    }
}
