<?php

namespace Pods_Unit_Tests\functions\Access;

use Pods_Unit_Tests\Pods_UnitTestCase;

/**
 * @group pods
 * @group pods-functions
 * @group pods-functions-access
 */
class SqlClausesTest extends Pods_UnitTestCase {

	/**
	 * SQL clause helper validates clause types and returns allowed settings.
	 */
	public function test_sql_clauses_function_exists_and_defaults_to_allowing_simple_clauses() {
		$this->assertTrue( function_exists( 'pods_can_use_dynamic_feature_sql_clauses' ) );

		if ( defined( 'PODS_DISABLE_SHORTCODE_SQL' ) ) {
			$this->markTestSkipped( 'PODS_DISABLE_SHORTCODE_SQL is defined.' );
		}

		if ( defined( 'PODS_DYNAMIC_FEATURES_ALLOW_SQL_CLAUSES' ) ) {
			$expected = (bool) PODS_DYNAMIC_FEATURES_ALLOW_SQL_CLAUSES;

			$this->assertSame( $expected, pods_can_use_dynamic_feature_sql_clauses( 'simple' ) );
			$this->assertSame( $expected, pods_can_use_dynamic_feature_sql_clauses( 'all' ) );

			return;
		}

		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'simple' );
		pods_transient_clear( 'pods_dynamic_features_allow_sql_clauses' );

		$this->assertTrue( pods_can_use_dynamic_feature_sql_clauses( 'simple' ) );
		$this->assertFalse( pods_can_use_dynamic_feature_sql_clauses( 'all' ) );

		pods_update_setting( 'dynamic_features_allow_sql_clauses', 'all' );
		pods_transient_clear( 'pods_dynamic_features_allow_sql_clauses' );

		$this->assertTrue( pods_can_use_dynamic_feature_sql_clauses( 'simple' ) );
		$this->assertTrue( pods_can_use_dynamic_feature_sql_clauses( 'all' ) );

		pods_update_setting( 'dynamic_features_allow_sql_clauses', '0' );
		pods_transient_clear( 'pods_dynamic_features_allow_sql_clauses' );

		$this->assertFalse( pods_can_use_dynamic_feature_sql_clauses( 'simple' ) );
		$this->assertFalse( pods_can_use_dynamic_feature_sql_clauses() );
		$this->assertFalse( pods_can_use_dynamic_feature_sql_clauses( 'invalid' ) );
	}
}
