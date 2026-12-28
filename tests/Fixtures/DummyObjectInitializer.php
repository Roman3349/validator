<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Validator\ObjectInitializerInterface;

final class DummyObjectInitializer implements ObjectInitializerInterface
{

	public function initialize(object $object): void
	{
		// Dummy implementation for testing purposes
	}

}
