<?php

namespace Core;

/**
 * Base Controller (Aplikasi SDM)
 */
class Controller
{
    public function view($view, $data = [])
    {
        extract($data);
        include '../app/Views/' . $view . '.php';
    }

    public function model($model)
    {
        require_once '../app/Models/' . $model . '.php';
        $class = "Models\\" . $model;
        return new $class();
    }

    protected function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
