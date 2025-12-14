<?php

use function PHPSTORM_META\type;

function chceck_sub()
{
    global $conn;
    $sub_id = !empty($_POST['sub_id']) ? intval($_POST['sub_id']) : send_res('invalid sub_id', status: 422);
    $stmt = $conn->prepare("SELECT * FROM subscription WHERE id = ?");
    $stmt->bind_param('i', $sub_id);
    $stmt->execute();
    $stmt = $stmt->get_result();
    if ($stmt->num_rows <= 0) send_res("subscription not found", 422);
    $stmt->close();
    return $sub_id;
}
class SubscriptionController
{
    private $conn;
    public function __construct($db)
    {
        $this->conn = $db;
    }
    public function show_sub()
    {
        $user_id = check_login();
        $conn = $this->conn->query("SELECT * FROM subscription");
        $data = [];
        while ($row = $conn->fetch_assoc()) {
            $data['sub'][] = $row;
        }
        send_res("", 422, $data);
    }
    public function add_sub()
    {
        $user_id = check_login();
        $is_admin = getuserdata(true);
        if (!$is_admin['is_admin'] || in_array($is_admin['admin_rank'], ['admin', 'support', 'helper'])) send_res('access denid', 200);
        $name = !empty($_POST['name']) ? $_POST['name'] : send_res('invalid name', status: 422);
        $price = !empty($_POST['price']) ? $_POST['price'] : send_res('invalid price', status: 422);
        $description = !empty($_POST['description']) ? $_POST['description'] : send_res('invalid description', status: 422);
        $exist_name = $this->conn->query("SELECT * FROM subscription WHERE name='$name'");
        if ($exist_name->num_rows > 0) send_res("invalid name(name of subscription has exist!!!)", 422);
        $stmt = $this->conn->prepare('INSERT INTO subscription (name,price,description) VALUE(?,?,?)');
        $stmt->bind_param('sis', $name, $price, $description);
        $stmt->execute();
        $stmt->close();
        send_res('Set Subscription Compeleted', 200);
    }
    public function edit_sub()
    {
        $user_id = check_login();
        $is_admin = getuserdata(true);
        if (!$is_admin['is_admin'] || in_array($is_admin['admin_rank'], ['admin', 'support', 'helper'])) send_res('access denid', 422);
        $sub_id = chceck_sub();
        $name = !empty($_POST['name'])  ? $_POST['name'] : send_res('invalid name', status: 422);
        $price = !empty($_POST['price']) ? $_POST['price'] : send_res('invalid price', status: 422);
        $description = !empty($_POST['description']) ? $_POST['description'] : send_res('invalid description', status: 422);
        $stmt = $this->conn->prepare("UPDATE subscription SET name=? , price=? , description=? WHERE id=?");
        $stmt->bind_param("sisi", $name, $price, $description, $sub_id);
        $stmt->execute();
        $stmt->close();
        send_res("Updated Subscription Successfully", 200);
    }
    public function delete_sub()
    {
        $user_id = check_login();
        $is_admin = getuserdata(true);
        if (!$is_admin['is_admin'] || in_array($is_admin['admin_rank'], ['admin', 'support', 'helper'])) send_res('access denid', 422);
        $sub_id = chceck_sub();
        $stmt = $this->conn->prepare("DELETE FROM subscription WHERE id=?");
        $stmt->bind_param("i", $sub_id);
        $stmt->execute();
        $stmt->close();
        send_res("DELETE Subscription Successfully", 200);
    }
    public function add_sub_for_user()
    {
        // check admin and check access to gift subscription
        check_login();
        $is_admin = getuserdata(request_data: true);
        if (!$is_admin["is_admin"] || in_array($is_admin["admin_rank"], ["admin", "support", "helper"])) send_res("access denid", 422);
        // check exist subscription
        $sub_name = !empty($_POST["sub_name"]) ? $_POST['sub_name'] : send_res("invalid subscriptionb name", 422);
        $stmt = $this->conn->prepare("SELECT name FROM subscription WHERE name=?");
        $stmt->bind_param("s", $sub_name);
        $stmt->execute();
        $row = $stmt->get_result();
        $stmt->close();
        if ($row->num_rows <= 0) send_res("subscription not found", 422);
        // check exist user id
        $email = !empty($_POST['email'])  ? $_POST['email'] : send_res('invalid email', status: 422);
        $stmt = $this->conn->prepare('SELECT * FROM users WHERE email=?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt = $stmt->get_result();
        if ($stmt->num_rows <= 0) send_res('user not found', 422);
        $res = $this->conn->query("SELECT * FROM get_subscription WHERE email='$email'");
        $row = $res->fetch_assoc();
        if ($row) send_res("user have subscription", 422);
        $user_id = $stmt->fetch_assoc()['id'];
        $stmt->close();
        // get get_at and done_At
        $get_at = (new DateTime())->format('Y-m-d H:i:s');
        $done_at = (new DateTime('+30 days'))->format('Y-m-d H:i:s');
        $stmt = $this->conn->prepare('INSERT INTO get_subscription (user_id,email,sub_name,get_at,done_at) VALUE(?,?,?,?,?)');
        $stmt->bind_param('issss', $user_id, $email, $sub_name, $get_at, $done_at);
        $stmt->execute();
        $stmt->close();
        send_res('gift subscription successfully', status: 422);
    }

    public function show_user_subscription()
    {
        check_login();
        $is_admin = getuserdata(request_data: true);
        if (!$is_admin["is_admin"] || in_array($is_admin["admin_rank"], ["admin", "support", "helper"])) send_res("You dont have permisoin", 422);
        $data = [];
        $page = !empty($_GET["page"]) ? intval($_GET["page"]) : 1;
        $limit = !empty($_GET["limit"]) ? intval($_GET["limit"]) : 10;
        $offset = ($page - 1) * $limit;
        $countRes = $this->conn->query("SELECT COUNT(*) as total FROM subscription");
        $totalRows = $countRes->fetch_assoc()['total'];
        $totalPages = ceil($totalRows / $limit);
        $conn = $this->conn->query("SELECT * FROM get_subscription ORDER BY email ASC LIMIT $limit offset $offset");
        while ($row = $conn->fetch_assoc()) {
            $data["sub"][] = $row;
        }
        $data['page'] = [
            'ccurent page' => $page,
            'total page' => $totalPages
        ];
        send_res("USER Subscription List", 200, $data);
    }
    public function add_option_sub()
    {
        check_login();
        $user_id = getuserdata(request_data: true);
        if (!$user_id["is_admin"] || in_array($user_id["admin_rank"], ["admin", "support", "helper"])) {
            send_res("You don't have permission", 403);
        }
        $option = $_POST['option'] ?? send_res('Invalid option', 422);
        $type = $_POST['type'] ?? "VARCHAR(100)";
        if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $option)) {
            send_res("Invalid column name", 422);
        }

        if (!preg_match('/^(VARCHAR\([0-9]+\)|INT|DATE|DATETIME)$/i', $type)) {
            send_res("Invalid column type", 422);
        }

        $check = $this->conn->query("SHOW COLUMNS FROM `subscription_option` LIKE '$option'");
        if ($check->num_rows === 0) {
            $sql = sprintf(
                "ALTER TABLE `subscription_option` ADD COLUMN `%s` %s NULL",
                $option,
                $type
            );

            if (!$this->conn->query($sql)) {
                send_res("Add option failed", 422);
            }

            send_res("Add option successfully", 200);
        } else {
            send_res("Column already exists", 409);
        }
    }

    public function delete_option_sub()
    {
        check_login();
        $user_id = getuserdata(request_data: true);
        if (!$user_id["is_admin"] || in_array($user_id["admin_rank"], ["admin", "support", "helper"])) {
            send_res("You don't have permission", 403);
        }
        $option = $_POST['option'] ?? send_res('Invalid option', 422);
        if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $option)) {
            send_res("Invalid column name", 422);
        }
        $check = $this->conn->query("SHOW COLUMNS FROM `subscription_option` LIKE '$option'");
        if ($check->num_rows === 1) {
            $sql = sprintf(
                "ALTER TABLE subscription_option DROP COLUMN %s;",
                $option,
            );
            if (!$this->conn->query($sql)) {
                send_res("Add option failed", 422);
            }
            send_res("Delete option successfully", 200);
        } else {
            send_res("Column not exists", 409);
        }
    }

    public function show_option_sub()
    {
        check_login();
        $user_id = getuserdata(request_data: true);
        if (!$user_id["is_admin"] || in_array($user_id["admin_rank"], ["admin", "support", "helper"])) {
            send_res("You don't have permission", 403);
        }
        $data = [];
        $result = $this->conn->query("SHOW COLUMNS FROM subscription_option");
        while ($row = $result->fetch_assoc()) {
            $data["option"][] = $row['Field'];
        }
        send_res("fetch option successfully", 200, $data);
    }
    public function option_data()
    {
        check_login();
        $user_id = getuserdata(request_data: true);
        if (!$user_id["is_admin"] || in_array($user_id["admin_rank"], ["admin", "support", "helper"])) {
            send_res("You don't have permission", 403);
        }
        if (empty($_POST['sub_name'] || empty($_POST['data']))) send_res("invalid data", 422);
        $sub_name = $_POST['sub_name'];
        $data = $_POST['data'];
        $stmt = $this->conn->prepare("SELECT name FROM subscription WHERE name=?");
        $stmt->bind_param("s", $sub_name);
        $stmt->execute();
        $check = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$check) send_res("sub is not exist", 422);
        $data = [
            'limit' => 1,
            'created_clan' => 1,
            'myname' => 'salam'
        ];
        foreach ($data as $x => $y) {
            if (is_int($y)) $type = 'i';
            else $type = 's';
            $conn = $this->conn->query("SHOW COLUMNS FROM `subscription_option` LIKE '$x'");
            $check = $conn->fetch_assoc();
            if (!$check) send_res("$x is ont exist", 422);
            $stmt = $this->conn->prepare("UPDATE subscription_option SET ?=? WHERE name=?");
            $stmt->bind_param("s,$type,s",$x,$y,$sub_name);
            $stmt->execute();
            send_res("update successfully",422);
        }
    }
}
