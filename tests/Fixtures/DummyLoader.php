<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Mapping\Loader\LoaderInterface;

final class DummyLoader implements LoaderInterface
{

	public function loadClassMetadata(ClassMetadata $metadata): bool
	{
		return false;
	}

}
