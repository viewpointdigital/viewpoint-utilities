<?php
/**
 * Container to support dependency injection.
 *
 * @package Viewpoint
 */

namespace Viewpoint\Utilities;

use Exception;
use ReflectionException;
use ReflectionClass;
use ReflectionNamedType;

/**
 * Container to support dependency injection.
 */
class Container {
	/**
	 * Class bindings.
	 *
	 * @var array
	 */
	private array $bindings = [];

	public function __construct( private array $config ) {
	}

	public function has( string $id ): bool {
		return array_key_exists( $id, $this->config );
	}

	/**
	 * Set class binding
	 *
	 * @param string   $id      Id.
	 * @param callable $factory Object instance.
	 * @return void
	 */
	public function set( $id, $factory ) {
		$this->bindings[ $id ] = $factory;
	}

	/**
	 * Get binding.
	 *
	 * @param string $id Id.
	 * @throws Exception Target binding does not exist.
	 * @return callable
	 */
	public function get( $id ) {
		if ( ! isset( $this->bindings[ $id ] ) ) {
			throw new Exception( 'Target binding [$id] does not exist.' );
		}

		$factory = $this->bindings[ $id ];

		return $factory( $this );
	}

	/**
	 * Build a class instance.
	 *
	 * @param string $class Class name.
	 * @throws Exception Can't build it.
	 * @return callable
	 */
	public function build( string $class ) {
		try {
			$reflector = new ReflectionClass( $class );
		} catch ( ReflectionException $e ) {
			throw new Exception( 'Target class [$class] does not exist.', 0, $e );
		}

		// If the type is not instantiable, such as an Interface or Abstract Class.
		if ( ! $reflector->isInstantiable() ) {
			throw new Exception( 'Target [$class] is not instantiable.' );
		}

		$constructor = $reflector->getConstructor();

		// If there are no constructor, that means there are no dependencies.
		if ( null === $constructor ) {
			return new $class();
		}

		$parameters   = $constructor->getParameters();
		$dependencies = [];

		foreach ( $parameters as $parameter ) {
			$type = $parameter->getType();

			if ( ! $type instanceof ReflectionNamedType || $type->isBuiltin() ) {
				// Resolve a non-class hinted primitive dependency.
				if ( $parameter->isDefaultValueAvailable() ) {
					$dependencies[] = $parameter->getDefaultValue();
				} elseif ( $parameter->isVariadic() ) {
					$dependencies[] = [];
				} else {
					throw new Exception( "Unresolvable dependency [$parameter] in class {$parameter->getDeclaringClass()->getName()}" );
				}
			}

			$name = $type->getName();

			// Resolve a class based dependency from the container.
			try {
				$dependency     = $this->get( $name );
				$dependencies[] = $dependency;
			} catch ( Exception $e ) {
				if ( $parameter->isOptional() ) {
					$dependencies[] = $parameter->getDefaultValue();
				} else {
					$dependency = $this->build( $parameter->getType()->getName() );
					$this->set( $name, $dependency );
					$dependencies[] = $dependency;
				}
			}
		}

		return $reflector->newInstanceArgs( $dependencies );
	}
}
