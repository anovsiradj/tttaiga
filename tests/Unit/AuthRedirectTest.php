<?php

namespace tests\Unit;

use PHPUnit\Framework\TestCase;

final class AuthRedirectTest extends TestCase
{
	private array $originalServer;

	public static function setUpBeforeClass(): void
	{
		ini_set('session.save_path', sys_get_temp_dir());
		require_once dirname(__DIR__, 2) . '/app/init.php';
	}

	protected function setUp(): void
	{
		$this->originalServer = $_SERVER;
	}

	protected function tearDown(): void
	{
		$_SERVER = $this->originalServer;
	}

	public function testLoginUrlUsesRequestUriWhenNoReturnGiven(): void
	{
		$_SERVER['REQUEST_URI'] = '/tttaiga/tasks.php?q=abc';

		self::assertSame(
			'login.php?redirect=%2Ftttaiga%2Ftasks.php%3Fq%3Dabc',
			tttaiga_login_url()
		);
	}

	public function testLoginUrlEncodesExplicitReturnUri(): void
	{
		self::assertSame(
			'login.php?redirect=%2Ftttaiga%2Fisus.php%3Fq%3Dabc',
			tttaiga_login_url('/tttaiga/isus.php?q=abc')
		);
	}

	public function testLoginUrlIsIdempotentForLoginTarget(): void
	{
		self::assertSame('login.php', tttaiga_login_url('/tttaiga/login.php'));
		self::assertSame('login.php', tttaiga_login_url('login.php?redirect=%2Ftttaiga%2Fisus.php'));
		self::assertSame('login.php', tttaiga_login_url(''));
	}

	public function testLoginUrlFallsBackToPlainLoginWithoutRequestUri(): void
	{
		unset($_SERVER['REQUEST_URI']);

		self::assertSame('login.php', tttaiga_login_url());
	}

	public function testRefererReturnUriExtractsPathAndQuery(): void
	{
		$_SERVER['HTTP_REFERER'] = 'http://localhost/tttaiga/isus.php?q=abc&project=107';

		self::assertSame(
			'/tttaiga/isus.php?q=abc&project=107',
			tttaiga_referer_return_uri()
		);
	}

	public function testRefererReturnUriIgnoresHashAndDropsMissingReferer(): void
	{
		$_SERVER['HTTP_REFERER'] = 'http://localhost/tttaiga/usors.php?page=2#row-9';

		self::assertSame('/tttaiga/usors.php?page=2', tttaiga_referer_return_uri());

		unset($_SERVER['HTTP_REFERER']);

		self::assertSame('', tttaiga_referer_return_uri());
	}

	public function testApiStyleLoginUrlUsesRefererAndFallsBackPlain(): void
	{
		$_SERVER['HTTP_REFERER'] = 'http://localhost/tttaiga/tasks.php?status=new';

		self::assertSame(
			'login.php?redirect=%2Ftttaiga%2Ftasks.php%3Fstatus%3Dnew',
			tttaiga_login_url(tttaiga_referer_return_uri())
		);

		unset($_SERVER['HTTP_REFERER']);

		self::assertSame('login.php', tttaiga_login_url(tttaiga_referer_return_uri()));
	}
}