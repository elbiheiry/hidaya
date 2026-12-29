<?php

namespace Tests\Unit;

use App\Exceptions\Handler;
use App\Http\Middleware\ApiUser;
use App\Models\ApiLogs;
use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\MySqlConnection;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use PDOException;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

class ApiDatabaseFailureTest extends TestCase
{
    private $previousContainer;
    private $previousFacadeApplication;
    private $previousResolver;
    private $previousDispatcher;
    private Container $container;
    private MySqlConnection $connection;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previousContainer = Container::getInstance();
        $this->previousFacadeApplication = Facade::getFacadeApplication();
        $this->previousResolver = Model::getConnectionResolver();
        $this->previousDispatcher = Model::getEventDispatcher();
        $this->container = new Container;
        Container::setInstance($this->container);
        Facade::setFacadeApplication($this->container);
        Facade::clearResolvedInstances();

        $this->connection = $this->getMockBuilder(MySqlConnection::class)
            ->setConstructorArgs([null, 'test'])
            ->onlyMethods(['insert', 'getLastInsertId'])
            ->getMock();
        $this->connection->method('getLastInsertId')->willReturn(1);
        $resolver = new ConnectionResolver(['mysql' => $this->connection]);
        $resolver->setDefaultConnection('mysql');
        Model::setConnectionResolver($resolver);
        Model::unsetEventDispatcher();

        Auth::swap($this->createStub(Guard::class));
        $this->logger = $this->createMock(LoggerInterface::class);
        Log::swap($this->logger);

        $factory = $this->createStub(ResponseFactory::class);
        $factory->method('json')->willReturnCallback(
            fn ($data, $status = 200) => new JsonResponse($data, $status)
        );
        $this->container->instance(ResponseFactory::class, $factory);
        $loader = new ArrayLoader;
        foreach (['en', 'ar'] as $locale) {
            $loader->addMessages($locale, 'api_common', require dirname(__DIR__, 2).'/resources/lang/'.$locale.'/api_common.php');
        }
        $this->container->instance('translator', new Translator($loader, 'en'));
    }

    protected function tearDown(): void
    {
        if ($this->previousResolver) {
            Model::setConnectionResolver($this->previousResolver);
        } else {
            Model::unsetConnectionResolver();
        }
        if ($this->previousDispatcher) {
            Model::setEventDispatcher($this->previousDispatcher);
        }
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->previousFacadeApplication);
        Container::setInstance($this->previousContainer);

        parent::tearDown();
    }

    public function testSuccessfulLoggingPreservesRequestButDoesNotStoreCredentials(): void
    {
        $request = $this->request('api/login', [
            'phone_number' => 'test-phone',
            'device_type' => 'ANDROID',
            'password' => 'test-secret',
            'password_confirmation' => 'test-secret',
            'current_password' => 'test-secret',
            'old_password' => 'test-secret',
            'new_password' => 'test-secret',
            'token' => 'test-secret',
            'access_token' => 'test-secret',
            'refresh_token' => 'test-secret',
            'otp' => 'test-secret',
        ]);
        $this->connection->expects($this->once())->method('insert')
            ->with($this->stringContains('api_log'), $this->callback(function ($bindings) {
                $payload = array_values(array_filter($bindings, fn ($value) =>
                    is_string($value) && str_starts_with($value, '{')
                ));
                $this->assertCount(1, $payload);
                $this->assertSame([
                    'phone_number' => 'test-phone',
                    'device_type' => 'ANDROID',
                ], json_decode($payload[0], true));

                return true;
            }))->willReturn(true);
        $this->logger->expects($this->never())->method('warning');

        $response = (new ApiUser)->handle($request, function ($request) {
            $this->assertSame('test-secret', $request->input('password'));

            return new JsonResponse(['status' => 'true']);
        });

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testLoggingFailureWarnsWithoutCredentialsAndContinues(): void
    {
        $request = $this->request('api/login');
        $this->connection->expects($this->once())->method('insert')
            ->willThrowException($this->queryException(1040));
        $this->logger->expects($this->once())->method('warning')->with(
            'API request database logging failed.',
            ['uri' => 'api/login', 'sqlstate' => '08004', 'driver_code' => 1040]
        );
        $expected = new JsonResponse(['status' => 'true']);

        $this->assertSame($expected, (new ApiUser)->handle($request, fn () => $expected));
    }

    public function testExcludedRoutesDoNotWriteLogs(): void
    {
        $this->connection->expects($this->never())->method('insert');

        foreach (['api/api-log', 'api/cron-push-notify'] as $uri) {
            $request = $this->request($uri);
            $response = (new ApiUser)->handle($request, fn () => new JsonResponse([]));
            $this->assertSame(200, $response->getStatusCode());
        }
    }

    public function testDownstreamExceptionsAreNotSwallowedByLogging(): void
    {
        $request = $this->request('api/login');
        $this->connection->method('insert')->willReturn(true);
        $this->logger->expects($this->never())->method('warning');
        $exception = $this->queryException(1040);
        $this->expectExceptionObject($exception);

        (new ApiUser)->handle($request, function () use ($exception) {
            throw $exception;
        });
    }

    public function testProgrammingErrorsInLoggingAreNotSwallowed(): void
    {
        $request = $this->request('api/login');
        $this->connection->method('insert')->willThrowException(new RuntimeException('Unexpected failure'));
        $this->logger->expects($this->never())->method('warning');
        $this->expectException(RuntimeException::class);

        (new ApiUser)->handle($request, fn () => new JsonResponse([]));
    }

    public function testConnectionLimitsReturnSafe503WithoutRequiringJsonAcceptHeader(): void
    {
        $handler = new Handler($this->container);

        foreach ([1040, 1203] as $code) {
            $response = $handler->render($this->request('api/login'), $this->queryException($code));

            $this->assertSame(503, $response->getStatusCode());
            $this->assertSame([
                'status' => 'false',
                'message' => 'Service temporarily unavailable. Please try again later.',
                'error' => 503,
            ], $response->getData(true));
        }
    }

    public function testFailedLoggingAndSaturatedLoginProduce503(): void
    {
        $request = $this->request('api/login');
        $this->connection->method('insert')->willThrowException($this->queryException(1040));
        $this->logger->expects($this->once())->method('warning');
        $handler = new Handler($this->container);

        try {
            (new ApiUser)->handle($request, fn () => ApiLogs::create(['uri' => 'api/login']));
            $this->fail('The downstream database exception must propagate.');
        } catch (QueryException $exception) {
            $this->assertSame(503, $handler->render($request, $exception)->getStatusCode());
        }
    }

    public function testConnectionLimitResponseUsesCurrentLocale(): void
    {
        $this->container->make('translator')->setLocale('ar');

        $response = (new Handler($this->container))->render(
            $this->request('api/login'),
            $this->queryException(1040)
        );

        $this->assertSame(
            $this->container->make('translator')->get('api_common.service_unavailable'),
            $response->getData(true)['message']
        );
        $this->assertNotSame('Service temporarily unavailable. Please try again later.', $response->getData(true)['message']);
    }

    public function testConnectionLimitReportingDoesNotLogSqlOrBindings(): void
    {
        $this->logger->expects($this->once())->method('error')->with(
            'Database connection limit reached.',
            ['connection' => 'mysql', 'driver_code' => 1040]
        );

        (new Handler($this->container))->report($this->queryException(1040));
    }

    public function testOtherDatabaseErrorsUseExistingExceptionHandling(): void
    {
        $handler = new Handler($this->container);
        $expected = new JsonResponse(['existing' => 'handler'], 500);
        $handler->renderable(fn (QueryException $exception) => $expected);

        $this->assertSame($expected, $handler->render($this->request('api/login'), $this->queryException(1146)));
    }

    public function testJsonClientsOutsideApiRoutesReceive503(): void
    {
        $request = $this->request('login');
        $request->headers->set('Accept', 'application/json');

        $response = (new Handler($this->container))->render($request, $this->queryException(1040));

        $this->assertSame(503, $response->getStatusCode());
    }

    private function request(string $uri, array $input = []): Request
    {
        $request = Request::create('/'.$uri, 'POST', $input);
        $route = new Route('POST', $uri, fn () => null);
        $route->bind($request);
        $request->setRouteResolver(fn () => $route);
        $this->container->instance('request', $request);

        return $request;
    }

    private function queryException(int $code): QueryException
    {
        $previous = new PDOException('Database unavailable');
        $previous->errorInfo = ['08004', $code, 'Database unavailable'];

        return new QueryException('mysql', 'insert into api_log (request) values (?)', ['test-secret'], $previous);
    }
}
