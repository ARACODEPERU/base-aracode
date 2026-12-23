<?php

namespace App\Http\Controllers;

use App\Models\Parameter;
use App\Support\OrdenDeParametros;
use App\Support\TrackingScripts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ParametersController extends Controller
{
    public function index()
    {
        $parameters = (new Parameter())->newQuery();

        // La búsqueda cubre el código y la descripción; un término vacío no filtra.
        $search = trim((string) request()->input('search', ''));
        if ($search !== '') {
            // Se escapan los comodines para que % y _ se busquen como texto.
            $patron = '%' . addcslashes($search, '\\%_') . '%';
            $parameters->where(function ($query) use ($patron) {
                $query->where('description', 'like', $patron)
                    ->orWhere('parameter_code', 'like', $patron);
            });
        }
        // Orden por prefijo del codigo (IA, P, PC, SC, ...) y luego por numero,
        // para que los grupos queden juntos aunque cambien los prefijos.
        $parameters = OrdenDeParametros::ordenar($parameters->get());

        $formatted = [];

        foreach ($parameters as $parameter) {
            $json_query_data = [];
            if ($parameter->control_type == 'sq') {
                $json_query_data = $this->getSubQuery($parameter->json_query_data);
            } else {
                $data = json_decode($parameter->json_query_data);
                // Verifica si la decodificación fue exitosa
                if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
                    // El JSON es inválido
                    $json_query_data = null;
                } else {
                    $json_query_data = $parameter->json_query_data;
                }
            }

            array_push($formatted, [
                'id' => $parameter->id,
                'parameter_code' => $parameter->parameter_code,
                'prefix' => OrdenDeParametros::prefijo($parameter->parameter_code),
                'description' => $parameter->description,
                'control_type' => $parameter->control_type,
                'json_query_data' => $json_query_data,
                'value_default' => $parameter->value_default,
            ]);
        }
        //dd($formatted);
        return Inertia::render('Parameters/List', [
            'parameters' => $formatted,
            'filters' => ['search' => $search],
        ]);
    }

    public function create()
    {
        return Inertia::render('Parameters/Create');
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'parameter_code'        => 'required|max:10',
            'parameter_code'        => 'unique:parameters,parameter_code',
            'description'           => 'required|max:30000',
            'control_type'          => 'required',
            'value_default'         => 'required'
        ]);

        $valor_seguro = $request->get('value_default');

        // P000022 guarda el codigo de Google Tag Manager tal cual; el resto de
        // textareas se sigue escapando para no inyectar HTML.
        if($request->get('control_type') == 'tx' && ! TrackingScripts::isRaw($request->get('parameter_code'))){
            $value_default = $request->get('value_default');
            // Convertir los caracteres especiales a entidades HTML
            $valor_seguro = htmlspecialchars($value_default, ENT_QUOTES, 'UTF-8');
        }

        Parameter::create([
            'parameter_code'        => $request->get('parameter_code'),
            'description'           => $request->get('description'),
            'control_type'          => $request->get('control_type'),
            'json_query_data'       => $request->get('json_query_data'),
            'value_default'         => $valor_seguro
        ]);
    }

    public function edit($id)
    {
        $parameter = Parameter::find($id);
        return Inertia::render('Parameters/Edit', [
            'parameter' => $parameter
        ]);
    }

    public function update(Request $request, $id)
    {

        $this->validate($request, [
            'parameter_code'        => 'required|max:10',
            'parameter_code'        => 'unique:parameters,parameter_code,' . $id,
            'description'           => 'required|max:30000',
            'control_type'          => 'required',
            'value_default'         => 'required'
        ]);

        $valor_seguro = $request->get('value_default');

        // P000022 guarda el codigo de Google Tag Manager tal cual; el resto de
        // textareas se sigue escapando para no inyectar HTML.
        if($request->get('control_type') == 'tx' && ! TrackingScripts::isRaw($request->get('parameter_code'))){
            $value_default = $request->get('value_default');
            // Convertir los caracteres especiales a entidades HTML
            $valor_seguro = htmlspecialchars($value_default, ENT_QUOTES, 'UTF-8');
        }

        $parameter = Parameter::find($id);
        $parameter->update([
            'parameter_code'        => $request->get('parameter_code'),
            'description'           => $request->get('description'),
            'control_type'          => $request->get('control_type'),
            'json_query_data'       => $request->get('json_query_data'),
            'value_default'         => $valor_seguro
        ]);

        // Invalidar caches que dependen de valores de parametros (ej: API Key de OpenAI en P000025)
        Cache::forget('academic:openai-api-key:' . $request->get('parameter_code'));
        Log::info('Parametro actualizado, cache de API key invalidada', ['parameter_code' => $request->get('parameter_code')]);
    }

    public function getSubQuery($json_query_data)
    {
        $result  = DB::select($json_query_data);

        return json_encode($result);
    }

    public function updateDefaultValue($id, $val)
    {
        $parameter = Parameter::find($id);

        $parameter->update([
            'value_default' => $val
        ]);

        // Invalidar caches que dependen de valores de parametros (ej: API Key de OpenAI en P000025)
        Cache::forget('academic:openai-api-key:' . $parameter->parameter_code);
    }

    /**
     * Endpoint POST para guardar valores largos desde la lista de parametros,
     * evitando el limite de longitud de URL en GET.
     */
    public function updateDefaultValuePost(Request $request, $id)
    {
        $parameter = Parameter::find($id);

        $parameter->update([
            'value_default' => $request->input('value_default', '')
        ]);

        Cache::forget('academic:openai-api-key:' . $parameter->parameter_code);

        return response()->json(['success' => true]);
    }

}
