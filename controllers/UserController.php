<?php
class UserController
{
    private $conn;
    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function edit_user_perm()
    {
        $user_id = check_login();
        if (empty($_POST['id']) || !isset($_POST['is_admin'])) send_res('invalid data', 422);
        if ($_POST['is_admin']) {
            if (!in_array($_POST['admin_rank'], ['helper', 'support', 'admin', 'developer'])) send_res('invalid admin rank', 422);
        }
        $check_admin = $this->conn->query("SELECT * FROM users WHERE id='$user_id'");
        $check_admin = $check_admin->fetch_assoc();
        if (!$check_admin['is_admin'] || in_array($check_admin['admin_rank'], ['helper', 'admin', 'support'])) send_res("Access Denied ❌", 422);
        $id = $_POST['id'];
        $is_admin = $_POST['is_admin'];
        if (!$is_admin) {
            $admin_rank = null;
        } else {
            $admin_rank = $_POST['admin_rank'];
        }
        $res = $this->conn->query("SELECT * FROM users WHERE id = '$id'");
        if ($res->num_rows <= 0) send_res("user not found!!!", 422);
        $stmt = $this->conn->prepare("UPDATE users SET is_admin = ?, admin_rank=? WHERE id = ?");
        $stmt->bind_param("isi", $is_admin, $admin_rank, $id);
        $stmt->execute();
        send_res("Edit Permisoin Compeleted", 422);
    }


    public function update_password()
    {
        $user_id = check_login();
        if (empty($_POST['password']) && empty($_POST['new_password']) && empty($_POST['conf_password'])) send_res("invalid data", 422);
        $password = $_POST['password'];
        $new_password = $_POST['new_password'];
        $hashed_new_password = password_hash($new_password, PASSWORD_DEFAULT);
        $conf_password = $_POST['conf_password'];
        $check_pass = $this->conn->query("SELECT password FROM users WHERE id='$user_id'");
        $check_pass = $check_pass->fetch_assoc()['password'];
        if (!password_verify($password, $check_pass)) {
            send_res("password is not true", 422);
        }
        if (!isValidpassword($new_password) || $new_password != $conf_password) {
            send_res("invalid new password(password < 8 char) or The password is not the same", 422);
        }
        $this->conn->query("UPDATE users SET password='$hashed_new_password' WHERE id='$user_id'");
        send_res("change password compeleted", 200);
    }


    public function show_users()
    {
        $user_id = check_login();
        $is_admin = $this->conn->query("SELECT * FROM users WHERE id = '$user_id'");
        $is_admin = $is_admin->fetch_assoc();
        if (!$is_admin['is_admin'] || in_array($is_admin['admin_rank'], ['helper', 'support'])) {
            send_res("Access Denied ❌", 402);
        }
        $page = !empty($_GET["page"]) ? intval($_GET["page"]) : 1;
        $limit = !empty($_GET["limit"]) ? intval($_GET["limit"]) : 10;
        $offset = ($page - 1) * $limit;
        $countRes = $this->conn->query("SELECT COUNT(*) as total FROM users");
        $totalRows = $countRes->fetch_assoc()['total'];
        $totalPages = ceil($totalRows / $limit);
        $result = $this->conn->query("SELECT id,name,email,is_admin FROM users ORDER BY is_admin DESC LIMIT $limit OFFSET $offset");
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $final_data = [
            "current_page" => $page,
            "total_pages" => $totalPages,
            $users
        ];
        send_res("Users Fatched Successfuly", 200, $final_data);
    }

    public function search_users()
    {
        $user_id = check_login();
        // فقط ادمین‌ها اجازه جستجو دارند
        $res = $this->conn->query("SELECT is_admin FROM users WHERE id = $user_id");
        $is_admin = $res->fetch_assoc()['is_admin'];
        if (!$is_admin) send_res("Access denied", 403);
        if (empty($_GET['search_term']))  send_res("search_term is required", 422);
        $term = "%" . $this->conn->real_escape_string($_GET['search_term']) . "%";
        $stmt = $this->conn->prepare("SELECT id, name, email, is_admin FROM users  WHERE name LIKE ? OR email LIKE ? ORDER BY is_admin DESC");
        $stmt->bind_param("ss", $term, $term);
        $stmt->execute();
        $result = $stmt->get_result();
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        if (empty($users)) {
            $users[] = "user not found!";
        }
        send_res("Search completed", 200, $users);
    }
    public function add_user_by_admin()
    {
        $user_id = check_login();
        $is_admin = $this->conn->query("SELECT is_admin FROM users WHERE id='$user_id'");
        if (!$is_admin = $is_admin->fetch_assoc()["is_admin"]) send_res('You have not permisoin for this', 422);
        if (empty($_POST['email']) && empty($_POST['password'])) send_res('invalid password or email', 422);
        $email = $_POST['email'];
        $password = $_POST['password'];
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $name = isset($_POST['name'])  ? $_POST['name'] : null;
        $phone_number = isset($_POST['phone_number'])  ? $_POST['phone_number'] : null;
        $result = $this->conn->query("SELECT email FROM users WHERE email = '$email'");
        if (!$result->num_rows <= 0) send_res("email has exist", 422);
        $stmt = $this->conn->prepare("INSERT INTO users (email,password,name,phone_number) VALUE(?,?,?,?)");
        $stmt->bind_param("ssss", $email, $hashed_password, $name, $phone_number);
        $stmt->execute();
        $stmt->close();
        send_res("add user successfulyy", 200);
    }
}
