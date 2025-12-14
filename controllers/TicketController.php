<?php
function check_access_ticket($user_id, $ticket_id, $is_admin)
{
    global $conn;
    $stmt = $conn->prepare("SELECT * FROM ticket WHERE id=?");
    $stmt->bind_param("i", $ticket_id,);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows <= 0) send_res("Ticket not found", 422);
    $result = $result->fetch_assoc()['user_id'];
    if ($is_admin == 1 || $user_id == $result) {
        return true;
    }
    send_res("you don`t have perm", 422);
}

function ticket_pagenation($user_id, $is_admin, $page, $limit, $request_ticket = true, $ticket_id = null)
{
    global $conn;
    if ($request_ticket) {
        if ($is_admin) {
            $countRes = $conn->query("SELECT COUNT(*) as total FROM ticket");
            $totalRows = $countRes->fetch_assoc()['total'];
            $totalPages = ceil($totalRows / $limit);
            $totalPages_data['admin'] = $totalPages;
            return $totalPages_data['admin'];
        } else {
            $countRes = $conn->query("SELECT COUNT(*) as total FROM ticket WHERE user_id='$user_id'");
            $totalRows = $countRes->fetch_assoc()['total'];
            $totalPages = ceil($totalRows / $limit);
            $totalPages_data['user'] = $totalPages;
            return $totalPages_data['user'];
        }
    } else {
        $countRes = $conn->query("SELECT COUNT(*) as total FROM ticket_chat WHERE chat_id=$ticket_id");
        $totalRows = $countRes->fetch_assoc()['total'];
        $totalPages = ceil($totalRows / $limit);
        $totalPages_data['chat'] = $totalPages;
        return $totalPages_data['chat'];
    }
}
class TicketController
{
    private $conn;
    public function __construct($db)
    {
        $this->conn = $db;
    }


    public function create_ticket()
    {
        $user_id = check_login();
        if (empty($_POST["subject"])) send_res("invalid subject", 422);
        if (empty($_POST["category"])) send_res("invalid category", 422);
        if (empty($_POST["description"])) send_res("invalid description", 422);
        $subject = $_POST["subject"];
        if (!in_array($_POST['category'], ['helper','support', 'dev_support', 'pro_task','super_admin'])) send_res('invali category', 422);
        $category = $_POST["category"];
        $description = $_POST["description"];
        $dt = new DateTime();
        $dt = $dt->format("Y-m-d H:i:s");
        $stmt = $this->conn->prepare("INSERT INTO ticket (subject,category,user_id,created_at,last_update) VALUE(?,?,?,?,?)");
        $stmt->bind_param("ssiss", $subject, $category, $user_id, $dt, $dt);
        $stmt->execute();
        $stmt->close();
        $last_id = $this->conn->query("SELECT * FROM ticket WHERE id=(SELECT max(id) FROM ticket);");
        $last_id = $last_id->fetch_assoc()["id"];
        $stmt = $this->conn->prepare("INSERT INTO ticket_chat (user_id,chat_id,chat,send_date,sort_chat) VALUE (?,?,?,?,1)");
        $stmt->bind_param("iiss", $user_id, $last_id, $description, $dt);
        $stmt->execute();
        $stmt->close();
        $data = [
            "id" => "ticket-$last_id",
            "subject" => $subject
        ];
        send_res("Created Ticket Compelted", 200, $data);
    }


    public function send_message()
    {
        $user_id = check_login();
        $is_admin = getuserdata( $request_data = true);
        $is_admin = intval($is_admin['is_admin']);
        if (empty($_POST["message"])) send_res("field is empty", 422);
        if (empty($_POST["ticket_id"])) send_res("ticket not found", 422);
        $chat_id = $_POST["ticket_id"];
        $message = $_POST["message"];
        check_access_ticket($user_id, $chat_id, $is_admin);
        $dt = new DateTime();
        $dt = $dt->format("Y-m-d H:i:s");
        $this->conn->query("UPDATE ticket_chat SET sort_chat = sort_chat + 1 WHERE chat_id = '$chat_id'");
        $this->conn->query("UPDATE ticket SET last_update = '$dt' WHERE id='$chat_id'");
        $stmt = $this->conn->prepare("INSERT INTO ticket_chat (chat_id,user_id,chat,send_date,is_admin,sort_chat) VALUE (?,?,?,?,?,1)");
        $stmt->bind_param("iissi", $chat_id, $user_id, $message, $dt, $is_admin);
        $stmt->execute();
        $stmt->close();
        send_res("Send Message Successfully", 200);
    }
    public function show_ticket()
    {
        $user_id = check_login();
        $is_admin = getuserdata(true);
        $is_admin = intval($is_admin["is_admin"]);
        $page = !empty($_GET["page"]) ? intval($_GET["page"]) : 1;
        $limit = !empty($_GET["limit"]) ? intval($_GET["limit"]) : 10;
        $offset = ($page - 1) * $limit;
        if ($is_admin) {
            $total_page = ticket_pagenation($user_id, $is_admin, $page, $limit);
            $resault = $this->conn->query("SELECT * FROM ticket ORDER BY last_update DESC LIMIT $limit OFFSET $offset");
            if ($resault->num_rows <= 0) send_res("We have not any ticket", 200);
            $data = [];
            while ($row = $resault->fetch_assoc()) {
                $data['ticket'][] = $row;
            }
            $data['page']= [
                "current_page" => $page,
                "total_pages" => $total_page,
            ];

            send_res("Find Tickets Successfully", 200, $data);
        }
        $total_page = ticket_pagenation($user_id, $is_admin, $page, $limit);
        $stmt = $this->conn->prepare("SELECT * FROM ticket WHERE user_id=? ORDER BY last_update DESC LIMIT $limit OFFSET $offset");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $resault = $stmt->get_result();
        $stmt->close();
        while ($row = $resault->fetch_assoc()) {
            $data[] = $row;
        }
        $data[]['page'] = [
            "current_page" => $page,
            "total_pages" => $total_page,
        ];
        send_res("Find Tickets Successfully", 200, $data);
    }

    public function show_message()
    {
        $user_id = check_login();
        $is_admin = getuserdata(true)['is_admin'];
        if (empty($_GET['ticket_id'])) send_res('invalid ticket id', 422);
        $ticket_id = $_GET['ticket_id'];
        $page = !empty($_GET["page"]) ? intval($_GET["page"]) : 1;
        $limit = !empty($_GET["limit"]) ? intval($_GET["limit"]) : 2;
        $offset = ($page - 1) * $limit;
        check_access_ticket($user_id, $ticket_id, $is_admin);
        $total_page = ticket_pagenation($user_id, $ticket_id, $page, $limit, false, $ticket_id);
        $stmt = $this->conn->prepare("SELECT * FROM ticket_chat WHERE chat_id=? ORDER BY sort_chat DESC LIMIT $limit OFFSET $offset");
        $stmt->bind_param('i', $ticket_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $stmt->close();
        $data = [];
        while ($row = $res->fetch_assoc()) {
            $data['message'][] = $row;
        }
        $data['page'] = [
            "current_page" => $page,
            "total_pages" => $total_page,
        ];  
        send_res('', 200, $data);
    }
    public function change_status_ticket()
    {
        $user_id = check_login();
        $is_admin = getuserdata( true)['is_admin'];
        if (empty($_POST['ticket_id'])) send_res('invalid ticket id', 422);
        if (empty($_POST['status'])) send_res('invali status', 422);
        $ticket_id = $_POST['ticket_id'];
        $status = $_POST['status'];
        if (!in_array($status, ['Open', 'Close', 'in_progress'])) send_res('invali status', 422);
        check_access_ticket($user_id, $ticket_id, $is_admin);
        if (!$is_admin) send_res('you dont have perm', 200);
        $stmt = $this->conn->prepare('UPDATE ticket SET status=? WHERE id=?');
        $stmt->bind_param('si', $status, $ticket_id);
        $stmt->execute();
        $stmt->close();
        send_res('update status completed', 200);
    }
}
