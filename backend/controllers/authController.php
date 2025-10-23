<?php
require_once "../models/user.php";
require_once "../utils/helper.php"; // for generateJWT function


class AuthController
{
    private $user;

    public function __construct($pdo)
    {
        $this->user = new User($pdo);
    }

    // Sign-up
    public function signup($data)
    {
        // Validate input
        if (!isset($data['username'], $data['email'], $data['password'])) {
            return ["status" => false, "message" => "username, email and password are required"];
        }

        $username = trim($data['username']);
        $email    = trim($data['email']);
        $password = password_hash($data['password'], PASSWORD_DEFAULT);

        if ($this->user->emailExists($email)) {
            return ["status" => false, "message" => "Email already exists"];
        }

        $created = $this->user->create($username, $email, $password);
        if ($created) {
            return ["status" => true, "message" => "User registered successfully"];
        }
        return ["status" => false, "message" => "Failed to register user"];
    }

    // Login
    public function login($data)
    {
        if (!isset($data['email'], $data['password'])) {
            return ["status" => false, "message" => "email and password are required"];
        }

        $email    = trim($data['email']);
        $password = $data['password'];

        $user = $this->user->getByEmail($email);
        if (! $user) {
            return ["status" => false, "message" => "User not found"];
        }

        if (!password_verify($password, $user['password'])) {
            return ["status" => false, "message" => "Incorrect password"];
        }

        // Generate JWT token
        $token = generateJWT($user['id']); // pass user ID
        return [
            "status"  => true,
            "message" => "Login successful",
            "token"   => $token,
        ];
    }
}
