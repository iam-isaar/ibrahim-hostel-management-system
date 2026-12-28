<?php
// Escape output to stop XSS
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function pkr($amount): string
{
    return 'PKR ' . number_format((float) $amount);
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}
