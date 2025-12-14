<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
// پاسخ به درخواست پیش‌پرواز OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// کدهای دیگر API ...

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'connect.php';
require_once 'router.php';
require_once 'controllers/AuthController.php';
require_once 'controllers/TaskController.php';
require_once 'controllers/UserController.php';
require_once 'controllers/TicketController.php';
require_once 'controllers/ProfileController.php';
require_once 'controllers/subscriptonController.php';

include "globalmethod.php";
$router = new Router();
$auth = new AuthController($conn);
$task = new TaskController($conn);
$user = new UserController($conn);
$profile = new ProfileController($conn);
$ticket = new TicketController($conn);
$subscriptioin = new SubscriptionController($conn);
// AuthController
$router->add('POST', '/login', [$auth, 'login']);
$router->add('POST', '/singup', [$auth, 'singup']);
$router->add('POST', '/logout', [$auth, 'logout']);

// TaskController
$router->add('POST', '/addtask', [$task, 'add_task']);
$router->add('POST', '/deletetask', [$task, 'delete_task']);
$router->add('POST', '/addtask', [$task, 'add_task']);
$router->add('GET', '/showtasks', [$task, 'show_tasks']);
$router->add('POST', '/addtask', [$task, 'add_task']);
$router->add('POST', '/changesort', [$task, 'change_sort']);
$router->add('POST', '/addtask', [$task, 'add_task']);
$router->add('POST', '/edit_task', [$task, 'edit_task']);
$router->add('POST', '/addtask', [$task, 'add_task']);
$router->add('GET', '/admin_show_task', [$task, 'admin_show_task']);
$router->add('GET', '/user_show_task', [$task, 'user_show_task']);
$router->add('POST', '/set_location', [$task, 'task_location']);





// UserController
$router->add('POST', '/edit_perm', [$user, 'edit_user_perm']);
$router->add('GET', '/search_user', [$user, 'search_users']);
$router->add('GET', '/show_users', [$user, 'show_users']);
$router->add('POST', '/add_user', [$user, 'add_user_by_admin']);
$router->add('POST', '/update_password', [$user, 'update_password']);

// ProfileController
$router->add('POST', '/profile', [$profile, 'profile']);
$router->add('POST', '/update_profile', [$profile, 'update_profile']);
$router->add('POST', '/set_profile', [$profile, 'set_profile']);

// ticket controller
$router->add('POST', '/create_ticket', [$ticket, 'create_ticket']);
$router->add('POST', '/send_message', [$ticket, 'send_message']);
$router->add('GET', '/show_ticket', [$ticket, 'show_ticket']);
$router->add('GET', '/show_message', [$ticket, 'show_message']);
$router->add('POST', '/change_status_ticket',  [$ticket, 'change_status_ticket']);



// sub controller
$router->add('GET', '/show_sub',  [$subscriptioin, 'show_sub']);
$router->add('POST', '/add_sub',  [$subscriptioin, 'add_sub']);
$router->add('POST', '/edit_sub',  [$subscriptioin, 'edit_sub']);
$router->add('POST', '/delete_sub',  [$subscriptioin, 'delete_sub']);
$router->add('POST', '/add_sub_for_user',  [$subscriptioin, 'add_sub_for_user']);
$router->add('GET', '/show_user_subscription',  [$subscriptioin, 'show_user_subscription']);
$router->add('POST', '/add_option',  [$subscriptioin, 'add_option_sub']);
$router->add('POST', '/delete_option',  [$subscriptioin, 'delete_option_sub']);
$router->add('GET', '/show_option',  [$subscriptioin, 'show_option_sub']);
$router->add('POST', '/option_data',  [$subscriptioin, 'option_data']);


$router->dispatch();
