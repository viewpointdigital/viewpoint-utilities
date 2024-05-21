<?php

namespace Viewpoint\Utilities;

use Viewpoint\Utilities\Singleton;

/**
 * Logger
 *
 * The logging class is the most known and praised use of the Singleton pattern.
 * In most cases, you need a single logging object that writes to a single log
 * file (control over shared resource). You also need a convenient way to access
 * that instance from any context of your app (global access point).
 */
class Logger extends Singleton {

	/**
	 * A file pointer resource of the log file.
	 */
	private $fileHandle;

	/**
	 * Since the Singleton's constructor is called only once, just a single file
	 * resource is opened at all times.
	 *
	 * Note, for the sake of simplicity, we open the console stream instead of
	 * the actual file here.
	 */
	protected function __construct() {
		$this->fileHandle = fopen( 'php://stdout', 'w' );
	}

	/**
	 * Log request to Query Monitor.
	 *
	 * @param string $message   Body of response.
	 * @return void
	 */
	public function writeLog( string $message ): void {
		$date = gmdate( 'Y-m-d H:i:s' );
		fwrite( $this->fileHandle, "$date: $message\n" );
	}

	/**
	 * Log request to Query Monitor.
	 *
	 * @param string $message   Body of response.
	 * @return void
	 */
	public function querymonitorLog( string $message ): void {
		$date = gmdate( 'Y-m-d H:i:s' );
		do_action(
			'qm/debug',
			'{title}: {body}',
			[
				'title' => $date,
				'body'  => $message,
			]
		);
	}

	/**
	 * Just a handy shortcut to reduce the amount of code needed to log messages
	 * from the client code.
	 *
	 * @param string $message Message.
	 * @param string $type    Type of log: querymonitor|file.
	 * @return void
	 */
	public static function log( string $message, string $type = 'querymonitor' ): void {
		$logger = static::get_instance();
		switch ( $type ) {
			case 'file':
				$logger->writeLog( $message );
				break;

			default:
				$logger->querymonitorLog( $message );
				break;
		}
	}
}
