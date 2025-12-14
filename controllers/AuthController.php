<?php     
function generateUUID()
{
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff)
    );
}
class AuthController
{
    private $conn; // تعریف متغیر conn

    public function __construct($db)
    {
        $this->conn = $db; // دریافت کانکشن از بیرون
    }

    public function login()
    {
        if (empty($_POST['email'])) {
            send_res("email is empty", 422);
        } elseif (!isValidEmail($_POST["email"])) {
            send_res("invalid email", 400);
        } elseif (empty($_POST['password'])) {
            send_res("password is empty", 422);
        }
        $email = $_POST['email'];
        $password = $_POST['password'];
        $stmt = $this->conn->prepare("SELECT id, name, password, is_admin FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows <= 0) send_res("user not found!!!", 422);
        $row = $res->fetch_assoc();
        if (!password_verify($password, $row['password'])) send_res("password is not true!!!", 422);
        $token = generateUUID();
        $update = $this->conn->prepare("UPDATE users SET token = ? WHERE id = ?");
        $update->bind_param("si", $token, $row['id']);
        $update->execute();
        $data = [
            "token" => $token,
            "name" => $row['name'],
            "is_admin" => $row['is_admin']
        ];
        send_res("login Completed", 200, $data);
    }

    public function singup()
    {
        if (empty($_POST['email'])) {
            send_res("email is empty", 400);
        } elseif (!isValidEmail($_POST["email"])) {
            send_res("invalid email", 422);
        } elseif (empty($_POST['name'])) {
            send_res("name is empty", 422);
        } elseif (empty($_POST['password'])) {
            send_res("password empty", 422);
        } elseif (!isValidpassword($_POST['password'])) {
            send_res("invalid password", 422);
        } elseif (empty($_POST['confpass'])) {
            send_res("confpass is empty", 422);
        }
        isset($_POST['image']) ? $image = $_POST['image'] : $image = '';
        $email = $_POST['email'];
        $name = $_POST['name'];
        $password = $_POST['password'];
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $confpass = $_POST['confpass'];
        $token = generateUUID();
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) send_res("email has exist", 422);
        else {
            if ($password != $confpass) {
                send_res("invalid Confrim-Password OR Password", 422);
            }
            $stmt = $this->conn->prepare("INSERT INTO users (name, token, email, password,image) VALUES (?,?, ?, ?,?)");
            $stmt->bind_param("sssss", $name, $token, $email, $hashedPassword, $image);
            $stmt->execute();
            $stmt->close();
            $data = [
                "image" => $image,
                "token" => $token,
                "name" => $name,
            ];
            send_res("singup completed", 200, $data);
        }
    }


    public function logout()
    {
        $user_id = check_login();
        $this->conn->query("UPDATE users SET token=null WHERE id='$user_id'");
        send_res("logout successfully", 200);
        exit();
    }
}
