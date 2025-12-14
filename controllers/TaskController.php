<?php


function updated_info_profile_task($user_id)
{
    global $conn;
    $not_done_task = $conn->query("SELECT status FROM tasks WHERE status = 0 AND user_id = '$user_id'");
    $not_done_task = $not_done_task->num_rows;
    $progress_task = $conn->query("SELECT status FROM tasks WHERE status = 2 AND user_id = '$user_id'");
    $progress_task = $progress_task->num_rows;
    $done_task = $conn->query("SELECT status FROM tasks WHERE status = 1 AND user_id = '$user_id'");
    $done_task = $done_task->num_rows;
    $stmt = $conn->prepare("UPDATE users SET not_done_task = ? , progres_task = ? , done_task = ? WHERE id='$user_id'");
    $stmt->bind_param("iii", $not_done_task, $progress_task, $done_task);
    $stmt->execute();
    $stmt->close();
}
function data_seter($task_data, $is_admin, $page, $total_page, $request)
{
    $final_data = [];
    if($task_data->num_rows == 0) send_res("You Have Not Any Task",422);
    while ($row = $task_data->fetch_assoc()) {
        $row['is_admin'] = $is_admin;
        switch ($row['status']) {
            case 0:
                $final_data[$request]['not_done'][] = $row;
                break;
            case 2:
                $final_data[$request]['in_progress'][] = $row;
                break;
            case 1:
                $final_data[$request]['done'][] = $row;
                break;
        }
    }
    $final_data[$request]['page'] = [
        "current_page" => $page,
        "total_pages"  => $total_page,
    ];
    return $final_data;
}


class TaskController
{
    private $conn;
    public function __construct($db)
    {
        $this->conn = $db;
    }
    public function add_task()
    {
        $user_id = check_login();
        $data_user = getuserdata($request_data = true);
        $name = $data_user["name"];
        $email = $data_user["email"];
        $is_admin = getuserdata(true)['is_admin'];
        if ($is_admin && isset($_POST['user_id']) && !empty($_POST['user_id'])) {
            $check_user_id = $_POST['user_id'];
            $stmt = $this->conn->prepare("SELECT * FROM users WHERE id=?");
            $stmt->bind_param("i", $check_user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $user_data = $result->num_rows > 0 ? $result->fetch_assoc() : send_res("user not found !!!", 422);
            $user_id = $user_data['id'];
            $name = $user_data['name'];
            $email = $user_data['email'];
        }
        $task = !empty($_POST['task']) ? trim($_POST["task"]) : send_res("invalid task", 422);
        $done_at = !empty($_POST['done_at']) ? $_POST['done_at'] : send_res("invalid done_At",422);
        $description = isset($_POST['description']) ? $_POST['description'] : '';
        $created_at = new DateTime();
        $created_at = $created_at->format("Y-m-d");
        if (!empty($task) && !empty($done_at)) {
            $result = $this->conn->query("SELECT * FROM tasks WHERE user_id = '$user_id'");
            if ($result->num_rows > 0) {
                $this->conn->query("UPDATE tasks SET sort = sort + 1 WHERE user_id = $user_id");
            }

            $stmt = $this->conn->prepare("INSERT INTO tasks (user_id,name,email,description, task, done_at,created_at,sort) VALUES (?,?,?,?,?,?, ?,1)");
            $stmt->bind_param("issssss", $user_id, $name, $email, $description, $task, $done_at, $created_at);
            $stmt->execute();
            $stmt->close();
            $this->conn->query("UPDATE users SET all_task = all_task + 1, not_done_task = not_done_task + 1 WHERE id = '$user_id'");
            $exist_task = $this->conn->query("SELECT * FROM tasks WHERE user_id='$user_id'");
            $exist_task = $exist_task->num_rows;
            $this->conn->query("UPDATE users SET exist_task = $exist_task WHERE id = '$user_id'");
            send_res("Ad Task SuccessFully", 200);
        } else {
            send_res("invalid data", 422);
        }
    }
    public function edit_task()
    {
        $id = check_login();
        if (isset($_POST['status']) && !empty($_POST['done_at']) && !empty($_POST['task'])  && !empty($_POST['id']) && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $task_id = $_POST['id'];
            $task = $_POST['task'];
            $status = $_POST['status'];
            $done_at = $_POST['done_at'];
            $description = $_POST['description'];
            $res = $this->conn->query("SELECT user_id FROM tasks WHERE id ='$task_id'");
            if ($res->num_rows <= 0) send_res("Task Not Found", 422);
            // user_id : id fardi ke task ra sabt karde
            $user_id = $res->fetch_assoc()['user_id'];
            $res = $this->conn->query("SELECT is_admin FROM users WHERE id = $id");
            $is_admin = $res->fetch_assoc()['is_admin'];
            if ($user_id != $id && intval($is_admin) != 1) send_res("you dont have permisoin!!!", 422);
            $stmt = $this->conn->prepare("UPDATE tasks SET description = ?, task = ?, done_at = ?, status = ? WHERE id = ?");
            $stmt->bind_param("sssii", $description, $task, $done_at, $status, $task_id);
            $stmt->execute();
            $stmt->close();
            updated_info_profile_task($id);
            send_res("Update Task Completed", 200);
            } else {
            send_res("invalid data", 422);
        }
    }

    public function delete_task()
    {
        $id = check_login();
        $task_id = intval($_POST['task_id']);
        $res = $this->conn->query("SELECT * FROM tasks WHERE id = '$task_id'");
        if ($res->num_rows <= 0) send_res("⚠️ Task Not Founded", 422);
        $data = $res->fetch_assoc();
        $user_id = $data['user_id'];
        $sort = $data['sort'];
        $res = $this->conn->query("SELECT is_admin FROM users WHERE id = $id");
        $is_admin = $res->fetch_assoc()['is_admin'];
        if ($user_id != $id && intval($is_admin) != 1) send_res("you dont have permision!!!", 422);
        $this->conn->query("UPDATE tasks SET sort = sort - 1 WHERE user_id = $user_id AND sort > $sort");
        $this->conn->query("DELETE FROM tasks WHERE id = '$task_id'");
        updated_info_profile_task($id);
        $this->conn->query("UPDATE users SET exist_task = exist_task - 1 WHERE id = '$id'");
        send_res("⚠️ Task Deleted", 200);
    }

    public function change_sort()
    {
        if (isset($_POST["data"])) {
            $data = $_POST["data"];
            foreach ($data as $i) {
                $id = $i['id'];
                $exist_task = $this->conn->query("SELECT * FROM tasks WHERE id='$id'");
                if (!$exist_task->num_rows > 0) {
                    send_res("task not found", 422);
                    exit();
                }
                $exist_task = $exist_task->fetch_assoc();
                $status = $i['status'];
                $sort = $i['sort'];
                $this->conn->query("UPDATE tasks SET status = '$status' ,sort='$sort' WHERE id=$id");;
            }
            send_res("updated successfully", 200);
            exit();
        } else {
            send_res("invalid DATA", 422);
            exit();
        }
    }
    public function admin_show_task()
    {
        $user_id = check_login();
        $page = !empty($_GET["page"]) ? intval($_GET["page"]) : 1;
        $limit = !empty($_GET["limit"]) ? intval($_GET["limit"]) : 10;
        $column = !empty($_GET["column"]) && in_array($_GET["column"], ['name', 'id', 'email', 'sort']) ? $_GET["column"] : 'sort';
        $sort_type = !empty($_GET["sort_type"]) && in_array($_GET["sort_type"], ['ASC', 'DESC']) ? $_GET["sort_type"] : 'ASC';
        if (!isset($_GET['status_request']) || ($_GET['status_request'] !== '0' && trim($_GET['status_request']) === '')) send_res('invalid status request', 422);
        $request_status = in_array($_GET['status_request'], [0, 1, 2]) ? $_GET['status_request'] : send_res('invalid status request', 422);
        $offset = ($page - 1) * $limit;
        $is_admin = $this->conn->query("SELECT is_admin FROM users WHERE id = '$user_id'");
        $is_admin = $is_admin->fetch_assoc();
        if (!$is_admin['is_admin']) {
            send_res("access denid", 422);
        }
        $totalPages = pagination($user_id, $limit, $is_admin['is_admin'], $request_status);
        $admin_page = $totalPages['admin'];
        $admin_data = $this->conn->query("SELECT * FROM tasks WHERE  status =$request_status AND user_id IN (SELECT id FROM users WHERE is_admin = 1)  ORDER BY  user_id ASC,`$column` $sort_type LIMIT $limit OFFSET $offset");
        $result = data_seter($admin_data, 1, $page, $admin_page, "admin");
        send_res("task founded successfully", 200, $result);
    }
    public function user_show_task()
    {
        $user_id = check_login();
        $column = !empty($_GET["column"]) && in_array($_GET["column"], ['name', 'id', 'email', 'sort']) ? $_GET["column"] : 'sort';
        $sort_type = !empty($_GET["sort_type"]) && in_array($_GET["sort_type"], ['ASC', 'DESC']) ? $_GET["sort_type"] : 'ASC';
        $page = !empty($_GET["page"]) ? intval($_GET["page"]) : 1;
        $limit = !empty($_GET["limit"]) ? intval($_GET["limit"]) : 10;
        if (!isset($_GET['status_request']) || ($_GET['status_request'] !== '0' && trim($_GET['status_request']) === '')) send_res('invalid status request', 422);
        $request_status = in_array($_GET['status_request'], ['0', '1', '2']) ? $_GET['status_request'] : send_res('invalid status request', 200);
        $offset = ($page - 1) * $limit;
        $is_admin = $this->conn->query("SELECT is_admin FROM users WHERE id = '$user_id'");
        $is_admin = $is_admin->fetch_assoc();
        if ($is_admin['is_admin']) {
            $user_data = $this->conn->query("SELECT * FROM tasks WHERE status =$request_status AND user_id IN (SELECT id FROM users WHERE is_admin = 0) ORDER BY user_id ASC,`$column` $sort_type LIMIT $limit OFFSET $offset");
            $totalPages = pagination($user_id, $limit, $is_admin = "2", $request_status);
        } else {
            $user_data = $this->conn->query("SELECT * FROM tasks WHERE status =$request_status AND user_id = $user_id ORDER BY `$column` $sort_type LIMIT $limit OFFSET $offset");
            $totalPages = pagination($user_id, $limit, $is_admin = "0", $request_status);
        }
        $user_page = $totalPages['user'];
        $result = data_seter($user_data, 0, $page, $user_page, "user");
        send_res("task founded successfully", 200, $result);
    }
    public function task_location()
    {
        $user_id = check_login();
        $check_destination = !empty($_POST["destination"]) ?? 0;
        $is_admin = getuserdata(true)['is_admin'];
        $lat = !empty($_POST["lat"]) ? floatval($_POST['lat']) : send_res("invalid lnt", 422);
        $lng = !empty($_POST["lng"]) ? floatval($_POST['lng']) : send_res("invalid lnt", 422);
        $task_id = !empty($_POST["task_id"]) ? intval($_POST["task_id"]) : send_res("invalid task id", 422);
        $stmt = $this->conn->prepare("SELECT * FROM tasks WHERE id=?");
        $stmt->bind_param("i", $task_id);
        $stmt->execute();
        $exist_task = $stmt->get_result();

        if ($exist_task->num_rows <= 0) {
            send_res("task not found", 422);
        }
        $user_id_task = $exist_task->fetch_assoc()['user_id'];
        if ($user_id_task != $user_id && $is_admin == 0) {
            send_res("Access  Denid ", 422);
        }
        if ($check_destination) {
            $stmt = $this->conn->prepare("UPDATE tasks SET latitude_destination=? ,longitude_destination =? WHERE id = ?");
            $stmt->bind_param("ddi", $lat, $lng, $task_id);
            $stmt->execute();
            $stmt->close();
            send_res("SET location Compeleted", 200);
        }
        $stmt = $this->conn->prepare("UPDATE tasks SET latitude=? ,longitude =? WHERE id = ?");
        $stmt->bind_param("ddi", $lat, $lng, $task_id);
        $stmt->execute();
        $stmt->close();
        send_res("SET location Compeleted", 200);
    }
}
