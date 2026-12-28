<?php declare(strict_types = 1);

namespace Tests\Cases;

use Closure;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Contributte\Validator\DI\ValidatorExtension;
use Nette\DI\Compiler;
use Nette\DI\Container;
use Nette\DI\ContainerLoader;
use Nette\DI\Definitions\Statement;
use ReflectionProperty;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Adapter\NullAdapter;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\Translator;
use Symfony\Component\Validator\Mapping\Loader\LoaderChain;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Tester\Assert;
use Tests\Fixtures\DummyLoader;
use Tests\Fixtures\DummyObjectInitializer;
use Tests\Fixtures\DummyServiceFactory;

require __DIR__ . '/../bootstrap.php';

/**
 * @param mixed[] $config
 * @param mixed[] $services
 */
function createContainer(array $config, ?string $key = null, array $services = []): Container
{
	$tempDir = Environment::getTestDir();
	$loader = new ContainerLoader($tempDir, true);

	$containerClass = $loader->load(static function (Compiler $compiler) use ($tempDir, $config, $services): void {
		$compiler->addExtension('validator', new ValidatorExtension());
		$compiler->addConfig(['parameters' => ['tempDir' => $tempDir], 'validator' => $config]);
		$compiler->addConfig(['services' => [new Statement(Translator::class, ['en']), ...$services]]);
	}, $key);

	return new $containerClass();
}

function assertValidatorBuilderProperty(
	Container $container,
	string $propertyName,
	Closure $assertion
): void
{
	$validatorBuilder = $container->getService('validator.validatorBuilder');
	$property = new ReflectionProperty($validatorBuilder, $propertyName);
	$value = $property->getValue($validatorBuilder);

	$assertion($value);
}

// testCreateValidator
Toolkit::test(function (): void {
	$container = createContainer([], 'testCreateValidator');

	$validator = $container->getByType(ValidatorInterface::class);
	Assert::type(ValidatorInterface::class, $validator);
});

// testAttributesMapping
Toolkit::test(function (): void {
	$container = createContainer([
		'mapping' => [
			'attributes' => true,
		],
	], 'testAttributesMapping');

	assertValidatorBuilderProperty($container, 'enableAttributeMapping', static function ($value): void {
		Assert::true($value);
	});
});

// testXmlMapping
Toolkit::test(function (): void {
	$container = createContainer([
		'mapping' => [
			'xml' => [
				__DIR__ . '/validator.xml',
			],
		],
	], 'testXmlMapping');

	assertValidatorBuilderProperty($container, 'xmlMappings', static function ($value): void {
		Assert::same([__DIR__ . '/validator.xml'], $value);
	});
});

// testYamlMapping
Toolkit::test(function (): void {
	$container = createContainer([
		'mapping' => [
			'yaml' => [
				__DIR__ . '/validator.yml',
			],
		],
	], 'testYamlMapping');

	assertValidatorBuilderProperty($container, 'yamlMappings', static function ($value): void {
		Assert::same([__DIR__ . '/validator.yml'], $value);
	});
});

// testMethodMapping
Toolkit::test(function (): void {
	$container = createContainer([
		'mapping' => [
			'methods' => [
				'provideConstraints',
			],
		],
	], 'testMethodMapping');

	assertValidatorBuilderProperty($container, 'methodMappings', static function ($value): void {
		Assert::same(['provideConstraints'], $value);
	});
});

// testLoaders
Toolkit::test(function (): void {
	$container = createContainer([
		'loaders' => [
			new Statement(LoaderChain::class, [[]]),
		],
	], 'testLoaders');

	assertValidatorBuilderProperty($container, 'loaders', static function ($value): void {
		Assert::type('list', $value);
		Assert::type(LoaderChain::class, $value[0]);
	});
});

// testDefaultCache
Toolkit::test(function (): void {
	$container = createContainer([], 'testDefaultCache');
	assertValidatorBuilderProperty($container, 'mappingCache', static function ($value): void {
		Assert::type(FilesystemAdapter::class, $value);
	});
});

// testCustomCache
Toolkit::test(function (): void {
	$container = createContainer([
		'cache' => new Statement(NullAdapter::class),
	], 'testCustomCache');
	assertValidatorBuilderProperty($container, 'mappingCache', static function ($value): void {
		Assert::type(NullAdapter::class, $value);
	});
});

// testDisableCache
Toolkit::test(function (): void {
	$container = createContainer(['cache' => null], 'testDisableCache');
	assertValidatorBuilderProperty($container, 'mappingCache', static function ($value): void {
		Assert::type(ArrayAdapter::class, $value);
	});
});

// testNoTranslator
Toolkit::test(function (): void {
	$container = createContainer([
		'translation' => [
			'translator' => false,
		],
	], 'testNoTranslator');

	assertValidatorBuilderProperty($container, 'translator', static function ($value): void {
		Assert::null($value);
	});
});

// testAutowiredTranslator
Toolkit::test(function (): void {
	$container = createContainer([
		'translation' => [
			'domain' => 'validation',
		],
	], 'testAutowiredTranslator');

	assertValidatorBuilderProperty($container, 'translator', static function ($value): void {
		Assert::type(Translator::class, $value);
	});
	assertValidatorBuilderProperty($container, 'translationDomain', static function ($value): void {
		Assert::same('validation', $value);
	});
});

// testSpecificTranslator
Toolkit::test(function (): void {
	$container = createContainer([
		'translation' => [
			'translator' => new Statement(IdentityTranslator::class),
		],
	], 'testSpecificTranslator');

	assertValidatorBuilderProperty($container, 'translator', static function ($value): void {
		Assert::type(IdentityTranslator::class, $value);
	});
});

// testReferencedServices
Toolkit::test(function (): void {
	$container = createContainer([
		'cache' => '@' . NullAdapter::class,
		'loaders' => ['@' . LoaderChain::class],
		'objectInitializers' => ['@' . DummyObjectInitializer::class],
		'translation' => [
			'translator' => '@' . IdentityTranslator::class,
		],
	], 'testReferencedServices', [
		NullAdapter::class,
		new Statement(LoaderChain::class, [[]]),
		DummyObjectInitializer::class,
		IdentityTranslator::class,
	]);

	assertValidatorBuilderProperty($container, 'mappingCache', static function ($value) use ($container): void {
		Assert::same($container->getByType(NullAdapter::class), $value);
	});
	assertValidatorBuilderProperty($container, 'loaders', static function ($value) use ($container): void {
		Assert::same([$container->getByType(LoaderChain::class)], $value);
	});
	assertValidatorBuilderProperty($container, 'initializers', static function ($value) use ($container): void {
		Assert::same([$container->getByType(DummyObjectInitializer::class)], $value);
	});
	assertValidatorBuilderProperty($container, 'translator', static function ($value) use ($container): void {
		Assert::same($container->getByType(IdentityTranslator::class), $value);
	});
});

// testServiceForms
Toolkit::test(function (): void {
	$services = [
		'cache' => NullAdapter::class,
		'loader' => DummyLoader::class,
		'initializer' => DummyObjectInitializer::class,
		'translator' => IdentityTranslator::class,
	];
	$methods = [
		'cache' => '@factory::createCache',
		'loader' => '@factory::createLoader',
		'initializer' => '@factory::createObjectInitializer',
		'translator' => '@factory::createTranslator',
	];

	// [services in config, whether registered services are used]
	$forms = [
		'className' => [$services, false],
		'statement' => [array_map(static fn (string $class): Statement => new Statement($class), $services), false],
		'method' => [$methods, false],
		'methodStatement' => [array_map(static fn (string $method): Statement => new Statement($method), $methods), false],
		'serviceName' => [array_combine(array_keys($services), array_map(static fn (string $name): string => '@' . $name, array_keys($services))), true],
	];

	foreach ($forms as $form => [$config, $registered]) {
		$container = createContainer([
			'cache' => $config['cache'],
			'loaders' => [$config['loader']],
			'objectInitializers' => [$config['initializer']],
			'translation' => ['translator' => $config['translator']],
		], 'testServiceForms.' . $form, $services + ['factory' => DummyServiceFactory::class]);

		foreach (['mappingCache' => 'cache', 'loaders' => 'loader', 'initializers' => 'initializer', 'translator' => 'translator'] as $property => $name) {
			assertValidatorBuilderProperty($container, $property, static function ($value) use ($container, $services, $name, $form, $registered): void {
				if (is_array($value)) {
					Assert::count(1, $value, $form);
					$value = $value[0];
				}

				Assert::type($services[$name], $value, $form);
				Assert::same($registered, $container->getService($name) === $value, $form . ' ' . $name);
			});
		}
	}
});
