<?php

// Rotas da API para Student Social Network

// Middleware de autenticação
$authMiddleware = new \App\Middleware\AuthMiddleware();
$csrfMiddleware = new \App\Middleware\CsrfMiddleware();

// Rotas de autenticação (públicas)
Route::post('/auth/register', [\App\Controllers\AuthController::class, 'register']);
Route::post('/auth/login', [\App\Controllers\AuthController::class, 'login']);
Route::post('/auth/refresh', [\App\Controllers\AuthController::class, 'refresh']);
Route::get('/auth/activate/{token}', [\App\Controllers\AuthController::class, 'activate']);
Route::post('/auth/request-password-reset', [\App\Controllers\AuthController::class, 'requestPasswordReset']);
Route::get('/auth/csrf-token', [\App\Controllers\AuthController::class, 'getCsrfToken']);

// Rotas protegidas por autenticação
Route::group(['middleware' => 'auth'], function() use ($authMiddleware) {
    
    // Autenticação
    Route::post('/auth/logout', [\App\Controllers\AuthController::class, 'logout']);
    Route::post('/auth/change-password', [\App\Controllers\AuthController::class, 'changePassword']);
    
    // Usuários
    Route::get('/users/{id}', [\App\Controllers\UserController::class, 'getProfile']);
    Route::put('/users/{id}', [\App\Controllers\UserController::class, 'updateProfile']);
    Route::get('/users/search', [\App\Controllers\UserController::class, 'searchUsers']);
    Route::get('/users/by-school', [\App\Controllers\UserController::class, 'getUsersBySchool']);
    Route::get('/users/by-interests', [\App\Controllers\UserController::class, 'getUsersByInterests']);
    Route::post('/users/{id}/follow', [\App\Controllers\UserController::class, 'follow']);
    Route::delete('/users/{id}/follow', [\App\Controllers\UserController::class, 'unfollow']);
    Route::get('/users/{id}/followers', [\App\Controllers\UserController::class, 'getFollowers']);
    Route::get('/users/{id}/following', [\App\Controllers\UserController::class, 'getFollowing']);
    Route::get('/users/{id}/is-following', [\App\Controllers\UserController::class, 'isFollowing']);
    Route::get('/users/suggested', [\App\Controllers\UserController::class, 'getSuggestedUsers']);
    
    // Posts
    Route::get('/posts/feed', [\App\Controllers\PostController::class, 'getFeed']);
    Route::post('/posts', [\App\Controllers\PostController::class, 'createPost']);
    Route::get('/posts/{id}', [\App\Controllers\PostController::class, 'getPost']);
    Route::put('/posts/{id}', [\App\Controllers\PostController::class, 'updatePost']);
    Route::delete('/posts/{id}', [\App\Controllers\PostController::class, 'deletePost']);
    Route::post('/posts/{id}/like', [\App\Controllers\PostController::class, 'likePost']);
    Route::delete('/posts/{id}/like', [\App\Controllers\PostController::class, 'unlikePost']);
    Route::get('/posts/{id}/likes', [\App\Controllers\PostController::class, 'getLikes']);
    Route::get('/posts/{id}/comments', [\App\Controllers\PostController::class, 'getComments']);
    Route::get('/posts/search', [\App\Controllers\PostController::class, 'searchPosts']);
    Route::get('/posts/by-tag', [\App\Controllers\PostController::class, 'getPostsByTag']);
    Route::get('/users/{id}/posts', [\App\Controllers\PostController::class, 'getPostsByUser']);
    
    // Comentários
    Route::post('/posts/{id}/comments', [\App\Controllers\CommentController::class, 'createComment']);
    Route::put('/comments/{id}', [\App\Controllers\CommentController::class, 'updateComment']);
    Route::delete('/comments/{id}', [\App\Controllers\CommentController::class, 'deleteComment']);
    Route::get('/comments/{id}/replies', [\App\Controllers\CommentController::class, 'getReplies']);
    Route::get('/users/{id}/comments', [\App\Controllers\CommentController::class, 'getCommentsByUser']);
    Route::get('/comments/search', [\App\Controllers\CommentController::class, 'searchComments']);
});

// Rotas para administradores e moderadores
Route::group(['middleware' => 'moderator'], function() use ($authMiddleware) {
    
    // Moderação de conteúdo
    Route::post('/moderation/posts/{id}/moderate', [\App\Controllers\ModerationController::class, 'moderatePost']);
    Route::post('/moderation/comments/{id}/moderate', [\App\Controllers\ModerationController::class, 'moderateComment']);
    Route::get('/moderation/reports', [\App\Controllers\ModerationController::class, 'getReports']);
    Route::post('/moderation/reports/{id}/resolve', [\App\Controllers\ModerationController::class, 'resolveReport']);
});

// Rotas para administradores
Route::group(['middleware' => 'admin'], function() use ($authMiddleware) {
    
    // Administração do sistema
    Route::get('/admin/users', [\App\Controllers\AdminController::class, 'getUsers']);
    Route::put('/admin/users/{id}/role', [\App\Controllers\AdminController::class, 'updateUserRole']);
    Route::put('/admin/users/{id}/status', [\App\Controllers\AdminController::class, 'updateUserStatus']);
    Route::get('/admin/statistics', [\App\Controllers\AdminController::class, 'getStatistics']);
    Route::get('/admin/audit-logs', [\App\Controllers\AdminController::class, 'getAuditLogs']);
});

// Classe auxiliar para gerenciar rotas
class Route
{
    private static array $routes = [];
    private static array $middlewareGroups = [];
    
    public static function post(string $path, array $handler): void
    {
        self::addRoute('POST', $path, $handler);
    }
    
    public static function get(string $path, array $handler): void
    {
        self::addRoute('GET', $path, $handler);
    }
    
    public static function put(string $path, array $handler): void
    {
        self::addRoute('PUT', $path, $handler);
    }
    
    public static function delete(string $path, array $handler): void
    {
        self::addRoute('DELETE', $path, $handler);
    }
    
    public static function group(array $attributes, callable $callback): void
    {
        $middleware = $attributes['middleware'] ?? null;
        
        if ($middleware) {
            self::$middlewareGroups[] = $middleware;
        }
        
        $callback();
        
        if ($middleware) {
            array_pop(self::$middlewareGroups);
        }
    }
    
    private static function addRoute(string $method, string $path, array $handler): void
    {
        self::$routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => self::$middlewareGroups
        ];
    }
    
    public static function dispatch(string $method, string $path): void
    {
        foreach (self::$routes as $route) {
            if ($route['method'] === $method && self::matchPath($route['path'], $path)) {
                self::executeRoute($route, $path);
                return;
            }
        }
        
        // Rota não encontrada
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Route not found'
        ]);
    }
    
    private static function matchPath(string $routePath, string $requestPath): bool
    {
        // Converter parâmetros da rota em regex
        $pattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $routePath);
        $pattern = '#^' . $pattern . '$#';
        
        return preg_match($pattern, $requestPath);
    }
    
    private static function executeRoute(array $route, string $requestPath): void
    {
        // Aplicar middleware
        if (!empty($route['middleware'])) {
            foreach ($route['middleware'] as $middleware) {
                if (!$middleware::handle()) {
                    return;
                }
            }
        }
        
        // Extrair parâmetros da URL
        $params = self::extractParams($route['path'], $requestPath);
        
        // Executar controller
        $controller = new $route['handler'][0]();
        $method = $route['handler'][1];
        
        if (!empty($params)) {
            $controller->$method(...array_values($params));
        } else {
            $controller->$method();
        }
    }
    
    private static function extractParams(string $routePath, string $requestPath): array
    {
        $params = [];
        
        // Extrair nomes dos parâmetros da rota
        preg_match_all('/\{([^}]+)\}/', $routePath, $paramNames);
        
        // Extrair valores dos parâmetros da request
        $routePattern = preg_replace('/\{([^}]+)\}/', '([^/]+)', $routePath);
        $routePattern = '#^' . $routePattern . '$#';
        
        if (preg_match($routePattern, $requestPath, $matches)) {
            array_shift($matches); // Remover match completo
            
            foreach ($paramNames[1] as $index => $paramName) {
                if (isset($matches[$index])) {
                    $params[$paramName] = $matches[$index];
                }
            }
        }
        
        return $params;
    }
}
