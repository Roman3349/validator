<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Cache\Adapter\NullAdapter;
use Symfony\Component\Translation\IdentityTranslator;

final class DummyServiceFactory
{

	public function createCache(): NullAdapter
	{
		return new NullAdapter();
	}

	public function createLoader(): DummyLoader
	{
		return new DummyLoader();
	}

	public function createObjectInitializer(): DummyObjectInitializer
	{
		return new DummyObjectInitializer();
	}

	public function createTranslator(): IdentityTranslator
	{
		return new IdentityTranslator();
	}

}
