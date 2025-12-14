<?php
function send_res($message, $status, $data = [], $check_exit = true)
{
    $response = [
        "status" => 200,
        "message" => "",
        "error" => null,
        "data" => [],
    ];
    $status = intval($status);
    $response['message'] = $message;
    $response['status'] = $status;
    $response['data'] = $data;
    echo json_encode($response);
    if ($check_exit) exit();
}
function getuserdata($request_data = null, $token = null)
{

    global $conn;
    if (!$token) {
        $token = $_SERVER['HTTP_AUTHORIZATION'];
    }
    $token = str_replace("Bearer ", "", $token);
    $res = $conn->query("SELECT * FROM users WHERE token = '$token'");
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if ($request_data)  return $row;

        return $row['id'];
    }
}

function isValidEmail($email)
{
    // شرط 1: حداقل 4 کاراکتر
    if (!$email) return false;
    if (strlen($email) < 4) return false;

    // شرط 2: وجود @
    if (!strpos($email, '@')) return false;

    // شرط 3: وجود نقطه بعد از @
    $atPos = strpos($email, '@');
    $dotPos = strrpos($email, '.');
    if ($dotPos === false || $dotPos < $atPos) return false;

    // شرط 4: فرمت معتبر با regex
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;

    return true;
}

function isValidpassword($password)
{
    if ($password == null) return false;
    if (strlen($password) > 8 && preg_match('/[A-Za-z]/', $password)) return true;
    return false;
}


function isValidphonenumber($phone_number)
{
    $phone_number = trim($phone_number);
    if (strlen($phone_number) < 11) return false;
    if (preg_match('/^09[0-9]{9}$/', $phone_number)) return true;
    return false;
}

function pagination($user_id, $limit, $is_admin, $status)
{
    global $conn;
    if ($is_admin == "1") {
        $totalPages_data = [];
        // admin page
        $countRes = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status=$status AND user_id IN (SELECT id FROM users WHERE is_admin = 1)");
        $totalRows = $countRes->fetch_assoc()['total'];
        $totalPages = ceil($totalRows / $limit);
        $totalPages_data['admin'] = $totalPages;
        return $totalPages_data;
    } elseif ($is_admin == "2") {
        $countRes = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status=$status AND user_id IN (SELECT id FROM users WHERE is_admin = 0)");
        $totalRows = $countRes->fetch_assoc()['total'];
        $totalPages = ceil($totalRows / $limit);
        $totalPages_data['user'] = $totalPages;
        return $totalPages_data;
    }    // user page

    else {
        $countRes = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status=$status AND user_id = $user_id");
        $totalRows = $countRes->fetch_assoc()['total'];
        $totalPages_data['user'] = ceil($totalRows / $limit);
        return $totalPages_data;
    }
}

function upload_image($user_id, $path)
{
    global $conn;
    $tmpPath = $_FILES['set_image']['tmp_name']; // مسیر فایل موقت
    $originalName = $_FILES['set_image']['name']; // اسم فایل
    $destination = "$path" . basename($originalName); // مسیر مقصد
    if (move_uploaded_file($tmpPath, $destination)) {
        $conn->query("UPDATE users SET image='$originalName' WHERE id='$user_id'");
        send_res("upload image successfulyy", 200);
    } else {
        send_res("failed to upload image", 422);
    }
}

function check_login()
{
    if (!isset($_SERVER['HTTP_AUTHORIZATION'])) {
        send_res("Token is missing", 401);
    }
    $user_id = getuserdata(false, $_SERVER['HTTP_AUTHORIZATION']);
    if (!$user_id) {
        send_res("please login first", 422);
        exit;
    }

    return $user_id;
}
