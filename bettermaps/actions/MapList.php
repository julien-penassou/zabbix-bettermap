<?php declare(strict_types = 0);

namespace Modules\BetterMaps\Actions;

use CController;
use CControllerResponseData;
use CProfile;
use Modules\BetterMaps\Lib\Access;
use Modules\BetterMaps\Lib\Lang;
use Modules\BetterMaps\Lib\MapStorage;

class MapList extends CController {

	private const FILTER_IDX = 'web.bettermaps.filter';

	protected function init(): void {
		$this->disableCsrfValidation();
	}

	protected function checkInput(): bool {
		return $this->validateInput([
			'filter_set' =>		'in 1',
			'filter_rst' =>		'in 1',
			'filter_name' =>	'string'
		]);
	}

	protected function checkPermissions(): bool {
		return Access::canView();
	}

	protected function doAction(): void {
		// Filtre mémorisé dans le profil de l'utilisateur, comme Surveillance › Cartes.
		if ($this->hasInput('filter_set')) {
			CProfile::update(self::FILTER_IDX.'_name', $this->getInput('filter_name', ''), PROFILE_TYPE_STR);
		}
		elseif ($this->hasInput('filter_rst')) {
			CProfile::delete(self::FILTER_IDX.'_name');
		}

		$filter_name = CProfile::get(self::FILTER_IDX.'_name', '');
		$error = null;

		try {
			$maps = MapStorage::getList();
		}
		catch (\RuntimeException $e) {
			$maps = [];
			$error = $e->getMessage();
		}

		if ($filter_name !== '') {
			$maps = array_values(array_filter($maps,
				static fn(array $map): bool => mb_stripos($map['name'], $filter_name) !== false
			));
		}

		$response = new CControllerResponseData([
			'maps' => $maps,
			'filter' => ['name' => $filter_name],
			// L'état ouvert/fermé de l'onglet Filtre n'est enregistré par Zabbix (profile.update) que pour
			// une liste fixe d'identifiants : on reprend celui de Surveillance › Cartes.
			'profileIdx' => 'web.sysmapconf.filter',
			'active_tab' => CProfile::get('web.sysmapconf.filter.active', 1),
			'can_edit' => Access::canEdit(),
			'csrf_token' => Access::csrfToken(),
			'error' => $error
		]);
		$response->setTitle(Lang::t('Maps+'));
		$this->setResponse($response);
	}
}
