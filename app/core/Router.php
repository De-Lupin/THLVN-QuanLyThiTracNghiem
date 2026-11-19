<?php
// Quy ước URL:  /<vai-tro>/<ten-controller>/<hanh-dong>
// Ví dụ: /lecturer/question/index  ->  app/controllers/lecturer/QuestionController.php
class Router
{
    public function dispatch(string $url): void
    {
        $parts      = explode('/', trim($url, '/'));
        $folder     = $parts[0] ?: 'home';
        $controller = ucfirst($parts[1] ?? 'home') . 'Controller';
        $action     = $parts[2] ?? 'index';

        $file = ROOT . "/app/controllers/$folder/$controller.php";
        if (!is_file($file)) {
            http_response_code(404);
            exit('404 - Không tìm thấy trang');
        }
        require $file;
        (new $controller())->$action();
    }
}
