<?php

class ProfileController
{
    private $conn; // تعریف متغیر conn

    public function __construct($db)
    {
        $this->conn = $db; // دریافت کانکشن از بیرون
    }
    public function profile()
    {
        $user_id = check_login();
        $stmt = $this->conn->prepare("SELECT is_admin,name,email,phone_number,image,all_task,exist_task,done_task,not_done_task,progres_task FROM users  WHERE id=? ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $data = $stmt->get_result();
        $data = $data->fetch_assoc();
        send_res("Profile Fetched", 200, $data);
    }

    public function update_Profile()
    {
        $user_id = check_login();
        $phone_number = !empty($_POST['phone_number']) ? $_POST['phone_number'] : '09000000000';
        $name = $_POST['name'] ?? send_res('Filed Name is Empty', 422);
        $email = $_POST['email'] ?? null;
        if (!isValidphonenumber($phone_number)) send_res('invalid phone_number', 422);
        if (!isValidEmail($email)) send_res('invalid email', 422);
        $user_data = $this->conn->query("SELECT email,phone_number FROM users WHERE id= '$user_id'");
        $user_data = $user_data->fetch_assoc();
        if ($email != $user_data['email']) {
            $stmt = $this->conn->prepare("SELECT email FROM users WHERE email = ?");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $check_exist_email = $stmt->get_result();
            if ($check_exist_email->num_rows > 0) send_res("email has exist", 422);
        }

        if ($phone_number != $user_data["phone_number"] && $phone_number != '09000000000') {
            $stmt = $this->conn->prepare("SELECT phone_number FROM users WHERE phone_number = ?");
            $stmt->bind_param('s', $phone_number);
            $stmt->execute();
            $check_exist_phone = $stmt->get_result();
            if ($check_exist_phone->num_rows > 0) send_res("phone_number has exist", 422);
        }

        // آپدیت بدون else
        $stmt = $this->conn->prepare('UPDATE users SET email = ?, phone_number = ?, name = ? WHERE id = ?');
        $stmt->bind_param('sssi', $email, $phone_number, $name, $user_id);
        $stmt->execute();

        send_res('Updated Profile Successfully', 200);
    }



    public function set_profile()
    {
        $user_id = check_login();
        if (!empty($_FILES['set_image']['tmp_name'])) {
            if ($_FILES['set_image']['error'] === UPLOAD_ERR_OK) {
                $path = "uploads/users/profile/$user_id/";
                if (!file_exists($path)) {
                    mkdir($path, 0777, true);
                } else {
                    // حذف فایل‌های قبلی
                    array_map('unlink', glob("$path*"));
                }

                if ($this->upload_image($user_id, $path)) {
                    send_res("تصویر با موفقیت بارگذاری شد", 200);
                } else {
                    send_res("بارگذاری تصویر ناموفق بود", 422);
                }
            } else {
                $this->handle_upload_error($_FILES['set_image']['error']);
            }
        } else {
            send_res("فایل ارسال نشده است", 422);
        }
    }

    private function upload_image($user_id, $path)
    {
        $tmpPath = $_FILES['set_image']['tmp_name'];
        $originalName = $_FILES['set_image']['name'];
        $destination = "$path" . basename($originalName);

        if (move_uploaded_file($tmpPath, $destination)) {
            global $conn;
            $conn->query("UPDATE users SET image='$originalName' WHERE id='$user_id'");
            return true;
        }
        return false;
    }

    private function handle_upload_error($error_code)
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'حجم فایل بیشتر از upload_max_filesize در php.ini است.',
            UPLOAD_ERR_FORM_SIZE => 'حجم فایل بیشتر از MAX_FILE_SIZE مشخص‌شده در فرم است.',
            UPLOAD_ERR_PARTIAL => 'فایل به‌صورت کامل بارگذاری نشده است.',
            UPLOAD_ERR_NO_FILE => 'هیچ فایلی ارسال نشده است.',
            UPLOAD_ERR_NO_TMP_DIR => 'پوشه موقت وجود ندارد.',
            UPLOAD_ERR_CANT_WRITE => 'خطا در نوشتن فایل روی دیسک.',
            UPLOAD_ERR_EXTENSION => 'یک افزونه PHP بارگذاری فایل را متوقف کرده است.',
        ];

        $message = isset($errors[$error_code]) ? $errors[$error_code] : 'خطای ناشناخته در بارگذاری فایل.';
        send_res($message, 422);
    }
}
