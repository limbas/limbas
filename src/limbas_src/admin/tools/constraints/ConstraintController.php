<?php

namespace Limbas\admin\tools\constraints;

use Limbas\admin\tools\constraints\constraints\IntegrityField;
use Limbas\Controllers\LimbasController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class ConstraintController extends LimbasController
{
    public function handleRequest(Request|array $request): array
    {
        return [];
    }

    public function index(): string
    {
        $tabTypes = ConstraintTabType::cases();

        ob_start();
        include COREPATH . 'admin/tools/constraints/html/index.php';
        return ob_get_clean() ?: '';
    }

    public function deleteConstraint(Request $request): Response
    {
        $constraints = $request->get('constraints', []);
        $tab = $request->get('tab');
        $rebuild = (bool)$request->get('rebuild', false);

        $tabType = ConstraintTabType::tryFrom($tab);
        $modelClass = $tabType?->modelClass();
        $success = $modelClass && $modelClass::deleteObjectArray($constraints, ['rebuild' => $rebuild]);

        return $this->respond(['success' => $success]);
    }

    public function showTab(Request $request): Response
    {
        $tab = $request->attributes->get('tab');

        $tabType = ConstraintTabType::tryFrom($tab);

        if (!$tabType) {
            return $this->respond([
                'success' => false
            ]);
        }

        $html = $tabType->html();

        return $this->respond([
            'success' => true,
            'html' => $html,
        ]);
    }

    public function showIntegrityViolations(Request $request): Response
    {
        $confFieldId = (int) $request->attributes->get('conffieldid');

        $integrityField = IntegrityField::get($confFieldId);

        ob_start();
        include COREPATH . 'admin/tools/constraints/html/integrity_table.php';
        $html = ob_get_clean() ?: '';

        return $this->respond([
            'success' => true,
            'html' => $html,
        ]);
    }
}