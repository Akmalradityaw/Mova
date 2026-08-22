<?php

namespace Mova\Console\Commands;

use Mova\Application;
use Mova\Console\Input;
use Mova\Routing\Router;

class RouteListCommand extends BaseCommand
{
    protected string $signature = 'route:list';
    protected string $description = 'Show all registered routes';

    public function execute(Input $input): int
    {
        $version = Application::VERSION;

        $M = $this->CLI_MINT ?? "\033[36;1m";
        $W = $this->CLI_WHITE ?? "\033[37;1m";
        $S = $this->CLI_SLATE ?? "\033[90m";
        $D = $this->CLI_DIM ?? "\033[2m";
        $R = $this->CLI_RESET ?? "\033[0m";

        $this->line('');
        $this->line("  \033[42;30;1m MOVA ROUTE LIST \033[0m {$M}v{$version}{$R}");
        $this->line('');

        $router = Router::getInstance();
        $routes = $router->getRoutes();

        if (empty($routes)) {
            $this->line("  \033[43;30;1m INFO \033[0m No HTTP routes registered yet.");
            $this->line('');
            return 0;
        }

        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  {$D}METHOD       URI                                      NAME / ACTION{$R}");
        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");

        foreach ($routes as $route) {
            $method = strtoupper($route->getMethod());
            $uri = $route->getUri();
            $name = $route->getName() ?? '';
            $action = method_exists($route, 'getAction') ? $route->getAction() : '';
            $action = match (true) {
                $action instanceof \Closure => 'Closure',
                is_string($action)          => $action,
                default                      => '-',
            };

            $badge = match ($method) {
                'GET'    => "\033[46;30;1m GET \033[0m",
                'POST'   => "\033[42;30;1m POST \033[0m",
                'PUT'    => "\033[43;30;1m PUT \033[0m",
                'PATCH'  => "\033[43;30;1m PATCH \033[0m",
                'DELETE' => "\033[41;37;1m DELETE \033[0m",
                default  => "\033[47;30;1m {$method} \033[0m",
            };

            // Highlighting URI parameter {id}
            $formattedUri = preg_replace('/\{([^}]+)\}/', "{$M}{\$1}{$R}", $uri);

            // Show Route Name if present, otherwise show Handler Action
            $info = !empty($name) ? "{$W}{$name}{$R}" : "{$D}" . ($action ?: '-') . "{$R}";

            $this->line(sprintf("  %-12s %-50s %s", $badge, $formattedUri, $info));
        }

        $total = count($routes);

        $this->line("  {$S}─────────────────────────────────────────────────────────────────────────────{$R}");
        $this->line("  {$S}Total Routes:{$R} {$W}{$total}{$R} registered HTTP endpoints.");
        $this->line('');

        return 0;
    }
}