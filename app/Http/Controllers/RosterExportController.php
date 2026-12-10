<?php

namespace App\Http\Controllers;

use App\Exceptions\RosterRuleViolation;
use App\Http\Requests\RosterExportRequest;
use App\Services\RosterExport;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

/** Schedule preview (sheet JSON + table HTML) and download (CSV or PDF). All rules live in RosterExport. */
class RosterExportController extends Controller
{
    public function __construct(private RosterExport $export) {}

    public function preview(RosterExportRequest $request): JsonResponse
    {
        try {
            $sheet = $this->export->sheet($request->user(), $request->eventIds());
        } catch (RosterRuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (ModelNotFoundException $e) {
            // Events deleted since they were ticked: the board drops these ids from its saved selection and asks again.
            return response()->json(['message' => __('roster.export.gone'), 'missing' => array_map('intval', $e->getIds())], 404);
        }

        return response()->json([
            'sheet' => $sheet->toArray(),
            'html' => view('roster.export._sheet', ['sheet' => $sheet, 'look' => $request->look()])->render(),
        ]);
    }

    public function download(RosterExportRequest $request): Response|RedirectResponse|JsonResponse
    {
        try {
            $sheet = $this->export->sheet($request->user(), $request->eventIds());

            return $request->fileFormat() === 'pdf'
                ? $this->export->pdf($sheet, $request->look())
                : $this->export->csv($sheet);
        } catch (RosterRuleViolation $e) {
            // The board downloads with fetch and shows this message in the sheet; a plain link goes back to the board.
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : redirect()->route('roster.board')->with('error', $e->getMessage());
        }
    }
}
