<?php

class Router
{
    private $routes = [];
    // اضافه کردن مسیر جدید
    public function add($method, $path, $callback)
    {
        $method = strtoupper($method);
        $this->routes[$method][$path] = $callback;
    }

    // اجرا کردن روت مناسب بر اساس آدرس و متد
    public function dispatch()
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // بررسی اینکه آیا روت ثبت شده برای این مسیر وجود دارد یا نه
        if (isset($this->routes[$method][$uri])) {
            call_user_func($this->routes[$method][$uri]);
        } else {
            http_response_code(404);
            echo "404 - Route Not Found!";
        }
    }
}
