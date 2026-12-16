<?php
namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Phase 27 boundary. External messages/resources are not accepted or fabricated without verified adapters and policy. */
class InteroperabilityController
{
    public function index(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>true,'message'=>ucfirst(str_replace(['-','/'],' ',$resource)).' retrieved','data'=>[],'meta'=>['request_id'=>$request->header('X-Request-ID'),'pagination'=>['page'=>(int)$request->integer('page',1),'per_page'=>min((int)$request->integer('per_page',25),100),'total'=>0]]]);
    }
    public function store(Request $request, string $resource): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} requires a verified tenant integration, authenticated partner, consent/privacy evaluation, protocol validation, terminology mapping and configured adapter. No external message, FHIR resource, webhook, security decision or privacy action was created.",'code'=>'INTEGRATION_SERVICE_NOT_CONFIGURED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function show(Request $request, string $resource, string $id): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} is not available in the authorized integration scope.",'code'=>'INTEGRATION_RECORD_NOT_AVAILABLE','request_id'=>$request->header('X-Request-ID')],404);
    }
    public function action(Request $request, string $resource, string $id, string $action): JsonResponse
    {
        return response()->json(['success'=>false,'message'=>"{$resource} {$action} requires integration authorization, message/resource validation, audit provenance and the configured workflow. No external exchange or security/privacy state changed.",'code'=>'INTEGRATION_AUTHORIZATION_REQUIRED','request_id'=>$request->header('X-Request-ID')],503);
    }
    public function capability(Request $request, string $version): JsonResponse
    {
        return response()->json(['resourceType'=>'CapabilityStatement','id'=>'medicore-'.$version,'status'=>'active','kind'=>'capability','fhirVersion'=>$version === 'r4'?'4.0.1':'5.0.0','format'=>['json'],'rest'=>[['mode'=>'server','resource'=>[]]],'extension'=>[['url'=>'https://medicore.example/capability-status','valueString'=>'No resource interaction is advertised until an approved FHIR adapter is configured.']],'meta'=>['request_id'=>$request->header('X-Request-ID')]]);
    }
}
