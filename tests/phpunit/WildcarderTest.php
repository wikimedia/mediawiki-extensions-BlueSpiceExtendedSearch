<?php

namespace BS\ExtendedSearch\Tests;

use BS\ExtendedSearch\Wildcarder;
use MediaWikiIntegrationTestCase;

class WildcarderTest extends MediaWikiIntegrationTestCase {
	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::getWildcarded
	 */
	public function testWildcardSingleWord() {
		$origin = 'test';
		$wildcarder = Wildcarder::factory( $origin );
		$result = $wildcarder->getWildcarded();
		$this->assertEquals( "(test OR *test OR test* OR *test*)", $result );
	}

	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::getWildcarded
	 */
	public function testWildcardMultiWord() {
		$origin = 'Test text';
		$wildcarder = Wildcarder::factory( $origin );
		$result = $wildcarder->getWildcarded();
		$this->assertEquals( "(Test OR *Test OR Test* OR *Test*) (text OR *text OR text* OR *text*)", $result );
	}

	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::getWildcarded
	 */
	public function testWildcardMultiWordWithSeparators() {
		// Extra spaces
		$origin = '   Test,text;   dummy   ';
		$wildcarder = Wildcarder::factory( $origin );
		$result = $wildcarder->getWildcarded();
		$this->assertEquals(
			"(Test OR *Test OR Test* OR *Test*) (text OR *text OR text* OR *text*) (dummy OR *dummy OR dummy* OR *dummy*)", // phpcs:ignore Generic.Files.LineLength.TooLong
			$result
		);
	}

	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::getWildcarded
	 */
	public function testWildcardRegexSimple() {
		$origin = 'dummy*';
		$wildcarder = Wildcarder::factory( $origin );
		$result = $wildcarder->getWildcarded();
		$this->assertEquals( "dummy*", $result );
	}

	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::getWildcarded
	 */
	public function testWildcardRegexComplex() {
		$origin = '/test|dumm(y|ies)\s/';
		$wildcarder = Wildcarder::factory( $origin );
		$result = $wildcarder->getWildcarded();
		$this->assertEquals( "/test|dumm(y|ies)\s/", $result );
	}

	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::containsOperators
	 */
	public function testContainsOperatorsBooleanWords() {
		$this->assertTrue( Wildcarder::factory( 'foo AND bar' )->containsOperators() );
		$this->assertTrue( Wildcarder::factory( 'OR bar' )->containsOperators() );
		$this->assertFalse( Wildcarder::factory( 'ORGANIZATION BRAND' )->containsOperators() );
	}

	/**
	 * @covers \BS\ExtendedSearch\Wildcarder::getWildcarded
	 */
	public function testWildcardLiteral() {
		$wildcarder = Wildcarder::factory( 'Platform (Org', Wildcarder::LITERAL );
		$this->assertEquals(
			"(Platform OR *Platform OR Platform* OR *Platform*) (\\(Org OR *\\(Org OR \\(Org* OR *\\(Org*)",
			$wildcarder->getWildcarded()
		);

		$wildcarder = Wildcarder::factory( 'say "hi"', Wildcarder::LITERAL );
		$this->assertEquals(
			"(say OR *say OR say* OR *say*) (\\\"hi\\\" OR *\\\"hi\\\" OR \\\"hi\\\"* OR *\\\"hi\\\"*)",
			$wildcarder->getWildcarded()
		);

		// Backslashes added for ":" and "/" must not be escaped again
		$wildcarder = Wildcarder::factory( 'a:b/c\\', Wildcarder::LITERAL );
		$this->assertEquals(
			"(a\\:b\\/c\\\\ OR *a\\:b\\/c\\\\ OR a\\:b\\/c\\\\* OR *a\\:b\\/c\\\\*)",
			$wildcarder->getWildcarded()
		);
	}
}
