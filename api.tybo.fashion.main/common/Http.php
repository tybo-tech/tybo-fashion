<?php

/** Shared JSON HTTP helpers for v2 endpoints. */

function json_response($data, $status = 200)
{
    if (!headers_sent()) {
        http_response_code($status);
    }
    echo json_encode($data);
    exit;
}

function json_error($message, $status = 400)
{
    json_response(array('error' => $message), $status);
}

function read_json_body()
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw);
    if (!is_object($data)) {
        json_error('A JSON object body is required.', 400);
    }
    return $data;
}

function require_method($method)
{
    $actual = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '';
    if ($actual !== $method) {
        json_error('Use ' . $method . '.', 405);
    }
}

function client_ip()
{
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
}