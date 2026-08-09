<?php

$routesJson = shell_exec('php artisan route:list --path=api --json');
$routes = json_decode($routesJson, true);

if ($routes === null) {
    echo "Failed to decode JSON: " . json_last_error_msg();
    exit(1);
}

$output = "# API Documentation\n\n";
$output .= "This document outlines all the available API endpoints, their controllers, and the expected request payload data (where applicable).\n\n";

$groupedRoutes = [];
foreach ($routes as $route) {
    if (strpos($route['uri'], 'api/') !== 0 && $route['uri'] !== 'api') continue;
    $controller = explode('@', basename(str_replace('\\', '/', $route['action'])))[0];
    if ($controller === 'Closure') $controller = 'Other';
    $groupedRoutes[$controller][] = $route;
}

foreach ($groupedRoutes as $controller => $ctrlRoutes) {
    $output .= "## " . $controller . "\n\n";
    foreach ($ctrlRoutes as $route) {
        $output .= "### `{$route['method']}` /{$route['uri']}\n";
        $output .= "- **Action:** `{$route['action']}`\n";
        $output .= "- **Middleware:** `" . implode(', ', $route['middleware']) . "`\n";
        
        $action = $route['action'];
        $params = [];
        if (strpos($action, '@') !== false) {
            list($class, $method) = explode('@', $action);
            $filePath = __DIR__ . '/app/Http/Controllers/' . str_replace('App\\Http\\Controllers\\', '', $class) . '.php';
            if (file_exists($filePath)) {
                $content = file_get_contents($filePath);
                
                $methodRegex = '/function\s+' . $method . '\s*\((.*?)\)\s*\{/s';
                if (preg_match($methodRegex, $content, $matches)) {
                    $methodContentStartIndex = strpos($content, $matches[0]);
                    $subContent = substr($content, $methodContentStartIndex, 2000); 
                    
                    $validateRegex = '/validate\(\s*\[(.*?)\]\s*\)/s';
                    if (preg_match($validateRegex, $subContent, $valMatches)) {
                        $rulesRaw = $valMatches[1];
                        $rulesLines = explode(',', $rulesRaw);
                        foreach ($rulesLines as $line) {
                            $line = trim($line);
                            if (preg_match('/[\'"]([^\'"]+)[\'"]\s*=>\s*[\'"]([^\'"]+)[\'"]/', $line, $ruleMatch)) {
                                $params[$ruleMatch[1]] = $ruleMatch[2];
                            }
                        }
                    }
                }
            }
        }
        
        if (!empty($params)) {
            $output .= "- **Request Payload / Data:**\n";
            $output .= "  ```json\n  {\n";
            foreach ($params as $key => $val) {
                $output .= "    \"{$key}\": \"{$val}\",\n";
            }
            $output .= "  }\n  ```\n";
        } else if (in_array($route['method'], ['POST', 'PUT', 'PATCH']) || strpos($route['method'], 'POST') !== false) {
             $output .= "- **Request Payload / Data:** *(Check Controller for exact fields, may use custom Request or direct input)*\n";
        }
        
        $output .= "\n";
    }
}

file_put_contents(__DIR__ . '/api_documentation.md', $output);
echo "Documentation generated at api_documentation.md";

