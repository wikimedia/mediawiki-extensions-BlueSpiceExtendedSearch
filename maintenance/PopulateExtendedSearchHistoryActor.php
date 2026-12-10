<?php

use MediaWiki\Maintenance\LoggedUpdateMaintenance;

$IP = getenv( 'MW_INSTALL_PATH' );
if ( $IP === false ) {
	$IP = __DIR__ . '/../../..';
}
require_once "$IP/maintenance/Maintenance.php";

class PopulateExtendedSearchHistoryActor extends LoggedUpdateMaintenance {

	public function __construct() {
		parent::__construct();
		$this->addDescription(
			'Populates bs_extendedsearch_history.esh_actor from bs_extendedsearch_history.esh_user'
		);
		$this->setBatchSize( 100 );
		$this->requireExtension( 'BlueSpiceExtendedSearch' );
	}

	/**
	 * @return string
	 */
	protected function getUpdateKey() {
		return 'BlueSpiceExtendedSearch-' . __CLASS__;
	}

	/**
	 * @return bool
	 */
	protected function doDBUpdates() {
		$dbw = $this->getPrimaryDB();
		if ( !$dbw->fieldExists( 'bs_extendedsearch_history', 'esh_actor', __METHOD__ ) ) {
			$this->output( "Field bs_extendedsearch_history.esh_actor does not exist, run update.php first\n" );
			return false;
		}
		$userIdentityLookup = $this->getServiceContainer()->getUserIdentityLookup();
		$actorNormalization = $this->getServiceContainer()->getActorNormalization();

		$updated = 0;
		$unknown = 0;
		$lastUserId = 0;
		while ( true ) {
			$userIds = $dbw->newSelectQueryBuilder()
				->select( 'esh_user' )
				->distinct()
				->from( 'bs_extendedsearch_history' )
				->where( [
					'esh_actor' => 0,
					$dbw->expr( 'esh_user', '>', $lastUserId ),
				] )
				->orderBy( 'esh_user' )
				->limit( $this->getBatchSize() )
				->caller( __METHOD__ )
				->fetchFieldValues();
			if ( !$userIds ) {
				break;
			}
			foreach ( $userIds as $userId ) {
				$lastUserId = (int)$userId;
				$user = $userIdentityLookup->getUserIdentityByUserId( $lastUserId );
				if ( !$user ) {
					$this->output( "User with ID $lastUserId does not exist, skipping\n" );
					$unknown++;
					continue;
				}
				$actorId = $actorNormalization->acquireActorId( $user, $dbw );
				$dbw->newUpdateQueryBuilder()
					->update( 'bs_extendedsearch_history' )
					->set( [ 'esh_actor' => $actorId ] )
					->where( [ 'esh_user' => $lastUserId, 'esh_actor' => 0 ] )
					->caller( __METHOD__ )
					->execute();
				$updated += $dbw->affectedRows();
			}
			$this->waitForReplication();
		}

		$this->output( "Populated esh_actor for $updated rows, $unknown unknown user IDs skipped\n" );
		return true;
	}
}

$maintClass = PopulateExtendedSearchHistoryActor::class;
require_once RUN_MAINTENANCE_IF_MAIN;
