<?php

namespace Modules\Academic\Services;

use Illuminate\Support\Facades\Schema;
use Modules\Academic\Entities\AcaStudent;
use Modules\Academic\Entities\AcaStudentSubscription;
use Modules\Ai\Entities\AiAgent;

/**
 * Acceso a los agentes especializados del chat.
 *
 * Un alumno ve los agentes solo cuando tiene una suscripción vigente cuyo plan
 * tiene marcada la casilla "Agentes especializados". El estado del plan y las
 * fechas de la suscripción se revisan con el scope ActiveNow.
 */
class SpecializedAgentsAccess
{
    public static function forStudent(?AcaStudent $student): bool
    {
        if (! $student) {
            return false;
        }

        if (! Schema::hasTable('ai_agents')
            || ! Schema::hasTable('aca_subscription_types')
            || ! Schema::hasColumn('aca_subscription_types', 'can_use_specialized_agents')) {
            return false;
        }

        return AcaStudentSubscription::query()
            ->where('student_id', $student->id)
            ->activeNow()
            ->whereHas('subscription', function ($query) {
                $query->where('can_use_specialized_agents', true);
            })
            ->exists();
    }

    /**
     * Agentes activos que puede ver el alumno. Lista vacía sin acceso.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, AiAgent>
     */
    public static function agentsFor(?AcaStudent $student)
    {
        if (! self::forStudent($student)) {
            return AiAgent::query()->whereRaw('1 = 0')->get();
        }

        return AiAgent::activeWithPerson();
    }
}
