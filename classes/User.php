<?php
// The person who signs in (the application has a single demo account)
class User
{
    // checked when the username does not exist, so the answer takes the same time
    private const DUMMY_HASH = '$2y$12$IpB0b6GaW7T2tzvfn2dIpeY6zqV9lm2ImrtZBhshPJ7u8/4fen.KK';

    public function __construct(public int $id, public string $username)
    {
    }

    // returns the user if the username and the password are correct, otherwise null
    public static function authenticate(string $username, string $password): ?self
    {
        $row  = Database::fetchOne('SELECT idUser, username, passwordHash FROM users WHERE username = ?', [$username]);
        $hash = $row['passwordHash'] ?? self::DUMMY_HASH;

        if (password_verify($password, $hash) && $row !== null) {
            return new self((int) $row['idUser'], $row['username']);
        }
        return null;
    }
}
