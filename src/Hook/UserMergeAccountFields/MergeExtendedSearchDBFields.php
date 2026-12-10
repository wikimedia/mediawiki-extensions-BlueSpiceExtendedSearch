<?php

namespace BS\ExtendedSearch\Hook\UserMergeAccountFields;

use BlueSpice\DistributionConnector\Hook\UserMergeAccountFields;

class MergeExtendedSearchDBFields extends UserMergeAccountFields {

	protected function doProcess() {
		$this->updateFields[] = [
			'bs_extendedsearch_history',
			'esh_user',
			'actorId' => 'esh_actor',
			'actorStage' => SCHEMA_COMPAT_WRITE_BOTH | SCHEMA_COMPAT_READ_NEW
		];
	}

}
