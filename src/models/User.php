<?php
require_once __DIR__ . '/../../config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function register($lastName, $firstName, $email, $password, $idRole = 2) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $sql = "INSERT INTO user_ (last_name, first_name, email, mdp, id_role) 
                VALUES (:last_name, :first_name, :email, :mdp, :id_role)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':last_name'  => $lastName,
            ':first_name' => $firstName,
            ':email'      => $email,
            ':mdp'        => $hash,
            ':id_role'    => $idRole
        ]);
    }

    public function login($email, $password) {
        $sql = "SELECT u.*, r.role_name 
                FROM user_ u 
                INNER JOIN role r ON u.id_role = r.id_role 
                WHERE u.email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mdp'])) {
            return $user;
        }
        return false;
    }

    public function getAll() {
        $sql = "SELECT u.id_user, u.last_name, u.first_name, u.email, u.id_role, r.role_name 
                FROM user_ u 
                INNER JOIN role r ON u.id_role = r.id_role";
        return $this->db->query($sql)->fetchAll();
    }

    public function updateRole($idUser, $idRole) {
        $stmt = $this->db->prepare("UPDATE user_ SET id_role = :id_role WHERE id_user = :id_user");
        return $stmt->execute([':id_role' => $idRole, ':id_user' => $idUser]);
    }
}
